<?php
declare(strict_types=1);
$cols = ['name' => 'Nombre del tipo', 'hello_text' => 'Saludo («Hola, soy»)', 'avatar_caption' => 'Leyenda del avatar', 'hero_title' => 'Título principal', 'hero_message' => 'Mensaje principal',
    'contact_title' => 'Título de contactos', 'comfort_title' => 'Título «Lo que debes saber de mí»', 'comfort_empty' => 'Texto cuando está vacío', 'contact_hint' => 'Ejemplos de parentesco'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    $d = [];
    foreach ($cols as $k => $_) { $d[$k] = post($k); }
    $d['subject'] = post('subject') === 'pet' ? 'pet' : 'person';
    $d['code'] = preg_replace('/[^a-z0-9_]/', '', strtolower(post('code')));
    $d['sort_order'] = (int) post('sort_order', '0');
    $d['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if ($d['name'] === '' || $d['code'] === '') { flash('Nombre y código son obligatorios.', 'err'); }
    else {
        try {
            if ($id) { Db::update('profile_types', $d, 'id = ?', [$id]); } else { $id = Db::insert('profile_types', $d); }
            Auth::audit('type.save', 'profile_types', $id);
            flash('Tipo guardado.');
        } catch (PDOException) { flash('Ya existe un tipo con ese código.', 'err'); }
    }
    redirect(admin_url('types'));
}
admin_header('Tipos de ficha', 'types'); ?>
<p class="muted">Cada tipo (persona con condición especial, niño, adulto mayor, mascota…) tiene sus propios textos en la ficha pública. Puedes crear los tipos que necesites.</p>
<?php foreach (array_merge(Db::all('SELECT * FROM profile_types ORDER BY sort_order, id'), [['id' => 0, 'code' => '', 'subject' => 'person', 'sort_order' => 9, 'is_active' => 1] + array_fill_keys(array_keys($cols), '')]) as $t): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
<div class="row"><div><label><?= $t['id'] ? 'Código' : 'Nuevo tipo · código' ?></label><input name="code" value="<?= e($t['code']) ?>" <?= $t['id'] ? 'readonly' : '' ?>></div>
<div><label>Sujeto</label><select name="subject"><option value="person">Persona</option><option value="pet" <?= $t['subject'] === 'pet' ? 'selected' : '' ?>>Mascota</option></select></div>
<div><label>Orden</label><input type="number" name="sort_order" value="<?= (int) $t['sort_order'] ?>"></div></div>
<div class="row"><?php foreach ($cols as $k => $label): ?><div><label><?= e($label) ?></label><?= in_array($k, ['hero_message', 'comfort_empty'], true) ? '<textarea name="' . $k . '" rows="3">' . e($t[$k]) . '</textarea>' : '<input name="' . $k . '" value="' . e($t[$k]) . '">' ?></div><?php endforeach; ?></div>
<label class="chk"><input type="checkbox" name="is_active" <?= $t['is_active'] ? 'checked' : '' ?>> Activo (disponible al registrar)</label><p><button class="btn sm">Guardar</button></p></form>
<?php endforeach; admin_footer();
