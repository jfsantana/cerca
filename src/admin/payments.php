<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $pid = (int) post('payment_id'); $sid = (int) post('subscription_id');
    $uid = Auth::user()['id'];
    if ($do === 'confirm' && $pid) {
        $amount = round((float) str_replace(',', '.', post('amount')), 2);
        $upd = ['payment_method_id' => (int) post('method_id') ?: null, 'reference' => post('reference') ?: null, 'notes' => post('notes') ?: null];
        if ($amount > 0) { $upd['amount'] = $amount; }
        Db::update('payments', $upd, 'id = ?', [$pid]);
        Billing::confirmPayment($pid, $uid);
        Auth::audit('payment.confirm', 'payments', $pid);
        flash('Pago confirmado: la ficha quedó activa y se notificó al cliente.');
    } elseif ($do === 'reject' && $pid) {
        Db::update('payments', ['status' => 'rejected', 'notes' => post('notes') ?: null], "id = ? AND status = 'pending'", [$pid]);
        Auth::audit('payment.reject', 'payments', $pid);
        flash('Pago rechazado.');
    } elseif ($do === 'remind' && $sid) {
        $s = Db::one('SELECT customer_id, status FROM subscriptions WHERE id = ?', [$sid]);
        $n = $s ? Notifier::queue((int) $s['customer_id'], $s['status'] === 'pending' ? 'welcome' : 'payment_due', $sid) : 0;
        flash($n ? 'Recordatorio de cobro agregado a la cola.' : 'No se pudo encolar (¿cliente bloqueado, sin plantilla o ya encolado hace un instante?).', $n ? 'ok' : 'err');
    } elseif ($do === 'renewal' && $sid) {
        Billing::ensureRenewalPayment($sid);
        flash('Cobro de renovación generado con el precio vigente del plan.');
    } elseif ($do === 'cancel' && $sid) {
        Db::update('subscriptions', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
        Auth::audit('subscription.cancel', 'subscriptions', $sid);
        flash('Suscripción cancelada.');
    }
    redirect(admin_url('payments'));
}
$methods = Db::all('SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY sort_order');
admin_header('Cobros y pagos', 'payments'); ?>
<h2>Pagos pendientes de confirmar</h2>
<?php $pend = Db::all("SELECT pay.*, c.full_name cn, c.phone, (SELECT GROUP_CONCAT(p.full_name SEPARATOR ', ') FROM profiles p WHERE p.subscription_id=pay.subscription_id) pn FROM payments pay JOIN customers c ON c.id=pay.customer_id WHERE pay.status='pending' ORDER BY pay.id");
if (!$pend): ?><p class="muted">No hay pagos pendientes.</p><?php endif;
foreach ($pend as $r): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="subscription_id" value="<?= (int) $r['subscription_id'] ?>">
<span class="badge <?= $r['kind'] === 'articles' ? 'b-grace' : 'b-active' ?>"><?= $r['kind'] === 'articles' ? 'Artículos' : 'Plan' ?></span> <b><?= e($r['pn'] ?: 'sin fichas') ?></b> · <a href="<?= e(admin_url('customers', ['id' => $r['customer_id']])) ?>"><?= e($r['cn']) ?></a> · <?= e($r['phone']) ?> · vence cobro <?= e($r['due_date']) ?><?= $r['description'] ? '<br><small class="muted">' . e($r['description']) . '</small>' : '' ?>
<div class="row"><div><label>Monto (<?= e($r['currency']) ?>)</label><input name="amount" value="<?= e($r['amount']) ?>"></div>
<div><label>Método</label><select name="method_id"><option value="">—</option><?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Referencia / comprobante</label><input name="reference"></div><div><label>Notas</label><input name="notes"></div></div>
<p class="actions"><button class="btn sm" name="do" value="confirm" data-confirm="¿Confirmar el pago y activar la ficha?">Confirmar pago</button>
<button class="btn sm bad" name="do" value="reject">Rechazar</button><button class="btn sm alt" name="do" value="remind">Enviar recordatorio de cobro</button></p></form>
<?php endforeach; ?>

<h2>Suscripciones</h2>
<div class="tw"><table><tr><th>Fichas / cliente</th><th>Plan</th><th>Precio</th><th>Vigencia</th><th>Estado</th><th></th></tr>
<?php foreach (Db::all("SELECT s.*, (SELECT GROUP_CONCAT(p.full_name SEPARATOR ', ') FROM profiles p WHERE p.subscription_id=s.id) pn, c.full_name cn, pl.name plan FROM subscriptions s JOIN customers c ON c.id=s.customer_id JOIN plans pl ON pl.id=s.plan_id ORDER BY s.ends_at IS NULL DESC, s.ends_at ASC LIMIT 200") as $r): ?>
<tr><td><b><?= e($r['pn'] ?: 'sin fichas aún') ?></b><br><small class="muted"><?= e($r['cn']) ?> · paquete #<?= (int) $r['id'] ?></small></td><td><?= e($r['plan']) ?></td><td><?= e(money($r['price'], $r['currency'])) ?></td><td><?= e($r['starts_at'] ?? '—') ?> → <?= e($r['ends_at'] ?? '—') ?></td><td><?= status_badge($r['status']) ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="subscription_id" value="<?= (int) $r['id'] ?>">
<?php if (in_array($r['status'], ['active', 'grace', 'expired'], true)): ?><button class="btn sm" name="do" value="renewal">Generar renovación</button><?php endif; ?>
<?php if ($r['status'] !== 'cancelled'): ?><button class="btn sm alt" name="do" value="remind">Recordar</button><button class="btn sm bad" name="do" value="cancel" data-confirm="¿Cancelar suscripción?">Cancelar</button><?php endif; ?></form></td></tr>
<?php endforeach; ?></table></div>

<h2>Historial de pagos</h2><div class="tw"><table><tr><th>Fecha</th><th>Cliente</th><th>Monto</th><th>Ref.</th><th>Estado</th></tr>
<?php foreach (Db::all("SELECT pay.*, c.full_name cn FROM payments pay JOIN customers c ON c.id=pay.customer_id WHERE pay.status <> 'pending' ORDER BY pay.id DESC LIMIT 100") as $r): ?>
<tr><td><?= e($r['paid_at'] ?? $r['updated_at']) ?></td><td><?= e($r['cn']) ?> <small class="muted"><?= $r['kind'] === 'articles' ? '(artículos)' : '' ?></small></td><td><?= e(money($r['amount'], $r['currency'])) ?></td><td><?= e($r['reference']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></table></div>
<?php admin_footer();
