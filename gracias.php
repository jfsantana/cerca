<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/templates/public/icons.php';
$sids = array_map('intval', (array) ($_SESSION['registered']['sids'] ?? []));
$pre = (int) ($_SESSION['registered']['pre'] ?? 0);
if (!$sids && !$pre) { redirect(web_path('index.php')); }

// El registro queda EN ESPERA POR ACTIVACIÓN: aquí no se muestran datos de pago; el administrador los envía tras revisar.
$name = 'te damos las gracias';
$subs = [];
if ($sids) {
    $in = implode(',', array_fill(0, count($sids), '?'));
    $subs = Db::all("SELECT s.id, s.price, s.currency, pl.name plan, (SELECT GROUP_CONCAT(p.full_name SEPARATOR ', ') FROM profiles p WHERE p.subscription_id = s.id) fichas
                       FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.id IN ($in) ORDER BY s.id", $sids);
    $name = Notifier::vars($sids[0])['nombre'] ?? '';
}
$title = 'Registro recibido';
$wa = preg_replace('/\D/', '', Settings::get('support_whatsapp'));
require __DIR__ . '/templates/public/head.php'; ?>
<main class="shell narrow"><div class="form-card" style="margin-top:36px">
<h1><?= e(str_replace('{{nombre}}', $name, Content::get('reg_thanks_title'))) ?></h1>
<p><span class="chip chip-wait">En espera por activación</span></p>
<p style="margin-top:12px"><?= e(Content::get('reg_thanks_text')) ?></p>
<?php if ($subs): ?><h2>Lo que registraste</h2><ul><?php foreach ($subs as $s): ?><li><b><?= e($s['fichas']) ?></b> — <?= e($s['plan']) ?> · <?= e(money($s['price'], $s['currency'])) ?></li><?php endforeach; ?></ul>
<?php else: ?><p>Pre-registro de <?= (int) $pre ?> ficha<?= $pre > 1 ? 's' : '' ?>. Te contactaremos con el paquete que corresponde, su precio y las formas de pago.</p><?php endif; ?>
<h2>¿Qué sigue?</h2><p style="white-space:pre-line"><?= e(Content::get('reg_thanks_next')) ?></p>
<p class="muted">También te enviamos un correo con un enlace para entrar a «Mi cuenta» y ver el estado de tu registro.</p>
<?php if ($wa): ?><a class="cta" href="<?= e('https://wa.me/' . $wa . '?text=' . rawurlencode('Hola, acabo de registrarme en CERCA y quiero consultar el estado de mi activación.')) ?>" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a><?php endif; ?>
</div></main>
<?php require __DIR__ . '/templates/public/footer.php';
