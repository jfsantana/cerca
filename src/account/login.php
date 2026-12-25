<?php
declare(strict_types=1);
if (CustomerAuth::user()) { redirect(account_url('dashboard')); }
$sent = false; $capErr = false; $sendTo = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(post('email'));
    if (!Captcha::check('cuenta', post('captcha'))) {
        $capErr = true;   // no se envía nada hasta resolver la verificación
    } else {
        // Límites en la BD (por conexión y por correo): no dependen de la cookie del visitante.
        $okIp = RateLimit::attempt('acc_login_ip', client_ip(), 10, 3600);
        $okMail = filter_var($email, FILTER_VALIDATE_EMAIL) && RateLimit::attempt('acc_login_mail', $email, 4, 3600);
        if ($okIp && $okMail) { $sendTo = (int) Db::val('SELECT id FROM customers WHERE email = ?', [$email]); }
        $sent = true;   // misma respuesta exista o no el correo (no se revela quién es cliente)
    }
}
ob_start();
account_header('Entrar a mi cuenta'); ?>
<div class="acc-card">
<?php if ($sent): ?><p class="ok-box">Si el correo está registrado, te enviamos un enlace para entrar. Revisa tu bandeja (y el spam). El enlace caduca en 30 minutos.</p>
<?php else: ?><?php if ($capErr): ?><p class="err-box" role="alert">La verificación de la imagen no coincide. Inténtalo con la nueva imagen.</p><?php endif; ?><p>Escribe el correo con el que te registraste y te enviaremos un enlace de acceso. No necesitas contraseña.</p>
<form method="post"><?= csrf_field() ?><label>Correo</label><input type="email" name="email" required autofocus autocomplete="email"><?= Captcha::field('cuenta') ?><button class="btn-main">Enviarme el enlace</button></form><?php endif; ?></div>
<?php account_footer();
// Se responde primero y el correo se envía después: así el tiempo de respuesta no delata si el correo existe.
$out = (string) ob_get_clean();
header('Content-Length: ' . strlen($out));
header('Connection: close');
echo $out;
if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); } else { while (ob_get_level()) { ob_end_flush(); } flush(); }
ignore_user_abort(true);
if ($sendTo) { CustomerAuth::sendLink($sendTo); }
