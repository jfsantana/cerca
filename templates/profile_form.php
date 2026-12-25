<?php
declare(strict_types=1);
/**
 * Campos de una ficha (admin y registro). Espera $v (valores). Opcional $pfx: prefijo para varias
 * fichas en un mismo formulario (p. ej. "persons[0]").
 */
$pfx = $pfx ?? '';
$n = static fn (string $k): string => $pfx === '' ? $k : $pfx . '[' . $k . ']';
$types = Db::all('SELECT * FROM profile_types WHERE is_active = 1 ORDER BY sort_order');
$conds = Db::all('SELECT * FROM condition_types WHERE is_active = 1 ORDER BY sort_order');
$fields = Db::all('SELECT * FROM medical_fields WHERE is_active = 1 ORDER BY sort_order');
$sel = array_map('intval', (array) ($v['conditions'] ?? []));
$curType = (int) ($v['type_id'] ?? ($types[0]['id'] ?? 1));
$subject = 'person';
foreach ($types as $t) { if ((int) $t['id'] === $curType) { $subject = $t['subject']; } }
$vis = static fn (string $applies): string => ($applies === 'all' || $applies === $subject) ? '' : ' hidden';
?>
<div data-profile-form>
<h2>Datos de la ficha</h2>
<div class="row"><div><label>Tipo de ficha *</label>
<select name="<?= e($n('type_id')) ?>" data-type-select><?php foreach ($types as $t): ?><option value="<?= (int) $t['id'] ?>" data-subject="<?= e($t['subject']) ?>" <?= (int) $t['id'] === $curType ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
<div><label>Nombre completo *</label><input name="<?= e($n('full_name')) ?>" value="<?= e($v['full_name'] ?? '') ?>" maxlength="160"></div>
<div><label>Nombre corto (cómo le dicen)</label><input name="<?= e($n('short_name')) ?>" value="<?= e($v['short_name'] ?? '') ?>" maxlength="60"></div>
<div><label>Fecha de nacimiento</label><input type="date" name="<?= e($n('birth_date')) ?>" value="<?= e($v['birth_date'] ?? '') ?>"></div></div>
<label>Condiciones / características</label>
<div class="row"><?php foreach ($conds as $c): ?><label class="chk" data-applies="<?= e($c['applies_to']) ?>"<?= $vis($c['applies_to']) ?>><input type="checkbox" name="<?= e($n('conditions')) ?>[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $sel, true) ? 'checked' : '' ?>> <?= e($c['label']) ?></label><?php endforeach; ?></div>
<label>Qué ayuda, cómo comunicarse, qué evitar</label><textarea name="<?= e($n('comfort')) ?>"><?= e($v['comfort'] ?? '') ?></textarea>

<h2>Contactos (en orden de llamada)</h2>
<?php foreach (range(1, ProfileService::MAX_CONTACTS) as $i): ?>
<div class="card"><b><?= $i === 1 ? 'Contacto principal' : "Contacto alternativo $i" ?></b>
<div class="row"><div><label>Nombre</label><input name="<?= e($n("c{$i}_name")) ?>" value="<?= e($v["c{$i}_name"] ?? '') ?>"></div>
<div><label>Parentesco</label><input name="<?= e($n("c{$i}_rel")) ?>" placeholder="mamá, papá, dueño..." value="<?= e($v["c{$i}_rel"] ?? '') ?>"></div>
<div><label>Teléfono (con WhatsApp)</label><input name="<?= e($n("c{$i}_phone")) ?>" placeholder="0412 285 2922" value="<?= e($v["c{$i}_phone"] ?? '') ?>"></div>
<div><label>Correo</label><input type="email" name="<?= e($n("c{$i}_email")) ?>" value="<?= e($v["c{$i}_email"] ?? '') ?>"></div></div></div>
<?php endforeach; ?>

<?php if (!empty($showArticles)): $atypes = Db::all('SELECT id, name, description, price, swap_price, (image_data IS NOT NULL) has_img FROM article_types WHERE is_active = 1 ORDER BY sort_order'); $selA = array_map('intval', (array) ($v['articles'] ?? [])); if ($atypes): ?>
<h2>Artículos para esta ficha</h2><p class="muted"><?= e(Content::get('articles_intro')) ?></p>
<div class="art-grid"><?php foreach ($atypes as $a): ?><label class="art-pick"><?php if ($a['has_img']): ?><img src="<?= e(web_path('media.php?a=' . (int) $a['id'])) ?>" alt="" loading="lazy"><?php endif; ?>
<span><input type="checkbox" name="<?= e($n('articles')) ?>[]" value="<?= (int) $a['id'] ?>" <?= in_array((int) $a['id'], $selA, true) ? 'checked' : '' ?>> <b><?= e($a['name']) ?></b><br><small class="muted"><?= e($a['description']) ?></small><br><small class="art-price" data-type="<?= (int) $a['id'] ?>"><?= (float) $a['price'] > 0 || (float) $a['swap_price'] > 0 ? 'Cambio por el incluido: +' . e(number_format((float) $a['swap_price'], 2, ',', '.')) . ' USD · Adicional: +' . e(number_format((float) $a['price'], 2, ',', '.')) . ' USD' : '' ?></small></span></label><?php endforeach; ?></div>
<?php endif; endif; ?>
<h2>Información importante</h2>
<p class="muted">Déjalo vacío si no estás seguro: la ficha mostrará «Pendiente de confirmar», nunca «sin alergias».</p>
<?php foreach ($fields as $f): ?><div data-applies="<?= e($f['applies_to']) ?>"<?= $vis($f['applies_to']) ?>><label><?= e($f['label']) ?></label>
<textarea name="<?= e($n('medical')) ?>[<?= (int) $f['id'] ?>]" placeholder="<?= e($f['help_text'] ?? '') ?>"><?= e($v['medical'][$f['id']] ?? '') ?></textarea></div><?php endforeach; ?>
<label>Teléfono local de emergencias (opcional)</label><input name="<?= e($n('emergency_phone')) ?>" value="<?= e($v['emergency_phone'] ?? '') ?>" maxlength="16">
</div>
