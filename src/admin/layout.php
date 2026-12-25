<?php
declare(strict_types=1);

function admin_url(string $m, array $q = []): string
{
    return web_path('admin/index.php') . '?' . http_build_query(['m' => $m] + $q);
}

function admin_header(string $title, string $active = ''): void
{
    $u = Auth::user();
    $menu = [
        ['dashboard', 'Resumen', ['admin', 'editor', 'cobranza']],
        ['activations', 'Por activar', ['admin', 'cobranza']],
        ['customers', 'Clientes', ['admin', 'cobranza']],
        ['profiles', 'Fichas', ['admin', 'editor']],
        ['payments', 'Cobros y pagos', ['admin', 'cobranza']],
        ['articles', 'Artículos NFC', ['admin', 'editor']],
        ['shipments', 'Envíos', ['admin', 'cobranza']],
        ['notifications', 'Notificaciones', ['admin', 'cobranza']],
        ['messages', 'Mensajes de contacto', ['admin', 'editor', 'cobranza']],
        ['plans', 'Planes y precios', ['admin']],
        ['methods', 'Métodos de pago', ['admin']],
        ['templates', 'Plantillas de mensajes', ['admin']],
        ['content', 'Contenido', ['admin', 'editor']],
        ['photos', 'Fotos de la landing', ['admin', 'editor']],
        ['types', 'Tipos de ficha', ['admin']],
        ['catalogs', 'Condiciones y campos', ['admin', 'editor']],
        ['legal', 'Acuerdos legales', []],
        ['settings', 'Configuración', []],
        ['users', 'Administradores', []],
        ['audit', 'Bitácora', []],
    ];
    $f = flash();
    ?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title><?= e($title) ?> · Admin CERCA</title>
<link rel="stylesheet" href="<?= e(web_path('assets/css/admin.css')) ?>"><script src="<?= e(web_path('assets/js/profile-form.js')) ?>" defer></script><script src="<?= e(web_path('assets/js/guard.js')) ?>" defer></script></head>
<body>
<?php if ($u): ?>
<aside class="side"><a class="logo" href="<?= e(admin_url('dashboard')) ?>">cerca<span>.</span> <small>admin</small></a>
<nav><?php foreach ($menu as [$k, $label, $roles]): if (!Auth::can(...$roles)) { continue; } ?>
<a href="<?= e(admin_url($k)) ?>" class="<?= $k === $active ? 'on' : '' ?>"><?= e($label) ?><?php if ($k === 'activations' && ($nWait = activation_count())): ?> <span class="badge b-pending"><?= (int) $nWait ?></span><?php endif; ?></a>
<?php endforeach; ?></nav>
<div class="who"><?= e($u['full_name']) ?><br><small><?= e($u['role']) ?></small>
<form method="post" action="<?= e(admin_url('logout')) ?>"><?= csrf_field() ?><button class="link">Cerrar sesión</button></form></div></aside>
<?php endif; ?>
<main class="main"><h1><?= e($title) ?></h1>
<?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
}

/** Registros en espera por activación (paquetes sin pagar + fichas sin paquete). */
function activation_count(): int
{
    return (int) Db::val("SELECT COUNT(*) FROM subscriptions WHERE status = 'pending'") + (int) Db::val("SELECT COUNT(*) FROM profiles WHERE subscription_id IS NULL AND status IN ('draft','pending_review')");
}

function admin_footer(): void
{
    echo '</main></body></html>';
}

/** Selector de estado con etiquetas en español. */
function status_badge(string $s): string
{
    $labels = [
        'pending' => 'Pendiente', 'confirmed' => 'Confirmado', 'rejected' => 'Rechazado', 'refunded' => 'Reembolsado',
        'active' => 'Activo', 'grace' => 'En gracia', 'expired' => 'Vencido', 'cancelled' => 'Cancelado',
        'draft' => 'Borrador', 'pending_review' => 'En espera por activación', 'suspended' => 'Suspendida',
        'sent' => 'Enviado', 'failed' => 'Falló', 'blocked' => 'Bloqueado',
    ];
    return '<span class="badge b-' . e($s) . '">' . e($labels[$s] ?? $s) . '</span>';
}
