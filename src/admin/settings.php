<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (Db::all('SELECT setting_key FROM settings') as $r) {
        $k = $r['setting_key'];
        if (isset($_POST['s'][$k]) && is_string($_POST['s'][$k])) {
            if ($k === 'smtp_pass' && $_POST['s'][$k] === '') { continue; }   // vacío = conservar
            Settings::set($k, trim($_POST['s'][$k]));
        }
    }
    Auth::audit('settings.update', 'settings');
    flash('Configuración guardada.');
    redirect(admin_url('settings'));
}
admin_header('Configuración', 'settings'); ?>
<form method="post" class="card"><?= csrf_field() ?><div class="row">
<?php foreach (Db::all('SELECT * FROM settings ORDER BY setting_key') as $s): $pw = $s['setting_key'] === 'smtp_pass'; ?>
<div><label><?= e($s['label'] ?: $s['setting_key']) ?></label><input name="s[<?= e($s['setting_key']) ?>]" <?= $pw ? 'type="password" autocomplete="new-password" placeholder="(sin cambios)"' : 'value="' . e($s['value']) . '"' ?>></div>
<?php endforeach; ?></div><p><button class="btn">Guardar</button></p></form>
<?php admin_footer();
