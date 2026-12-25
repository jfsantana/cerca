<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $uid = Auth::user()['id'];
    if ($do === 'create') {
        $cid = (int) post('customer_id');
        $ids = array_map('intval', (array) ($_POST['articles'] ?? []));
        $sid = Articles::createShipment($cid, $ids, $uid);
        if ($sid) { Auth::audit('shipment.create', 'shipments', $sid); flash("Envío #$sid creado."); }
        else { flash('No se pudo crear: el cliente necesita dirección y unidades asignadas sin envío.', 'err'); }
    } elseif ($do === 'update') {
        $sid = (int) post('id');
        Articles::setShipmentStatus($sid, post('status'), post('carrier'), post('tracking'));
        Db::update('shipments', ['notes' => post('notes') ?: null], 'id = ?', [$sid]);
        Auth::audit('shipment.update', 'shipments', $sid, post('status'));
        flash('Envío actualizado.' . (post('status') === 'shipped' ? ' Se avisó al cliente (cola de Notificaciones).' : ''));
    }
    redirect(admin_url('shipments'));
}
$labels = ['pending' => 'Pendiente', 'prepared' => 'Preparado', 'shipped' => 'Enviado', 'delivered' => 'Entregado', 'returned' => 'Devuelto', 'cancelled' => 'Cancelado'];
admin_header('Envíos', 'shipments'); ?>
<h2>Listos para enviar</h2>
<p class="muted">Unidades ya asignadas a una ficha y todavía sin envío, agrupadas por cliente. Se usa la dirección principal del cliente.</p>
<?php $groups = Db::all("SELECT c.id, c.full_name, c.phone FROM customers c WHERE EXISTS (SELECT 1 FROM articles a JOIN profiles p ON p.id = a.profile_id WHERE p.customer_id = c.id AND a.status = 'assigned' AND a.shipment_id IS NULL) ORDER BY c.full_name");
if (!$groups): ?><p class="muted">Nada pendiente de enviar.</p><?php endif;
foreach ($groups as $g): $addr = Articles::defaultAddress((int) $g['id']); ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="create"><input type="hidden" name="customer_id" value="<?= (int) $g['id'] ?>">
<b><a href="<?= e(admin_url('customers', ['id' => $g['id']])) ?>"><?= e($g['full_name']) ?></a></b> · <?= $addr ? e(str_replace("\n", ' · ', Articles::addressText($addr))) : '<span style="color:#a63a2b">sin dirección de envío: complétala en la ficha del cliente</span>' ?>
<?php foreach (Db::all("SELECT a.id, a.public_code, t.name tname, p.full_name pname FROM articles a JOIN article_types t ON t.id = a.article_type_id JOIN profiles p ON p.id = a.profile_id WHERE p.customer_id = ? AND a.status = 'assigned' AND a.shipment_id IS NULL ORDER BY a.id", [$g['id']]) as $a): ?>
<label class="chk"><input type="checkbox" name="articles[]" value="<?= (int) $a['id'] ?>" checked> <?= e($a['tname']) ?> · <?= e($a['pname']) ?> <small class="muted">(<?= e($a['public_code']) ?>)</small></label><?php endforeach; ?>
<p><button class="btn sm" <?= $addr ? '' : 'disabled' ?>>Crear envío</button></p></form>
<?php endforeach; ?>

<h2>Envíos</h2>
<?php foreach (Db::all('SELECT s.*, c.full_name cname FROM shipments s JOIN customers c ON c.id = s.customer_id ORDER BY s.id DESC LIMIT 100') as $s): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="update"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
<b>#<?= (int) $s['id'] ?> · <a href="<?= e(admin_url('customers', ['id' => $s['customer_id']])) ?>"><?= e($s['cname']) ?></a></b> <span class="badge b-<?= e($s['status'] === 'delivered' ? 'active' : ($s['status'] === 'cancelled' || $s['status'] === 'returned' ? 'failed' : 'pending')) ?>"><?= e($labels[$s['status']]) ?></span>
<div class="muted" style="white-space:pre-line"><?= e($s['ship_to']) ?></div>
<div class="muted">Artículos: <?= e(implode(', ', array_map(fn ($a) => $a['tname'] . ' (' . $a['pname'] . ')', Db::all('SELECT t.name tname, p.full_name pname FROM articles a JOIN article_types t ON t.id = a.article_type_id LEFT JOIN profiles p ON p.id = a.profile_id WHERE a.shipment_id = ?', [$s['id']])))) ?></div>
<div class="row"><div><label>Estado</label><select name="status"><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div><label>Transporte</label><input name="carrier" value="<?= e($s['carrier']) ?>" placeholder="MRW, Zoom, Tealca, moto…"></div><div><label>Guía / seguimiento</label><input name="tracking" value="<?= e($s['tracking']) ?>"></div><div><label>Notas</label><input name="notes" value="<?= e($s['notes']) ?>"></div></div>
<p><button class="btn sm">Guardar</button> <small class="muted"><?= $s['shipped_at'] ? 'Enviado: ' . e($s['shipped_at']) : '' ?> <?= $s['delivered_at'] ? ' · Entregado: ' . e($s['delivered_at']) : '' ?></small></p></form>
<?php endforeach; admin_footer();
