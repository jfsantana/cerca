<?php
declare(strict_types=1);
$me = Auth::user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id'); $do = post('do');
    $roles = ['superadmin', 'admin', 'editor', 'cobranza'];
    if ($do === 'save') {
        $pass = (string) ($_POST['password'] ?? '');
        $role = in_array(post('role'), $roles, true) ? post('role') : 'editor';
        if ($id && $id === (int) $me['id']) { $role = 'superadmin'; }   // no auto-degradarse
        $d = ['full_name' => post('full_name'), 'email' => post('email') ?: null, 'role' => $role, 'is_active' => isset($_POST['is_active']) || $id === (int) $me['id'] ? 1 : 0];
        if ($pass !== '') {
            if (strlen($pass) < 10) { flash('La clave debe tener al menos 10 caracteres.', 'err'); redirect(admin_url('users')); }
            $d['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        try {
            if ($id) { Db::update('admin_users', $d, 'id = ?', [$id]); }
            else {
                if ($pass === '' || !preg_match('/^[a-z0-9._-]{3,40}$/', post('username'))) { flash('Usuario (a-z, 0-9) y clave son obligatorios.', 'err'); redirect(admin_url('users')); }
                $id = Db::insert('admin_users', $d + ['username' => post('username')]);
            }
            Auth::audit('user.save', 'admin_users', $id);
            flash('Administrador guardado.');
        } catch (PDOException) { flash('Ese usuario ya existe.', 'err'); }
    } elseif ($do === 'delete' && $id && $id !== (int) $me['id']) {
        Db::run('DELETE FROM admin_users WHERE id = ?', [$id]);
        Auth::audit('user.delete', 'admin_users', $id);
        flash('Administrador eliminado.');
    }
    redirect(admin_url('users'));
}
admin_header('Administradores', 'users'); ?>
<p class="muted">Roles: <b>superadmin</b> (todo) · <b>admin</b> (todo salvo configuración y usuarios) · <b>editor</b> (contenido y fichas) · <b>cobranza</b> (clientes, pagos y notificaciones). Dejar la clave vacía conserva la actual.</p>
<?php foreach (array_merge(Db::all('SELECT * FROM admin_users ORDER BY id'), [['id' => 0, 'username' => '', 'full_name' => '', 'email' => '', 'role' => 'editor', 'is_active' => 1, 'last_login_at' => null]]) as $u): ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="do" value="save">
<div class="row"><div><label><?= $u['id'] ? 'Usuario' : 'Nuevo usuario' ?></label><input name="username" value="<?= e($u['username']) ?>" <?= $u['id'] ? 'disabled' : '' ?>></div>
<div><label>Nombre</label><input name="full_name" value="<?= e($u['full_name']) ?>" required></div><div><label>Correo</label><input type="email" name="email" value="<?= e($u['email']) ?>"></div>
<div><label>Rol</label><select name="role"><?php foreach (['superadmin', 'admin', 'editor', 'cobranza'] as $r): ?><option <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></div>
<div><label>Nueva clave (mín. 10)</label><input type="password" name="password" autocomplete="new-password"></div></div>
<label class="chk"><input type="checkbox" name="is_active" <?= $u['is_active'] ? 'checked' : '' ?>> Activo</label>
<p class="actions"><button class="btn sm">Guardar</button><?php if ($u['id'] && (int) $u['id'] !== (int) $me['id']): ?><button class="btn sm bad" name="do" value="delete" data-confirm="¿Eliminar?">Eliminar</button><?php endif; ?> <small class="muted"><?= $u['last_login_at'] ? 'Último acceso: ' . e($u['last_login_at']) : '' ?></small></p></form>
<?php endforeach; admin_footer();
