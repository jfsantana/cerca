<?php
declare(strict_types=1);

/** Autenticación del panel de administración. */
final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;
    private const IDLE_SECONDS = 1800;        // 30 min sin actividad cierra la sesión
    private const ABSOLUTE_SECONDS = 43200;   // 12 h máximo, aunque haya actividad
    /** Hash bcrypt válido de relleno: igualar el tiempo de respuesta cuando el usuario no existe. */
    private const DUMMY_HASH = '$2y$10$SKmFv5P4TOR6P.qdd/5DXunWwD760F8akDNN/4s4lC259iN/XNwli';

    public static function user(): ?array
    {
        static $cached = false;
        if (empty($_SESSION['admin_id'])) { return null; }
        $now = time();
        if ($now - (int) ($_SESSION['admin_at'] ?? 0) > self::IDLE_SECONDS || $now - (int) ($_SESSION['admin_since'] ?? 0) > self::ABSOLUTE_SECONDS) {
            unset($_SESSION['admin_id'], $_SESSION['admin_at'], $_SESSION['admin_since']);
            return null;
        }
        $_SESSION['admin_at'] = $now;
        if ($cached === false) {
            $cached = Db::one('SELECT id, username, full_name, role FROM admin_users WHERE id = ? AND is_active = 1', [$_SESSION['admin_id']]);
        }
        return $cached;
    }

    public static function require(string ...$roles): array
    {
        $u = self::user();
        if (!$u) { redirect(web_path('admin/index.php?m=login')); }
        if ($roles && $u['role'] !== 'superadmin' && !in_array($u['role'], $roles, true)) {
            http_response_code(403);
            exit('No tienes permiso para esta sección.');
        }
        return $u;
    }

    /** Solo superadmin (los módulos declarados con lista vacía). */
    public static function requireSuperadmin(): array
    {
        $u = self::user();
        if (!$u) { redirect(web_path('admin/index.php?m=login')); }
        if ($u['role'] !== 'superadmin') {
            http_response_code(403);
            exit('No tienes permiso para esta sección.');
        }
        return $u;
    }

    public static function can(string ...$roles): bool
    {
        $u = self::user();
        return $u && ($u['role'] === 'superadmin' || in_array($u['role'], $roles, true));
    }

    /** @return string|null mensaje de error, o null si inició sesión */
    public static function attempt(string $username, string $password): ?string
    {
        $u = Db::one('SELECT * FROM admin_users WHERE username = ?', [$username]);
        // Mismo mensaje para usuario inexistente, clave mala o cuenta bloqueada: no se revela qué usuarios existen.
        $generic = 'Usuario o clave incorrectos, o cuenta bloqueada temporalmente.';
        if (!RateLimit::attempt('admin_login_ip', client_ip(), 10, 900)) { return $generic; }
        if (!$u || !$u['is_active']) {
            password_verify($password, self::DUMMY_HASH);   // mismo costo de tiempo que un usuario real
            return $generic;
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            password_verify($password, self::DUMMY_HASH);
            return $generic;
        }
        if (!password_verify($password, $u['password_hash'])) {
            $n = (int) $u['failed_attempts'] + 1;
            $lock = $n >= self::MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60) : null;
            Db::update('admin_users', ['failed_attempts' => $lock ? 0 : $n, 'locked_until' => $lock], 'id = ?', [$u['id']]);
            return $generic;
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('admin_users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $u['id'];
        $_SESSION['admin_at'] = $_SESSION['admin_since'] = time();
        Db::update('admin_users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$u['id']]);
        self::audit('login', 'admin_users', (int) $u['id']);
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
    }

    public static function audit(string $action, ?string $entity = null, ?int $entityId = null, ?string $detail = null): void
    {
        Db::insert('audit_log', [
            'admin_id' => $_SESSION['admin_id'] ?? null,
            'action' => $action, 'entity' => $entity, 'entity_id' => $entityId,
            'detail' => $detail, 'ip' => client_ip(),
        ]);
    }
}
