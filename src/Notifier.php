<?php
declare(strict_types=1);

/**
 * Notificaciones: renderiza plantillas, las encola (tabla notifications) y las envía.
 * - email: se envía automáticamente (bin/cron.php o botón "Enviar cola" del admin).
 * - whatsapp/sms: no hay proveedor integrado; quedan en cola y el admin las envía
 *   con un clic (enlace wa.me) y las marca como enviadas. Ver CLAUDE.md para integrar una API.
 */
final class Notifier
{
    public static function render(string $tpl, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) { $map['{{' . $k . '}}'] = (string) $v; }
        return strtr($tpl, $map);
    }

    /** Variables comunes para una suscripción. */
    public static function vars(int $subscriptionId): array
    {
        $r = Db::one(
            'SELECT s.*, c.full_name AS cname, pl.name AS plan_name
               FROM subscriptions s
               JOIN customers c ON c.id = s.customer_id
               JOIN plans pl ON pl.id = s.plan_id WHERE s.id = ?', [$subscriptionId]);
        if (!$r) { return []; }
        $fichas = Db::all('SELECT full_name, public_token FROM profiles WHERE subscription_id = ? ORDER BY id', [$subscriptionId]);
        $methods = Db::all('SELECT name, instructions FROM payment_methods WHERE is_active = 1 ORDER BY sort_order');
        $mTxt = implode("\n", array_map(static fn ($m) => '• ' . $m['name'] . ($m['instructions'] ? ': ' . $m['instructions'] : ''), $methods));
        $days = $r['ends_at'] ? (int) floor((strtotime($r['ends_at']) - strtotime('today')) / 86400) : '';
        return [
            'nombre' => explode(' ', trim($r['cname']))[0],
            'ficha' => implode(', ', array_column($fichas, 'full_name')) ?: 'tu ficha',
            'plan' => $r['plan_name'],
            'monto' => number_format((float) $r['price'], 2, ',', '.'),
            'moneda' => $r['currency'],
            'vence' => $r['ends_at'] ? date('d/m/Y', strtotime($r['ends_at'])) : 'por definir',
            'dias' => $days,
            'metodos_pago' => $mTxt,
            'extra_articulos' => ($x = (float) Db::val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE subscription_id = ? AND kind = 'articles' AND status = 'pending'", [$subscriptionId])) > 0 ? 'Artículos adicionales: ' . number_format($x, 2, ',', '.') . ' ' . $r['currency'] : '',
            'url_ficha' => implode("\n", array_map(static fn ($f) => base_url('f/' . $f['public_token']), $fichas)),
        ];
    }

    /** Encola un aviso de suscripción para el cliente por su canal preferido (+ correo si existe). */
    public static function queue(int $customerId, string $code, int $subscriptionId, ?DateTimeInterface $when = null, array $override = []): int
    {
        return count(self::queueWith($customerId, $code, $override + self::vars($subscriptionId), $subscriptionId, false, null, $when));
    }

    /**
     * Encola una plantilla con las variables dadas. Devuelve los ids creados.
     * $force: ignora las preferencias de aviso del cliente (mensajes transaccionales, p. ej. acceso a la cuenta).
     * $channels: restringe canales (p. ej. ['email']).
     */
    public static function queueWith(int $customerId, string $code, array $vars, ?int $subscriptionId = null, bool $force = false, ?array $channels = null, ?DateTimeInterface $when = null): array
    {
        $c = Db::one('SELECT * FROM customers WHERE id = ?', [$customerId]);
        if (!$c || $c['status'] !== 'active') { return []; }
        $flag = ['profile_scanned' => 'notify_scan'][$code] ?? 'notify_billing';
        if (!$force && !$c[$flag]) { return []; }

        $vars += ['nombre' => explode(' ', trim($c['full_name']))[0], 'url_cuenta' => base_url('cuenta/index.php')];
        $targets = [$c['preferred_channel'] => $c['preferred_channel'] === 'email' ? $c['email'] : ($c['whatsapp'] ?: $c['phone'])];
        $targets['email'] ??= $c['email'];
        $ids = [];
        foreach ($targets as $channel => $recipient) {
            if ($channels !== null && !in_array($channel, $channels, true)) { continue; }
            $t = Db::one('SELECT * FROM notification_templates WHERE code = ? AND channel = ? AND is_active = 1', [$code, $channel]);
            if (!$t || !$recipient) { continue; }
            try {
                $ids[] = Db::insert('notifications', [
                    'customer_id' => $customerId, 'subscription_id' => $subscriptionId,
                    'template_code' => $code, 'channel' => $channel, 'recipient' => $recipient,
                    'subject' => $t['subject'] ? self::render($t['subject'], $vars) : null,
                    'body' => self::render($t['body'], $vars),
                    'scheduled_at' => ($when ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }   // duplicado = ya estaba encolado
            }
        }
        return $ids;
    }

    /** Envía un correo de la cola de inmediato. */
    public static function sendNow(int $id): bool
    {
        $n = Db::one("SELECT * FROM notifications WHERE id = ? AND channel = 'email' AND status = 'pending'", [$id]);
        if (!$n) { return false; }
        $err = Mailer::send($n['recipient'], (string) $n['subject'], $n['body']);
        Db::update('notifications', ['status' => $err === null ? 'sent' : 'pending', 'sent_at' => $err === null ? date('Y-m-d H:i:s') : null,
            'attempts' => $n['attempts'] + 1, 'last_error' => $err ? mb_substr($err, 0, 400) : null], 'id = ?', [$id]);
        return $err === null;
    }
    /** Mensaje libre del admin (cobranza manual). */
    public static function queueCustom(int $customerId, string $channel, string $subject, string $body, ?int $adminId): void
    {
        $c = Db::one('SELECT * FROM customers WHERE id = ?', [$customerId]);
        if (!$c) { return; }
        Db::insert('notifications', [
            'customer_id' => $customerId, 'channel' => $channel,
            'recipient' => $channel === 'email' ? $c['email'] : ($c['whatsapp'] ?: $c['phone']),
            'subject' => $subject ?: null, 'body' => $body, 'created_by' => $adminId,
        ]);
    }

    /** Envía correos pendientes. WhatsApp/SMS se dejan para envío manual. */
    public static function sendPendingEmails(int $limit = 50): array
    {
        $sent = $failed = 0;
        $rows = Db::all("SELECT * FROM notifications WHERE status = 'pending' AND channel = 'email' AND scheduled_at <= NOW() AND attempts < 3 ORDER BY scheduled_at LIMIT " . (int) $limit);
        foreach ($rows as $n) {
            $err = Mailer::send($n['recipient'], (string) $n['subject'], $n['body']);
            if ($err === null) {
                Db::update('notifications', ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s'), 'attempts' => $n['attempts'] + 1, 'last_error' => null], 'id = ?', [$n['id']]);
                $sent++;
            } else {
                $att = $n['attempts'] + 1;
                Db::update('notifications', ['status' => $att >= 3 ? 'failed' : 'pending', 'attempts' => $att, 'last_error' => mb_substr($err, 0, 400)], 'id = ?', [$n['id']]);
                $failed++;
            }
        }
        return ['sent' => $sent, 'failed' => $failed];
    }

    public static function waLink(string $phone, string $text): string
    {
        return 'https://wa.me/' . preg_replace('/\D/', '', $phone) . '?text=' . rawurlencode($text);
    }
}
