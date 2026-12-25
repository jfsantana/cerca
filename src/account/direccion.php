<?php
declare(strict_types=1);
$cid = (int) $customer['id']; $errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errs = Articles::saveAddress($cid, $_POST);
    if (!$errs) { flash('Dirección de envío guardada.'); redirect(account_url('dashboard')); }
}
$ad = $_POST + (Articles::defaultAddress($cid) ?: []) ;
$a = static fn (string $k, string $alt = ''): string => e((string) ($_POST['addr_' . $k] ?? $ad[$alt ?: $k] ?? ''));
account_header('Dirección de envío', 'direccion'); ?>
<?php if ($errs): ?><div class="err-box"><?php foreach ($errs as $e1): ?><div><?= e($e1) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="acc-card"><?= csrf_field() ?><p class="muted"><?= e(Content::get('shipping_note')) ?></p>
<div class="form-row"><div><label>Quién recibe</label><input name="addr_name" value="<?= $a('name', 'recipient_name') ?: e($customer['full_name']) ?>" required></div>
<div><label>Teléfono</label><input name="addr_phone" value="<?= $a('phone', 'phone') ?: e($customer['phone']) ?>" required></div>
<div><label>País</label><input name="addr_country" value="<?= $a('country', 'country') ?: 'Venezuela' ?>"></div><div><label>Estado</label><input name="addr_state" value="<?= $a('state', 'state') ?>"></div>
<div><label>Ciudad</label><input name="addr_city" value="<?= $a('city', 'city') ?>" required></div></div>
<label>Dirección</label><input name="addr_line" value="<?= $a('line', 'address_line') ?>" required><label>Punto de referencia</label><input name="addr_ref" value="<?= $a('ref', 'reference') ?>">
<button class="btn-main">Guardar dirección</button></form>
<?php account_footer();
