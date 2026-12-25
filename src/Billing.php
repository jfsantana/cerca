<?php
declare(strict_types=1);

/** Reglas de suscripción: alta, confirmación de pago, vencimientos y avisos. */
final class Billing
{
    public static function tokenForProfile(): string
    {
        return bin2hex(random_bytes(16));   // 32 hex, no adivinable
    }

    /**
     * Total del paquete. Si el plan publica el precio por ficha (`price_per_profile`), el paquete SE PAGA COMPLETO:
     * precio × máximo de fichas del paquete, aunque el cliente registre menos (puede agregar el resto después). Si no, el precio fijo.
     */
    public static function planTotal(array $plan): float
    {
        return !empty($plan['price_per_profile']) ? round((float) $plan['price'] * max(1, (int) $plan['max_profiles']), 2) : (float) $plan['price'];
    }

    /** Crea el paquete (suscripción) pendiente + cobro pendiente con el precio vigente del plan (paquete completo). */
    public static function createSubscription(int $customerId, int $planId, ?float $price = null): int
    {
        $plan = Db::one('SELECT * FROM plans WHERE id = ?', [$planId]);
        if (!$plan) { throw new RuntimeException('Plan inexistente'); }
        $total = $price ?? self::planTotal($plan);
        $subId = Db::insert('subscriptions', [
            'customer_id' => $customerId, 'plan_id' => $planId,
            'price' => $total, 'currency' => $plan['currency'], 'status' => 'pending',
        ]);
        Db::insert('payments', [
            'subscription_id' => $subId, 'customer_id' => $customerId,
            'amount' => $total, 'currency' => $plan['currency'],
            'status' => 'pending', 'due_date' => date('Y-m-d'),
        ]);
        return $subId;
    }

    /** El admin ya recibió el dinero: asienta el cobro pendiente del paquete como pagado y publica sus fichas. */
    public static function settleNow(int $subscriptionId, ?int $methodId, ?string $reference, ?int $adminId): void
    {
        $q = "SELECT id FROM payments WHERE subscription_id = ? AND status = 'pending' ORDER BY kind = 'plan' DESC, id";
        $ids = array_column(Db::all($q, [$subscriptionId]), 'id');
        if (!$ids) { self::ensureRenewalPayment($subscriptionId); $ids = array_column(Db::all($q, [$subscriptionId]), 'id'); }   // plan + artículos pendientes
        foreach ($ids as $pid) {
            Db::update('payments', ['payment_method_id' => $methodId ?: null, 'reference' => $reference ?: null], 'id = ?', [$pid]);
            self::confirmPayment((int) $pid, $adminId);
        }
    }
    /** Cupos libres del paquete (fichas que aún se pueden agregar). */
    public static function freeSlots(int $subscriptionId): int
    {
        $max = (int) Db::val('SELECT pl.max_profiles FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.id = ?', [$subscriptionId]);
        return max(0, $max - (int) Db::val('SELECT COUNT(*) FROM profiles WHERE subscription_id = ?', [$subscriptionId]));
    }

    /** Confirma un pago: activa/renueva la suscripción y publica la ficha. */
    public static function confirmPayment(int $paymentId, ?int $adminId): void
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $p = Db::one("SELECT * FROM payments WHERE id = ? AND status <> 'confirmed' FOR UPDATE", [$paymentId]);
            if (!$p) { $pdo->rollBack(); return; }
            if ($p['kind'] === 'articles') {   // cobro de artículos: no activa ni renueva el paquete
                Db::update('payments', ['status' => 'confirmed', 'paid_at' => date('Y-m-d H:i:s'), 'confirmed_by' => $adminId], 'id = ?', [$paymentId]);
                $pdo->commit();
                return;
            }
            $s = Db::one('SELECT s.*, pl.duration_months FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.id = ? FOR UPDATE', [$p['subscription_id']]);
            $today = date('Y-m-d');
            // Renovación anticipada: se suma desde el vencimiento actual, sin perder días.
            $start = ($s['ends_at'] && $s['ends_at'] > $today && in_array($s['status'], ['active', 'grace'], true)) ? $s['ends_at'] : $today;
            $end = (new DateTimeImmutable($start))->modify('+' . (int) $s['duration_months'] . ' months')->format('Y-m-d');
            Db::update('payments', ['status' => 'confirmed', 'paid_at' => date('Y-m-d H:i:s'), 'confirmed_by' => $adminId], 'id = ?', [$paymentId]);
            Db::update('subscriptions', ['status' => 'active', 'starts_at' => $s['starts_at'] ?: $today, 'ends_at' => $end], 'id = ?', [$s['id']]);
            // Publica las fichas del paquete (las suspendidas a mano por el admin no se tocan)
            Db::update('profiles', ['status' => 'active'], "subscription_id = ? AND status IN ('draft','pending_review','expired')", [$s['id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        Notifier::queue((int) $p['customer_id'], 'payment_received', (int) $p['subscription_id']);
    }

    /** Genera el cobro de renovación (si no hay uno pendiente). */
    public static function ensureRenewalPayment(int $subscriptionId): void
    {
        $s = Db::one('SELECT * FROM subscriptions WHERE id = ?', [$subscriptionId]);
        if (!$s || Db::val("SELECT COUNT(*) FROM payments WHERE subscription_id = ? AND status = 'pending' AND kind = 'plan'", [$subscriptionId])) { return; }
        $plan = Db::one('SELECT price, price_per_profile, max_profiles, currency FROM plans WHERE id = ?', [$s['plan_id']]);
        // La renovación usa el precio VIGENTE del plan (paquete completo) y lo congela en la suscripción.
        $total = self::planTotal($plan);
        Db::update('subscriptions', ['price' => $total, 'currency' => $plan['currency']], 'id = ?', [$subscriptionId]);
        Db::insert('payments', [
            'subscription_id' => $subscriptionId, 'customer_id' => $s['customer_id'],
            'amount' => $total, 'currency' => $plan['currency'],
            'status' => 'pending', 'due_date' => $s['ends_at'],
        ]);
    }

    /** Tarea diaria: avisos previos, periodo de gracia, suspensión. */
    public static function runDaily(): array
    {
        $out = ['reminders' => 0, 'grace' => 0, 'expired' => 0];
        $days = array_filter(array_map('intval', explode(',', Settings::get('reminder_days', '30,15,7,1'))));
        $today = date('Y-m-d');

        foreach (Db::all("SELECT s.id, s.customer_id, s.ends_at FROM subscriptions s WHERE s.status = 'active' AND s.ends_at IS NOT NULL") as $s) {
            $left = (int) floor((strtotime($s['ends_at']) - strtotime($today)) / 86400);
            if (in_array($left, $days, true)) {
                self::ensureRenewalPayment((int) $s['id']);
                $out['reminders'] += Notifier::queue((int) $s['customer_id'], 'payment_due', (int) $s['id'], new DateTimeImmutable($today . ' 09:00'));
            }
        }
        // vencida -> gracia
        foreach (Db::all("SELECT id FROM subscriptions WHERE status = 'active' AND ends_at < ?", [$today]) as $s) {
            Db::update('subscriptions', ['status' => 'grace'], 'id = ?', [$s['id']]);
            self::ensureRenewalPayment((int) $s['id']);
            $out['grace']++;
        }
        // gracia agotada -> suspendida
        $rows = Db::all("SELECT s.id, s.customer_id FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                          WHERE s.status = 'grace' AND DATE_ADD(s.ends_at, INTERVAL p.grace_days DAY) < ?", [$today]);
        foreach ($rows as $s) {
            Db::update('subscriptions', ['status' => 'expired'], 'id = ?', [$s['id']]);
            Db::update('profiles', ['status' => 'expired'], "subscription_id = ? AND status = 'active'", [$s['id']]);
            Notifier::queue((int) $s['customer_id'], 'plan_expired', (int) $s['id'], new DateTimeImmutable($today . ' 09:00'));
            $out['expired']++;
        }
        return $out;
    }
}
