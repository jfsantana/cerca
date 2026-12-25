<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/templates/public/icons.php';

$alias = (string) ($_GET['d'] ?? 'terminos');
$code = Legal::PAGES[$alias] ?? null;
$doc = $code ? (Legal::current()[$code] ?? null) : null;
if (!$doc) { http_response_code(404); exit('No encontrado'); }

$title = $doc['title'];
$bodyClass = 'land';
require __DIR__ . '/templates/public/head.php'; ?>
<main class="shell narrow"><div class="form-card legal-doc" style="margin-top:36px">
<p><small class="muted"><?php foreach (Legal::PAGES as $a => $c): if (!isset(Legal::current()[$c])) { continue; } ?><a href="<?= e(Legal::url($c)) ?>" <?= $c === $code ? 'style="font-weight:700"' : '' ?>><?= e(Legal::current()[$c]['title']) ?></a><?= $a === array_key_last(Legal::PAGES) ? '' : ' · ' ?><?php endforeach; ?></small></p>
<h1><?= e($doc['title']) ?></h1>
<p><small class="muted">Versión <?= (int) $doc['version'] ?> · vigente desde el <?= e(date('d/m/Y', strtotime($doc['published_at']))) ?></small></p>
<?= Legal::html($doc['body']) ?>
</div></main>
<?php require __DIR__ . '/templates/public/footer.php';
