<?php
declare(strict_types=1);

/** Acceso del cliente a su cuenta mediante enlace de un solo uso enviado al correo. */
final class CustomerAuth
{
    /** Genera un enlace y lo devuelve (solo se guarda el hash). null si el cliente no existe o está bloqueado. */
    public static function issueLink(int $customerId, int $ttlMinutes = 30): ?string
    {
        $c = Db::one("SELECT id FROM customers WHERE id = ? AND status = 'active'", [$customerId]);
        if (!$c) { return null; }
        $token = bin2hex(random_bytes(24));
        Db::insert('customer_access_tokens', [
            'customer_id' => $customerId, 'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttlMinutes * 60), 'created_ip' => ip_hash(),
        ]);
        return base_url('cuenta/index.php?m=acceso&t=' . $token);
    }

    /** Genera el enlace y envía el correo ahora mismo. Devuelve false si no se pudo (límite, bloqueado, sin SMTP). */
    public static function sendLink(int $customerId, int $ttlMinutes = 30, bool $ignoreLimit = false): bool
    {
        if (!$ignoreLimit && Db::val('SELECT COUNT(*) FROM customer_access_tokens WHERE customer_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$customerId]) >= 4) {
            return false;   // evita usar la cuenta de un cliente para enviarle correo en masa
        }
        $link = self::issueLink($customerId, $ttlMinutes);
        if (!$link) { return false; }
        $caduca = $ttlMinutes >= 120 ? round($ttlMinutes / 1440) . ' días' : $ttlMinutes . ' minutos';
        $ids = Notifier::queueWith($customerId, 'account_access', ['enlace_acceso' => $link, 'caduca' => $caduca], null, true, ['email']);
        foreach ($ids as $id) { Notifier::sendNow($id); }
        return (bool) $ids;
    }

    /** Canjea el token: inicia sesión del cliente. */
    public static function consume(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) { return false; }
        $row = Db::one('SELECT * FROM customer_access_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)]);
        if (!$row) { return false; }
        Db::update('customer_access_tokens', ['used_at' => date('Y-m-d H:i:s')], 'id = ?', [$row['id']]);
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int) $row['customer_id'];
        $_SESSION['customer_at'] = time();
        return true;
    }

    public static function user(): ?array
    {
        static $cached = false;
        if (empty($_SESSION['customer_id'])) { return null; }
        if (time() - ($_SESSION['customer_at'] ?? 0) > 8 * 3600) { unset($_SESSION['customer_id']); return null; }   // sesión de 8 h
        if ($cached === false) {
            $cached = Db::one("SELECT * FROM customers WHERE id = ? AND status = 'active'", [$_SESSION['customer_id']]);
        }
        return $cached;
    }

    public static function require(): array
    {
        $u = self::user();
        if (!$u) { redirect(web_path('cuenta/index.php?m=login')); }
        return $u;
    }

    public static function logout(): void
    {
        unset($_SESSION['customer_id'], $_SESSION['customer_at']);
        session_regenerate_id(true);
    }
}
