<?php
declare(strict_types=1);
// Artículo NFC: /a/<codigo>  -> abre la ficha a la que está asignado. Un artículo retirado deja de funcionar.
require __DIR__ . '/src/bootstrap.php';
$code = (string) ($_GET['c'] ?? '');
$art = preg_match('/^[a-z0-9]{10}$/', $code)
    ? Db::one("SELECT a.id, p.public_token FROM articles a JOIN profiles p ON p.id = a.profile_id WHERE a.public_code = ? AND a.status IN ('assigned','shipped','delivered')", [$code])
    : null;
if (!$art) {
    if (!RateLimit::attempt('f_miss', client_ip(), 30, 600)) { RateLimit::deny(); }
    http_response_code(404);
    header('X-Robots-Tag: noindex, nofollow');
    $title = 'Artículo no disponible';
    $msg = 'Este artículo no está activo. Si encontraste a alguien que necesita ayuda, contacta a los servicios de emergencia de tu localidad.';
    require __DIR__ . '/templates/public/unavailable.php';
    exit;
}
$_GET['t'] = $art['public_token'];
$articleId = (int) $art['id'];
require __DIR__ . '/f.php';
