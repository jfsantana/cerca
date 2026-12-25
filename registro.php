<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/templates/public/icons.php';

const MAX_PERSONS_INDIVIDUAL = 20;
$plans = Db::all('SELECT pl.*, (SELECT name FROM article_types WHERE id = pl.included_type_id) inc_name FROM plans pl WHERE is_active = 1 AND (price > 0 OR contact_only = 1) ORDER BY sort_order, id');
$buyable = array_values(array_filter($plans, static fn ($p) => !$p['contact_only']));
$contactOnly = array_values(array_filter($plans, static fn ($p) => $p['contact_only']));
$wa = preg_replace('/\D/', '', Settings::get('support_whatsapp'));
$errors = [];
$v = $_POST;
$preReg = !$buyable;   // sin paquetes abiertos: pre-registro; el administrador asigna paquete y precio

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('website') !== '') { exit; }                                         // honeypot
    $plan = null;
    foreach ($buyable as $p) { if ((int) $p['id'] === (int) post('plan_id')) { $plan = $p; } }
    if (!$plan && !$preReg) { $errors[] = 'Selecciona un paquete.'; }

    // Fichas enviadas (se ignoran los bloques sin nombre)
    $raw = array_filter((array) ($_POST['persons'] ?? []), static fn ($p) => is_array($p) && trim((string) ($p['full_name'] ?? '')) !== '');
    $raw = array_slice(array_values($raw), 0, 30);
    $parsed = [];
    foreach ($raw as $i => $in) {
        [$data, $contacts, $conds, $med, $pErr] = ProfileService::validate($in);
        foreach ($pErr as $er) { $errors[] = 'Ficha ' . ($i + 1) . ': ' . $er; }
        $parsed[] = [$data, $contacts, $conds, $med, array_map('intval', (array) ($in['articles'] ?? []))];
    }
    $count = count($parsed);
    if ($count === 0) { $errors[] = 'Registra al menos una ficha (persona o mascota).'; }
    if ($plan && $count) {
        if ($plan['plan_kind'] === 'individual' && $count > MAX_PERSONS_INDIVIDUAL) { $errors[] = 'Para más de ' . MAX_PERSONS_INDIVIDUAL . ' fichas contacta al administrador.'; }
        if ($plan['plan_kind'] === 'family' && ($count < (int) $plan['min_profiles'] || $count > (int) $plan['max_profiles'])) {
            $errors[] = 'El paquete «' . $plan['name'] . '» es para ' . $plan['min_profiles'] . ' a ' . $plan['max_profiles'] . ' integrantes y registraste ' . $count . '. Elige el paquete que corresponda.';
        }
    }

    $wantsItems = (bool) array_filter(array_column($parsed, 4));
    $addrIn = $_POST + [];
    $addrIn['addr_name'] = post('addr_name') ?: post('full_name_cust');
    $addrIn['addr_phone'] = post('addr_phone') ?: post('phone');
    $hasAddr = post('addr_line') !== '' || post('addr_city') !== '';
    if ($wantsItems || $hasAddr) {
        foreach (Articles::saveAddressCheck($addrIn) as $er) { $errors[] = $er; }
    }
    $name = clean_line(post('full_name_cust')); $email = mb_strtolower(post('email'));
    $phone = normalize_phone(post('phone')); $wa2 = post('whatsapp') !== '' ? normalize_phone(post('whatsapp')) : null;
    if ($name === '') { $errors[] = 'Tu nombre es obligatorio.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Tu correo no es válido.'; }
    elseif ($hint = email_typo_hint($email)) { $errors[] = $hint; }
    if (!$phone) { $errors[] = 'Tu teléfono no es válido (ej.: 0412 285 2922).'; }
    if (post('whatsapp') !== '' && !$wa2) { $errors[] = 'Tu WhatsApp no es válido.'; }
    if (!Legal::checksOk($_POST)) { $errors[] = 'Para registrarte debes aceptar los Términos y Condiciones, la Política de Privacidad y el consentimiento de datos sensibles.'; }
    if (!Captcha::check('registro', post('captcha'))) { $errors[] = 'La verificación de la imagen no coincide. Inténtalo con la nueva imagen.'; }
    if (Db::val('SELECT COUNT(*) FROM customers WHERE consent_ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [ip_hash()]) >= 5) {
        $errors[] = 'Demasiados registros desde tu conexión. Intenta más tarde.';
    }
    if (!$errors && Db::val('SELECT 1 FROM customers WHERE email = ?', [$email])) {
        // No se confirma públicamente quién es cliente: se avisa al titular por correo y se limita el sondeo.
        if (RateLimit::attempt('reg_dup', client_ip(), 5, 3600)) {
            $dupId = (int) Db::val('SELECT id FROM customers WHERE email = ?', [$email]);
            if ($dupId) { CustomerAuth::sendLink($dupId); }
        }
        $errors[] = 'No pudimos crear un registro nuevo con esos datos. Si ya tienes una cuenta, te enviamos un enlace de acceso a tu correo para que agregues fichas desde «Mi cuenta».';
    }

    if (!$errors) {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        $subIds = [];
        try {
            $cid = Db::insert('customers', [
                'full_name' => mb_substr($name, 0, 140), 'email' => $email, 'phone' => $phone, 'whatsapp' => $wa2,
                'id_document' => post('id_document') ?: null, 'city' => post('city') ?: null,
                'billing_name' => post('billing_name') ?: null, 'billing_document' => post('billing_document') ?: null,
                'preferred_channel' => in_array(post('preferred_channel'), ['email', 'whatsapp', 'sms'], true) ? post('preferred_channel') : 'whatsapp',
                'notify_billing' => 1, 'notify_scan' => isset($_POST['notify_scan']) ? 1 : 0, 'notify_news' => isset($_POST['notify_news']) ? 1 : 0,
                'consent_at' => date('Y-m-d H:i:s'), 'consent_ip' => ip_hash(),
            ]);
            Legal::record($cid);   // evidencia: versión, huella del texto, fecha y huella de conexión
            if ($wantsItems || $hasAddr) { Articles::saveAddress($cid, $addrIn); }
            $familySub = $plan && $plan['plan_kind'] === 'family' ? Billing::createSubscription($cid, (int) $plan['id']) : 0;
            if ($familySub) { $subIds[] = $familySub; }
            foreach ($parsed as [$data, $contacts, $conds, $med, $items]) {
                $sub = $familySub ?: ($plan ? Billing::createSubscription($cid, (int) $plan['id']) : null);   // individual: un paquete por ficha
                if (!$familySub && $sub) { $subIds[] = $sub; }
                $pid = ProfileService::save(null, $cid, $data + ['subscription_id' => $sub, 'status' => 'pending_review'], $contacts, $conds, $med);
                Articles::syncRequests($pid, $items);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            log_error('registro: ' . $e->getMessage());
            $errors[] = 'No pudimos guardar tu registro. Intenta de nuevo o escríbenos.';
        }
        if (!$errors) {
            if ($subIds) { Notifier::queue($cid, 'registration_received', $subIds[0]); }   // acuse sin datos de pago: el administrador las envía tras revisar
            CustomerAuth::sendLink($cid, 60 * 24 * 3, true);   // correo con el enlace para ver su cuenta
            $_SESSION['registered'] = ['sids' => $subIds, 'pre' => count($parsed)];
            redirect(web_path('gracias.php'));
        }
    }
}

/** HTML de un bloque de ficha con prefijo persons[i]. */
$renderPerson = static function (int $i, array $v): string {
    $pfx = "persons[$i]"; $showArticles = true;
    ob_start(); ?>
<div class="person-block form-card-inner" data-person><div class="person-head"><b data-person-title>Ficha <?= $i + 1 ?></b><button type="button" class="link-del" data-remove hidden>Quitar</button></div>
<?php require APP_ROOT . '/templates/profile_form.php'; ?></div>
<?php return (string) ob_get_clean();
};
$posted = array_values((array) ($_POST['persons'] ?? [[]]));
if (!$posted) { $posted = [[]]; }
$startStep = 1;   // abre el paso del primer error del servidor
if ($errors) {
    $first = $errors[0];
    $startStep = str_starts_with($first, 'Ficha') ? 3 : (preg_match('/dirección|envío|Quién|Estado|Ciudad/iu', $first) ? 4 : (preg_match('/nombre|correo|teléfono|WhatsApp|registrado/iu', $first) ? 2 : (preg_match('/paquete|integrantes/iu', $first) ? 1 : 5)));
}
$title = 'Registrar fichas';
require __DIR__ . '/templates/public/head.php'; ?>
<main class="shell narrow">
<h1 style="margin-top:36px">Registrar fichas</h1>
<p class="muted">Para personas (con o sin condiciones especiales), adultos mayores o mascotas. Revisaremos todo contigo y publicaremos las fichas al confirmar el pago.</p>
<?php if ($errors): ?><div class="err-box" role="alert"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="form-card wizard" id="wizard" autocomplete="on" data-start="<?= (int) $startStep ?>"><?= csrf_field() ?>
<input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
<div class="wiz-bar" id="wiz-bar" aria-label="Progreso del registro"><div class="wiz-track"><span id="wiz-fill"></span></div><ol><?php foreach ([1 => 'Paquete', 2 => 'Tus datos', 3 => 'Fichas', 4 => 'Envío', 5 => 'Confirmar'] as $n => $l): ?><li><button type="button" data-goto="<?= $n ?>"><span><?= $n ?></span><em><?= $l ?></em></button></li><?php endforeach; ?></ol></div>
<div class="wiz-step" data-step="1" data-name="Paquete"><h2>1. Elige tu paquete</h2>
<?php if ($preReg): ?><div class="plan-pick" style="cursor:default"><span><b>Pre-registro</b><br><small class="muted">Los paquetes y precios se están definiendo. Registra tus fichas y datos de contacto: te escribiremos con el paquete que corresponda y las formas de pago.</small></span></div><?php endif; ?>
<div class="plan-list">
<?php foreach ($buyable as $i => $p):
    $bundle = !empty($p['price_per_profile']); $total = Billing::planTotal($p);
    $per = (int) $p['duration_months'] === 12 ? 'año' : (int) $p['duration_months'] . ' meses';
    $sub = $p['plan_kind'] === 'individual' ? 'Para una persona o mascota. Si registras varias, cada ficha es un paquete aparte.' : 'De ' . (int) $p['min_profiles'] . ' a ' . (int) $p['max_profiles'] . ' integrantes en un solo paquete.'; ?>
<label class="plan-card"><input class="plan-radio" type="radio" name="plan_id" value="<?= (int) $p['id'] ?>" data-inc="<?= (int) $p['included_type_id'] ?>" data-incqty="<?= (int) $p['included_qty'] ?>" data-kind="<?= e($p['plan_kind']) ?>" data-min="<?= (int) $p['min_profiles'] ?>" data-max="<?= $p['plan_kind'] === 'individual' ? MAX_PERSONS_INDIVIDUAL : (int) $p['max_profiles'] ?>" <?= ((int) post('plan_id') === (int) $p['id'] || (!post('plan_id') && $i === 0)) ? 'checked' : '' ?>>
<span class="plan-body">
<span class="plan-main"><span class="plan-name"><?= e($p['name']) ?></span><span class="plan-sub"><?= e($sub) ?><?= $p['inc_name'] && $p['included_qty'] ? ' Incluye ' . (int) $p['included_qty'] . ' ' . e($p['inc_name']) . ' por ficha.' : '' ?></span></span>
<span class="plan-price"><b><?= e(money($bundle ? $total : $p['price'], $p['currency'])) ?></b><small>/ <?= e($per) ?><?= $bundle ? ' · ' . (int) $p['max_profiles'] . ' fichas' : ' por ficha' ?></small></span>
<?php if ($bundle): ?><span class="plan-note"><b><?= e(money($p['price'], $p['currency'])) ?> por ficha.</b> Se paga el paquete completo de <?= (int) $p['max_profiles'] ?> fichas aunque registres menos; las demás las agregas después.</span><?php endif; ?>
</span></label>
<?php endforeach; ?>
<?php foreach ($contactOnly as $p): ?><div class="plan-card plan-static"><span class="plan-body"><span class="plan-main"><span class="plan-name"><?= e($p['name']) ?></span><span class="plan-sub"><?= e($p['description']) ?></span></span>
<span class="plan-price"><?php if ($wa): ?><a class="plan-contact" href="<?= e('https://wa.me/' . $wa . '?text=' . rawurlencode('Hola, necesito un paquete para más de 10 integrantes.')) ?>" target="_blank" rel="noopener">Contactar al administrador</a><?php else: ?><small>Contacta al administrador</small><?php endif; ?></span></span></div><?php endforeach; ?>
</div>

</div><div class="wiz-step" data-step="2" data-name="Tus datos"><h2>2. Tus datos (para cobros y avisos)</h2>
<div class="form-row"><div><label>Tu nombre completo *</label><input name="full_name_cust" value="<?= e($v['full_name_cust'] ?? '') ?>" required></div>
<div><label>Cédula / RIF</label><input name="id_document" value="<?= e($v['id_document'] ?? '') ?>"></div>
<div><label>Correo *</label><input type="email" name="email" value="<?= e($v['email'] ?? '') ?>" required></div>
<div><label>Teléfono *</label><input name="phone" inputmode="tel" placeholder="0412 285 2922" value="<?= e($v['phone'] ?? '') ?>" required></div>
<div><label>WhatsApp (si es otro número)</label><input name="whatsapp" inputmode="tel" value="<?= e($v['whatsapp'] ?? '') ?>"></div>
<div><label>Ciudad</label><input name="city" value="<?= e($v['city'] ?? '') ?>"></div>
<div><label>Razón social (si quieres factura)</label><input name="billing_name" value="<?= e($v['billing_name'] ?? '') ?>"></div>
<div><label>RIF de facturación</label><input name="billing_document" value="<?= e($v['billing_document'] ?? '') ?>"></div></div>
<label>¿Por dónde prefieres recibir cobros y avisos?</label>
<select name="preferred_channel"><?php foreach (['whatsapp' => 'WhatsApp', 'email' => 'Correo', 'sms' => 'SMS'] as $k => $l): ?><option value="<?= $k ?>" <?= ($v['preferred_channel'] ?? 'whatsapp') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
<label class="chk"><input type="checkbox" name="notify_scan" checked> Avisarme cuando alguien abra una ficha</label>
<label class="chk"><input type="checkbox" name="notify_news" <?= isset($v['notify_news']) ? 'checked' : '' ?>> Recibir novedades del servicio</label>

</div><div class="wiz-step" data-step="3" data-name="Fichas"><h2>3. Fichas</h2>
<div id="persons"><?php foreach ($posted as $i => $pv): $pv = is_array($pv) ? $pv : []; $pv['conditions'] = $pv['conditions'] ?? []; echo $renderPerson((int) $i, $pv); endforeach; ?></div>
<p><button type="button" class="btn-main" id="add-person" style="background:#596964">+ Agregar otra ficha</button> <small class="muted" id="person-limit"></small></p>
<template id="person-tpl"><?= $renderPerson(9999, []) ?></template>

</div><div class="wiz-step" data-step="4" data-name="Envío"><h2>4. Dirección de envío de los artículos</h2>
<p class="muted"><?= e(Content::get('shipping_note')) ?> <i>(Obligatoria si elegiste algún artículo.)</i></p>
<div class="form-row"><div><label>Quién recibe</label><input name="addr_name" value="<?= e($v['addr_name'] ?? '') ?>" placeholder="Por defecto, tú"></div>
<div><label>Teléfono de quien recibe</label><input name="addr_phone" value="<?= e($v['addr_phone'] ?? '') ?>" placeholder="Por defecto, el tuyo"></div>
<div><label>País</label><input name="addr_country" value="<?= e($v['addr_country'] ?? 'Venezuela') ?>"></div>
<div><label>Estado</label><input name="addr_state" value="<?= e($v['addr_state'] ?? '') ?>"></div>
<div><label>Ciudad</label><input name="addr_city" value="<?= e($v['addr_city'] ?? '') ?>"></div></div>
<label>Dirección (calle, edificio/casa, número)</label><input name="addr_line" value="<?= e($v['addr_line'] ?? '') ?>">
<label>Punto de referencia</label><input name="addr_ref" value="<?= e($v['addr_ref'] ?? '') ?>">

</div><div class="wiz-step" data-step="5" data-name="Confirmar"><h2>5. Confirmación</h2>
<p class="muted">Para proteger a las personas de las fichas y a todas las partes, necesitamos que leas y aceptes estos acuerdos. Se abren en una pestaña nueva y puedes volver aquí sin perder lo que escribiste.</p>
<?php require __DIR__ . '/templates/legal_checks.php'; ?>
<?= Captcha::field('registro') ?>
<button class="btn-main" id="wiz-submit"><?= $preReg ? 'Enviar pre-registro' : 'Enviar registro' ?></button></div></form>
<script src="<?= e(web_path('assets/js/registro.js')) ?>" defer></script>
</main>
<?php require __DIR__ . '/templates/public/footer.php';
