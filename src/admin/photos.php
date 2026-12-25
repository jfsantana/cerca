<?php
declare(strict_types=1);
// Fotos reales de la landing (portada y galería). Se guardan en la BD sin metadatos.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot = post('slot');
    if (post('remove') && isset(LandingPhotos::SLOTS[$slot])) {
        Db::run('DELETE FROM landing_photos WHERE slot = ?', [$slot]);
        Auth::audit('photo.remove', 'landing_photos', null, $slot);
        flash('Foto quitada; se muestra la ilustración.');
    } elseif (isset(LandingPhotos::SLOTS[$slot])) {
        $err = LandingPhotos::save($slot, $_FILES['photo'] ?? [], post('alt_text'), post('caption'), isset($_POST['consent_ok']), (int) Auth::user()['id']);
        if ($err) { flash($err, 'err'); } else { Auth::audit('photo.save', 'landing_photos', null, $slot); flash('Foto guardada.'); }
    }
    redirect(admin_url('photos'));
}
$have = array_column(Db::all('SELECT slot, alt_text, caption, UNIX_TIMESTAMP(updated_at) v FROM landing_photos'), null, 'slot');
admin_header('Fotos de la landing', 'photos'); ?>
<div class="card"><b>Antes de subir una foto</b>
<ul><li>Usa solo fotos <b>propias o con autorización por escrito</b> de la persona (o de su tutor, si es menor o tiene una condición especial). Evita fotos de internet sin licencia.</li>
<li>Las que se ven más humanas son las <b>espontáneas</b>: la persona usando su tag, escaneándolo con el teléfono, con su familia. Sin poses rígidas ni fondos de estudio.</li>
<li>No pongas datos sensibles en el texto (apellidos completos, diagnósticos, colegio, dirección).</li>
<li>Se aceptan JPG, PNG o WebP de hasta 8 MB. Al subirlas se reducen y se les borran la ubicación GPS y demás metadatos.</li></ul></div>
<?php foreach (LandingPhotos::SLOTS as $slot => [$label, $hint]): $h = $have[$slot] ?? null; ?>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="slot" value="<?= e($slot) ?>">
<label style="margin-top:0"><b><?= e($label) ?></b> <small class="muted">— <?= e($hint) ?></small></label>
<div class="row"><div><?php if ($h): ?><img src="<?= e(LandingPhotos::url($slot, $h['v'])) ?>" alt="" style="max-width:220px;border-radius:12px;display:block"><?php else: ?><p class="muted">Sin foto (se muestra una ilustración).</p><?php endif; ?></div>
<div><label>Archivo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
<label>Descripción para lectores de pantalla</label><input name="alt_text" maxlength="200" value="<?= e($h['alt_text'] ?? '') ?>" placeholder="Ej.: Niño sonriendo con su pulsera CERCA">
<label>Pie de foto (opcional)</label><input name="caption" maxlength="160" value="<?= e($h['caption'] ?? '') ?>" placeholder="Ej.: Mateo, con su pulsera"></div></div>
<label class="chk"><input type="checkbox" name="consent_ok" value="1"> Confirmo que tengo autorización de la persona (o de su tutor) para publicar esta foto.</label>
<p><button class="btn sm"><?= $h ? 'Reemplazar foto' : 'Subir foto' ?></button> <?php if ($h): ?><button class="btn sm bad" name="remove" value="1" formnovalidate data-confirm="¿Quitar esta foto?">Quitar</button><?php endif; ?></p></form>
<?php endforeach; admin_footer();
