<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $nid = (int) post('id');
    if ($do === 'send_emails') {
        $r = Notifier::sendPendingEmails(100);
        flash("Correos enviados: {$r['sent']} · fallidos: {$r['failed']}", $r['failed'] ? 'err' : 'ok');
    } elseif ($do === 'run_daily') {
        $r = Billing::runDaily();
        flash("Revisión diaria: {$r['reminders']} avisos, {$r['grace']} en gracia, {$r['expired']} suspendidas.");
    } elseif ($do === 'mark_sent' && $nid) {
        Db::update('notifications', ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')], "id = ? AND status <> 'sent'", [$nid]);
    } elseif ($do === 'cancel' && $nid) {
        Db::update('notifications', ['status' => 'cancelled'], "id = ? AND status = 'pending'", [$nid]);
    } elseif ($do === 'retry' && $nid) {
        Db::update('notifications', ['status' => 'pending', 'attempts' => 0], "id = ? AND status = 'failed'", [$nid]);
    }
    redirect(admin_url('notifications', ['status' => $_GET['status'] ?? '']));
}
$st = $_GET['status'] ?? 'pending';
admin_header('Notificaciones', 'notifications'); ?>
<p class="muted">Los <b>correos</b> se envían solos (tarea programada <code>bin/cron.php</code>) o con el botón. Los <b>WhatsApp/SMS</b> quedan en cola: ábrelos con un clic, envía y márcalos como enviados.</p>
<form method="post" class="actions"><?= csrf_field() ?><button class="btn" name="do" value="send_emails">Enviar correos pendientes</button><button class="btn alt" name="do" value="run_daily">Ejecutar revisión de vencimientos</button></form><br>
<div class="filters"><?php foreach (['pending' => 'Pendientes', 'sent' => 'Enviadas', 'failed' => 'Fallidas', 'cancelled' => 'Canceladas'] as $k => $l): ?><a class="btn sm <?= $st === $k ? '' : 'alt' ?>" href="<?= e(admin_url('notifications', ['status' => $k])) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="tw"><table><tr><th>Cliente</th><th>Canal</th><th>Mensaje</th><th>Programada</th><th></th></tr>
<?php foreach (Db::all('SELECT n.*, c.full_name cn FROM notifications n LEFT JOIN customers c ON c.id=n.customer_id WHERE n.status = ? ORDER BY n.id DESC LIMIT 200', [in_array($st, ['pending', 'sent', 'failed', 'cancelled'], true) ? $st : 'pending']) as $r): ?>
<tr><td><?= e($r['cn']) ?><br><small class="muted"><?= e($r['recipient']) ?></small></td><td><?= e($r['channel']) ?></td>
<td><?php if ($r['subject']): ?><b><?= e($r['subject']) ?></b><br><?php endif; ?><?= nl2br(e(mb_strimwidth($r['body'], 0, 260, '…'))) ?><?php if ($r['last_error']): ?><br><small style="color:#a63a2b"><?= e($r['last_error']) ?></small><?php endif; ?></td>
<td><?= e($r['scheduled_at']) ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
<?php if ($r['status'] === 'pending' && $r['channel'] !== 'email'): ?><a class="btn sm" target="_blank" href="<?= e(Notifier::waLink($r['recipient'], $r['body'])) ?>">Abrir WhatsApp</a><button class="btn sm alt" name="do" value="mark_sent">Marcar enviado</button><?php endif; ?>
<?php if ($r['status'] === 'pending'): ?><button class="btn sm bad" name="do" value="cancel">Cancelar</button><?php endif; ?>
<?php if ($r['status'] === 'failed'): ?><button class="btn sm" name="do" value="retry">Reintentar</button><?php endif; ?></form></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
