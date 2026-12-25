<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/templates/public/icons.php';
require dirname(__DIR__) . '/src/account/layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');   // el enlace de acceso lleva un token en la URL

$public = ['login', 'acceso'];
$modules = ['login', 'acceso', 'logout', 'dashboard', 'ficha', 'direccion', 'perfil', 'acuerdos'];
$m = $_GET['m'] ?? 'dashboard';
if (!in_array($m, $modules, true)) { http_response_code(404); exit('No encontrado'); }
if (!in_array($m, $public, true)) { $customer = CustomerAuth::require(); }
// Acuerdos legales obligatorios: sin aceptar los vigentes no se usa la cuenta (solo se puede leer, aceptar o salir).
if (isset($customer) && !in_array($m, ['acuerdos', 'logout'], true) && Legal::pending((int) $customer['id'])) { redirect(account_url('acuerdos')); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require dirname(__DIR__) . "/src/account/$m.php";
