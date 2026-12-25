<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    if (post('delete') && $id) {
        try { Db::run('DELETE FROM payment_methods WHERE id = ?', [$id]); flash('Método eliminado.'); } catch (PDOException) { flash('No se pudo eliminar.', 'err'); }
    } elseif (post('name') !== '') {
        $d = ['name' => post('name'), 'instructions' => post('instructions') ?: null, 'sort_order' => (int) post('sort_order', '0'), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $id ? Db::update('payment_methods', $d, 'id = ?', [$id]) : Db::insert('payment_methods', $d);
        Auth::audit('method.save', 'payment_methods', $id ?: null);
        flash('Guardado.');
    }
    redirect(admin_url('methods'));
}
admin_header('Métodos de pago', 'methods'); ?>
<p class="muted">Estas instrucciones se insertan en los mensajes de cobro con la variable <code>{{metodos_pago}}</code>.</p>
<?php foreach (array_merge(Db::all('SELECT * FROM payment_methods ORDER BY sort_order, id'), [['id' => 0, 'name' => '', 'instructions' => '', 'sort_order' => 0, 'is_active' => 1]]) as $m): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
<div class="row"><div><label><?= $m['id'] ? 'Nombre' : 'Nuevo método' ?></label><input name="name" value="<?= e($m['name']) ?>"></div><div><label>Orden</label><input type="number" name="sort_order" value="<?= (int) $m['sort_order'] ?>"></div></div>
<label>Datos para pagar</label><textarea name="instructions"><?= e($m['instructions']) ?></textarea>
<label class="chk"><input type="checkbox" name="is_active" <?= $m['is_active'] ? 'checked' : '' ?>> Activo</label>
<p><button class="btn sm">Guardar</button> <?php if ($m['id']): ?><button class="btn sm bad" name="delete" value="1" data-confirm="¿Eliminar?">Eliminar</button><?php endif; ?></p></form>
<?php endforeach; admin_footer();
