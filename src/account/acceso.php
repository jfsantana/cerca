<?php
declare(strict_types=1);
// El enlace del correo solo MUESTRA un botón; el canje es un POST. Así los antivirus y previsualizadores de correo no gastan el enlace.
$t = (string) ($_GET['t'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!RateLimit::attempt('acc_consume', client_ip(), 20, 900)) { RateLimit::deny(); }
    if (CustomerAuth::consume((string) ($_POST['t'] ?? ''))) { redirect(account_url('dashboard')); }
    account_header('Enlace no válido'); ?>
<div class="acc-card"><p class="err-box">Este enlace ya se usó o caducó.</p><p><a class="btn-main" href="<?= e(account_url('login')) ?>">Pedir un enlace nuevo</a></p></div>
<?php account_footer(); return; }
account_header('Entrar a mi cuenta'); ?>
<div class="acc-card"><p>Pulsa el botón para entrar a tu cuenta.</p>
<form method="post" action="<?= e(account_url('acceso')) ?>"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e(preg_match('/^[a-f0-9]{48}$/', $t) ? $t : '') ?>"><button class="btn-main">Entrar</button></form></div>
<?php account_footer();