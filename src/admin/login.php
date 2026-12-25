<?php
declare(strict_types=1);
if (Auth::user()) { redirect(admin_url('dashboard')); }
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $err = !Captcha::check('admin', post('captcha'))
        ? 'La verificación de la imagen no coincide.'
        : Auth::attempt(post('username'), (string) ($_POST['password'] ?? ''));
    if (!$err) { redirect(admin_url('dashboard')); }
    usleep(300000);
}
admin_header('Ingresar');
?>
<form method="post" class="card login"><?= csrf_field() ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<label for="u">Usuario</label><input id="u" name="username" autocomplete="username" required autofocus>
<label for="p">Clave</label><input id="p" type="password" name="password" autocomplete="current-password" required>
<?= Captcha::field('admin') ?>
<p><button class="btn">Entrar</button></p></form>
<?php admin_footer();
