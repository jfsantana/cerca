<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }   // solo por consola
// Uso:  php database/install.php --admin-pass="CLAVE"  [--admin-user=jsantana]
// Crea la BD, aplica schema.sql + seed.sql + migrations/ y crea/actualiza al super administrador.
// La clave NUNCA se guarda en archivos: solo su hash en la BD.
require dirname(__DIR__) . '/config/config.php';
$cfg = (static function () { $GLOBALS['config'] = require dirname(__DIR__) . '/config/config.php'; return $GLOBALS['config']; })();
$opts = getopt('', ['admin-pass:', 'admin-user::']);
$user = $opts['admin-user'] ?? 'jsantana';
// La clave puede venir por la variable de entorno CERCA_ADMIN_PASS (no queda visible en la lista de procesos).
$pass = $opts['admin-pass'] ?? (getenv('CERCA_ADMIN_PASS') ?: null);
if (!$pass) { fwrite(STDERR, "Falta la clave: usa la variable CERCA_ADMIN_PASS o --admin-pass\n"); exit(1); }
if (strlen($pass) < 12) { fwrite(STDERR, "La clave debe tener al menos 12 caracteres\n"); exit(1); }

$d = $cfg['db'];
$pdo = new PDO("mysql:host={$d['host']};port={$d['port']};charset=utf8mb4", $d['user'], $d['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$d['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$d['name']}`");

foreach (['schema.sql', 'seed.sql'] as $f) {
    $sql = file_get_contents(__DIR__ . '/' . $f);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);                 // quita comentarios de línea
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) { $pdo->exec($stmt); }
    echo "OK $f\n";
}
// Migraciones incrementales (database/migrations/NNN_*.sql), registradas en schema_migrations
$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(80) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
$done = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $ver = basename($file, '.sql');
    if (in_array($ver, $done, true)) { continue; }
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) { $pdo->exec($stmt); }
    $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$ver]);
    echo "OK migración $ver\n";
}

$st = $pdo->prepare("INSERT INTO admin_users (username, password_hash, full_name, role) VALUES (?,?,?, 'superadmin')
                     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = 'superadmin', is_active = 1, failed_attempts = 0, locked_until = NULL");
$st->execute([$user, password_hash($pass, PASSWORD_DEFAULT), 'Jesús Santana']);
echo "Super administrador '$user' listo.\n";
