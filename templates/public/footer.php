<?php declare(strict_types=1);
$companyUrl = Settings::get('company_url', 'https://venecode.com');
$companyName = Settings::get('company_name', 'Venecode');
?>
<footer class="shell"><div class="land-footer glass"><div><a class="brand" href="<?= e(web_path('index.php')) ?>"><?= icon('shield') ?><span>cerca<span class="brand-dot">.</span></span></a>
<p><?= e(Content::get('footer_tagline')) ?></p>
<p><?= e(Content::get('land_company_note')) ?> <?php if (preg_match('#^https?://#', $companyUrl)): ?><a href="<?= e($companyUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($companyName) ?> ↗</a><?php endif; ?></p></div>
<p><a href="<?= e(web_path('index.php#contacto')) ?>">Contacto</a> · <a href="<?= e(web_path('cuenta/')) ?>">Mi cuenta</a> · <a href="<?= e(web_path('registro.php')) ?>">Registrar una ficha</a><?php $ig = Settings::get('instagram_url'); if (preg_match('#^https://(www\.)?instagram\.com/#', $ig)): ?> · <a class="ig-link" href="<?= e($ig) ?>" target="_blank" rel="noopener noreferrer"><?= icon('instagram') ?> Síguenos en Instagram</a><?php endif; ?></p>
<p class="muted"><small><?php foreach (Legal::PAGES as $_a => $_c): if (isset(Legal::current()[$_c])): ?><a href="<?= e(Legal::url($_c)) ?>"><?= e(Legal::current()[$_c]['title']) ?></a> · <?php endif; endforeach; ?>© <?= date('Y') ?> <?= e($companyName) ?></small></p></div></footer>
</body></html>
