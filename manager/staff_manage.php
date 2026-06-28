<?php
$title = 'Manage Staff';
$current_page = 'manager';
require_once __DIR__ . '/../header.php';
require_once __DIR__ . '/../includes/validate.php';
require_role('manager');
$station_id = (int) $_SESSION['station_id'];
$staff_role = (int) db()->query("SELECT role_id FROM roles WHERE role_name = 'staff'")->fetchColumn();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        required($errors, 'full_name', $name, 'Full name');
        if (!is_valid_email($email)) $errors['email'] = 'Use a valid email.';
        if ($id === 0 && !is_valid_password($_POST['password'] ?? '')) $errors['password'] = 'Password must be at least 8 characters.';
        if (!$errors) {
            if ($id > 0) {
                $own = db()->prepare("SELECT user_id FROM users WHERE user_id = ? AND station_id = ? AND role_id = ?");
                $own->execute([$id, $station_id, $staff_role]);
                if (!$own->fetch()) { http_response_code(403); exit('Not allowed'); }
                db()->prepare('UPDATE users SET full_name = ?, email = ?, is_active = ? WHERE user_id = ?')->execute([$name, $email, isset($_POST['is_active']) ? 1 : 0, $id]);
                log_audit(current_user_id(), 'edit staff', 'users', $id, $email);
            } else {
                db()->prepare('INSERT INTO users (full_name, email, password_hash, role_id, station_id, is_active) VALUES (?, ?, ?, ?, ?, 1)')->execute([$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $staff_role, $station_id]);
                log_audit(current_user_id(), 'create staff', 'users', (int) db()->lastInsertId(), $email);
            }
            flash('Staff account saved.');
            redirect('/manager/staff_manage.php');
        }
    }
}
$staff = db()->prepare("SELECT * FROM users WHERE station_id = ? AND role_id = ? ORDER BY full_name");
$staff->execute([$station_id, $staff_role]);
?>
<h1>Manage Staff Accounts</h1>
<section class="panel">
  <h2>Add staff member</h2>
  <form method="post" data-validate data-loading><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="form-grid"><div class="field"><label>Full name</label><input name="full_name" required></div><div class="field"><label>Email</label><input name="email" type="email" required></div></div>
    <div class="field"><label>Temporary password</label><input name="password" type="password" required data-minlength="8"></div>
    <button class="primary" data-loading-text="Creating...">Create staff</button>
  </form>
</section>
<div class="table-wrap"><table aria-label="Staff accounts at this station"><thead><tr><th>Name</th><th>Email</th><th>Active</th><th>Save</th></tr></thead><tbody>
<?php foreach ($staff as $u): ?><tr><form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>"><td><input name="full_name" value="<?= e($u['full_name']) ?>"></td><td><input name="email" value="<?= e($u['email']) ?>"></td><td><label class="switch"><input type="checkbox" name="is_active" <?= (int) $u['is_active'] === 1 ? 'checked' : '' ?>><span><?= e(active_label($u['is_active'])) ?></span></label></td><td><button class="secondary" data-loading-text="Saving...">Save</button></td></form></tr><?php endforeach; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
