<?php
declare(strict_types=1);
// Imágenes guardadas en la BD. /media.php?a=<id de tipo de artículo>  ·  /media.php?p=<espacio de foto de la landing>
require __DIR__ . '/src/bootstrap.php';
$r = null;
if (isset($_GET['p'])) {
    $slot = (string) $_GET['p'];
    $r = isset(LandingPhotos::SLOTS[$slot]) ? Db::one('SELECT image_mime, image_data FROM landing_photos WHERE slot = ? AND consent_ok = 1', [$slot]) : null;
} else {
    $id = (int) ($_GET['a'] ?? 0);
    $r = $id ? Db::one('SELECT image_mime, image_data FROM article_types WHERE id = ? AND image_data IS NOT NULL', [$id]) : null;
}
if (!$r) { http_response_code(404); exit; }
header('Content-Type: ' . $r['image_mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
echo $r['image_data'];
