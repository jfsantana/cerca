<?php
declare(strict_types=1);
$cid = (int) $customer['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = normalize_phone(post('phone')); $wa = post('whatsapp') !== '' ? normalize_phone(post('whatsapp')) : null;
    if (post('full_name') === '' || !$phone || (post('whatsapp') !== '' && !$wa)) { flash('Nombre y teléfonos válidos son obligatorios.', 'err'); }
    else {
        Db::update('customers', [
            'full_name' => mb_substr(clean_line(post('full_name')), 0, 140), 'phone' => $phone, 'whatsapp' => $wa, 'city' => post('city') ?: null, 'id_document' => post('id_document') ?: null,
            'billing_name' => post('billing_name') ?: null, 'billing_document' => post('billing_document') ?: null,
            'preferred_channel' => in_array(post('preferred_channel'), ['email', 'whatsapp', 'sms'], true) ? post('preferred_channel') : 'whatsapp',
            'notify_scan' => isset($_POST['notify_scan']) ? 1 : 0, 'notify_news' => isset($_POST['notify_news']) ? 1 : 0,
        ], 'id = ?', [$cid]);
        flash('Datos actualizados.');
        redirect(account_url('perfil'));
    }
}
$c = Db::one('SELECT * FROM customers WHERE id = ?', [$cid]);
account_header('Mis datos', 'perfil'); ?>
<form method="post" class="acc-card"><?= csrf_field() ?>
<div class="form-row"><div><label>Nombre</label><input name="full_name" value="<?= e($c['full_name']) ?>" required></div><div><label>Correo</label><input value="<?= e($c['email']) ?>" disabled></div>
<div><label>Teléfono</label><input name="phone" value="<?= e($c['phone']) ?>" required></div><div><label>WhatsApp (si es otro)</label><input name="whatsapp" value="<?= e($c['whatsapp']) ?>"></div>
<div><label>Cédula / RIF</label><input name="id_document" value="<?= e($c['id_document']) ?>"></div><div><label>Ciudad</label><input name="city" value="<?= e($c['city']) ?>"></div>
<div><label>Razón social</label><input name="billing_name" value="<?= e($c['billing_name']) ?>"></div><div><label>RIF facturación</label><input name="billing_document" value="<?= e($c['billing_document']) ?>"></div></div>
<label>Canal preferido para cobros y avisos</label><select name="preferred_channel"><?php foreach (['whatsapp' => 'WhatsApp', 'email' => 'Correo', 'sms' => 'SMS'] as $k => $l): ?><option value="<?= $k ?>" <?= $c['preferred_channel'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
<label class="chk"><input type="checkbox" name="notify_scan" <?= $c['notify_scan'] ? 'checked' : '' ?>> Avisarme cuando abran una ficha</label>
<label class="chk"><input type="checkbox" name="notify_news" <?= $c['notify_news'] ? 'checked' : '' ?>> Novedades del servicio</label>
<p class="muted">Para cambiar tu correo escríbenos: es lo que usamos para verificar que eres tú.</p><button class="btn-main">Guardar</button></form>
<?php account_footer();
