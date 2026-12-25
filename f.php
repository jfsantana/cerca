<?php
declare(strict_types=1);
// Ficha pública: /f/<token>  (el tag NFC apunta aquí)
require_once __DIR__ . '/src/bootstrap.php';

$token = (string) ($_GET['t'] ?? '');
$articleId = $articleId ?? null;   // lo define a.php cuando se entra por un artículo NFC
$row = preg_match('/^[a-f0-9]{32}$/', $token) ? Db::one('SELECT * FROM profiles WHERE public_token = ?', [$token]) : null;
$isAdmin = !empty($_SESSION['admin_id']);

if (!$row || ($row['status'] !== 'active' && !$isAdmin)) {
    // Sondeo de enlaces: pocos fallos por IP y ventana.
    if (!RateLimit::attempt('f_miss', client_ip(), 30, 600)) { RateLimit::deny(); }
    http_response_code($row ? 410 : 404);
    header('X-Robots-Tag: noindex, nofollow');
    $title = $row ? 'Ficha no disponible' : 'Ficha no encontrada';
    $msg = $row ? 'Esta ficha está temporalmente fuera de servicio. Si encontraste a una persona que necesita ayuda, contacta a los servicios de emergencia de tu localidad.' : 'El enlace no corresponde a ninguna ficha.';
    require __DIR__ . '/templates/public/unavailable.php';
    exit;
}

$profile = ProfileService::load($row);
if (!$profile['contacts']) { http_response_code(404); exit('Ficha incompleta.'); }

if (!$isAdmin) {   // las vistas del equipo no cuentan ni avisan
    $recent = Db::val('SELECT COUNT(*) FROM scan_events WHERE profile_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)', [$row['id']]);
    // Un mismo visitante recargando no infla la tabla: se registra como mucho una vez cada 2 minutos por ficha.
    $ipH = ip_hash();
    if (!Db::val('SELECT 1 FROM scan_events WHERE profile_id = ? AND ip_hash = ? AND created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE) LIMIT 1', [$row['id'], $ipH])) {
        Db::insert('scan_events', [
            'profile_id' => $row['id'], 'article_id' => $articleId,
            'ip_hash' => $ipH,
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
        Db::run('UPDATE profiles SET view_count = view_count + 1, last_viewed_at = NOW() WHERE id = ?', [$row['id']]);
    }
    if (!$recent) {   // máximo un aviso cada 30 min por ficha
        $sub = $row['subscription_id'];
        if ($sub) { try { Notifier::queue((int) $row['customer_id'], 'profile_scanned', (int) $sub, null, ['ficha' => $row['full_name'], 'url_ficha' => base_url('f/' . $row['public_token'])]); } catch (Throwable $e) { log_error('scan notify: ' . $e->getMessage()); } }
    }
}
require __DIR__ . '/templates/public/ficha.php';
