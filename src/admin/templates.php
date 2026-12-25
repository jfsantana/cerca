<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    if ($id && post('body') !== '') {
        Db::update('notification_templates', ['subject' => post('subject') ?: null, 'body' => post('body'), 'is_active' => isset($_POST['is_active']) ? 1 : 0], 'id = ?', [$id]);
        Auth::audit('template.update', 'notification_templates', $id);
        flash('Plantilla guardada.');
    }
    redirect(admin_url('templates'));
}
admin_header('Plantillas de mensajes', 'templates'); ?>
<p class="muted">Variables: <code>{{nombre}} {{ficha}} {{plan}} {{monto}} {{moneda}} {{vence}} {{dias}} {{metodos_pago}} {{url_ficha}}</code></p>
<?php foreach (Db::all('SELECT * FROM notification_templates ORDER BY code, channel') as $t): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
<b><?= e($t['code']) ?></b> · <?= e($t['channel']) ?>
<?php if ($t['channel'] === 'email'): ?><label>Asunto</label><input name="subject" value="<?= e($t['subject']) ?>"><?php endif; ?>
<label>Mensaje</label><textarea name="body" rows="5"><?= e($t['body']) ?></textarea>
<label class="chk"><input type="checkbox" name="is_active" <?= $t['is_active'] ? 'checked' : '' ?>> Activa</label><p><button class="btn sm">Guardar</button></p></form>
<?php endforeach; admin_footer();
