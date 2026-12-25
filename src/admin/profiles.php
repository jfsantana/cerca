<?php
declare(strict_types=1);
$id = (int) ($_GET['id'] ?? 0);
$newFor = isset($_GET['new']) ? (int) ($_GET['customer_id'] ?? 0) : 0;
if ($newFor && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cust = Db::one('SELECT id FROM customers WHERE id = ?', [$newFor]);
    [$data, $contacts, $conds, $med, $errs] = ProfileService::validate($_POST);
    $pkg = post('package');   // 's<id>' paquete existente | 'p<id>' plan nuevo
    $subId = 0; $planId = 0;
    $price = post('price') !== '' ? round((float) str_replace(',', '.', post('price')), 2) : null;
    if ($pkg === 'none') {
        // sin paquete por ahora: se asigna después
    } elseif (str_starts_with($pkg, 's') && ctype_digit(substr($pkg, 1))) {
        $subId = (int) substr($pkg, 1);
        if (!Db::val('SELECT 1 FROM subscriptions WHERE id = ? AND customer_id = ?', [$subId, $newFor]) || Billing::freeSlots($subId) < 1) { $errs[] = 'Ese paquete no tiene cupo.'; }
    } elseif (str_starts_with($pkg, 'p') && ctype_digit(substr($pkg, 1)) && Db::val('SELECT 1 FROM plans WHERE id = ?', [substr($pkg, 1)])) {
        $planId = (int) substr($pkg, 1);
    } else { $errs[] = 'Elige un paquete.'; }
    if (!$cust) { $errs[] = 'Cliente inexistente.'; }
    if ($errs) { flash(implode(' ', $errs), 'err'); } else {
        $pdo = Db::pdo(); $pdo->beginTransaction();
        try {
            if ($planId) { $subId = Billing::createSubscription($newFor, $planId, $price); }
            $pid = ProfileService::save(null, $newFor, $data + ['subscription_id' => $subId ?: null, 'status' => 'pending_review'], $contacts, $conds, $med);
            Articles::syncRequests($pid, array_map('intval', (array) ($_POST['articles'] ?? [])));
            $pdo->commit();
            if ($subId && !$planId && Db::val('SELECT status FROM subscriptions WHERE id = ?', [$subId]) === 'active') { Db::update('profiles', ['status' => 'active'], 'id = ?', [$pid]); }   // paquete ya activo: se publica
            if ($planId && isset($_POST['paid_now'])) { Billing::settleNow($subId, (int) post('method_id') ?: null, post('reference') ?: null, Auth::user()['id']); }
            Auth::audit('profile.create', 'profiles', $pid);
            flash('Ficha creada' . ($planId ? ' con un paquete nuevo (cobro pendiente en Cobros y pagos).' : ' en el paquete existente.'));
            redirect(admin_url('profiles', ['id' => $pid]));
        } catch (Throwable $e) { $pdo->rollBack(); log_error('admin new profile: ' . $e->getMessage()); flash('No se pudo guardar.', 'err'); }
    }
}
if ($newFor) {
    $cust = Db::one('SELECT * FROM customers WHERE id = ?', [$newFor]);
    if (!$cust) { redirect(admin_url('customers')); }
    $v = $_POST + ['conditions' => []];
    admin_header('Nueva ficha para ' . $cust['full_name'], 'profiles'); ?>
<form method="post" class="card"><?= csrf_field() ?>
<h2 style="margin-top:0">Paquete</h2>
<select name="package"><option value="none">Sin paquete por ahora (asignar después)</option><?php foreach (Db::all("SELECT s.id, pl.name, pl.max_profiles FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.customer_id = ? AND s.status <> 'cancelled'", [$newFor]) as $s): $free = Billing::freeSlots((int) $s['id']); if ($free < 1) { continue; } ?>
<option value="s<?= (int) $s['id'] ?>">Agregar al paquete #<?= (int) $s['id'] ?> · <?= e($s['name']) ?> (<?= $free ?> cupo<?= $free > 1 ? 's' : '' ?>)</option><?php endforeach; ?>
<?php foreach (Db::all('SELECT id, name, price, price_per_profile, max_profiles, currency FROM plans ORDER BY sort_order, id') as $pl): ?><option value="p<?= (int) $pl['id'] ?>">Nuevo paquete: <?= e($pl['name']) ?> (<?= e(money($pl['price'], $pl['currency'])) ?><?= $pl['price_per_profile'] ? ' por ficha · paquete completo ' . e(money(Billing::planTotal($pl), $pl['currency'])) : '' ?>)</option><?php endforeach; ?></select>
<div class="row"><div><label>Precio a medida del paquete nuevo (vacío = precio del plan; 0 = cortesía)</label><input name="price" inputmode="decimal"></div>
<div><label>Método de pago</label><select name="method_id"><option value="">—</option><?php foreach (Db::all('SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY sort_order') as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Referencia</label><input name="reference"></div></div>
<label class="chk"><input type="checkbox" name="paid_now"> El pago del paquete nuevo ya fue recibido (asentar y publicar)</label>
<?php $showArticles = true; require APP_ROOT . '/templates/profile_form.php'; ?>
<p><button class="btn">Crear ficha</button> <a class="btn alt" href="<?= e(admin_url('customers', ['id' => $newFor])) ?>">Cancelar</a></p></form>
<?php admin_footer(); return; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $p = Db::one('SELECT * FROM profiles WHERE id = ?', [$id]);
    if (!$p) { redirect(admin_url('profiles')); }
    if (post('do') === 'delete' && Auth::can('admin')) {
        Db::run('DELETE FROM profiles WHERE id = ?', [$id]);
        Auth::audit('profile.delete', 'profiles', $id, $p['full_name']);
        flash('Ficha eliminada.');
        redirect(admin_url('profiles'));
    }
    if (post('do') === 'regen_token' && Auth::can('admin')) {   // el enlace anterior deja de funcionar; hay que reprogramar los tags que usen /f/<token>
        Db::update('profiles', ['public_token' => Billing::tokenForProfile()], 'id = ?', [$id]);
        Auth::audit('profile.regen_token', 'profiles', $id, $p['full_name']);
        flash('Enlace regenerado. El anterior ya no abre la ficha. Los tags /a/<código> siguen funcionando.');
        redirect(admin_url('profiles', ['id' => $id]));
    }
    if (str_starts_with(post('do'), 'art_')) {
        $do = post('do'); $back = admin_url('profiles', ['id' => $id]) . '#elementos';
        if ($do === 'art_request') {
            $tid = (int) post('type_id');
            if (Db::val('SELECT 1 FROM article_types WHERE id = ?', [$tid])) { Db::insert('article_requests', ['profile_id' => $id, 'article_type_id' => $tid]); Articles::reprice($id); flash('Artículo agregado al pedido (se cobra según el plan si no está incluido).'); }
        } elseif ($do === 'art_cancel_request') {
            Db::update('article_requests', ['status' => 'cancelled', 'payment_id' => null], "id = ? AND profile_id = ? AND status = 'requested'", [(int) post('request_id'), $id]); Articles::reprice($id); flash('Pedido cancelado y cobro recalculado.');
        } elseif ($do === 'art_waive') {
            Db::update('article_requests', ['price' => 0, 'price_kind' => 'waived', 'payment_id' => null], "id = ? AND profile_id = ? AND status IN ('requested','fulfilled')", [(int) post('request_id'), $id]);
            Articles::reprice($id); Auth::audit('article.waive', 'article_requests', (int) post('request_id')); flash('Artículo sin cargo (condonado).');
        } elseif ($do === 'art_assign') {
            $reqId = (int) post('request_id') ?: null; $tid = (int) post('type_id');
            if ($reqId) { $tid = (int) Db::val('SELECT article_type_id FROM article_requests WHERE id = ? AND profile_id = ?', [$reqId, $id]); }
            $artId = post('article_id') === 'auto' ? (int) Db::val("SELECT id FROM articles WHERE status = 'stock' AND article_type_id = ? ORDER BY id LIMIT 1", [$tid]) : (int) post('article_id');
            if ($artId && Articles::assign($artId, $id, $reqId)) { Auth::audit('article.assign', 'articles', $artId, 'ficha ' . $id); flash('Unidad asignada a la ficha.'); }
            else { flash('No hay una unidad disponible de ese tipo en el inventario.', 'err'); }
        } elseif ($do === 'art_unassign') {
            flash(Articles::unassign((int) post('article_id')) ? 'Unidad devuelta al inventario.' : 'Solo se devuelve una unidad asignada y aún no enviada.');
        } elseif ($do === 'art_retire') {
            Articles::retire((int) post('article_id')); Auth::audit('article.retire', 'articles', (int) post('article_id')); flash('Unidad retirada: su enlace NFC ya no abre la ficha.');
        }
        redirect($back);
    }
    if (post('do') === 'package') {
        $pkg = post('package'); $sid = 0;
        if (str_starts_with($pkg, 's') && ctype_digit(substr($pkg, 1))) {
            $sid = (int) substr($pkg, 1);
            $okSub = Db::val('SELECT 1 FROM subscriptions WHERE id = ? AND customer_id = ?', [$sid, $p['customer_id']]);
            if (!$okSub || ($sid !== (int) $p['subscription_id'] && Billing::freeSlots($sid) < 1)) { flash('Ese paquete no tiene cupo.', 'err'); redirect(admin_url('profiles', ['id' => $id])); }
        } elseif (str_starts_with($pkg, 'p') && ctype_digit(substr($pkg, 1)) && Db::val('SELECT 1 FROM plans WHERE id = ?', [substr($pkg, 1)])) {
            $price = post('price') !== '' ? round((float) str_replace(',', '.', post('price')), 2) : null;
            $sid = Billing::createSubscription((int) $p['customer_id'], (int) substr($pkg, 1), $price);
            if (isset($_POST['paid_now'])) { Billing::settleNow($sid, null, post('reference') ?: null, Auth::user()['id']); }
        }
        $oldSub = $p['subscription_id'] ? (int) $p['subscription_id'] : null;
        Db::update('profiles', ['subscription_id' => $sid ?: null], 'id = ?', [$id]);
        Articles::repriceMoved($id, $oldSub);
        if ($sid && Db::val("SELECT status FROM subscriptions WHERE id = ?", [$sid]) === 'active') { Db::update('profiles', ['status' => 'active'], "id = ? AND status IN ('draft','pending_review','expired')", [$id]); }
        Auth::audit('profile.package', 'profiles', $id, (string) $sid);
        flash('Paquete asignado.');
        redirect(admin_url('profiles', ['id' => $id]));
    }
    if (post('do') === 'status' && in_array(post('status'), ['draft', 'pending_review', 'active', 'suspended', 'expired'], true)) {
        Db::update('profiles', ['status' => post('status')], 'id = ?', [$id]);
        Auth::audit('profile.status', 'profiles', $id, post('status'));
        flash('Estado actualizado.');
        redirect(admin_url('profiles', ['id' => $id]));
    }
    [$data, $contacts, $conds, $med, $errs] = ProfileService::validate($_POST);
    if (post('mark_reviewed')) { $data['reviewed_at'] = date('Y-m-d'); }
    $data['is_demo'] = isset($_POST['is_demo']) ? 1 : 0;
    $data['nfc_uid'] = post('nfc_uid') ?: null;
    if ($errs) { flash(implode(' ', $errs), 'err'); } else {
        ProfileService::save($id, (int) $p['customer_id'], $data, $contacts, $conds, $med);
        Auth::audit('profile.update', 'profiles', $id);
        flash('Ficha guardada.');
        redirect(admin_url('profiles', ['id' => $id]));
    }
}
if ($id) {
    $p = Db::one('SELECT p.*, c.full_name cname, pt.name tname, pl.name plan_name, s.status sub_status, s.ends_at FROM profiles p JOIN customers c ON c.id = p.customer_id JOIN profile_types pt ON pt.id = p.type_id LEFT JOIN subscriptions s ON s.id = p.subscription_id LEFT JOIN plans pl ON pl.id = s.plan_id WHERE p.id = ?', [$id]);
    if (!$p) { redirect(admin_url('profiles')); }
    $v = $_POST ? $_POST + ProfileService::formValues($id) : ProfileService::formValues($id);
    $url = base_url('f/' . $p['public_token']);
    admin_header('Ficha: ' . $p['full_name'], 'profiles'); ?>
<div class="card"><b>Cliente:</b> <a href="<?= e(admin_url('customers', ['id' => $p['customer_id']])) ?>"><?= e($p['cname']) ?></a> · <?= status_badge($p['status']) ?> · <?= (int) $p['view_count'] ?> visitas<br>
<b>Tipo:</b> <?= e($p['tname']) ?> · <b>Paquete:</b> <?= $p['subscription_id'] ? '#' . (int) $p['subscription_id'] . ' ' . e($p['plan_name']) . ' (' . strip_tags(status_badge($p['sub_status'])) . ', vence ' . e($p['ends_at'] ?? '—') . ')' : 'sin paquete' ?><br>
<b>Enlace (para el NFC):</b> <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($url) ?></a>
<?php if (Auth::can('admin')): ?><form method="post" style="display:inline" data-confirm="¿Regenerar el enlace? El actual dejará de abrir la ficha."><?= csrf_field() ?><input type="hidden" name="do" value="regen_token"><button class="btn sm">Regenerar enlace</button></form><?php endif; ?>
<form method="post" class="filters" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="do" value="status">
<select name="status"><?php foreach (['draft' => 'Borrador', 'pending_review' => 'En espera por activación', 'active' => 'Activa (publicada)', 'suspended' => 'Suspendida', 'expired' => 'Vencida'] as $k => $l): ?><option value="<?= $k ?>" <?= $p['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
<button class="btn sm">Cambiar estado</button></form></div>
<form method="post" class="card filters"><?= csrf_field() ?><input type="hidden" name="do" value="package"><b>Paquete:</b>
<select name="package"><option value="none">Sin paquete</option><?php foreach (Db::all("SELECT s.id, pl.name FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.customer_id = ? AND s.status <> 'cancelled'", [$p['customer_id']]) as $s): $free = Billing::freeSlots((int) $s['id']); if ($free < 1 && (int) $s['id'] !== (int) $p['subscription_id']) { continue; } ?>
<option value="s<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $p['subscription_id'] ? 'selected' : '' ?>>#<?= (int) $s['id'] ?> · <?= e($s['name']) ?></option><?php endforeach; ?>
<?php foreach (Db::all('SELECT id, name FROM plans ORDER BY sort_order, id') as $pl): ?><option value="p<?= (int) $pl['id'] ?>">Nuevo paquete: <?= e($pl['name']) ?></option><?php endforeach; ?></select>
<input name="price" placeholder="Precio a medida (opcional)" style="width:200px"><input name="reference" placeholder="Ref. pago" style="width:140px"><label class="chk" style="margin:0"><input type="checkbox" name="paid_now"> pago recibido</label><button class="btn sm">Asignar</button></form>
<div class="card" id="elementos"><b>Elementos NFC de esta ficha</b> <span class="muted">(uno o más; todos abren esta ficha)</span>
<?php $atypes = Db::all('SELECT id, name FROM article_types WHERE is_active = 1 ORDER BY sort_order'); $units = Db::all('SELECT a.*, t.name tname FROM articles a JOIN article_types t ON t.id = a.article_type_id WHERE a.profile_id = ? ORDER BY a.id', [$id]); ?>
<div class="tw"><table><tr><th>Unidad</th><th>URL para el NFC</th><th>Estado</th><th></th></tr>
<?php foreach ($units as $u): ?><tr><td><b><?= e($u['tname']) ?></b><br><small class="muted"><?= e($u['nfc_uid'] ?: 'sin UID') ?></small></td><td><small><?= e(Articles::url($u['public_code'])) ?></small></td><td><?= status_badge($u['status']) ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="article_id" value="<?= (int) $u['id'] ?>"><?php if ($u['status'] === 'assigned'): ?><button class="btn sm alt" name="do" value="art_unassign">Devolver</button><?php endif; ?><?php if ($u['status'] !== 'retired'): ?><button class="btn sm bad" name="do" value="art_retire" data-confirm="¿Retirar esta unidad?">Retirar</button><?php endif; ?></form></td></tr><?php endforeach; ?>
<?php if (!$units): ?><tr><td colspan="4" class="muted">Sin unidades asignadas.</td></tr><?php endif; ?></table></div>
<?php foreach (Db::all("SELECT r.id, r.article_type_id, r.price, r.price_kind, t.name FROM article_requests r JOIN article_types t ON t.id = r.article_type_id WHERE r.profile_id = ? AND r.status = 'requested'", [$id]) as $r): ?>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="do" value="art_assign"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>"><span class="badge b-pending">Pedido: <?= e($r['name']) ?> · <?= $r['price'] === null ? 'sin cotizar (falta paquete)' : ($r['price_kind'] === 'included' ? 'incluido' : ($r['price_kind'] === 'waived' ? 'sin cargo' : e(money($r['price'], 'USD')) . ' (' . ($r['price_kind'] === 'swap' ? 'cambio' : 'adicional') . ')')) ?></span>
<select name="article_id"><option value="auto">Primera disponible del inventario</option><?php foreach (Db::all("SELECT id, public_code, nfc_uid FROM articles WHERE status = 'stock' AND article_type_id = ? ORDER BY id LIMIT 100", [$r['article_type_id']]) as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['public_code'] . ($s['nfc_uid'] ? ' · ' . $s['nfc_uid'] : '')) ?></option><?php endforeach; ?></select><button class="btn sm">Asignar</button>
<button class="btn sm alt" name="do" value="art_waive">Sin cargo</button><button class="btn sm bad" name="do" value="art_cancel_request">Cancelar pedido</button></form><?php endforeach; ?>
<form method="post" class="filters"><?= csrf_field() ?><select name="type_id"><?php foreach ($atypes as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
<button class="btn sm alt" name="do" value="art_request">+ Pedir otro artículo</button><button class="btn sm" name="do" value="art_assign" title="Asigna directamente una unidad del inventario">Asignar del inventario ahora</button><input type="hidden" name="article_id" value="auto"></form></div>
<form method="post" class="card"><?= csrf_field() ?><?php require APP_ROOT . '/templates/profile_form.php'; ?>
<div class="row"><div><label>UID del tag NFC</label><input name="nfc_uid" value="<?= e($v['nfc_uid'] ?? '') ?>"></div></div>
<label class="chk"><input type="checkbox" name="is_demo" <?= !empty($v['is_demo']) ? 'checked' : '' ?>> Ficha de demostración</label>
<label class="chk"><input type="checkbox" name="mark_reviewed" value="1"> Marcar como revisada por la familia hoy (<?= $p['reviewed_at'] ? 'última: ' . e($p['reviewed_at']) : 'nunca' ?>)</label>
<p><button class="btn">Guardar ficha</button></p></form>
<?php if (Auth::can('admin')): ?><form method="post" data-confirm="¿Eliminar esta ficha definitivamente?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn bad sm">Eliminar ficha</button></form><?php endif; ?>
<?php admin_footer(); return; }

$q = trim((string) ($_GET['q'] ?? '')); $st = $_GET['status'] ?? '';
$where = '1=1'; $args = [];
if ($q !== '') { $where .= ' AND (p.full_name LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)'; $args = ["%$q%", "%$q%", "%$q%"]; }
if ($st !== '') { $where .= ' AND p.status = ?'; $args[] = $st; }
admin_header('Fichas', 'profiles'); ?>
<p class="muted">Para crear una ficha, abre al cliente (o crea uno nuevo) y usa «+ Agregar ficha».</p>
<form class="filters"><input type="hidden" name="m" value="profiles"><input name="q" placeholder="Buscar persona, cliente o teléfono" value="<?= e($q) ?>">
<select name="status"><option value="">Todos los estados</option><?php foreach (['draft', 'pending_review', 'active', 'suspended', 'expired'] as $s): ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= e(strip_tags(status_badge($s))) ?></option><?php endforeach; ?></select><button class="btn">Filtrar</button></form>
<div class="tw"><table><tr><th>Ficha</th><th>Tipo</th><th>Cliente</th><th>Estado</th><th>Visitas</th><th></th></tr>
<?php foreach (Db::all("SELECT p.id, p.full_name, p.status, p.view_count, c.full_name cn, pt.name tname FROM profiles p JOIN customers c ON c.id=p.customer_id JOIN profile_types pt ON pt.id=p.type_id WHERE $where ORDER BY p.id DESC LIMIT 200", $args) as $r): ?>
<tr><td><?= e($r['full_name']) ?></td><td><?= e($r['tname']) ?></td><td><?= e($r['cn']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= (int) $r['view_count'] ?></td><td><a class="btn sm" href="<?= e(admin_url('profiles', ['id' => $r['id']])) ?>">Abrir</a></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
