<?php
declare(strict_types=1);
// Mensajes recibidos desde la sección «Contáctanos» de la landing.
$statuses = ['new' => 'Nuevo', 'read' => 'Leído', 'answered' => 'Respondido'];
$topics = ['info' => 'Más información', 'group' => 'Grupo grande', 'org' => 'Institución / empresa', 'support' => 'Soporte', 'other' => 'Otro'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    if (post('delete') && $id && Auth::can()) {   // solo superadmin
        Db::run('DELETE FROM contact_messages WHERE id = ?', [$id]);
        Auth::audit('contact.delete', 'contact_messages', $id);
        flash('Mensaje eliminado.');
    } elseif ($id && array_key_exists(post('status'), $statuses)) {
        Db::update('contact_messages', ['status' => post('status')], 'id = ?', [$id]);
        flash('Estado actualizado.');
    }
    redirect(admin_url('messages'));
}
$filter = array_key_exists($_GET['s'] ?? '', $statuses) ? $_GET['s'] : '';
$list = Db::all('SELECT * FROM contact_messages' . ($filter ? ' WHERE status = ?' : '') . ' ORDER BY id DESC LIMIT 200', $filter ? [$filter] : []);
admin_header('Mensajes de contacto', 'messages'); ?>
<p class="muted">Mensajes enviados desde «Contáctanos». También llegan por correo a <b><?= e(Settings::get('contact_email', 'venecode.contact@gmail.com')) ?></b> (si el SMTP está configurado; si falló el envío se indica aquí).</p>
<p><a class="btn sm" href="<?= e(admin_url('messages')) ?>">Todos</a> <?php foreach ($statuses as $k => $l): ?><a class="btn sm" href="<?= e(admin_url('messages') . '&s=' . $k) ?>"><?= e($l) ?></a> <?php endforeach; ?></p>
<?php if (!$list): ?><p class="muted">No hay mensajes.</p><?php endif; ?>
<?php foreach ($list as $m): $wa = $m['phone'] ? normalize_phone((string) $m['phone']) : null; ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
<p><b><?= e($m['full_name']) ?></b> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?php if ($wa): ?> · <a href="<?= e('https://wa.me/' . $wa) ?>" target="_blank" rel="noopener noreferrer"><?= e($m['phone']) ?></a><?php elseif ($m['phone']): ?> · <?= e($m['phone']) ?><?php endif; ?></p>
<p class="muted"><?= e($topics[$m['topic']] ?? $m['topic']) ?> · <?= e($m['created_at']) ?> · <b><?= e($statuses[$m['status']]) ?></b><?= $m['mail_error'] ? ' · <span style="color:#a63a2b">Correo no enviado: ' . e($m['mail_error']) . '</span>' : '' ?></p>
<p style="white-space:pre-line"><?= e($m['message']) ?></p>
<p><select name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= $k ?>" <?= $m['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select> <button class="btn sm">Guardar estado</button>
<?php if (Auth::can()): ?><button class="btn sm bad" name="delete" value="1" data-confirm="¿Eliminar este mensaje?">Eliminar</button><?php endif; ?></p></form>
<?php endforeach; admin_footer();
