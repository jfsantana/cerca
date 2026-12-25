<?php declare(strict_types=1);
$siteName = Settings::get('site_name', 'cerca.');
$bodyClass = $bodyClass ?? 'land';
$onHome = $onHome ?? false;
$anchor = static fn (string $a): string => e($onHome ? $a : web_path('index.php') . $a);
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#193e3c"><title><?= e($title ?? $siteName) ?> · <?= e($siteName) ?></title>
<?php if (!empty($metaDescription)): ?><meta name="description" content="<?= e($metaDescription) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(web_path('assets/css/ficha.css')) ?>"><link rel="stylesheet" href="<?= e(web_path('assets/css/public.css')) ?>"><link rel="stylesheet" href="<?= e(web_path('assets/css/landing.css')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/css/landing.css') ?>">
<script src="<?= e(web_path('assets/js/guard.js')) ?>" defer></script><script src="<?= e(web_path('assets/js/profile-form.js')) ?>" defer></script><script src="<?= e(web_path('assets/js/landing.js')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/js/landing.js') ?>" defer></script></head>
<body class="<?= e($bodyClass) ?>">
<header class="site-header"><div class="shell header-inner"><a class="brand" href="<?= e(web_path('index.php')) ?>"><?= icon('shield') ?><span>cerca<span class="brand-dot">.</span></span></a>
<nav aria-label="Navegación principal"><a href="<?= $anchor('#beneficios') ?>">Beneficios</a><a href="<?= $anchor('#como-funciona') ?>">Cómo funciona</a><a href="<?= $anchor('#planes') ?>">Paquetes</a><a href="<?= $anchor('#preguntas') ?>">Preguntas</a><a href="<?= $anchor('#contacto') ?>">Contacto</a><a class="nav-keep" href="<?= e(web_path('cuenta/')) ?>">Mi cuenta</a><a class="nav-cta" href="<?= e(web_path('registro.php')) ?>">Registrar</a></nav>
<details class="m-menu"><summary aria-label="Abrir el menú"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary>
<div class="m-menu-panel"><a href="<?= $anchor('#beneficios') ?>">Beneficios</a><a href="<?= $anchor('#como-funciona') ?>">Cómo funciona</a><a href="<?= $anchor('#planes') ?>">Paquetes</a><a href="<?= $anchor('#preguntas') ?>">Preguntas</a><a href="<?= $anchor('#contacto') ?>">Contacto</a><a href="<?= e(web_path('cuenta/')) ?>">Mi cuenta</a></div></details></div></header>
