<?php
$title = 'Manage Users';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_once __DIR__ . '/../includes/validate.php';
require_role('admin');
$roles = db()->query('SELECT * FROM roles ORDER BY role_id')->fetchAll();
$stations = db()->query('SELECT * FROM stations ORDER BY name')->fetchAll();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['user_id'] ?? 0);
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role_id = (int) ($_POST['role_id'] ?? 0);
    $station_id = ($_POST['station_id'] ?? '') === '' ? null : (int) $_POST['station_id'];
    required($errors, 'full_name', $name, 'Full name');
    if (!is_valid_email($email)) $errors['email'] = 'Valid email required.';
    if (!in_array($role_id, array_map(fn($r) => (int) $r['role_id'], $roles), true)) $errors['role'] = 'Valid role required.';
    if ($id === 0 && !is_valid_password($_POST['password'] ?? '')) $errors['password'] = 'Password needs at least 8 characters.';
    if (!$errors) {
        if ($id > 0) {
            db()->prepare('UPDATE users SET full_name=?, email=?, role_id=?, station_id=?, is_active=? WHERE user_id=?')->execute([$name, $email, $role_id, $station_id, isset($_POST['is_active']) ? 1 : 0, $id]);
            log_audit(current_user_id(), 'edit user', 'users', $id, $email);
        } else {
            db()->prepare('INSERT INTO users (full_name,email,password_hash,role_id,station_id,is_active) VALUES (?,?,?,?,?,1)')->execute([$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $role_id, $station_id]);
            log_audit(current_user_id(), 'create user', 'users', (int) db()->lastInsertId(), $email);
        }
        flash('User saved.');
        redirect('/admin/users.php');
    }
}
$users = db()->query('SELECT u.*, r.role_name, s.name station_name FROM users u JOIN roles r ON r.role_id=u.role_id LEFT JOIN stations s ON s.station_id=u.station_id ORDER BY u.created_at DESC')->fetchAll();
?>
<h1>Users</h1>
<?php foreach ($errors as $err): ?><p class="error"><?= e($err) ?></p><?php endforeach; ?>
<section class="panel"><h2>Create user</h2><form method="post" data-validate data-loading><?= csrf_field() ?><div class="form-grid"><div class="field"><label>Name</label><input name="full_name" required></div><div class="field"><label>Email</label><input name="email" type="email" required></div><div class="field"><label>Password</label><input name="password" type="password" required data-minlength="8"></div><div class="field"><label>Role</label><select name="role_id"><?php foreach ($roles as $r): ?><option value="<?= (int) $r['role_id'] ?>"><?= e($r['role_name']) ?></option><?php endforeach; ?></select></div><div class="field"><label>Station</label><select name="station_id"><option value="">None/admin</option><?php foreach ($stations as $s): ?><option value="<?= (int) $s['station_id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div></div><button class="primary" data-loading-text="Creating...">Create user</button></form></section>
<div class="table-wrap"><table aria-label="User accounts"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Station</th><th>Active</th><th>Save</th></tr></thead><tbody><?php foreach ($users as $u): ?><tr><form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>"><td><input name="full_name" value="<?= e($u['full_name']) ?>"></td><td><input name="email" value="<?= e($u['email']) ?>"></td><td><select name="role_id"><?php foreach ($roles as $r): ?><option value="<?= (int) $r['role_id'] ?>" <?= (int) $u['role_id'] === (int) $r['role_id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option><?php endforeach; ?></select></td><td><select name="station_id"><option value="">None/admin</option><?php foreach ($stations as $s): ?><option value="<?= (int) $s['station_id'] ?>" <?= (int) ($u['station_id'] ?? 0) === (int) $s['station_id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></td><td><label class="switch"><input type="checkbox" name="is_active" <?= (int) $u['is_active'] ? 'checked' : '' ?>><span><?= e(active_label($u['is_active'])) ?></span></label></td><td><button class="secondary" data-loading-text="Saving...">Save</button></td></form></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
