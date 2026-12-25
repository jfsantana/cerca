<?php
declare(strict_types=1);
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $price = round((float) str_replace(',', '.', post('price', '0')), 2);
    $cur = strtoupper(substr(post('currency', 'USD'), 0, 3));
    $data = [
        'code' => preg_replace('/[^a-z0-9_-]/', '', strtolower(post('code'))),
        'name' => post('name'), 'description' => post('description') ?: null, 'features' => post('features') ?: null,
        'price' => $price, 'currency' => $cur, 'price_per_profile' => isset($_POST['price_per_profile']) ? 1 : 0,
        'duration_months' => max(1, min(60, (int) post('duration_months', '12'))),
        'grace_days' => max(0, min(90, (int) post('grace_days', '15'))),
        'plan_kind' => post('plan_kind') === 'family' ? 'family' : 'individual',
        'min_profiles' => max(1, min(255, (int) post('min_profiles', '1'))),
        'max_profiles' => max(1, min(255, (int) post('max_profiles', '1'))),
        'contact_only' => isset($_POST['contact_only']) ? 1 : 0,
        'included_type_id' => (int) post('included_type_id') ?: null, 'included_qty' => (int) post('included_type_id') ? max(0, min(20, (int) post('included_qty', '1'))) : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0, 'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'sort_order' => (int) post('sort_order', '0'),
    ];
    if ($data['plan_kind'] === 'individual') { $data['min_profiles'] = $data['max_profiles'] = 1; $data['price_per_profile'] = 0; }
    if ($data['code'] === '' || $data['name'] === '' || $price < 0 || $data['min_profiles'] > $data['max_profiles']) {
        flash('Código, nombre, un precio válido y un rango de integrantes coherente son obligatorios.', 'err');
    } else {
        try {
            if ($id) {
                $old = Db::one('SELECT price FROM plans WHERE id = ?', [$id]);
                Db::update('plans', $data, 'id = ?', [$id]);
                if ((float) $old['price'] !== $price) {
                    Db::insert('plan_price_history', ['plan_id' => $id, 'old_price' => $old['price'], 'new_price' => $price, 'currency' => $cur, 'changed_by' => Auth::user()['id']]);
                }
                Auth::audit('plan.update', 'plans', $id, "precio=$price $cur");
            } else {
                $id = Db::insert('plans', $data);
                Db::insert('plan_price_history', ['plan_id' => $id, 'old_price' => null, 'new_price' => $price, 'currency' => $cur, 'changed_by' => Auth::user()['id']]);
                Auth::audit('plan.create', 'plans', $id);
            }
            flash('Plan guardado. Las suscripciones existentes conservan su precio hasta la renovación.');
            redirect(admin_url('plans'));
        } catch (PDOException $e) {
            flash($e->getCode() === '23000' ? 'Ya existe un plan con ese código.' : 'Error al guardar.', 'err');
        }
    }
}

if (isset($_GET['id']) || isset($_GET['new'])) {
    $p = $id ? Db::one('SELECT * FROM plans WHERE id = ?', [$id]) : ['code' => '', 'name' => '', 'description' => '', 'features' => '', 'price' => '0.00', 'price_per_profile' => 0, 'currency' => Settings::get('default_currency', 'USD'), 'duration_months' => 12, 'grace_days' => 15, 'plan_kind' => 'individual', 'min_profiles' => 1, 'max_profiles' => 1, 'contact_only' => 0, 'included_type_id' => null, 'included_qty' => 1, 'is_active' => 0, 'is_featured' => 0, 'sort_order' => 0];
    $p = $_POST ? array_merge($p ?? [], $_POST) : $p;
    admin_header($id ? 'Editar plan' : 'Nuevo plan', 'plans'); ?>
<form method="post" class="card"><?= csrf_field() ?>
<div class="row"><div><label>Código</label><input name="code" value="<?= e($p['code']) ?>" required></div><div><label>Nombre</label><input name="name" value="<?= e($p['name']) ?>" required></div></div>
<label>Descripción corta</label><input name="description" value="<?= e($p['description']) ?>" maxlength="400">
<label>Características (una por línea)</label><textarea name="features"><?= e($p['features']) ?></textarea>
<div class="row"><div><label>Precio (por ficha si marcas la casilla de abajo)</label><input name="price" inputmode="decimal" value="<?= e($p['price']) ?>"></div>
<div><label>Moneda</label><input name="currency" value="<?= e($p['currency']) ?>" maxlength="3"></div>
<div><label>Duración (meses)</label><input type="number" name="duration_months" value="<?= e($p['duration_months']) ?>"></div>
<div><label>Gracia tras vencer (días)</label><input type="number" name="grace_days" value="<?= e($p['grace_days']) ?>"></div>
<div><label>Tipo de paquete</label><select name="plan_kind"><option value="individual">Individual (1 ficha)</option><option value="family" <?= $p['plan_kind'] === 'family' ? 'selected' : '' ?>>Familiar (rango de integrantes)</option></select></div>
<div><label>Integrantes: mínimo</label><input type="number" name="min_profiles" value="<?= e($p['min_profiles']) ?>"></div>
<div><label>Integrantes: máximo</label><input type="number" name="max_profiles" value="<?= e($p['max_profiles']) ?>"></div>
<div><label>Orden</label><input type="number" name="sort_order" value="<?= e($p['sort_order']) ?>"></div></div>
<div class="row"><div><label>Artículo base incluido (por ficha)</label><select name="included_type_id"><option value="">Ninguno</option><?php foreach (Db::all('SELECT id, name FROM article_types ORDER BY sort_order') as $at): ?><option value="<?= (int) $at['id'] ?>" <?= (int) $p['included_type_id'] === (int) $at['id'] ? 'selected' : '' ?>><?= e($at['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Cantidad incluida por ficha</label><input type="number" name="included_qty" value="<?= e($p['included_qty']) ?>" min="0" max="20"></div></div>
<p class="muted">Si el cliente pide otro artículo en lugar del base se cobra el «recargo por cambio» de ese artículo; los demás se cobran como «adicionales» (precios en Artículos NFC → Catálogo).</p>
<label class="chk"><input type="checkbox" name="price_per_profile" <?= !empty($p['price_per_profile']) ? 'checked' : '' ?>> El precio es <b>por ficha</b> (solo planes familiares): el paquete se cobra <b>completo</b>: precio × máximo de integrantes (aunque el cliente registre menos)</label>
<label class="chk"><input type="checkbox" name="is_active" <?= !empty($p['is_active']) ? 'checked' : '' ?>> Visible en la página pública (para contratar requiere precio mayor a 0)</label>
<label class="chk"><input type="checkbox" name="contact_only" <?= !empty($p['contact_only']) ? 'checked' : '' ?>> Solo por contacto con el administrador (no se contrata en línea; se muestra «Contactar»)</label>
<label class="chk"><input type="checkbox" name="is_featured" <?= !empty($p['is_featured']) ? 'checked' : '' ?>> Destacado</label>
<p><button class="btn">Guardar</button> <a class="btn alt" href="<?= e(admin_url('plans')) ?>">Cancelar</a></p></form>
<?php if ($id): ?><h2>Historial de precios</h2><div class="tw"><table><tr><th>Fecha</th><th>Anterior</th><th>Nuevo</th><th>Por</th></tr>
<?php foreach (Db::all('SELECT h.*, a.username FROM plan_price_history h LEFT JOIN admin_users a ON a.id=h.changed_by WHERE plan_id=? ORDER BY h.id DESC', [$id]) as $h): ?>
<tr><td><?= e($h['changed_at']) ?></td><td><?= $h['old_price'] === null ? '—' : e(money($h['old_price'], $h['currency'])) ?></td><td><?= e(money($h['new_price'], $h['currency'])) ?></td><td><?= e($h['username']) ?></td></tr><?php endforeach; ?></table></div><?php endif;
    admin_footer(); return;
}
admin_header('Planes y precios', 'plans'); ?>
<p class="muted">Aquí defines cuánto cuesta la publicación y mantenimiento anual. Cada suscripción guarda el precio con el que se contrató; al renovar se aplica el precio vigente.</p>
<p><a class="btn" href="<?= e(admin_url('plans', ['new' => 1])) ?>">+ Nuevo plan</a></p>
<div class="tw"><table><tr><th>Plan</th><th>Integrantes</th><th>Precio</th><th>Duración</th><th>Gracia</th><th>Suscripciones</th><th>Estado</th><th></th></tr>
<?php foreach (Db::all("SELECT p.*, (SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id=p.id AND s.status IN ('active','grace')) subs FROM plans p ORDER BY sort_order, id") as $r): ?>
<tr><td><b><?= e($r['name']) ?></b><br><small class="muted"><?= e($r['code']) ?> · <?= $r['plan_kind'] === 'family' ? 'familiar' : 'individual' ?></small></td><td><?= $r['plan_kind'] === 'individual' ? '1' : (int) $r['min_profiles'] . '–' . (int) $r['max_profiles'] . ($r['contact_only'] ? '+' : '') ?></td><td><?= $r['contact_only'] ? '<i>a convenir</i>' : e(money($r['price'], $r['currency'])) . ($r['price_per_profile'] ? ' <small class="muted">por ficha · paquete completo ' . e(money(Billing::planTotal($r), $r['currency'])) . '</small>' : '') ?></td><td><?= (int) $r['duration_months'] ?> meses</td><td><?= (int) $r['grace_days'] ?> d</td><td><?= (int) $r['subs'] ?></td>
<td><?= $r['is_active'] ? status_badge('active') : '<span class="badge">Oculto</span>' ?></td><td><a class="btn sm" href="<?= e(admin_url('plans', ['id' => $r['id']])) ?>">Editar</a></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
