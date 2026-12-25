<?php
declare(strict_types=1);

// Carga .env (sin dependencias) y expone config() para toda la app.
$root = dirname(__DIR__);
$env = [];
if (is_file($root . '/.env')) {
    foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || !str_contains($line, '=')) { continue; }
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v);
    }
}
// El .env del proyecto tiene prioridad sobre variables globales del sistema (p. ej. DB_USER de otras apps).
$get = static fn (string $k, string $d = ''): string => $env[$k] ?? (getenv($k) !== false ? (string) getenv($k) : $d);

return [
    'root'    => $root,
    'env'     => $get('APP_ENV', 'production'),
    'url'     => rtrim($get('APP_URL', ''), '/'),
    'app_key' => $get('APP_KEY', ''),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', $get('TRUSTED_PROXIES', ''))))),
    'db'      => [
        'host' => $get('DB_HOST', '127.0.0.1'),
        'port' => $get('DB_PORT', '3306'),
        'name' => $get('DB_NAME', 'cerca_db'),
        'user' => $get('DB_USER', 'root'),
        'pass' => $get('DB_PASS', ''),
    ],
];
