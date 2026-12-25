<?php declare(strict_types=1);
/**
 * Casillas obligatorias de aceptación (registro y cuenta).
 * Con JavaScript, cada casilla abre una ventana con el texto completo y solo se puede marcar al leerlo hasta el final (assets/js/legal-modal.js).
 * Sin JavaScript funcionan como casillas normales con enlace al documento. El servidor siempre exige las tres.
 */
$L = Legal::current();
$lnk = static fn (string $field, string $c, string $txt): string => isset($L[$c])
    ? '<a href="' . e(Legal::url($c)) . '" target="_blank" rel="noopener" data-legal-open="' . e($field) . '">' . e($txt) . '</a>' : e($txt);
?>
<label class="chk"><input type="checkbox" name="accept_terms" data-legal required <?= isset($_POST['accept_terms']) ? 'checked' : '' ?>><span>Leí y acepto los <?= $lnk('accept_terms', 'terms', 'Términos y Condiciones') ?> y la <?= $lnk('accept_terms', 'aup', 'Política de Uso Aceptable') ?>. Entiendo que CERCA no es un servicio médico ni de emergencias, no localiza personas ni mascotas y no garantiza que alguien lea el tag o actúe.</span></label>
<label class="chk"><input type="checkbox" name="accept_privacy" data-legal required <?= isset($_POST['accept_privacy']) ? 'checked' : '' ?>><span>Leí y acepto la <?= $lnk('accept_privacy', 'privacy', 'Política de Privacidad') ?> y autorizo el tratamiento de mis datos y de los contactos que registro.</span></label>
<label class="chk"><input type="checkbox" name="accept_health" data-legal required <?= isset($_POST['accept_health']) ? 'checked' : '' ?>><span>Otorgo mi <?= $lnk('accept_health', 'health', 'consentimiento para el tratamiento de datos sensibles') ?>. Declaro que soy la persona de la ficha o su representante legal (o tengo su autorización), que la información es veraz, y que entiendo que la ficha es visible para cualquiera que tenga el tag, el enlace o el QR.</span></label>
<?php foreach (Legal::CHECKS as $field => $codes): ?>
<dialog class="legal-dialog" id="legal-<?= e($field) ?>" aria-label="Acuerdos a leer y aceptar">
  <div class="legal-head"><b>Lee hasta el final para poder aceptar</b><button type="button" class="legal-close" data-legal-close aria-label="Cerrar">×</button></div>
  <div class="legal-body" tabindex="0">
<?php foreach ($codes as $c): if (!isset($L[$c])) { continue; } ?>
    <h1 class="legal-title"><?= e($L[$c]['title']) ?></h1>
    <?= Legal::html($L[$c]['body']) ?>
<?php endforeach; ?>
    <p class="legal-end"><b>— Fin del documento —</b></p>
  </div>
  <div class="legal-foot"><span class="legal-hint" data-legal-hint>Desplázate hasta el final para activar el botón.</span>
    <button type="button" class="btn-main" data-legal-accept disabled>Acepto</button></div>
</dialog>
<?php endforeach; ?>
<script src="<?= e(web_path('assets/js/legal-modal.js')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/js/legal-modal.js') ?>" defer></script>
