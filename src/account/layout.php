<?php
declare(strict_types=1);

function account_url(string $m, array $q = []): string
{
    return web_path('cuenta/index.php') . '?' . http_build_query(['m' => $m] + $q);
}

function account_header(string $title, string $active = ''): void
{
    $u = CustomerAuth::user();
    $siteName = Settings::get('site_name', 'CERCA');
    $f = flash(); ?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<meta name="theme-color" content="#193e3c"><title><?= e($title) ?> · <?= e($siteName) ?></title>
<link rel="stylesheet" href="<?= e(web_path('assets/css/ficha.css')) ?>"><link rel="stylesheet" href="<?= e(web_path('assets/css/public.css')) ?>">
<script src="<?= e(web_path('assets/js/profile-form.js')) ?>" defer></script><script src="<?= e(web_path('assets/js/guard.js')) ?>" defer></script></head><body>
<header class="site-header"><div class="shell header-inner"><a class="brand" href="<?= e(account_url('dashboard')) ?>"><?= icon('shield') ?><span>cerca<span class="brand-dot">.</span></span></a>
<?php if ($u): ?><nav aria-label="Cuenta"><?php foreach (['dashboard' => 'Mi cuenta', 'direccion' => 'Dirección de envío', 'perfil' => 'Mis datos'] as $k => $l): ?><a href="<?= e(account_url($k)) ?>" <?= $k === $active ? 'style="color:var(--lime)"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
<form method="post" action="<?= e(account_url('logout')) ?>" style="display:inline"><?= csrf_field() ?><button class="link-del" style="color:#fff">Salir</button></form></nav><?php endif; ?></div></header>
<main class="shell narrow"><h1 style="margin-top:32px"><?= e($title) ?></h1>
<?php if ($f): ?><div class="<?= $f['type'] === 'ok' ? 'ok-box' : 'err-box' ?>" role="status"><?= e($f['msg']) ?></div><?php endif;
}

function account_footer(): void
{
    echo '</main></body></html>';
}

function account_status(string $s): string
{
    $l = ['active' => ['Activa', 'ok'], 'pending_review' => ['En espera por activación', 'wait'], 'draft' => ['Borrador', 'wait'], 'suspended' => ['Suspendida', 'bad'], 'expired' => ['Vencida', 'bad'],
          'pending' => ['Pendiente de pago', 'wait'], 'grace' => ['En gracia', 'wait'], 'cancelled' => ['Cancelado', 'bad'],
          'stock' => ['En preparación', 'wait'], 'assigned' => ['Preparado', 'wait'], 'shipped' => ['Enviado', 'ok'], 'delivered' => ['Entregado', 'ok'], 'retired' => ['Retirado', 'bad'],
          'prepared' => ['Preparado', 'wait'], 'returned' => ['Devuelto', 'bad'], 'confirmed' => ['Pagado', 'ok'], 'rejected' => ['Rechazado', 'bad']][$s] ?? [$s, 'wait'];
    return '<span class="chip chip-' . $l[1] . '">' . e($l[0]) . '</span>';
}
