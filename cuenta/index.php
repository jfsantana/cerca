<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/templates/public/icons.php';
require dirname(__DIR__) . '/src/account/layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');   // el enlace de acceso lleva un token en la URL

$public = ['login', 'acceso'];
$modules = ['login', 'acceso', 'logout', 'dashboard', 'ficha', 'direccion', 'perfil'];
$m = $_GET['m'] ?? 'dashboard';
if (!in_array($m, $modules, true)) { http_response_code(404); exit('No encontrado'); }
if (!in_array($m, $public, true)) { $customer = CustomerAuth::require(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require dirname(__DIR__) . "/src/account/$m.php";
