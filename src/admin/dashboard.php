<?php
declare(strict_types=1);
$s = [
    'Clientes' => Db::val('SELECT COUNT(*) FROM customers'),
    'Fichas activas' => Db::val("SELECT COUNT(*) FROM profiles WHERE status='active'"),
    'Fichas sin paquete' => Db::val('SELECT COUNT(*) FROM profiles WHERE subscription_id IS NULL'),
    'Artículos por asignar' => Db::val("SELECT COUNT(*) FROM article_requests WHERE status='requested'"),
    'Listos para enviar' => Db::val("SELECT COUNT(*) FROM articles WHERE status='assigned' AND shipment_id IS NULL"),
    'En espera por activación' => activation_count(),
    'Pagos por confirmar' => Db::val("SELECT COUNT(*) FROM payments WHERE status='pending'"),
    'Vencen en 30 días' => Db::val("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND ends_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"),
    'Notificaciones en cola' => Db::val("SELECT COUNT(*) FROM notifications WHERE status='pending'"),
];
$income = Db::all("SELECT currency, SUM(amount) t FROM payments WHERE status='confirmed' AND YEAR(paid_at)=YEAR(CURDATE()) GROUP BY currency");
$planWarn = Db::val("SELECT COUNT(*) FROM plans WHERE is_active=1 AND price=0");
$noPlan = !Db::val('SELECT COUNT(*) FROM plans WHERE is_active=1 AND price>0');
admin_header('Resumen', 'dashboard');
if ($noPlan && Auth::can('admin')): ?><div class="flash err">Aún no hay un plan activo con precio. Defínelo en <a href="<?= e(admin_url('plans')) ?>">Planes y precios</a> para abrir las inscripciones.</div><?php endif; ?>
<div class="grid"><?php foreach ($s as $k => $v): ?><div class="card stat"><b><?= (int) $v ?></b><span><?= e($k) ?></span></div><?php endforeach; ?>
<div class="card stat"><b><?= $income ? e(implode(' · ', array_map(fn ($r) => money($r['t'], $r['currency']), $income))) : '—' ?></b><span>Cobrado este año</span></div></div>
<h2>Últimos registros</h2>
<div class="tw"><table><tr><th>Ficha</th><th>Cliente</th><th>Estado</th><th>Fecha</th></tr>
<?php foreach (Db::all('SELECT p.id, p.full_name, p.status, p.created_at, c.full_name cn FROM profiles p JOIN customers c ON c.id=p.customer_id ORDER BY p.id DESC LIMIT 8') as $r): ?>
<tr><td><a href="<?= e(admin_url('profiles', ['id' => $r['id']])) ?>"><?= e($r['full_name']) ?></a></td><td><?= e($r['cn']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= e($r['created_at']) ?></td></tr>
<?php endforeach; ?></table></div>
<?php admin_footer();
