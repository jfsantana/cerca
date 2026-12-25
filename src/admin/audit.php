<?php
declare(strict_types=1);
admin_header('Bitácora', 'audit'); ?>
<div class="tw"><table><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Detalle</th><th>IP</th></tr>
<?php foreach (Db::all('SELECT l.*, a.username FROM audit_log l LEFT JOIN admin_users a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 300') as $r): ?>
<tr><td><?= e($r['created_at']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['action']) ?></td><td><?= e($r['entity'] . ($r['entity_id'] ? ' #' . $r['entity_id'] : '')) ?></td><td><?= e($r['detail']) ?></td><td><?= e($r['ip']) ?></td></tr>
<?php endforeach; ?></table></div><?php admin_footer();
