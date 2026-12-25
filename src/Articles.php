<?php
declare(strict_types=1);

/** Catálogo, inventario físico, asignación a fichas y envíos. */
final class Articles
{
    /** Código público corto que se graba en el NFC: /a/<codigo>. Sin caracteres ambiguos. */
    public static function newCode(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) { $code .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
        } while (Db::val('SELECT 1 FROM articles WHERE public_code = ?', [$code]));
        return $code;
    }

    public static function url(string $code): string
    {
        return base_url('a/' . $code);
    }

    /** Alta de unidades al inventario. $uids: lista de UID NFC (una unidad por UID) o, si está vacía, $qty unidades sin UID. */
    public static function load(int $typeId, int $qty, array $uids, ?string $notes): array
    {
        $created = 0; $dups = [];
        $rows = $uids ?: array_fill(0, max(0, min(500, $qty)), null);
        foreach ($rows as $uid) {
            $uid = $uid !== null ? strtoupper(preg_replace('/[^A-Za-z0-9:]/', '', $uid)) : null;
            try {
                Db::insert('articles', ['article_type_id' => $typeId, 'public_code' => self::newCode(), 'nfc_uid' => $uid ?: null, 'notes' => $notes ?: null]);
                $created++;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }
                $dups[] = $uid;
            }
        }
        return ['created' => $created, 'duplicates' => $dups];
    }

    /** Sincroniza los tipos pedidos por el cliente: agrega los nuevos y cancela los quitados (solo los aún no cumplidos). */
    public static function syncRequests(int $profileId, array $typeIds): void
    {
        $typeIds = array_values(array_unique(array_map('intval', $typeIds)));
        $valid = array_column(Db::all('SELECT id FROM article_types WHERE is_active = 1'), 'id');
        $typeIds = array_values(array_intersect($typeIds, array_map('intval', $valid)));
        $open = Db::all("SELECT r.id, r.article_type_id, pay.status pstatus FROM article_requests r LEFT JOIN payments pay ON pay.id = r.payment_id WHERE r.profile_id = ? AND r.status = 'requested'", [$profileId]);
        $haveOpen = array_map('intval', array_column($open, 'article_type_id'));
        foreach ($open as $r) {
            if ($r['pstatus'] === 'confirmed') { continue; }   // ya pagado: lo gestiona el administrador
            if (!in_array((int) $r['article_type_id'], $typeIds, true)) { Db::update('article_requests', ['status' => 'cancelled', 'payment_id' => null], 'id = ?', [$r['id']]); }
        }
        foreach ($typeIds as $tid) {
            // si ya tiene una unidad asignada de ese tipo, no se vuelve a pedir
            $has = Db::val("SELECT 1 FROM articles WHERE profile_id = ? AND article_type_id = ? AND status <> 'retired'", [$profileId, $tid]);
            if (!in_array($tid, $haveOpen, true) && !$has) { Db::insert('article_requests', ['profile_id' => $profileId, 'article_type_id' => $tid]); }
        }
        self::reprice($profileId);
    }

    /**
     * Recalcula el precio de los pedidos de una ficha según su paquete:
     *  - el artículo base del plan (por ficha) sale incluido;
     *  - otro tipo en lugar del base = recargo de cambio (swap_price);
     *  - lo demás = adicional (price).
     * No toca pedidos ya pagados ni los condonados. Después sincroniza el cobro de artículos del paquete.
     */
    public static function reprice(int $profileId): void
    {
        $p = Db::one('SELECT subscription_id FROM profiles WHERE id = ?', [$profileId]);
        if (!$p) { return; }
        $reqs = Db::all("SELECT r.*, pay.status pstatus FROM article_requests r LEFT JOIN payments pay ON pay.id = r.payment_id
                          WHERE r.profile_id = ? AND r.status IN ('requested','fulfilled') ORDER BY r.id", [$profileId]);
        $plan = $p['subscription_id'] ? Db::one('SELECT pl.included_type_id, pl.included_qty FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.id = ?', [$p['subscription_id']]) : null;
        $types = array_column(Db::all('SELECT id, price, swap_price FROM article_types'), null, 'id');
        $slots = $plan ? (int) $plan['included_qty'] : 0;
        $incType = $plan ? (int) $plan['included_type_id'] : 0;

        $free = [];   // pedidos que se pueden recalcular
        foreach ($reqs as $r) {
            $locked = $r['pstatus'] === 'confirmed' || $r['price_kind'] === 'waived';
            if ($locked) { if (in_array($r['price_kind'], ['included', 'swap'], true)) { $slots--; } continue; }
            $free[] = $r;
        }
        $slots = max(0, $slots);
        $assign = [];
        foreach ($free as $r) {   // 1.º el artículo base
            if ($plan && (int) $r['article_type_id'] === $incType && $slots > 0) { $assign[$r['id']] = [0.0, 'included']; $slots--; }
        }
        foreach ($free as $r) {   // 2.º cambio por otro tipo, o adicional
            if (isset($assign[$r['id']])) { continue; }
            $t = $types[$r['article_type_id']] ?? ['price' => 0, 'swap_price' => 0];
            if (!$plan) { $assign[$r['id']] = [null, null]; }                        // sin paquete aún: se cotiza al asignarlo
            elseif ($slots > 0) { $assign[$r['id']] = [(float) $t['swap_price'], 'swap']; $slots--; }
            else { $assign[$r['id']] = [(float) $t['price'], 'extra']; }
        }
        foreach ($assign as $rid => [$price, $kind]) {
            Db::update('article_requests', ['price' => $price, 'price_kind' => $kind], 'id = ?', [$rid]);
        }
        if ($p['subscription_id']) { self::syncPayment((int) $p['subscription_id']); }
    }

    /** Mantiene un único cobro pendiente «artículos» por paquete con la suma de lo no pagado. */
    public static function syncPayment(int $subscriptionId): void
    {
        $sub = Db::one('SELECT * FROM subscriptions WHERE id = ?', [$subscriptionId]);
        if (!$sub) { return; }
        $pending = Db::one("SELECT * FROM payments WHERE subscription_id = ? AND kind = 'articles' AND status = 'pending' LIMIT 1", [$subscriptionId]);
        $rows = Db::all("SELECT r.id, r.payment_id, r.price, t.name tname, p.full_name pname FROM article_requests r JOIN profiles p ON p.id = r.profile_id JOIN article_types t ON t.id = r.article_type_id
                          WHERE p.subscription_id = ? AND r.status IN ('requested','fulfilled') AND r.price > 0 AND (r.payment_id IS NULL OR r.payment_id = ?) ORDER BY r.id", [$subscriptionId, $pending['id'] ?? 0]);
        $total = round(array_sum(array_column($rows, 'price')), 2);
        if ($pending) { Db::run('UPDATE article_requests SET payment_id = NULL WHERE payment_id = ?', [$pending['id']]); }
        if ($total <= 0) {
            if ($pending) { Db::run('DELETE FROM payments WHERE id = ?', [$pending['id']]); }
            return;
        }
        $desc = 'Artículos: ' . implode(', ', array_map(static fn ($r) => $r['tname'] . ' (' . $r['pname'] . ') ' . number_format((float) $r['price'], 2, ',', '.'), $rows));
        $desc = mb_substr($desc, 0, 200);
        if ($pending) {
            Db::update('payments', ['amount' => $total, 'description' => $desc], 'id = ?', [$pending['id']]);
            $pid = (int) $pending['id'];
        } else {
            $pid = Db::insert('payments', ['subscription_id' => $subscriptionId, 'customer_id' => $sub['customer_id'], 'kind' => 'articles', 'description' => $desc,
                'amount' => $total, 'currency' => $sub['currency'], 'status' => 'pending', 'due_date' => date('Y-m-d')]);
        }
        foreach ($rows as $r) { Db::update('article_requests', ['payment_id' => $pid], 'id = ?', [$r['id']]); }
    }

    /** Recalcula una ficha tras cambiar de paquete (y el paquete anterior). */
    public static function repriceMoved(int $profileId, ?int $oldSubscriptionId): void
    {
        self::reprice($profileId);
        if ($oldSubscriptionId) { self::syncPayment($oldSubscriptionId); }
    }

    /** Total por pagar (artículos) de una ficha. */
    public static function dueForProfile(int $profileId): float
    {
        return (float) Db::val("SELECT COALESCE(SUM(r.price), 0) FROM article_requests r LEFT JOIN payments pay ON pay.id = r.payment_id
                                  WHERE r.profile_id = ? AND r.status IN ('requested','fulfilled') AND r.price > 0 AND (pay.id IS NULL OR pay.status = 'pending')", [$profileId]);
    }

    /** Asigna una unidad de stock a una ficha (y cumple una solicitud si corresponde). */
    public static function assign(int $articleId, int $profileId, ?int $requestId = null): bool
    {
        $n = Db::update('articles', ['status' => 'assigned', 'profile_id' => $profileId, 'request_id' => $requestId, 'assigned_at' => date('Y-m-d H:i:s')],
            "id = ? AND status = 'stock'", [$articleId]);
        if ($n && $requestId) { Db::update('article_requests', ['status' => 'fulfilled'], 'id = ? AND profile_id = ?', [$requestId, $profileId]); }
        return $n > 0;
    }

    /** Devuelve la unidad al stock (solo si aún no se envió). */
    public static function unassign(int $articleId): bool
    {
        $a = Db::one("SELECT * FROM articles WHERE id = ? AND status = 'assigned'", [$articleId]);
        if (!$a) { return false; }
        if ($a['request_id']) { Db::update('article_requests', ['status' => 'requested'], 'id = ?', [$a['request_id']]); }
        Db::update('articles', ['status' => 'stock', 'profile_id' => null, 'request_id' => null, 'assigned_at' => null], 'id = ?', [$articleId]);
        return true;
    }

    /** Retira una unidad (perdida/dañada): su enlace /a/<codigo> deja de abrir la ficha. */
    public static function retire(int $articleId): void
    {
        $a = Db::one('SELECT request_id FROM articles WHERE id = ?', [$articleId]);
        if ($a && $a['request_id']) { Db::update('article_requests', ['status' => 'requested'], "id = ? AND status = 'fulfilled'", [$a['request_id']]); }
        Db::update('articles', ['status' => 'retired', 'request_id' => null], 'id = ?', [$articleId]);
    }

    /** Texto de dirección para el envío. */
    public static function addressText(array $a): string
    {
        return trim($a['recipient_name'] . "\n" . $a['address_line'] . "\n" . implode(', ', array_filter([$a['city'], $a['state'], $a['country']]))
            . ($a['reference'] ? "\nRef.: " . $a['reference'] : '') . "\nTel.: " . $a['phone']);
    }

    public static function defaultAddress(int $customerId): ?array
    {
        return Db::one('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id LIMIT 1', [$customerId]);
    }

    /** Valida los campos addr_* sin guardar. */
    public static function saveAddressCheck(array $in): array
    {
        $g = static fn (string $k): string => trim((string) ($in[$k] ?? ''));
        $err = [];
        if (!normalize_phone($g('addr_phone'))) { $err[] = 'Dirección: teléfono de quien recibe inválido.'; }
        if ($g('addr_name') === '') { $err[] = 'Dirección: indica quién recibe.'; }
        if ($g('addr_city') === '' || $g('addr_line') === '') { $err[] = 'Dirección: ciudad y dirección son obligatorias para enviar los artículos.'; }
        return $err;
    }

    /** Guarda (crea/actualiza) la dirección principal. Devuelve lista de errores. */
    public static function saveAddress(int $customerId, array $in): array
    {
        $g = static fn (string $k): string => trim((string) ($in[$k] ?? ''));
        $err = [];
        $phone = normalize_phone($g('addr_phone'));
        if ($g('addr_name') === '') { $err[] = 'Dirección: indica quién recibe.'; }
        if (!$phone) { $err[] = 'Dirección: teléfono de quien recibe inválido.'; }
        if ($g('addr_city') === '' || $g('addr_line') === '') { $err[] = 'Dirección: ciudad y dirección son obligatorias.'; }
        if ($err) { return $err; }
        $d = ['recipient_name' => mb_substr($g('addr_name'), 0, 140), 'phone' => $phone, 'country' => mb_substr($g('addr_country') ?: 'Venezuela', 0, 60),
              'state' => mb_substr($g('addr_state'), 0, 80) ?: null, 'city' => mb_substr($g('addr_city'), 0, 80), 'address_line' => mb_substr($g('addr_line'), 0, 255),
              'reference' => mb_substr($g('addr_ref'), 0, 200) ?: null];
        $cur = self::defaultAddress($customerId);
        if ($cur) { Db::update('customer_addresses', $d, 'id = ?', [$cur['id']]); } else { Db::insert('customer_addresses', $d + ['customer_id' => $customerId, 'is_default' => 1]); }
        return [];
    }

    /** Crea un envío con las unidades indicadas (deben estar asignadas, de ese cliente y sin envío). */
    public static function createShipment(int $customerId, array $articleIds, ?int $adminId): ?int
    {
        $addr = self::defaultAddress($customerId);
        if (!$addr || !$articleIds) { return null; }
        $in = implode(',', array_fill(0, count($articleIds), '?'));
        $ok = Db::all("SELECT a.id FROM articles a JOIN profiles p ON p.id = a.profile_id WHERE a.id IN ($in) AND a.status = 'assigned' AND a.shipment_id IS NULL AND p.customer_id = ?", [...array_map('intval', $articleIds), $customerId]);
        if (!$ok) { return null; }
        $sid = Db::insert('shipments', ['customer_id' => $customerId, 'ship_to' => self::addressText($addr), 'recipient_phone' => $addr['phone'], 'created_by' => $adminId]);
        foreach ($ok as $a) { Db::update('articles', ['shipment_id' => $sid], 'id = ?', [$a['id']]); }
        return $sid;
    }

    public static function setShipmentStatus(int $shipmentId, string $status, ?string $carrier, ?string $tracking): void
    {
        $s = Db::one('SELECT * FROM shipments WHERE id = ?', [$shipmentId]);
        if (!$s || !in_array($status, ['pending', 'prepared', 'shipped', 'delivered', 'returned', 'cancelled'], true)) { return; }
        $upd = ['status' => $status, 'carrier' => $carrier ?: null, 'tracking' => $tracking ?: null];
        if ($status === 'shipped' && !$s['shipped_at']) { $upd['shipped_at'] = date('Y-m-d H:i:s'); }
        if ($status === 'delivered') { $upd['delivered_at'] = date('Y-m-d H:i:s'); }
        Db::update('shipments', $upd, 'id = ?', [$shipmentId]);
        if ($status === 'shipped') { Db::update('articles', ['status' => 'shipped'], "shipment_id = ? AND status = 'assigned'", [$shipmentId]); }
        if ($status === 'delivered') { Db::update('articles', ['status' => 'delivered'], "shipment_id = ? AND status IN ('assigned','shipped')", [$shipmentId]); }
        if ($status === 'cancelled') { Db::update('articles', ['shipment_id' => null], "shipment_id = ? AND status = 'assigned'", [$shipmentId]); }
        if ($status === 'shipped' && $s['status'] !== 'shipped') {
            $items = Db::all('SELECT t.name, p.full_name FROM articles a JOIN article_types t ON t.id = a.article_type_id LEFT JOIN profiles p ON p.id = a.profile_id WHERE a.shipment_id = ?', [$shipmentId]);
            Notifier::queueWith((int) $s['customer_id'], 'shipment_sent', [
                'direccion' => str_replace("\n", ', ', $s['ship_to']),
                'articulos' => implode(', ', array_map(static fn ($i) => $i['name'] . ($i['full_name'] ? ' (' . $i['full_name'] . ')' : ''), $items)),
                'transporte' => $carrier ?: 'por confirmar', 'guia' => $tracking ?: 'por confirmar',
            ]);
        }
    }
}
