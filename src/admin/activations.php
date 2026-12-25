<?php
declare(strict_types=1);
// Cola de aprobación: registros EN ESPERA POR ACTIVACIÓN. El administrador revisa, envía las instrucciones de pago y activa tras verificar el pago.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $sid = (int) post('subscription_id'); $uid = (int) Auth::user()['id'];
    $s = $sid ? Db::one("SELECT * FROM subscriptions WHERE id = ? AND status = 'pending'", [$sid]) : null;
    if (!$s) {
        flash('Ese registro ya no está en espera por activación.', 'err');
    } elseif ($do === 'send_payment') {
        // Instrucciones de pago (plantilla «welcome») por el canal del cliente + correo; el correo se envía de inmediato.
        $ids = Notifier::queueWith((int) $s['customer_id'], 'welcome', Notifier::vars($sid), $sid, true);
        if (!$ids) {
            flash('No se pudo preparar el mensaje (¿cliente bloqueado o sin plantilla activa «welcome»?).', 'err');
        } else {
            $sent = 0;
            foreach ($ids as $nid) { if (Notifier::sendNow((int) $nid)) { $sent++; } }
            Db::update('subscriptions', ['payment_sent_at' => date('Y-m-d H:i:s'), 'payment_sent_by' => $uid], 'id = ?', [$sid]);
            Auth::audit('activation.send_payment', 'subscriptions', $sid);
            $wa = (int) Db::val("SELECT COUNT(*) FROM notifications WHERE id IN (" . implode(',', array_map('intval', $ids)) . ") AND channel <> 'email' AND status = 'pending'");
            flash(($sent ? 'Correo con las instrucciones de pago enviado.' : 'Instrucciones preparadas, pero el correo no salió (revisa el SMTP en Configuración; se reintentará solo).')
                . ($wa ? ' El mensaje de WhatsApp/SMS queda en Notificaciones para enviarlo a mano.' : ''), $sent ? 'ok' : 'err');
        }
    } elseif ($do === 'activate') {
        $mid = (int) post('method_id') ?: null;
        Billing::settleNow($sid, $mid, post('reference') ?: null, $uid);   // confirma el pago, activa el paquete y sus fichas, avisa al cliente
        Auth::audit('activation.activate', 'subscriptions', $sid, post('reference') ?: null);
        flash('Pago verificado: el paquete y sus fichas quedaron ACTIVOS y se avisó al cliente.');
    } elseif ($do === 'reject') {
        Db::update('subscriptions', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
        Db::update('payments', ['status' => 'rejected', 'notes' => post('notes') ?: 'Registro descartado'], "subscription_id = ? AND status = 'pending'", [$sid]);
        Db::update('profiles', ['status' => 'draft'], "subscription_id = ? AND status = 'pending_review'", [$sid]);
        Auth::audit('activation.reject', 'subscriptions', $sid, post('notes') ?: null);
        flash('Registro descartado (el paquete quedó cancelado y las fichas en borrador).');
    }
    redirect(admin_url('activations'));
}

$methods = Db::all('SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY sort_order');
$waiting = Db::all("SELECT s.*, c.full_name cn, c.email, c.phone, c.city, pl.name plan,
        (SELECT GROUP_CONCAT(CONCAT(p.full_name, ' (', pt.name, ')') SEPARATOR ', ') FROM profiles p JOIN profile_types pt ON pt.id = p.type_id WHERE p.subscription_id = s.id) fichas,
        (SELECT MIN(p.id) FROM profiles p WHERE p.subscription_id = s.id) first_profile,
        (SELECT COUNT(*) FROM article_requests r JOIN profiles p ON p.id = r.profile_id WHERE p.subscription_id = s.id AND r.status = 'requested') n_art,
        (SELECT u.full_name FROM admin_users u WHERE u.id = s.payment_sent_by) sent_by
    FROM subscriptions s JOIN customers c ON c.id = s.customer_id JOIN plans pl ON pl.id = s.plan_id
    WHERE s.status = 'pending' ORDER BY s.id");
$noPkg = Db::all("SELECT p.id, p.full_name, p.created_at, c.full_name cn, c.id cid, pt.name tname FROM profiles p JOIN customers c ON c.id = p.customer_id JOIN profile_types pt ON pt.id = p.type_id WHERE p.subscription_id IS NULL AND p.status IN ('draft','pending_review') ORDER BY p.id");
admin_header('Registros por activar', 'activations'); ?>
<p class="muted">Cada registro nuevo llega aquí <b>en espera por activación</b> y sin enviar datos de pago. Flujo: <b>1)</b> revisa la ficha, <b>2)</b> «Enviar instrucciones de pago», <b>3)</b> cuando verifiques el pago, «Verificar pago y activar» (publica las fichas y avisa al cliente).</p>

<h2>Paquetes en espera por activación (<?= count($waiting) ?>)</h2>
<?php if (!$waiting): ?><p class="muted">No hay registros pendientes. 🎉</p><?php endif; ?>
<?php foreach ($waiting as $w): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="subscription_id" value="<?= (int) $w['id'] ?>">
<p><span class="badge b-pending">En espera por activación</span> <b><?= e($w['fichas'] ?: 'sin fichas aún') ?></b></p>
<p class="muted"><a href="<?= e(admin_url('customers', ['id' => $w['customer_id']])) ?>"><?= e($w['cn']) ?></a> · <?= e($w['email']) ?> · <?= e($w['phone']) ?><?= $w['city'] ? ' · ' . e($w['city']) : '' ?> · registrado <?= e($w['created_at']) ?></p>
<p><?= e($w['plan']) ?> · <b><?= e(money($w['price'], $w['currency'])) ?></b><?= $w['n_art'] ? ' · ' . (int) $w['n_art'] . ' artículo(s) solicitado(s)' : '' ?>
<?php if ($w['first_profile']): ?> · <a href="<?= e(admin_url('profiles', ['id' => $w['first_profile']])) ?>">Revisar ficha</a><?php endif; ?></p>
<p><?php if ($w['payment_sent_at']): ?><span class="badge b-active">Instrucciones enviadas</span> <small class="muted"><?= e($w['payment_sent_at']) ?><?= $w['sent_by'] ? ' por ' . e($w['sent_by']) : '' ?></small>
<?php else: ?><span class="badge b-grace">Instrucciones de pago sin enviar</span><?php endif; ?></p>
<div class="row"><div><label>Método con que pagó</label><select name="method_id"><option value="">—</option><?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Referencia / comprobante</label><input name="reference" maxlength="120"></div><div><label>Nota (si descartas)</label><input name="notes" maxlength="200"></div></div>
<p class="actions"><button class="btn sm alt" name="do" value="send_payment"><?= $w['payment_sent_at'] ? 'Reenviar instrucciones de pago' : 'Enviar instrucciones de pago' ?></button>
<button class="btn sm" name="do" value="activate" data-confirm="¿Ya verificaste el pago? Se activarán el paquete y todas sus fichas.">Verificar pago y activar</button>
<button class="btn sm bad" name="do" value="reject" data-confirm="¿Descartar este registro? El paquete quedará cancelado.">Descartar</button></p></form>
<?php endforeach; ?>

<h2>Fichas sin paquete (<?= count($noPkg) ?>)</h2>
<p class="muted">Pre-registros: abre la ficha y asígnale un paquete y precio; después aparecerá arriba.</p>
<?php if ($noPkg): ?><div class="tw"><table><tr><th>Ficha</th><th>Tipo</th><th>Cliente</th><th>Registrada</th></tr>
<?php foreach ($noPkg as $p): ?><tr><td><a href="<?= e(admin_url('profiles', ['id' => $p['id']])) ?>"><?= e($p['full_name']) ?></a></td><td><?= e($p['tname']) ?></td><td><a href="<?= e(admin_url('customers', ['id' => $p['cid']])) ?>"><?= e($p['cn']) ?></a></td><td><?= e($p['created_at']) ?></td></tr><?php endforeach; ?></table></div>
<?php else: ?><p class="muted">Ninguna.</p><?php endif; ?>
<?php admin_footer();
