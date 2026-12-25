<?php
declare(strict_types=1);

// Punto de entrada común: config, sesión segura, autoload y helpers.
define('APP_ROOT', dirname(__DIR__));
$GLOBALS['config'] = require APP_ROOT . '/config/config.php';
date_default_timezone_set('America/Caracas');
mb_internal_encoding('UTF-8');

spl_autoload_register(static function (string $class): void {
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) { require $file; }
});
require __DIR__ . '/helpers.php';

if (PHP_SAPI !== 'cli') {
    if (config('env') !== 'local') {
        ini_set('display_errors', '0');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (in_array($_SERVER['REMOTE_ADDR'] ?? '', (array) config('trusted_proxies', []), true) && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $prod = config('env') === 'production';
    // Producción: todo por HTTPS (el host sale de APP_URL, nunca de la cabecera Host del visitante).
    if ($prod && !$https && (string) config('url') !== '' && str_starts_with((string) config('url'), 'https://')) {
        header('Location: ' . config('url') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
    if ($prod && $https) { header('Strict-Transport-Security: max-age=31536000; includeSubDomains'); }
    // Cabeceras de seguridad. No hay scripts en línea, así que script-src puede ser solo 'self'.
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('cerca_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https || $prod, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
