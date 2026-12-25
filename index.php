<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/templates/public/icons.php';
require __DIR__ . '/templates/public/people.php';

$plans = Db::all('SELECT pl.*, (SELECT name FROM article_types WHERE id = pl.included_type_id) inc_name FROM plans pl WHERE is_active = 1 AND (price > 0 OR contact_only = 1) ORDER BY sort_order, id');
$wa = preg_replace('/\D/', '', Settings::get('support_whatsapp'));
$reg = web_path('registro.php');

/** Líneas "a|b|c" de un bloque de site_content → arreglo de arreglos con $n columnas. */
$rows = static fn (string $key, int $n): array => array_values(array_map(
    static fn (string $l): array => array_pad(array_map('trim', explode('|', $l, $n)), $n, ''),
    array_filter(array_map('trim', explode("\n", Content::get($key))), static fn ($l) => $l !== '')));
$c = static fn (string $k): string => e(Content::get($k));

// ---- Contáctanos (formulario con captcha, honeypot, tiempo mínimo y límite por conexión) ----
$topics = ['info' => 'Quiero más información', 'group' => 'Familia o grupo grande (más de 20 fichas)', 'org' => 'Institución, colegio o empresa', 'support' => 'Soporte sobre mi servicio', 'other' => 'Otro tema'];
$cErr = []; $cv = [];
$cOk = !empty($_SESSION['contact_ok']); unset($_SESSION['contact_ok']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('form') === 'contacto') {
    csrf_check();
    $cv = $_POST;
    if (post('website') !== '') { exit; }                                            // honeypot
    $name = mb_substr(clean_line(post('name')), 0, 140); $email = mb_strtolower(post('email'));
    $phone = post('phone') !== '' ? mb_substr(clean_line(post('phone')), 0, 40) : null;
    $topic = array_key_exists(post('topic'), $topics) ? post('topic') : 'info';
    $msg = mb_substr(clean_text(post('message')), 0, 3000);
    $ipHash = ip_hash();
    if ($name === '') { $cErr[] = 'Escribe tu nombre.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $cErr[] = 'Tu correo no es válido.'; }
    if (mb_strlen($msg) < 10) { $cErr[] = 'Cuéntanos un poco más en el mensaje (mínimo 10 caracteres).'; }
    if (!isset($_POST['consent'])) { $cErr[] = 'Debes aceptar que usemos tus datos para responderte.'; }
    if (time() - (int) ($_SESSION['contact_t'] ?? 0) < 3) { $cErr[] = 'Envío demasiado rápido. Intenta de nuevo.'; }
    if (!Captcha::check('contacto', post('captcha'))) { $cErr[] = 'La verificación de la imagen no coincide. Inténtalo con la nueva imagen.'; }
    if (!$cErr && Db::val('SELECT COUNT(*) FROM contact_messages WHERE ip_hash = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$ipHash]) >= 5) {
        $cErr[] = 'Has enviado varios mensajes seguidos. Intenta más tarde o escríbenos por WhatsApp.';
    }
    if (!$cErr) {
        $id = Db::insert('contact_messages', ['full_name' => $name, 'email' => $email, 'phone' => $phone, 'topic' => $topic, 'message' => $msg, 'ip_hash' => $ipHash]);
        $body = "Nuevo mensaje desde la sección Contáctanos de " . Settings::get('site_name', 'CERCA') . "\n\nNombre: $name\nCorreo: $email\nTeléfono: " . ($phone ?? '—') . "\nTema: " . $topics[$topic] . "\n\n$msg\n";
        $to = Settings::get('contact_email', 'venecode.contact@gmail.com');
        try { $err = Mailer::send($to, 'CERCA · Contacto: ' . $topics[$topic], $body); } catch (Throwable $e) { $err = $e->getMessage(); }
        if ($err) { Db::update('contact_messages', ['mail_error' => mb_substr($err, 0, 250)], 'id = ?', [$id]); log_error('contacto #' . $id . ': ' . $err); }
        $_SESSION['contact_ok'] = 1;
        redirect(web_path('index.php') . '#contacto');
    }
}
$_SESSION['contact_t'] = time();

$title = 'Identificación digital NFC para personas y mascotas';
$metaDescription = Content::get('home_subtitle');
$onHome = true;
$picks = $rows('land_pick', 3);
$firstPick = $picks[0] ?? ['', '', 'child'];
$kinds = ['child', 'elder', 'teen', 'pet', 'adult'];
$bPattern = [6, 3, 3, 3, 3, 6];
require __DIR__ . '/templates/public/head.php'; ?>

<section class="hero-land"><div class="shell"><div class="hero-grid">
  <div>
    <span class="eyebrow-pill glass"><?= icon('shield') ?> <?= $c('land_eyebrow') ?></span>
    <h1 style="margin-top:20px"><?= e(Content::get('home_title')) ?></h1>
    <p class="lead"><?= e(Content::get('home_subtitle')) ?></p>
    <div class="hero-actions"><a class="cta" href="<?= e($reg) ?>">Proteger a los míos <?= icon('arrow') ?></a><a class="nm-btn" href="#planes">Ver paquetes y precios</a></div>
    <p class="hero-note"><?= icon('info') ?> <?= $c('land_hero_note') ?></p>
    <?php if ($picks): ?><div class="pick glass" role="group" aria-labelledby="pick-t"><p class="pick-title" id="pick-t"><?= $c('land_pick_title') ?></p>
      <div class="pick-row"><?php foreach ($picks as $i => [$lab, $m, $k]): ?><button type="button" class="nm-chip" data-pick data-msg="<?= e($m) ?>" data-kind="<?= e($k) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($lab) ?></button><?php endforeach; ?></div>
      <p class="pick-msg" id="pick-msg" aria-live="polite"><?= e($firstPick[1]) ?></p></div><?php endif; ?>
  </div>
  <?php
  $ben = []; foreach ($rows('land_pick_benefits', 4) as [$bk, $bi, $bt, $bx]) { $ben[$bk][] = [$bi, $bt, $bx]; }
  $heads = []; foreach ($rows('land_pick_heads', 2) as [$hk, $ht]) { $heads[$hk] = $ht; }
  $startKind = $firstPick[2] ?: 'child'; ?>
  <div class="stage bst">
    <span class="blob b1" data-speed=".05" aria-hidden="true"></span><span class="blob b2" data-speed=".12" aria-hidden="true"></span><span class="blob b3" data-speed=".2" aria-hidden="true"></span>
    <div class="float bst-art" data-speed=".03" aria-hidden="true"><div class="glass" data-pick-art><?php foreach ($kinds as $k): ?><div data-kind="<?= $k ?>" <?= $k === $startKind ? '' : 'hidden' ?>><?= person_art($k) ?></div><?php endforeach; ?></div></div>
    <div class="bst-panel glass" aria-live="polite">
      <?php foreach ($kinds as $k): if (empty($ben[$k])) { continue; } ?>
      <div class="bst-set" data-bst="<?= $k ?>" <?= $k === $startKind ? '' : 'hidden' ?>>
        <p class="bst-head"><?= e($heads[$k] ?? '') ?></p>
        <ul class="bst-list"><?php foreach ($ben[$k] as [$bi, $bt, $bx]): ?><li><span class="bst-ico"><?= icon(in_array($bi, ['shield', 'phone', 'chat', 'pin', 'heart', 'medical', 'info'], true) ? $bi : 'shield') ?></span><span><b><?= e($bt) ?></b><?= e($bx) ?></span></li><?php endforeach; ?></ul>
      </div><?php endforeach; ?>
    </div>
  </div>
</div>
<div class="trust glass reveal"><span><?= icon('shield') ?> Sin aplicación</span><span><?= icon('shield') ?> Sin baterías</span><span><?= icon('shield') ?> Sin contraseñas para quien ayuda</span><span><?= icon('shield') ?> Tú controlas los datos</span></div>
</div></section>

<section class="sec" id="personas"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">PARA TODA LA FAMILIA</span><h2><?= $c('land_people_title') ?></h2><p><?= $c('land_people_sub') ?></p></div>
  <?php
  // Fichas de ejemplo (datos ficticios): «@ Nombre|Detalle», «- Etiqueta|Valor», «> Relación|Nombre».
  $mocks = [];
  foreach ($rows('land_people', 3) as $mi => $_p) {
      $m = ['head' => ['', ''], 'rows' => [], 'calls' => []];
      foreach (preg_split('/\R/', Content::get('land_mock_' . ($mi + 1))) ?: [] as $ln) {
          $ln = trim($ln); if ($ln === '') { continue; }
          $part = array_pad(array_map('trim', explode('|', substr($ln, 1), 2)), 2, '');
          if ($ln[0] === '@') { $m['head'] = $part; } elseif ($ln[0] === '-') { $m['rows'][] = $part; } elseif ($ln[0] === '>') { $m['calls'][] = $part; }
      }
      $mocks[$mi] = $m['head'][0] !== '' ? $m : null;
  } ?>
  <div class="people-wrap">
  <aside class="mock reveal" id="ficha-ejemplo" aria-label="Ejemplo de ficha con datos ficticios" aria-live="polite"><p class="mock-cap"><?= $c('land_mock_cap') ?></p>
    <?php foreach ($mocks as $mi => $m): if (!$m) { continue; } ?>
    <div class="mock-card glass" data-mock-panel="<?= (int) $mi ?>" <?= $mi === 0 ? '' : 'hidden' ?>>
      <div class="mock-bar"><span class="brand-mini">cerca<span class="brand-dot">.</span></span><span class="mock-chip"><?= icon('shield') ?> Ficha activa</span></div>
      <div class="mock-id"><span class="mock-avatar"><?= person_art($kinds[$mi % 5]) ?></span><div><h3><?= e($m['head'][0]) ?></h3><p><?= e($m['head'][1]) ?></p></div></div>
      <dl class="mock-rows"><?php foreach ($m['rows'] as [$lab, $val]): $pend = stripos($val, 'pendiente') === 0; ?>
        <div><dt><?= e($lab) ?></dt><dd class="<?= $pend ? 'pend' : '' ?>"><?= e($val) ?></dd></div><?php endforeach; ?></dl>
      <div class="mock-calls"><?php foreach ($m['calls'] as $n => [$rel, $nm]): ?>
        <span class="mock-call <?= $n ? 'alt' : '' ?>"><?= icon('phone') ?> <span>Llamar a <?= e($rel) ?> <small><?= e($nm) ?></small></span></span><?php endforeach; ?></div>
    </div><?php endforeach; ?>
    <p class="mock-note"><?= $c('land_mock_note') ?></p></aside>
  <div class="people-grid"><?php foreach ($rows('land_people', 3) as $i => [$kind, $who, $phrase]): $photo = Content::get('land_photo_' . ($i + 1)); $k = $kinds[$i % 5]; ?>
    <article class="glass people-card reveal<?= $mocks[$i] ?? null ? ' has-mock' : '' ?><?= $i === 0 ? ' is-active' : '' ?>" <?= $mocks[$i] ?? null ? 'data-mock="' . (int) $i . '"' : '' ?>>
      <div class="art"><?php if (preg_match('#^(https?://|/)#', $photo)): ?><img src="<?= e($photo) ?>" alt="<?= e($who) ?>" loading="lazy"><?php else: echo person_art($k, $who); endif; ?></div>
      <div class="txt"><span class="kind"><?= e($kind) ?></span><h3><?= e($who) ?></h3><p><?= e($phrase) ?></p><?php if ($mocks[$i] ?? null): ?><button type="button" class="mock-open" data-mock-open="<?= (int) $i ?>">Ver ficha de ejemplo <?= icon('arrow') ?></button><?php endif; ?></div></article><?php endforeach; ?></div>
  </div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Registrar a mi familiar</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" id="empatia"><div class="shell"><div class="bento">
  <div class="glass dark s5 reveal" style="padding:34px"><span class="eyebrow" style="color:#d4e6b3">LO SABEMOS</span><h2 style="font-size:clamp(26px,3.4vw,38px);letter-spacing:-1px;line-height:1.12;margin-top:12px;font-weight:750"><?= $c('land_worry_title') ?></h2><p class="worry-close" style="color:#e4efe9"><?= $c('land_worry_close') ?></p><a class="cta" style="margin-top:22px" href="<?= e($reg) ?>">Quiero esa tranquilidad</a></div>
  <div class="s7 worry-quotes reveal" style="padding:0"><?php foreach (array_filter(array_map('trim', explode("\n", Content::get('land_worry')))) as $q): ?><blockquote class="glass"><?= e($q) ?></blockquote><?php endforeach; ?></div>
</div></div></section>

<section class="sec" id="beneficios"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">BENEFICIOS</span><h2><?= $c('land_benefits_title') ?></h2></div>
  <div class="bento"><?php foreach ($rows('land_benefits', 3) as $i => [$ic, $t, $tx]): $span = $bPattern[$i % 6]; ?>
    <article class="glass tile reveal s<?= $span ?> <?= $i === 0 ? 'feature hot' : ($span === 6 ? 'feature' : '') ?>"><span class="ico"><?= icon($ic) ?></span><h3><?= e($t) ?></h3><p><?= e($tx) ?></p></article><?php endforeach; ?></div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Quiero estos beneficios</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" id="como-funciona"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">CÓMO FUNCIONA</span><h2><?= $c('land_steps_title') ?></h2></div>
  <div class="bento"><?php foreach ($rows('land_steps', 2) as $i => [$t, $tx]): ?>
    <article class="glass tile reveal s3"><span class="step-num"><?= $i + 1 ?></span><h3><?= e($t) ?></h3><p><?= e($tx) ?></p></article><?php endforeach; ?></div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Empezar ahora</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" id="por-que"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">EL POR QUÉ</span><h2><?= $c('land_why_title') ?></h2></div>
  <div class="bento"><?php foreach ($rows('land_why', 2) as $i => [$t, $tx]): ?>
    <article class="glass tile reveal s6 <?= $i === 0 ? 'hot feature' : '' ?>"><h3><?= e($t) ?></h3><p><?= e($tx) ?></p></article><?php endforeach; ?></div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Protegerlos hoy</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" id="experiencias"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">ASÍ SE VIVE</span><h2><?= $c('land_stories_title') ?></h2><p>Escenarios ilustrativos de cómo ayuda CERCA en el día a día.</p></div>
  <div class="bento"><?php foreach ($rows('land_stories', 3) as [$t, $s, $r]): ?>
    <article class="glass tile story reveal s4"><p class="scene"><?= e($t) ?></p><p style="margin-top:10px"><?= e($s) ?></p><p class="result"><?= icon('heart') ?> <?= e($r) ?></p></article><?php endforeach; ?></div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Quiero que me pase a mí… antes de que haga falta</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" id="planes"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">PAQUETES ANUALES</span><h2><?= $c('land_plans_title') ?></h2><p><?= $c('land_plans_sub') ?></p></div>
  <?php if ($plans): ?><div class="plans reveal"><?php foreach ($plans as $p): ?><div class="plan <?= $p['is_featured'] ? 'featured' : '' ?>"><?php if ($p['is_featured']): ?><span class="plan-badge">Más elegido</span><?php endif; ?><h3><?= e($p['name']) ?></h3>
<?php if ($p['contact_only']): ?><div class="price" style="font-size:22px">Cotización a medida</div>
<?php else: ?><div class="price"><?= e(number_format((float) $p['price'], 2, ',', '.')) ?> <small><?= e($p['currency']) ?> / <?= (int) $p['duration_months'] === 12 ? 'año' : (int) $p['duration_months'] . ' meses' ?><?= ($p['plan_kind'] === 'individual' || $p['price_per_profile']) ? ' por ficha' : '' ?></small></div><?php if ($p['price_per_profile'] && !$p['contact_only']): ?><p class="muted"><b><?= e(plan_bundle_note($p)) ?></b></p><?php endif; endif; ?>
<p class="muted"><?= e($p['description']) ?></p>
<ul><?php if ($p['inc_name'] && $p['included_qty'] && !$p['contact_only']): ?><li><b>Incluye <?= (int) $p['included_qty'] ?> <?= e($p['inc_name']) ?> por ficha</b> (otros artículos: costo adicional)</li><?php endif; ?><?php foreach (array_filter(array_map('trim', explode("\n", (string) $p['features']))) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
<?php if ($p['contact_only']): ?><a class="cta" href="#contacto">Hablar con nosotros</a>
<?php else: ?><a class="cta" href="<?= e($reg) ?>">Elegir este paquete</a><?php endif; ?></div><?php endforeach; ?></div>
  <?php else: ?><div class="glass tile reveal"><p>Muy pronto abriremos las inscripciones. Deja tu pre-registro y te avisamos con el paquete que corresponda.</p><a class="cta" style="margin-top:16px" href="<?= e($reg) ?>">Hacer pre-registro</a></div><?php endif; ?>
</div></section>

<section class="sec" id="preguntas"><div class="shell"><div class="sec-head reveal"><span class="eyebrow">DUDAS</span><h2><?= $c('land_faq_title') ?></h2></div>
  <div class="faq narrow-faq" style="max-width:820px"><?php foreach ($rows('land_faq', 2) as [$q, $a]): ?><details class="glass reveal"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
  <div class="sec-cta reveal"><a class="cta" href="<?= e($reg) ?>">Registrar una ficha</a><a class="nm-link" href="#planes">Ver paquetes y precios <?= icon('arrow') ?></a></div>
</div></section>

<section class="sec" style="padding-block:20px"><div class="shell"><div class="glass dark cta-band reveal"><h2><?= $c('land_cta_band_title') ?></h2><p><?= $c('land_cta_band_text') ?></p>
  <div class="sec-cta"><a class="cta" href="<?= e($reg) ?>">Proteger a los míos</a><a class="nm-btn" href="#planes">Ver paquetes y precios</a></div></div></div></section>

<section class="sec" id="contacto"><div class="shell">
  <div class="sec-head reveal"><span class="eyebrow">CONTÁCTANOS</span><h2><?= $c('land_contact_title') ?></h2><p><?= $c('land_contact_sub') ?></p></div>
  <div class="contact-wrap">
    <div class="info glass dark reveal"><h2>Estamos cerca</h2><p style="margin-top:10px">Respondemos cada mensaje personalmente.</p>
      <ul><li><span class="ico"><?= icon('mail') ?></span><span>Correo<br><a href="mailto:<?= e(Settings::get('contact_email', 'venecode.contact@gmail.com')) ?>"><?= e(Settings::get('contact_email', 'venecode.contact@gmail.com')) ?></a></span></li>
      <?php $ig = Settings::get('instagram_url'); if (preg_match('#^https://(www\.)?instagram\.com/#', $ig)): ?><li><span class="ico"><?= icon('instagram') ?></span><span>Instagram<br><a href="<?= e($ig) ?>" target="_blank" rel="noopener noreferrer">Síguenos en Instagram</a></span></li><?php endif; ?>
      <?php if ($wa): ?><li><span class="ico"><?= icon('chat') ?></span><span>WhatsApp<br><a href="<?= e('https://wa.me/' . $wa) ?>" target="_blank" rel="noopener noreferrer">Escríbenos por WhatsApp</a></span></li><?php endif; ?></ul>
      <p class="company"><?= $c('land_company_note') ?> <?php if (preg_match('#^https?://#', Settings::get('company_url'))): ?><a href="<?= e(Settings::get('company_url')) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--lime)"><?= e(Settings::get('company_name', 'Venecode')) ?></a><?php endif; ?></p></div>
    <div class="form glass reveal">
      <?php if ($cOk): ?><p class="ok-box" role="status"><?= $c('contact_thanks') ?></p><?php endif; ?>
      <?php if ($cErr): ?><div class="err-box" role="alert"><?php foreach ($cErr as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
      <form method="post" action="<?= e(web_path('index.php')) ?>#contacto" class="land-form" autocomplete="on"><?= csrf_field() ?><input type="hidden" name="form" value="contacto">
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="row"><div><label for="c-name">Tu nombre *</label><input id="c-name" name="name" required maxlength="140" autocomplete="name" value="<?= e($cv['name'] ?? '') ?>"></div>
        <div><label for="c-email">Tu correo *</label><input id="c-email" type="email" name="email" required autocomplete="email" value="<?= e($cv['email'] ?? '') ?>"></div>
        <div><label for="c-phone">Teléfono / WhatsApp</label><input id="c-phone" name="phone" inputmode="tel" maxlength="40" autocomplete="tel" value="<?= e($cv['phone'] ?? '') ?>"></div>
        <div><label for="c-topic">¿Sobre qué nos escribes?</label><select id="c-topic" name="topic"><?php foreach ($topics as $k => $l): ?><option value="<?= $k ?>" <?= ($cv['topic'] ?? 'info') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div></div>
        <label for="c-msg">Mensaje *</label><textarea id="c-msg" name="message" required minlength="10" maxlength="3000"><?= e($cv['message'] ?? '') ?></textarea>
        <?= Captcha::field('contacto') ?>
        <label class="chk"><input type="checkbox" name="consent" required><span>Acepto que usen mis datos solo para responder a este mensaje, según la <a href="<?= e(Legal::url('privacy')) ?>" target="_blank" rel="noopener">Política de Privacidad</a>.</span></label>
        <button class="btn-main">Enviar mensaje <?= icon('arrow') ?></button></form></div>
  </div>
</div></section>

<script src="<?= e(web_path('assets/js/mock-ficha.js')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/js/mock-ficha.js') ?>" defer></script>
<div class="sticky-cta"><a class="nm-btn primary" href="<?= e($reg) ?>"><?= $c('land_sticky_cta') ?> <?= icon('arrow') ?></a></div>
<?php require __DIR__ . '/templates/public/footer.php';
