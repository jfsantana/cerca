<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = post('key');
    if (Db::val('SELECT 1 FROM site_content WHERE content_key = ?', [$key])) {
        Db::update('site_content', ['body' => post('body'), 'updated_by' => Auth::user()['id']], 'content_key = ?', [$key]);
        Auth::audit('content.update', 'site_content', null, $key);
        flash('Contenido actualizado.');
    }
    redirect(admin_url('content'));
}
admin_header('Contenido del sitio', 'content'); ?>
<p class="muted">Textos de la página pública. Se muestran como texto plano (los saltos de línea se respetan).</p>
<?php foreach (Db::all('SELECT * FROM site_content ORDER BY content_key') as $c): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($c['content_key']) ?>">
<label style="margin-top:0"><?= e($c['title']) ?> <small class="muted">(<?= e($c['content_key']) ?>)</small></label>
<textarea name="body" rows="4"><?= e($c['body']) ?></textarea><p><button class="btn sm">Guardar</button> <small class="muted">Editado: <?= e($c['updated_at']) ?></small></p></form>
<?php endforeach; admin_footer();
