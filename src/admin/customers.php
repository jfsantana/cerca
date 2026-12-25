<?php
declare(strict_types=1);
$id = (int) ($_GET['id'] ?? 0);
$isNew = isset($_GET['new']);
if ($isNew && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = normalize_phone(post('phone')); $wa = post('whatsapp') !== '' ? normalize_phone(post('whatsapp')) : null;
    if (post('full_name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL) || !$phone) {
        flash('Nombre, correo y teléfono válidos son obligatorios.', 'err');
    } elseif ($hint = email_typo_hint(mb_strtolower(post('email')))) {
        flash($hint, 'err');
    } else {
        try {
            $cid = Db::insert('customers', [
                'full_name' => post('full_name'), 'email' => mb_strtolower(post('email')), 'phone' => $phone, 'whatsapp' => $wa,
                'id_document' => post('id_document') ?: null, 'city' => post('city') ?: null,
                'billing_name' => post('billing_name') ?: null, 'billing_document' => post('billing_document') ?: null,
                'preferred_channel' => in_array(post('preferred_channel'), ['email', 'whatsapp', 'sms'], true) ? post('preferred_channel') : 'whatsapp',
                'notify_billing' => 1, 'notify_scan' => isset($_POST['notify_scan']) ? 1 : 0, 'notes' => post('notes') ?: null,
                'consent_at' => isset($_POST['consent']) ? date('Y-m-d H:i:s') : null, 'consent_ip' => isset($_POST['consent']) ? ip_hash() : null,
            ]);
            Auth::audit('customer.create', 'customers', $cid);
            flash('Cliente creado. Ahora agrega su paquete y sus fichas.');
            redirect(admin_url('customers', ['id' => $cid]));
        } catch (PDOException) { flash('Ya existe un cliente con ese correo.', 'err'); }
    }
}
if ($isNew) {
    $c = $_POST + ['full_name' => '', 'email' => '', 'phone' => '', 'whatsapp' => '', 'id_document' => '', 'city' => '', 'billing_name' => '', 'billing_document' => '', 'preferred_channel' => 'whatsapp', 'notes' => ''];
    admin_header('Nuevo cliente', 'customers'); ?>
<form method="post" class="card"><?= csrf_field() ?>
<div class="row"><div><label>Nombre *</label><input name="full_name" value="<?= e($c['full_name']) ?>" required></div><div><label>Correo *</label><input type="email" name="email" value="<?= e($c['email']) ?>" required></div>
<div><label>Teléfono *</label><input name="phone" value="<?= e($c['phone']) ?>" required></div><div><label>WhatsApp (si es otro)</label><input name="whatsapp" value="<?= e($c['whatsapp']) ?>"></div>
<div><label>Cédula / RIF</label><input name="id_document" value="<?= e($c['id_document']) ?>"></div><div><label>Ciudad</label><input name="city" value="<?= e($c['city']) ?>"></div>
<div><label>Razón social</label><input name="billing_name" value="<?= e($c['billing_name']) ?>"></div><div><label>RIF facturación</label><input name="billing_document" value="<?= e($c['billing_document']) ?>"></div>
<div><label>Canal preferido</label><select name="preferred_channel"><?php foreach (['whatsapp', 'email', 'sms'] as $ch): ?><option <?= $c['preferred_channel'] === $ch ? 'selected' : '' ?>><?= $ch ?></option><?php endforeach; ?></select></div></div>
<label class="chk"><input type="checkbox" name="notify_scan" checked> Avisar cuando escaneen una ficha</label>
<label class="chk"><input type="checkbox" name="consent"> El cliente aceptó términos y privacidad (registrar consentimiento)</label>
<label>Notas internas</label><textarea name="notes"><?= e($c['notes']) ?></textarea>
<p><button class="btn">Crear cliente</button> <a class="btn alt" href="<?= e(admin_url('customers')) ?>">Cancelar</a></p></form>
<?php admin_footer(); return; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $do = post('do');
    if ($do === 'save') {
        $phone = normalize_phone(post('phone')); $wa = post('whatsapp') !== '' ? normalize_phone(post('whatsapp')) : null;
        if (post('full_name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL) || !$phone) {
            flash('Nombre, correo y teléfono válidos son obligatorios.', 'err');
        } elseif ($hint = email_typo_hint(mb_strtolower(post('email')))) {
            flash($hint, 'err');
        } else {
            try {
                Db::update('customers', [
                    'full_name' => post('full_name'), 'email' => post('email'), 'phone' => $phone, 'whatsapp' => $wa,
                    'id_document' => post('id_document') ?: null, 'country' => post('country') ?: null, 'city' => post('city') ?: null,
                    'billing_name' => post('billing_name') ?: null, 'billing_document' => post('billing_document') ?: null, 'billing_address' => post('billing_address') ?: null,
                    'preferred_channel' => in_array(post('preferred_channel'), ['email', 'whatsapp', 'sms'], true) ? post('preferred_channel') : 'whatsapp',
                    'notify_billing' => isset($_POST['notify_billing']) ? 1 : 0, 'notify_scan' => isset($_POST['notify_scan']) ? 1 : 0, 'notify_news' => isset($_POST['notify_news']) ? 1 : 0,
                    'status' => post('status') === 'blocked' ? 'blocked' : 'active', 'notes' => post('notes') ?: null,
                ], 'id = ?', [$id]);
                Auth::audit('customer.update', 'customers', $id);
                flash('Cliente guardado.');
            } catch (PDOException) { flash('Ese correo ya pertenece a otro cliente.', 'err'); }
        }
    } elseif ($do === 'address') {
        $errs = Articles::saveAddress($id, $_POST);
        flash($errs ? implode(' ', $errs) : 'Dirección de envío guardada.', $errs ? 'err' : 'ok');
    } elseif ($do === 'send_access') {
        $ok = CustomerAuth::sendLink($id, 60 * 24 * 3, true);
        Auth::audit('customer.send_access', 'customers', $id);
        flash($ok ? 'Enlace de acceso enviado al correo del cliente (válido 3 días).' : 'No se pudo enviar el correo (revisa la configuración SMTP en Configuración).', $ok ? 'ok' : 'err');
    } elseif ($do === 'new_sub') {
        $plan = Db::one('SELECT * FROM plans WHERE id = ?', [(int) post('plan_id')]);
        if (!$plan) { flash('Elige un plan.', 'err'); }
        else {
            $price = post('price') !== '' ? round((float) str_replace(',', '.', post('price')), 2) : null;
            $sid = Billing::createSubscription($id, (int) $plan['id'], $price);
            if (isset($_POST['paid_now'])) { Billing::settleNow($sid, (int) post('method_id') ?: null, post('reference') ?: null, Auth::user()['id']); }
            Auth::audit('subscription.create', 'subscriptions', $sid);
            flash(isset($_POST['paid_now']) ? 'Paquete creado y pago asentado.' : 'Paquete creado con cobro pendiente (ver Cobros y pagos).');
        }
    } elseif ($do === 'sub_save') {
        $sid = (int) post('sub_id');
        $sub = Db::one('SELECT s.*, pl.duration_months FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.id = ? AND s.customer_id = ?', [$sid, $id]);
        $status = post('status');
        if ($sub && in_array($status, ['pending', 'active', 'grace', 'expired', 'cancelled'], true)) {
            $ends = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('ends_at')) ? post('ends_at') : null;
            $starts = $sub['starts_at'];
            if ($status === 'active' && !$ends) { $starts = $starts ?: date('Y-m-d'); $ends = (new DateTimeImmutable($starts))->modify('+' . (int) $sub['duration_months'] . ' months')->format('Y-m-d'); }
            Db::update('subscriptions', ['price' => round((float) str_replace(',', '.', post('price')), 2), 'status' => $status, 'starts_at' => $starts ?: ($ends ? date('Y-m-d') : null), 'ends_at' => $ends,
                'cancelled_at' => $status === 'cancelled' ? date('Y-m-d H:i:s') : null], 'id = ?', [$sid]);
            if ($status === 'active') { Db::update('profiles', ['status' => 'active'], "subscription_id = ? AND status IN ('draft','pending_review','expired')", [$sid]); }
            if (in_array($status, ['expired', 'cancelled'], true)) { Db::update('profiles', ['status' => 'expired'], "subscription_id = ? AND status = 'active'", [$sid]); }
            Auth::audit('subscription.update', 'subscriptions', $sid, $status);
            flash('Paquete actualizado.');
        }
    } elseif ($do === 'message' && post('body') !== '') {
        $ch = in_array(post('channel'), ['email', 'whatsapp', 'sms'], true) ? post('channel') : 'whatsapp';
        Notifier::queueCustom($id, $ch, post('subject'), post('body'), Auth::user()['id']);
        Auth::audit('customer.message', 'customers', $id, $ch);
        flash('Mensaje agregado a la cola de Notificaciones.');
    } elseif ($do === 'delete' && Auth::can()) {
        Db::run('DELETE FROM customers WHERE id = ?', [$id]);
        Auth::audit('customer.delete', 'customers', $id);
        flash('Cliente eliminado junto con sus fichas, suscripciones y pagos.');
        redirect(admin_url('customers'));
    }
    redirect(admin_url('customers', ['id' => $id]));
}
if ($id) {
    $c = Db::one('SELECT * FROM customers WHERE id = ?', [$id]);
    if (!$c) { redirect(admin_url('customers')); }
    admin_header('Cliente: ' . $c['full_name'], 'customers'); ?>
<p><a href="<?= e(admin_url('customers')) ?>">← Todos los clientes</a> · <a href="<?= e(Notifier::waLink($c['whatsapp'] ?: $c['phone'], 'Hola ' . explode(' ', $c['full_name'])[0] . ', ')) ?>" target="_blank">Abrir WhatsApp</a> · <?= status_badge($c['status']) ?></p>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="save">
<h2 style="margin-top:0">Contacto y cobranza</h2>
<div class="row"><div><label>Nombre</label><input name="full_name" value="<?= e($c['full_name']) ?>" required></div><div><label>Correo</label><input type="email" name="email" value="<?= e($c['email']) ?>" required></div>
<div><label>Teléfono</label><input name="phone" value="<?= e($c['phone']) ?>" required></div><div><label>WhatsApp (si es otro)</label><input name="whatsapp" value="<?= e($c['whatsapp']) ?>"></div>
<div><label>Cédula / RIF</label><input name="id_document" value="<?= e($c['id_document']) ?>"></div><div><label>País</label><input name="country" value="<?= e($c['country']) ?>"></div><div><label>Ciudad</label><input name="city" value="<?= e($c['city']) ?>"></div></div>
<h2>Facturación</h2><div class="row"><div><label>Razón social</label><input name="billing_name" value="<?= e($c['billing_name']) ?>"></div><div><label>RIF / documento</label><input name="billing_document" value="<?= e($c['billing_document']) ?>"></div><div><label>Dirección fiscal</label><input name="billing_address" value="<?= e($c['billing_address']) ?>"></div></div>
<h2>Notificaciones</h2><div class="row"><div><label>Canal preferido</label><select name="preferred_channel"><?php foreach (['whatsapp', 'email', 'sms'] as $ch): ?><option <?= $c['preferred_channel'] === $ch ? 'selected' : '' ?>><?= $ch ?></option><?php endforeach; ?></select></div>
<div><label>Estado</label><select name="status"><option value="active">Activo</option><option value="blocked" <?= $c['status'] === 'blocked' ? 'selected' : '' ?>>Bloqueado (sin avisos)</option></select></div></div>
<label class="chk"><input type="checkbox" name="notify_billing" <?= $c['notify_billing'] ? 'checked' : '' ?>> Cobros, vencimientos y recibos</label>
<label class="chk"><input type="checkbox" name="notify_scan" <?= $c['notify_scan'] ? 'checked' : '' ?>> Aviso cuando escaneen la ficha</label>
<label class="chk"><input type="checkbox" name="notify_news" <?= $c['notify_news'] ? 'checked' : '' ?>> Novedades del servicio</label>
<p class="muted">Consentimiento: <?= $c['consent_at'] ? e($c['consent_at']) : 'no registrado' ?></p>
<?php $acc = Db::all('SELECT a.accepted_at, d.title, d.version FROM legal_acceptances a JOIN legal_documents d ON d.id = a.document_id WHERE a.customer_id = ? ORDER BY a.id', [$id]); ?>
<p class="muted"><b>Acuerdos aceptados:</b> <?= $acc ? e(implode(' · ', array_map(fn ($x) => $x['title'] . ' v' . $x['version'] . ' (' . $x['accepted_at'] . ')', $acc))) : 'ninguno todavía (se le pedirá al entrar a su cuenta)' ?></p>
<label>Notas internas</label><textarea name="notes"><?= e($c['notes']) ?></textarea><p><button class="btn">Guardar</button></p></form>

<h2>Cuenta y dirección de envío</h2>
<div class="card"><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="send_access"><button class="btn sm">Enviar enlace de acceso a su cuenta</button> <small class="muted">El cliente entra con ese enlace (sin contraseña) y ve sus fichas, paquetes, pagos y envíos.</small></form></div>
<?php $ad = Articles::defaultAddress($id) ?: ['recipient_name' => $c['full_name'], 'phone' => $c['phone'], 'country' => 'Venezuela', 'state' => '', 'city' => $c['city'], 'address_line' => '', 'reference' => '']; ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="address"><b>Dirección de envío</b>
<div class="row"><div><label>Recibe</label><input name="addr_name" value="<?= e($ad['recipient_name']) ?>"></div><div><label>Teléfono</label><input name="addr_phone" value="<?= e($ad['phone']) ?>"></div>
<div><label>País</label><input name="addr_country" value="<?= e($ad['country']) ?>"></div><div><label>Estado</label><input name="addr_state" value="<?= e($ad['state']) ?>"></div><div><label>Ciudad</label><input name="addr_city" value="<?= e($ad['city']) ?>"></div></div>
<label>Dirección</label><input name="addr_line" value="<?= e($ad['address_line']) ?>"><label>Punto de referencia</label><input name="addr_ref" value="<?= e($ad['reference']) ?>"><p><button class="btn sm">Guardar dirección</button></p></form>
<h2>Paquetes</h2>
<?php foreach (Db::all('SELECT s.*, pl.name plan, pl.max_profiles FROM subscriptions s JOIN plans pl ON pl.id=s.plan_id WHERE s.customer_id=? ORDER BY s.id', [$id]) as $r): ?>
<form method="post" class="card" style="padding:12px 16px"><?= csrf_field() ?><input type="hidden" name="do" value="sub_save"><input type="hidden" name="sub_id" value="<?= (int) $r['id'] ?>">
<b>#<?= (int) $r['id'] ?> · <?= e($r['plan']) ?></b> <?= status_badge($r['status']) ?> · <?= (int) $r['max_profiles'] - Billing::freeSlots((int) $r['id']) ?>/<?= (int) $r['max_profiles'] ?> fichas
<div class="row"><div><label>Precio (<?= e($r['currency']) ?>)</label><input name="price" value="<?= e($r['price']) ?>"></div><div><label>Desde</label><input value="<?= e($r['starts_at']) ?>" disabled></div>
<div><label>Vence (AAAA-MM-DD)</label><input name="ends_at" value="<?= e($r['ends_at']) ?>" placeholder="auto"></div>
<div><label>Estado</label><select name="status"><?php foreach (['pending' => 'Pendiente', 'active' => 'Activo', 'grace' => 'En gracia', 'expired' => 'Vencido', 'cancelled' => 'Cancelado'] as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
<p><button class="btn sm">Guardar paquete</button> <small class="muted">Poner «Activo» publica las fichas del paquete; «Vencido/Cancelado» las suspende.</small></p></form>
<?php endforeach; ?>
<form method="post" class="card" style="padding:12px 16px"><?= csrf_field() ?><input type="hidden" name="do" value="new_sub"><b>+ Nuevo paquete</b>
<div class="row"><div><label>Plan</label><select name="plan_id"><?php foreach (Db::all('SELECT id, name, price, price_per_profile, max_profiles, currency FROM plans ORDER BY sort_order, id') as $pl): ?><option value="<?= (int) $pl['id'] ?>"><?= e($pl['name']) ?> (<?= e(money($pl['price'], $pl['currency'])) ?><?= $pl['price_per_profile'] ? ' por ficha · paquete completo ' . e(money(Billing::planTotal($pl), $pl['currency'])) : '' ?>)</option><?php endforeach; ?></select></div>
<div><label>Precio a medida (vacío = el del plan; 0 = cortesía)</label><input name="price" inputmode="decimal"></div>
<div><label>Método</label><select name="method_id"><option value="">—</option><?php foreach (Db::all('SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY sort_order') as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Referencia</label><input name="reference"></div></div>
<label class="chk"><input type="checkbox" name="paid_now"> El pago ya fue recibido (asentar y activar)</label><p><button class="btn sm">Crear paquete</button></p></form>
<h2>Fichas (personas y mascotas) <a class="btn sm" href="<?= e(admin_url('profiles', ['new' => 1, 'customer_id' => $id])) ?>">+ Agregar ficha</a></h2><div class="tw"><table><tr><th>Ficha</th><th>Tipo</th><th>Paquete</th><th>Estado</th></tr>
<?php foreach (Db::all('SELECT p.id, p.full_name, p.status, p.subscription_id, pt.name tname FROM profiles p JOIN profile_types pt ON pt.id=p.type_id WHERE p.customer_id=? ORDER BY p.id', [$id]) as $r): ?>
<tr><td><a href="<?= e(admin_url('profiles', ['id' => $r['id']])) ?>"><?= e($r['full_name']) ?></a></td><td><?= e($r['tname']) ?></td><td><?= $r['subscription_id'] ? '#' . (int) $r['subscription_id'] : '—' ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></table></div>
<h2>Envíos</h2><div class="tw"><table><tr><th>#</th><th>Estado</th><th>Transporte / guía</th><th>Artículos</th></tr>
<?php foreach (Db::all('SELECT * FROM shipments WHERE customer_id = ? ORDER BY id DESC', [$id]) as $r): ?><tr><td><a href="<?= e(admin_url('shipments')) ?>">#<?= (int) $r['id'] ?></a></td><td><?= e($r['status']) ?></td><td><?= e(trim($r['carrier'] . ' ' . $r['tracking'])) ?></td><td><?= e(implode(', ', array_column(Db::all('SELECT t.name FROM articles a JOIN article_types t ON t.id = a.article_type_id WHERE a.shipment_id = ?', [$r['id']]), 'name'))) ?></td></tr><?php endforeach; ?></table></div>
<h2>Pagos</h2><div class="tw"><table><tr><th>Fecha</th><th>Monto</th><th>Ref.</th><th>Estado</th></tr>
<?php foreach (Db::all('SELECT * FROM payments WHERE customer_id=? ORDER BY id DESC', [$id]) as $r): ?><tr><td><?= e($r['paid_at'] ?? $r['created_at']) ?></td><td><?= e(money($r['amount'], $r['currency'])) ?></td><td><?= e($r['reference']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></table></div>

<h2>Enviar mensaje</h2><form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="message">
<div class="row"><div><label>Canal</label><select name="channel"><option value="whatsapp">WhatsApp (envío manual)</option><option value="email">Correo</option></select></div><div><label>Asunto (correo)</label><input name="subject"></div></div>
<label>Mensaje</label><textarea name="body" required></textarea><p><button class="btn">Agregar a la cola</button></p></form>
<h2>Historial de notificaciones</h2><div class="tw"><table><tr><th>Fecha</th><th>Canal</th><th>Mensaje</th><th>Estado</th></tr>
<?php foreach (Db::all('SELECT * FROM notifications WHERE customer_id=? ORDER BY id DESC LIMIT 20', [$id]) as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['channel']) ?></td><td><?= e(mb_strimwidth($r['body'], 0, 90, '…')) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></table></div>
<?php if (Auth::can()): ?><form method="post" data-confirm="Se borrará el cliente y TODAS sus fichas, suscripciones y pagos. ¿Continuar?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn bad sm">Eliminar cliente (solo super admin)</button></form><?php endif;
    admin_footer(); return; }

$q = trim((string) ($_GET['q'] ?? ''));
$args = $q !== '' ? ["%$q%", "%$q%", "%$q%"] : [];
admin_header('Clientes', 'customers'); ?>
<p><a class="btn" href="<?= e(admin_url('customers', ['new' => 1])) ?>">+ Nuevo cliente</a></p>
<form class="filters"><input type="hidden" name="m" value="customers"><input name="q" placeholder="Buscar nombre, correo o teléfono" value="<?= e($q) ?>"><button class="btn">Buscar</button></form>
<div class="tw"><table><tr><th>Cliente</th><th>Contacto</th><th>Canal</th><th>Fichas</th><th>Registro</th><th></th></tr>
<?php foreach (Db::all('SELECT c.*, (SELECT COUNT(*) FROM profiles p WHERE p.customer_id=c.id) np FROM customers c ' . ($q !== '' ? 'WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ? ' : '') . 'ORDER BY id DESC LIMIT 200', $args) as $r): ?>
<tr><td><?= e($r['full_name']) ?> <?= $r['status'] === 'blocked' ? status_badge('blocked') : '' ?></td><td><?= e($r['phone']) ?><br><small class="muted"><?= e($r['email']) ?></small></td><td><?= e($r['preferred_channel']) ?></td><td><?= (int) $r['np'] ?></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td><td><a class="btn sm" href="<?= e(admin_url('customers', ['id' => $r['id']])) ?>">Abrir</a></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
