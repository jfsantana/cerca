<?php
declare(strict_types=1);
$cid = (int) $customer['id'];
$wa = preg_replace('/\D/', '', Settings::get('support_whatsapp'));
$profiles = Db::all('SELECT p.*, pt.name tname FROM profiles p JOIN profile_types pt ON pt.id = p.type_id WHERE p.customer_id = ? ORDER BY p.id', [$cid]);
$pending = Db::all("SELECT pay.*, pl.name plan FROM payments pay JOIN subscriptions s ON s.id = pay.subscription_id JOIN plans pl ON pl.id = s.plan_id WHERE pay.customer_id = ? AND pay.status = 'pending' AND pay.amount > 0 AND (s.payment_sent_at IS NOT NULL OR s.status <> 'pending') ORDER BY pay.id", [$cid]);
$waiting = (int) Db::val("SELECT COUNT(*) FROM subscriptions WHERE customer_id = ? AND status = 'pending' AND payment_sent_at IS NULL", [$cid]) + (int) Db::val("SELECT COUNT(*) FROM profiles WHERE customer_id = ? AND subscription_id IS NULL AND status IN ('draft','pending_review')", [$cid]);
$methods = $pending ? Db::all('SELECT name, instructions FROM payment_methods WHERE is_active = 1 ORDER BY sort_order') : [];
account_header('Hola, ' . explode(' ', trim($customer['full_name']))[0], 'dashboard'); ?>
<p class="muted"><?= e(Content::get('account_welcome')) ?></p>

<?php if ($waiting): ?><div class="acc-card" style="border-color:#e6c76c"><h2>En espera por activación</h2><p><?= e(Content::get('acc_wait_text')) ?></p></div><?php endif; ?>
<?php if ($pending): ?><div class="acc-card" style="border-color:#e6c76c"><h2>Pagos pendientes</h2>
<?php foreach ($pending as $p): ?><p><b><?= e(money($p['amount'], $p['currency'])) ?></b> · <?= $p['kind'] === 'articles' ? e($p['description'] ?: 'Artículos adicionales') : e($p['plan']) ?></p><?php endforeach; ?>
<p><b>Formas de pago</b></p><ul><?php foreach ($methods as $m): ?><li><b><?= e($m['name']) ?></b><?= $m['instructions'] ? ': ' . e($m['instructions']) : '' ?></li><?php endforeach; ?></ul>
<?php if ($wa): ?><a class="btn-main" target="_blank" rel="noopener" href="<?= e('https://wa.me/' . $wa . '?text=' . rawurlencode('Hola, te envío el comprobante de pago de mi cuenta CERCA (' . $customer['email'] . ').')) ?>">Enviar comprobante por WhatsApp</a><?php endif; ?></div><?php endif; ?>

<h2 style="margin-top:28px">Mis fichas</h2>
<?php if (!$profiles): ?><p class="muted">Aún no tienes fichas registradas.</p><?php endif;
foreach ($profiles as $p): $units = Db::all('SELECT a.status, t.name FROM articles a JOIN article_types t ON t.id = a.article_type_id WHERE a.profile_id = ? AND a.status <> \'retired\' ORDER BY a.id', [$p['id']]);
    $reqs = Db::all("SELECT t.name FROM article_requests r JOIN article_types t ON t.id = r.article_type_id WHERE r.profile_id = ? AND r.status = 'requested'", [$p['id']]); ?>
<div class="acc-card"><h2><?= e($p['full_name']) ?> <?= account_status($p['status']) ?></h2><p class="muted"><?= e($p['tname']) ?></p>
<?php if ($p['status'] === 'active'): ?><p>Ficha pública: <a href="<?= e(base_url('f/' . $p['public_token'])) ?>" target="_blank" rel="noopener"><?= e(base_url('f/' . $p['public_token'])) ?></a></p>
<?php else: ?><p class="muted"><?= e(Content::get('acc_wait_text')) ?></p><?php endif; ?>
<p><b>Artículos:</b>
<?php if (!$units && !$reqs): ?> ninguno elegido todavía.<?php endif; ?>
<?php foreach ($units as $u): ?> <?= e($u['name']) ?> <?= account_status($u['status']) ?> · <?php endforeach; ?>
<?php foreach ($reqs as $r): ?> <?= e($r['name']) ?> <span class="chip chip-wait">Solicitado</span> · <?php endforeach; ?></p>
<a class="btn-main" href="<?= e(account_url('ficha', ['id' => $p['id']])) ?>">Editar ficha y artículos</a></div>
<?php endforeach; ?>

<?php $subs = Db::all('SELECT s.*, pl.name plan, pl.max_profiles FROM subscriptions s JOIN plans pl ON pl.id = s.plan_id WHERE s.customer_id = ? ORDER BY s.id', [$cid]); if ($subs): ?>
<h2>Mis paquetes</h2><div class="acc-card"><?php foreach ($subs as $s): ?><p><b><?= e($s['plan']) ?></b> · <?= e(money($s['price'], $s['currency'])) ?> · <?= account_status($s['status']) ?><?= $s['ends_at'] ? ' · vence ' . e(date('d/m/Y', strtotime($s['ends_at']))) : '' ?></p><?php endforeach; ?></div><?php endif; ?>

<?php $ships = Db::all('SELECT * FROM shipments WHERE customer_id = ? AND status <> \'cancelled\' ORDER BY id DESC', [$cid]); if ($ships): ?>
<h2>Mis envíos</h2><?php foreach ($ships as $s): ?><div class="acc-card"><p><?= account_status($s['status']) ?> <?= $s['carrier'] || $s['tracking'] ? ' · ' . e(trim($s['carrier'] . ' · guía ' . $s['tracking'], ' ·')) : '' ?></p>
<p class="muted"><?= e(implode(', ', array_column(Db::all('SELECT t.name FROM articles a JOIN article_types t ON t.id = a.article_type_id WHERE a.shipment_id = ?', [$s['id']]), 'name'))) ?> → <?= e(str_replace("\n", ', ', $s['ship_to'])) ?></p></div><?php endforeach; endif; ?>

<?php $ad = Articles::defaultAddress($cid); ?>
<h2>Dirección de envío</h2><div class="acc-card"><?php if ($ad): ?><p style="white-space:pre-line"><?= e(Articles::addressText($ad)) ?></p><?php else: ?><p class="muted">Aún no registraste una dirección.</p><?php endif; ?>
<a class="btn-main" href="<?= e(account_url('direccion')) ?>"><?= $ad ? 'Cambiar dirección' : 'Agregar dirección' ?></a></div>
<?php account_footer();
