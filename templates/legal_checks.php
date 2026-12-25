<?php declare(strict_types=1);
/** Casillas obligatorias de aceptación (registro y cuenta). Cada una enlaza al documento vigente. */
$L = Legal::current();
$lnk = static fn (string $c, string $txt): string => isset($L[$c]) ? '<a href="' . e(Legal::url($c)) . '" target="_blank" rel="noopener">' . e($txt) . '</a>' : e($txt);
?>
<label class="chk"><input type="checkbox" name="accept_terms" required <?= isset($_POST['accept_terms']) ? 'checked' : '' ?>> Leí y acepto los <?= $lnk('terms', 'Términos y Condiciones') ?> y la <?= $lnk('aup', 'Política de Uso Aceptable') ?>. Entiendo que CERCA no es un servicio médico ni de emergencias, no localiza personas ni mascotas y no garantiza que alguien lea el tag o actúe.</label>
<label class="chk"><input type="checkbox" name="accept_privacy" required <?= isset($_POST['accept_privacy']) ? 'checked' : '' ?>> Leí y acepto la <?= $lnk('privacy', 'Política de Privacidad') ?> y autorizo el tratamiento de mis datos y de los contactos que registro.</label>
<label class="chk"><input type="checkbox" name="accept_health" required <?= isset($_POST['accept_health']) ? 'checked' : '' ?>> Otorgo mi <?= $lnk('health', 'consentimiento para el tratamiento de datos sensibles') ?>. Declaro que soy la persona de la ficha o su representante legal (o tengo su autorización), que la información es veraz, y que entiendo que la ficha es visible para cualquiera que tenga el tag, el enlace o el QR.</label>
