<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = post('t') === 'medical' ? 'medical_fields' : 'condition_types';
    $id = (int) post('id');
    if (post('delete') && $id) {
        Db::run("DELETE FROM `$t` WHERE id = ?", [$id]);
        flash('Eliminado (también de las fichas que lo usaban).');
    } elseif (post('label') !== '') {
        $d = ['applies_to' => in_array(post('applies_to'), ['all', 'person', 'pet'], true) ? post('applies_to') : 'person', 'label' => post('label'), 'sort_order' => (int) post('sort_order', '0'), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $d += $t === 'medical_fields' ? ['help_text' => post('extra') ?: null] : ['symbol' => post('extra') ?: '∞'];
        try { $id ? Db::update($t, $d, 'id = ?', [$id]) : Db::insert($t, $d); flash('Guardado.'); } catch (PDOException) { flash('Ya existe una entrada con ese nombre.', 'err'); }
    }
    Auth::audit('catalog.save', $t, $id ?: null);
    redirect(admin_url('catalogs'));
}
admin_header('Condiciones y campos de información', 'catalogs');
foreach ([['condition_types', 'condition', 'Condiciones especiales (etiquetas «Soy…»)', 'symbol', 'Símbolo'], ['medical_fields', 'medical', 'Campos de «Información importante»', 'help_text', 'Ayuda al llenar']] as [$tbl, $key, $title, $col, $colLabel]): ?>
<h2><?= e($title) ?></h2>
<?php foreach (array_merge(Db::all("SELECT * FROM `$tbl` ORDER BY sort_order, id"), [['id' => 0, 'label' => '', $col => '', 'sort_order' => 0, 'is_active' => 1, 'applies_to' => 'person']]) as $r): ?>
<form method="post" class="card" style="padding:10px 14px;margin-bottom:8px"><?= csrf_field() ?><input type="hidden" name="t" value="<?= $key ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
<div class="row" style="align-items:end;grid-template-columns:2fr 2fr 150px 90px auto auto">
<div><label><?= $r['id'] ? 'Texto' : 'Nuevo' ?></label><input name="label" value="<?= e($r['label']) ?>"></div>
<div><label><?= e($colLabel) ?></label><input name="extra" value="<?= e($r[$col]) ?>"></div>
<div><label>Aplica a</label><select name="applies_to"><?php foreach (['all' => 'Todos', 'person' => 'Personas', 'pet' => 'Mascotas'] as $k => $l): ?><option value="<?= $k ?>" <?= ($r['applies_to'] ?? 'person') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div><label>Orden</label><input type="number" name="sort_order" value="<?= (int) $r['sort_order'] ?>"></div>
<label class="chk"><input type="checkbox" name="is_active" <?= $r['is_active'] ? 'checked' : '' ?>> Activo</label>
<div class="actions"><button class="btn sm">Guardar</button><?php if ($r['id']): ?><button class="btn sm bad" name="delete" value="1" data-confirm="¿Eliminar?">✕</button><?php endif; ?></div></div></form>
<?php endforeach; endforeach; admin_footer();
