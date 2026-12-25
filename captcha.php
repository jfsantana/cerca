<?php
declare(strict_types=1);
// Imagen del captcha. /captcha.php?f=<formulario>
require __DIR__ . '/src/bootstrap.php';
$form = (string) ($_GET['f'] ?? '');
if (!in_array($form, ['contacto', 'registro', 'cuenta', 'admin'], true) || !function_exists('imagecreatetruecolor')) { http_response_code(404); exit; }
Captcha::png($form);
