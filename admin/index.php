<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/admin/layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

// Lista blanca de módulos => roles permitidos (superadmin siempre puede).
$modules = [
    'login'          => null,
    'logout'         => null,
    'dashboard'      => ['admin', 'editor', 'cobranza'],
    'activations'    => ['admin', 'cobranza'],
    'plans'          => ['admin'],
    'customers'      => ['admin', 'cobranza'],
    'profiles'       => ['admin', 'editor'],
    'payments'       => ['admin', 'cobranza'],
    'methods'        => ['admin'],
    'notifications'  => ['admin', 'cobranza'],
    'messages'       => ['admin', 'editor', 'cobranza'],
    'templates'      => ['admin'],
    'content'        => ['admin', 'editor'],
    'photos'         => ['admin', 'editor'],
    'catalogs'       => ['admin', 'editor'],
    'types'          => ['admin'],
    'articles'       => ['admin', 'editor'],
    'shipments'      => ['admin', 'cobranza'],
    'legal'          => [],           // solo superadmin
    'settings'       => [],           // solo superadmin
    'users'          => [],           // solo superadmin
    'audit'          => [],
];
$m = $_GET['m'] ?? 'dashboard';
if (!array_key_exists($m, $modules)) { http_response_code(404); exit('No encontrado'); }
if ($modules[$m] === []) { Auth::requireSuperadmin(); }          // lista vacía = solo superadmin (antes quedaba abierta a cualquier rol)
elseif ($modules[$m] !== null) { Auth::require(...$modules[$m]); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require dirname(__DIR__) . "/src/admin/$m.php";
