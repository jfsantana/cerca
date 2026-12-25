<?php
declare(strict_types=1);
/** Vista de la ficha pública. Espera $profile (ProfileService::load) y $token. */
require __DIR__ . '/icons.php';
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$contact = $profile['contacts'][0];
$message = 'Hola, estoy con ' . $profile['name'] . '. Encontré su ficha de ayuda. Por favor, comunícate conmigo.';
$whatsapp = static fn (array $person): string => 'https://wa.me/' . preg_replace('/\D/', '', $person['phone']) . '?text=' . rawurlencode($message);
$email = $contact['email'] ? 'mailto:' . $contact['email'] . '?subject=' . rawurlencode('Contacto sobre ' . $profile['name']) . '&body=' . rawurlencode($message) : '';
$vcard = static fn (array $person): string => web_path('f/' . $profile['token'] . '/contacto/' . $person['position'] . '.vcf');
$assets = web_path('assets/');
$t = $profile['type'];
$c = static fn (string $k): string => $escape(Content::get($k));
$cb = static fn (string $k): string => nl2br($escape(Content::get($k)));
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#193e3c">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="description" content="Ficha de ayuda: contacto con la familia y orientación para acompañar con calma.">
    <title><?= $escape($profile['short_name']) ?> · <?= $escape(Settings::get('site_name', 'CERCA')) ?></title>
    <link rel="stylesheet" href="<?= $escape($assets) ?>css/ficha.css?v=<?= filemtime(APP_ROOT . '/assets/css/ficha.css') ?>">
    <link rel="stylesheet" href="<?= $escape($assets) ?>css/ficha-glass.css?v=<?= filemtime(APP_ROOT . "/assets/css/ficha-glass.css") ?>">
    <script src="<?= $escape($assets) ?>js/emergency.js" defer></script><script src="<?= $escape($assets) ?>js/guide.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="#inicio" aria-label="Cerca, inicio"><?= icon('shield') ?><span>cerca<span class="brand-dot">.</span></span></a>
            <span class="brand-caption"><?= $cb('ficha_brand_caption') ?></span>
            <nav aria-label="Navegación principal">
                <a href="#contactos">Contactar</a>
                <a href="#guia" data-autism-guide>Cómo ayudar</a>
                <a href="#datos">Datos importantes</a>
            </nav>
            <span class="header-tag"><?= $c('ficha_header_tag') ?></span>
        </div>
    </header>

    <main id="contenido" class="shell">
        <?php if ($profile['demo']): ?><p class="demo-notice"><?= icon('info') ?> Ficha de demostración con datos de ejemplo.</p><?php endif; ?>
        <div class="main-grid">
            <div class="main-column">
                <section class="hero panel" id="inicio" aria-labelledby="nombre">
                    <div class="hero-top"><span class="pill"><?= icon('shield') ?> Mi red de apoyo</span><span class="small-label">ESTÁS EN EL LUGAR INDICADO</span></div>
                    <div class="hero-content">
                        <div class="hero-copy">
                            <p class="hello"><?= $escape($t['hello_text']) ?></p>
                            <h1 id="nombre"><?= $escape($profile['short_name']) ?><span class="name-dot">.</span></h1>
                            <p class="full-name"><?= $escape($profile['name']) ?></p>
                        </div>
                        <div class="avatar-art" aria-hidden="true"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><span class="art-spark">✦</span><div class="avatar"><?= $escape($profile['initials']) ?><span><?= $escape($t['avatar_caption']) ?></span></div><div class="art-heart"><?= icon('heart') ?></div></div>
                    </div>
                    <div class="profile-tags"><?php foreach ($profile['tags'] as $tag): ?><span class="autism-tag"><span aria-hidden="true"><?= $escape($tag['symbol']) ?></span> <?= $escape($tag['label']) ?></span><?php endforeach; ?></div>
                    <section class="priority-contacts" aria-labelledby="priority-title">
                        <div class="priority-heading"><h2 id="priority-title"><?= $escape($t['contact_title']) ?></h2></div>
                        <div class="priority-grid">
                            <?php foreach ($profile['contacts'] as $index => $person): ?>
                                <a class="priority-call" href="tel:<?= $escape($person['phone']) ?>" aria-label="Llamar a <?= $escape($person['relationship']) ?>, <?= $escape($person['name']) ?>, <?= $escape($person['phone_display']) ?>">
                                    <span class="priority-order" aria-hidden="true"><?= $index + 1 ?></span>
                                    <span class="priority-person"><span class="priority-label"><?= $escape($person['relationship']) ?> · <?= $escape($person['name']) ?></span><strong class="priority-number"><?= $escape($person['phone_display']) ?></strong></span>
                                    <?= icon('phone') ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <div class="hero-message"><h2><?= $escape($t['hero_title']) ?></h2><p><?= $escape($t['hero_message']) ?></p></div>
                    <a class="hero-link" href="#guia" data-autism-guide>Así puedes acompañarme <?= icon('arrow') ?></a>
                </section>

                <section class="urgent-notice" aria-labelledby="urgencia"><?= icon('medical') ?><div><h2 id="urgencia"><?= $c('ficha_urgent_title') ?></h2><p><?= $c('ficha_urgent_text') ?></p><?php if ($profile['emergency_phone'] !== ''): ?><a href="tel:<?= $escape($profile['emergency_phone']) ?>">Llamar a emergencias: <?= $escape($profile['emergency_phone']) ?></a><?php else: ?><span class="emergency-pending">Número local de emergencias: pendiente de configurar.</span><?php endif; ?></div></section>

                <section class="personal-note" aria-labelledby="personal-help-title"><?= icon('heart') ?><div><h2 id="personal-help-title"><?= $escape($t['comfort_title']) ?></h2><p><?= $escape($profile['comfort'] ?: $t['comfort_empty']) ?></p></div></section>

                <section id="datos" class="panel medical-panel" aria-labelledby="datos-title">
                    <div class="section-heading"><div><span class="eyebrow"><?= $c('ficha_medical_eyebrow') ?></span><h2 id="datos-title"><?= $c('ficha_medical_title') ?></h2></div><span class="section-number">01 /</span></div>
                    <p class="section-description"><?= $c('ficha_medical_desc') ?></p>
                    <dl class="medical-grid">
                        <?php foreach ($profile['medical'] as $label => $value): ?>
                            <div><dt><?= $escape($label) ?></dt><dd class="<?= $value === '' ? 'pending' : '' ?>"><?= $escape($value ?: 'Pendiente de confirmar') ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <div class="medical-warning"><?= icon('info') ?><p><?= $c('ficha_medical_warning') ?></p></div>
                    <p class="review-date">Revisión familiar: <?= $escape($profile['reviewed_at'] ?: 'pendiente antes de publicar') ?></p>
                </section>
            </div>

            <aside class="side-column" aria-label="Contacto y ubicación">
                <section id="contactos" class="contact-panel" aria-labelledby="contactos-title">
                    <div class="contact-kicker"><span class="contact-dot"></span> EL PASO MÁS IMPORTANTE</div>
                    <h2 id="contactos-title">Mi familia,<br>a un toque de ti.</h2>
                    <p class="contact-intro">Si estoy contigo, avísales ahora.<br> Una llamada es el mejor primer paso.</p>
                    <?php foreach ($profile['contacts'] as $index => $person): ?>
                        <article class="family-contact">
                            <div class="person"><span class="person-avatar" aria-hidden="true"><?= icon('heart') ?></span><div><span class="relationship"><?= $escape($person['relationship']) ?><?= $index === 0 ? ' · Contacto principal' : ' · Contacto alternativo' ?></span><h3><?= $escape($person['name']) ?></h3></div></div>
                            <a class="phone-number" href="tel:<?= $escape($person['phone']) ?>"><?= $escape($person['phone_display']) ?></a>
                            <a class="button button-lime" href="tel:<?= $escape($person['phone']) ?>"><?= icon('phone') ?> Llamar a <?= $escape($person['relationship']) ?> <?= icon('arrow') ?></a>
                            <a class="button button-whatsapp" href="<?= $escape($whatsapp($person)) ?>" target="_blank" rel="noopener noreferrer"><?= icon('chat') ?> Avisar por WhatsApp</a>
                            <div class="contact-minor"><a href="sms:<?= $escape($person['phone']) ?>"><?= icon('chat') ?> Enviar SMS</a><button type="button" class="copy-phone" data-phone="<?= $escape($person['phone']) ?>" hidden><?= icon('copy') ?> Copiar número</button></div>
                            <a class="save-contact" href="<?= $escape($vcard($person)) ?>" download><?= icon('download') ?> Guardar contacto de <?= $escape($person['relationship']) ?></a>
                        </article>
                    <?php endforeach; ?>
                    <?php if (count($profile['contacts']) < 2): ?>
                        <div class="backup-note"><?= icon('info') ?><p><strong>Una segunda persona hace la diferencia.</strong> Contacto alternativo pendiente de configurar.</p></div>
                    <?php endif; ?>
                    <p class="contact-status" id="contact-status" role="status" aria-live="polite"></p>
                </section>

                <section class="panel location-panel" aria-labelledby="ubicacion-title">
                    <span class="feature-icon"><?= icon('pin') ?></span>
                    <h2 id="ubicacion-title">Ayúdales a encontrarnos</h2>
                    <p>Comparte con <?= $escape($contact['relationship']) ?> la ubicación del <strong>dispositivo que estás usando</strong>, solo si estás junto a mí.</p>
                    <div id="location-tools" data-phone="<?= $escape(preg_replace('/\D/', '', $contact['phone'])) ?>" data-message="<?= $escape($message) ?>" hidden>
                        <button class="button button-outline" id="locate" type="button"><?= icon('pin') ?> Obtener mi ubicación</button>
                        <p class="privacy-hint">Te pediremos permiso. Nada se envía automáticamente ni se guarda en esta página.</p>
                        <p id="location-status" class="location-status" role="status" aria-live="polite"></p>
                        <a id="location-share" class="button button-lime" target="_blank" rel="noopener noreferrer" hidden><?= icon('chat') ?> Enviar ubicación por WhatsApp</a>
                        <details class="manual-location"><summary>Prefiero escribir dónde estamos</summary><label for="meeting-point">Lugar o punto de referencia</label><textarea id="meeting-point" rows="3" maxlength="500" placeholder="Ej.: entrada principal del centro comercial, junto a seguridad."></textarea><button type="button" class="button button-outline" id="prepare-location">Preparar mensaje</button><p id="manual-status" role="status"></p><a id="manual-share" class="text-link" target="_blank" rel="noopener noreferrer" hidden>Abrir WhatsApp con el lugar escrito <?= icon('arrow') ?></a></details>
                    </div>
                    <noscript><p class="no-script">Para compartir ubicación, abre WhatsApp desde el botón de contacto y adjunta tu ubicación, o describe el lugar por llamada o SMS.</p></noscript>
                </section>

                <?php if ($email !== ''): ?><section class="email-panel" aria-labelledby="correo-title"><span class="feature-icon"><?= icon('mail') ?></span><div><h2 id="correo-title">¿No es urgente?</h2><p>También puedes escribir a la familia por correo.</p><a class="text-link" href="<?= $escape($email) ?>">Enviar un correo <?= icon('arrow') ?></a><span class="email-note">Abre tu aplicación de correo. No es un canal de atención inmediata.</span></div></section><?php endif; ?>
            </aside>
        </div>

        <section class="privacy-panel" aria-labelledby="privacidad-title"><?= icon('shield') ?><div><h2 id="privacidad-title"><?= $c('ficha_privacy_title') ?></h2><p><?= $c('ficha_privacy_text') ?></p></div><span class="privacy-signature"><?= $cb('ficha_privacy_sign') ?></span></section>
    </main>
    <dialog id="autism-guide-dialog" class="guide-dialog" aria-labelledby="guide-dialog-title">
        <div class="guide-dialog-header">
            <p id="guide-dialog-title">Guía de acompañamiento</p>
            <form method="dialog"><button class="guide-close" aria-label="Cerrar guía" autofocus><span aria-hidden="true">&times;</span></button></form>
        </div>
        <div class="guide-dialog-content">
            <ul class="guide-list"><?php foreach (array_filter(array_map('trim', explode("\n", Content::get('guide_help')))) as $tip): ?><li><?= $escape($tip) ?></li><?php endforeach; ?></ul>
        </div>
    </dialog>
    <footer class="shell footer"><div><a class="brand footer-brand" href="#inicio"><?= icon('shield') ?><span>cerca.</span></a><p><?= $escape(Content::get('footer_tagline', 'Tecnología que acerca. Personas que cuidan.')) ?></p></div><div class="footer-service"><span><?= $c('ficha_footer_service') ?></span><?php if (preg_match('#^https?://#', Content::get('ficha_footer_url'))): ?><a href="<?= $c('ficha_footer_url') ?>" target="_blank" rel="noopener noreferrer">Conoce el proyecto <?= icon('arrow') ?></a><?php endif; ?></div></footer>
    <nav class="mobile-actions" aria-label="Contacto rápido"><a class="button button-lime" href="tel:<?= $escape($contact['phone']) ?>"><span><span class="fixed-action-label"><?= icon('phone') ?> Llamar a <?= $escape($contact['relationship']) ?></span><strong class="fixed-phone"><?= $escape($contact['phone_display']) ?></strong></span></a><a class="button mobile-whatsapp" href="<?= $escape($whatsapp($contact)) ?>" target="_blank" rel="noopener noreferrer"><?= icon('chat') ?> WhatsApp</a></nav>
</body>
</html>
