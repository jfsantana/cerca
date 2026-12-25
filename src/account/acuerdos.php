<?php
declare(strict_types=1);
// Pantalla obligatoria: el cliente debe aceptar los acuerdos vigentes (nuevos o actualizados) para seguir usando su cuenta.
$cid = (int) $customer['id'];
$pending = Legal::pending($cid);
if (!$pending) { redirect(account_url('dashboard')); }
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Legal::checksOk($_POST)) { $errs[] = 'Para continuar debes aceptar todos los acuerdos.'; }
    else {
        Legal::record($cid);
        flash('Gracias, registramos tu aceptación.');
        redirect(account_url('dashboard'));
    }
}
account_header('Acuerdos del servicio'); ?>
<?php if ($errs): ?><div class="err-box"><?php foreach ($errs as $x): ?><div><?= e($x) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="acc-card"><?= csrf_field() ?>
<p>Hay acuerdos nuevos o actualizados. Léelos y acéptalos para seguir usando tu cuenta. Tus fichas siguen funcionando mientras tanto.</p>
<ul><?php foreach ($pending as $d): ?><li><a href="<?= e(Legal::url($d['code'])) ?>" target="_blank" rel="noopener"><?= e($d['title']) ?></a> <small class="muted">(versión <?= (int) $d['version'] ?>)</small></li><?php endforeach; ?></ul>
<?php require dirname(__DIR__, 2) . '/templates/legal_checks.php'; ?>
<button class="btn-main">Acepto y continúo</button></form>
<?php account_footer();
