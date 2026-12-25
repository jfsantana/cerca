<?php
declare(strict_types=1);
// Acuerdos legales: cada cambio publica una VERSIÓN NUEVA (las anteriores y sus aceptaciones quedan archivadas).
$code = (string) ($_GET['code'] ?? '');
$codes = array_values(Legal::PAGES);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = (string) post('code');
    $title = clean_line(post('title')); $body = clean_text((string) ($_POST['body'] ?? ''));
    if (!in_array($code, $codes, true) || $title === '' || mb_strlen($body) < 200) {
        flash('El título y el texto son obligatorios (mínimo 200 caracteres).', 'err');
    } else {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $ver = (int) Db::val('SELECT COALESCE(MAX(version), 0) FROM legal_documents WHERE code = ? FOR UPDATE', [$code]) + 1;
            Db::run('UPDATE legal_documents SET is_current = 0 WHERE code = ?', [$code]);
            $nid = Db::insert('legal_documents', ['code' => $code, 'version' => $ver, 'title' => mb_substr($title, 0, 200), 'body' => $body, 'is_current' => 1, 'published_by' => Auth::user()['id']]);
            $pdo->commit();
            Auth::audit('legal.publish', 'legal_documents', $nid, "$code v$ver");
            flash("Publicada la versión $ver. Los clientes tendrán que aceptarla al entrar a su cuenta.");
        } catch (Throwable $e) { $pdo->rollBack(); log_error('legal: ' . $e->getMessage()); flash('No se pudo publicar.', 'err'); }
    }
    redirect(admin_url('legal'));
}

if (in_array($code, $codes, true)) {
    $d = Db::one('SELECT * FROM legal_documents WHERE code = ? AND is_current = 1', [$code]);
    admin_header('Editar: ' . ($d['title'] ?? $code), 'legal'); ?>
<p class="muted">Al guardar se publica una <b>versión nueva</b>: todos los clientes (también los ya registrados) deberán aceptarla para seguir usando su cuenta. Formato: «# » al inicio de línea = título de sección, «- » = viñeta, línea en blanco = párrafo. Variables: <code>{{empresa}}</code> <code>{{correo}}</code> <code>{{sitio}}</code>.</p>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($code) ?>">
<label>Título</label><input name="title" value="<?= e($d['title'] ?? '') ?>" required maxlength="200">
<label>Texto</label><textarea name="body" rows="30" required style="font-family:inherit"><?= e($d['body'] ?? '') ?></textarea>
<p><button class="btn" data-confirm="¿Publicar una versión nueva? Todos los clientes deberán aceptarla de nuevo.">Publicar nueva versión</button> <a class="btn alt" href="<?= e(admin_url('legal')) ?>">Cancelar</a></p></form>
<h2>Versiones anteriores</h2><div class="tw"><table><tr><th>Versión</th><th>Publicada</th><th>Aceptaciones</th></tr>
<?php foreach (Db::all('SELECT d.*, (SELECT COUNT(*) FROM legal_acceptances a WHERE a.document_id = d.id) n FROM legal_documents d WHERE d.code = ? ORDER BY d.version DESC', [$code]) as $r): ?>
<tr><td>v<?= (int) $r['version'] ?><?= $r['is_current'] ? ' <span class="badge">vigente</span>' : '' ?></td><td><?= e($r['published_at']) ?></td><td><?= (int) $r['n'] ?></td></tr><?php endforeach; ?></table></div>
<?php admin_footer(); return;
}

admin_header('Acuerdos legales', 'legal'); ?>
<p class="muted">Textos que el cliente debe aceptar al registrarse y cuando cambian. Cada aceptación guarda cliente, versión, fecha, huella del texto y huella de conexión como evidencia. <b>Haz revisar estos textos con un abogado</b> antes de operar comercialmente.</p>
<div class="tw"><table><tr><th>Documento</th><th>Versión vigente</th><th>Publicada</th><th>Aceptaciones</th><th></th></tr>
<?php foreach (Legal::PAGES as $alias => $c): $d = Legal::current()[$c] ?? null; if (!$d) { continue; } ?>
<tr><td><b><?= e($d['title']) ?></b></td><td>v<?= (int) $d['version'] ?></td><td><?= e($d['published_at']) ?></td><td><?= (int) Db::val('SELECT COUNT(*) FROM legal_acceptances WHERE document_id = ?', [$d['id']]) ?> de <?= (int) Db::val('SELECT COUNT(*) FROM customers') ?> clientes</td>
<td><a class="btn sm" href="<?= e(admin_url('legal', ['code' => $c])) ?>">Editar</a> <a class="btn sm alt" target="_blank" rel="noopener" href="<?= e(Legal::url($c)) ?>">Ver</a></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
