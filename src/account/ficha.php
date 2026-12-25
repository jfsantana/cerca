<?php
declare(strict_types=1);
$id = (int) ($_GET['id'] ?? 0);
$row = Db::one('SELECT * FROM profiles WHERE id = ? AND customer_id = ?', [$id, $customer['id']]);   // solo fichas propias
if (!$row) { redirect(account_url('dashboard')); }
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $contacts, $conds, $med, $errs] = ProfileService::validate($_POST);
    if (!$errs) {
        ProfileService::save($id, (int) $customer['id'], $data, $contacts, $conds, $med);   // no toca estado ni paquete
        Articles::syncRequests($id, array_map('intval', (array) ($_POST['articles'] ?? [])));
        $due = Articles::dueForProfile($id);
        flash('Ficha actualizada.' . ($due > 0 ? ' Tus artículos adicionales suman ' . money($due, 'USD') . ': verás el cobro en Mi cuenta.' : ''));
        redirect(account_url('dashboard'));
    }
}
$v = $_POST ? $_POST + ProfileService::formValues($id) : ProfileService::formValues($id);
if (!$_POST) {
    $v['articles'] = array_column(Db::all("SELECT article_type_id FROM article_requests WHERE profile_id = ? AND status = 'requested' UNION SELECT article_type_id FROM articles WHERE profile_id = ? AND status <> 'retired'", [$id, $id]), 'article_type_id');
}
$showArticles = true;
account_header('Editar ficha de ' . $row['short_name'], 'dashboard'); ?>
<?php if ($errs): ?><div class="err-box"><?php foreach ($errs as $e1): ?><div><?= e($e1) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="acc-card"><?= csrf_field() ?><?php require APP_ROOT . '/templates/profile_form.php'; ?>
<p class="muted">Los artículos que ya te asignamos o enviamos no se pueden quitar desde aquí; escríbenos si necesitas un cambio.</p>
<button class="btn-main">Guardar cambios</button> <a href="<?= e(account_url('dashboard')) ?>">Cancelar</a></form>
<?php account_footer();
