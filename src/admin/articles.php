<?php
declare(strict_types=1);
$tab = in_array($_GET['tab'] ?? '', ['types', 'stock', 'requests'], true) ? $_GET['tab'] : 'requests';
$types = Db::all('SELECT * FROM article_types ORDER BY sort_order, id');

/** Valida una imagen subida; devuelve [mime, bytes] o un string de error. */
$readImage = static function (array $f): array|string|null {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1024 * 1024) { return 'La imagen debe pesar máximo 1 MB.'; }
    $info = @getimagesize($f['tmp_name']);
    $ok = ['image/jpeg', 'image/png', 'image/webp'];
    if (!$info || !in_array($info['mime'], $ok, true)) { return 'La imagen debe ser JPG, PNG o WebP.'; }
    // Se vuelve a codificar: elimina metadatos y cualquier contenido ajeno a la imagen.
    $im = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
    if (!$im) { return 'No se pudo leer la imagen.'; }
    imagealphablending($im, false); imagesavealpha($im, true);
    ob_start();
    match ($info['mime']) { 'image/png' => imagepng($im, null, 7), 'image/webp' => imagewebp($im, null, 85), default => imagejpeg($im, null, 85) };
    $bytes = (string) ob_get_clean();
    imagedestroy($im);
    return [$info['mime'], $bytes];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do'); $id = (int) post('id');
    $back = admin_url('articles', ['tab' => $tab]);
    if ($do === 'type_save') {
        $d = ['name' => post('name'), 'description' => post('description') ?: null, 'price' => max(0, round((float) str_replace(',', '.', post('price', '0')), 2)), 'swap_price' => max(0, round((float) str_replace(',', '.', post('swap_price', '0')), 2)), 'supplier' => clean_line(post('supplier')) ?: null, 'cost' => max(0, round((float) str_replace(',', '.', post('cost', '0')), 2)), 'sort_order' => (int) post('sort_order', '0'), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $code = preg_replace('/[^a-z0-9_]/', '', strtolower(post('code')));
        $img = $readImage($_FILES['image'] ?? []);
        if ($d['name'] === '' || (!$id && $code === '')) { flash('Nombre y código son obligatorios.', 'err'); }
        elseif (is_string($img)) { flash($img, 'err'); }
        else {
            if (is_array($img)) { $d['image_mime'] = $img[0]; $d['image_data'] = $img[1]; }
            if (isset($_POST['remove_image'])) { $d['image_mime'] = null; $d['image_data'] = null; }
            try {
                if ($id) { Db::update('article_types', $d, 'id = ?', [$id]); } else { $id = Db::insert('article_types', $d + ['code' => $code]); }
                Auth::audit('article_type.save', 'article_types', $id);
                flash('Tipo de artículo guardado.');
            } catch (PDOException) { flash('Ya existe un tipo con ese código.', 'err'); }
        }
    } elseif ($do === 'load') {
        $uids = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string) ($_POST['uids'] ?? '')) ?: [])));
        $r = Articles::load((int) post('type_id'), (int) post('qty', '0'), $uids, post('notes'));
        Auth::audit('article.load', 'articles', null, $r['created'] . ' unidades');
        flash("Se cargaron {$r['created']} unidades al inventario." . ($r['duplicates'] ? ' UID repetidos (omitidos): ' . implode(', ', array_map('strval', $r['duplicates'])) : ''), $r['duplicates'] ? 'err' : 'ok');
    } elseif ($do === 'unit_save' && $id) {
        $uid = strtoupper(preg_replace('/[^A-Za-z0-9:]/', '', post('nfc_uid')));
        try { Db::update('articles', ['nfc_uid' => $uid ?: null, 'serial' => post('serial') ?: null, 'notes' => post('notes') ?: null], 'id = ?', [$id]); flash('Unidad actualizada.'); }
        catch (PDOException) { flash('Ese UID o serial ya existe en otra unidad.', 'err'); }
    } elseif ($do === 'retire' && $id) {
        Articles::retire($id); Auth::audit('article.retire', 'articles', $id); flash('Unidad retirada: su enlace NFC ya no abre la ficha.');
    } elseif ($do === 'unassign' && $id) {
        flash(Articles::unassign($id) ? 'Unidad devuelta al inventario.' : 'Solo se puede devolver una unidad asignada y aún no enviada.', 'ok');
    } elseif ($do === 'assign') {
        $reqId = (int) post('request_id'); $req = Db::one("SELECT * FROM article_requests WHERE id = ? AND status = 'requested'", [$reqId]);
        $artId = post('article_id') === 'auto' || post('article_id') === '' ? (int) Db::val("SELECT id FROM articles WHERE status = 'stock' AND article_type_id = ? ORDER BY id LIMIT 1", [$req['article_type_id'] ?? 0]) : (int) post('article_id');
        if (!$req || !$artId) { flash('No hay unidades en inventario de ese tipo.', 'err'); }
        elseif (Articles::assign($artId, (int) $req['profile_id'], $reqId)) { Auth::audit('article.assign', 'articles', $artId, 'ficha ' . $req['profile_id']); flash('Unidad asignada a la ficha.'); }
        else { flash('Esa unidad ya no está disponible.', 'err'); }
    }
    redirect($back);
}

admin_header('Artículos NFC', 'articles'); ?>
<div class="filters"><?php foreach (['requests' => 'Pedidos por asignar', 'stock' => 'Inventario', 'types' => 'Catálogo (tipos)'] as $k => $l): ?><a class="btn sm <?= $tab === $k ? '' : 'alt' ?>" href="<?= e(admin_url('articles', ['tab' => $k])) ?>"><?= $l ?></a><?php endforeach; ?></div>

<?php if ($tab === 'types'): ?>
<p class="muted">Lo que el cliente puede elegir al registrarse (impresión 3D). La imagen se guarda en la base de datos.</p>
<?php foreach (array_merge($types, [['id' => 0, 'code' => '', 'name' => '', 'description' => '', 'sort_order' => 9, 'is_active' => 1, 'image_data' => null, 'price' => '0.00', 'swap_price' => '0.00', 'supplier' => '', 'cost' => '0.00']]) as $t): ?>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="type_save"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
<div class="row"><div><label><?= $t['id'] ? 'Código' : 'Nuevo tipo · código' ?></label><input name="code" value="<?= e($t['code']) ?>" <?= $t['id'] ? 'readonly' : '' ?>></div><div><label>Nombre</label><input name="name" value="<?= e($t['name']) ?>"></div><div><label>Orden</label><input type="number" name="sort_order" value="<?= (int) $t['sort_order'] ?>"></div></div>
<label>Descripción</label><textarea name="description" rows="2"><?= e($t['description']) ?></textarea>
<div class="row"><div><label>Precio como artículo adicional</label><input name="price" inputmode="decimal" value="<?= e($t['price'] ?? '0.00') ?>"></div><div><label>Recargo por cambiarlo por el artículo incluido del plan</label><input name="swap_price" inputmode="decimal" value="<?= e($t['swap_price'] ?? '0.00') ?>"></div></div>
<div class="row"><div><label>Proveedor (interno, no se muestra al cliente)</label><input name="supplier" maxlength="80" value="<?= e($t['supplier'] ?? '') ?>"></div><div><label>Costo del proveedor por unidad (interno)</label><input name="cost" inputmode="decimal" value="<?= e($t['cost'] ?? '0.00') ?>"></div>
<div><label>Margen sobre el precio adicional</label><input value="<?= $t['id'] && (float) $t['price'] > 0 ? e(number_format((float) $t['price'] - (float) $t['cost'], 2) . ' (' . number_format(((float) $t['price'] - (float) $t['cost']) / (float) $t['price'] * 100, 0) . '%)') : '—' ?>" readonly></div></div>
<div class="row"><div><label>Imagen (JPG/PNG/WebP, máx. 1 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
<div><?php if ($t['image_data'] !== null || ($t['id'] && Db::val('SELECT image_data IS NOT NULL FROM article_types WHERE id = ?', [$t['id']]))): ?><img src="<?= e(web_path('media.php?a=' . (int) $t['id'])) ?>" alt="" style="height:70px;border-radius:8px"> <label class="chk"><input type="checkbox" name="remove_image"> Quitar imagen</label><?php endif; ?></div></div>
<label class="chk"><input type="checkbox" name="is_active" <?= $t['is_active'] ? 'checked' : '' ?>> Disponible para elegir</label><p><button class="btn sm">Guardar</button></p></form>
<?php endforeach; ?>

<?php elseif ($tab === 'stock'):
    $st = $_GET['status'] ?? 'stock'; $ty = (int) ($_GET['type'] ?? 0);
    $where = '1=1'; $args = [];
    if (in_array($st, ['stock', 'assigned', 'shipped', 'delivered', 'retired'], true)) { $where .= ' AND a.status = ?'; $args[] = $st; }
    if ($ty) { $where .= ' AND a.article_type_id = ?'; $args[] = $ty; }
    $counts = array_column(Db::all("SELECT article_type_id t, COUNT(*) n FROM articles WHERE status = 'stock' GROUP BY article_type_id"), 'n', 't'); ?>
<div class="grid"><?php foreach ($types as $t): ?><div class="card stat"><b><?= (int) ($counts[$t['id']] ?? 0) ?></b><span>en stock · <?= e($t['name']) ?></span></div><?php endforeach; ?></div>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="load"><b>Cargar unidades al inventario</b>
<div class="row"><div><label>Tipo</label><select name="type_id"><?php foreach ($types as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Cantidad (si no pegas UIDs)</label><input type="number" name="qty" value="1" min="0" max="500"></div><div><label>Notas (lote, color…)</label><input name="notes"></div></div>
<label>UID de los tags NFC (uno por línea; crea una unidad por UID)</label><textarea name="uids" rows="3" placeholder="04:A2:3B:1C:5D:6E:80"></textarea>
<p class="muted">A cada unidad se le genera un código público; el tag NFC se programa con la URL <code>/a/&lt;código&gt;</code> que ves en la tabla. Si se pierde, se retira esa unidad y la ficha no se ve afectada.</p>
<button class="btn sm">Cargar</button></form>
<form class="filters"><input type="hidden" name="m" value="articles"><input type="hidden" name="tab" value="stock">
<select name="status"><option value="">Todos</option><?php foreach (['stock' => 'En stock', 'assigned' => 'Asignado', 'shipped' => 'Enviado', 'delivered' => 'Entregado', 'retired' => 'Retirado'] as $k => $l): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
<select name="type"><option value="">Todos los tipos</option><?php foreach ($types as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $ty === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select><button class="btn">Filtrar</button></form>
<div class="tw"><table><tr><th>Código / URL NFC</th><th>Tipo</th><th>UID · serial · notas</th><th>Estado</th><th>Ficha</th><th></th></tr>
<?php foreach (Db::all("SELECT a.*, t.name tname, p.full_name pname FROM articles a JOIN article_types t ON t.id = a.article_type_id LEFT JOIN profiles p ON p.id = a.profile_id WHERE $where ORDER BY a.id DESC LIMIT 300", $args) as $a): ?>
<tr><td><b><?= e($a['public_code']) ?></b><br><small class="muted"><?= e(Articles::url($a['public_code'])) ?></small></td><td><?= e($a['tname']) ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="do" value="unit_save"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input name="nfc_uid" value="<?= e($a['nfc_uid']) ?>" placeholder="UID" style="width:140px"><input name="serial" value="<?= e($a['serial']) ?>" placeholder="serial" style="width:90px"><input name="notes" value="<?= e($a['notes']) ?>" placeholder="notas" style="width:110px"><button class="btn sm alt">✓</button></form></td>
<td><?= status_badge($a['status']) ?></td><td><?= $a['profile_id'] ? '<a href="' . e(admin_url('profiles', ['id' => $a['profile_id']])) . '">' . e($a['pname']) . '</a>' : '—' ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
<?php if ($a['status'] === 'assigned'): ?><button class="btn sm alt" name="do" value="unassign">Devolver</button><?php endif; ?>
<?php if ($a['status'] !== 'retired'): ?><button class="btn sm bad" name="do" value="retire" data-confirm="¿Retirar la unidad? Su enlace NFC dejará de abrir la ficha.">Retirar</button><?php endif; ?></form></td></tr>
<?php endforeach; ?></table></div>

<?php else: ?>
<p class="muted">Pedidos de los clientes aún sin unidad física. Elige una unidad del inventario (o «primera disponible») para asignarla a la ficha.</p>
<div class="tw"><table><tr><th>Ficha</th><th>Cliente</th><th>Artículo pedido</th><th>Stock</th><th></th></tr>
<?php $any = false; foreach (Db::all("SELECT r.id, r.article_type_id, p.id pid, p.full_name, c.id cid, c.full_name cname, t.name tname, (SELECT COUNT(*) FROM articles s WHERE s.status = 'stock' AND s.article_type_id = r.article_type_id) stock
        FROM article_requests r JOIN profiles p ON p.id = r.profile_id JOIN customers c ON c.id = p.customer_id JOIN article_types t ON t.id = r.article_type_id WHERE r.status = 'requested' ORDER BY r.id") as $r): $any = true; ?>
<tr><td><a href="<?= e(admin_url('profiles', ['id' => $r['pid']])) ?>"><?= e($r['full_name']) ?></a></td><td><a href="<?= e(admin_url('customers', ['id' => $r['cid']])) ?>"><?= e($r['cname']) ?></a></td><td><b><?= e($r['tname']) ?></b></td><td><?= (int) $r['stock'] ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="do" value="assign"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
<select name="article_id" style="width:230px"><option value="auto">Primera disponible</option><?php foreach (Db::all("SELECT id, public_code, nfc_uid FROM articles WHERE status = 'stock' AND article_type_id = ? ORDER BY id LIMIT 100", [$r['article_type_id']]) as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['public_code'] . ($u['nfc_uid'] ? ' · ' . $u['nfc_uid'] : '')) ?></option><?php endforeach; ?></select>
<button class="btn sm" <?= $r['stock'] ? '' : 'disabled title="Sin stock"' ?>>Asignar</button></form></td></tr>
<?php endforeach; if (!$any): ?><tr><td colspan="5" class="muted">No hay pedidos pendientes.</td></tr><?php endif; ?></table></div>
<?php endif; admin_footer();
