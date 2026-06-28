<?php
$title = 'Settings';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($_POST['settings'] ?? [] as $key => $value) {
        db()->prepare('UPDATE system_settings SET setting_value=? WHERE setting_key=?')->execute([trim($value), $key]);
        log_audit(current_user_id(), 'edit setting', 'system_settings', 0, $key);
    }
    flash('Settings saved.');
    redirect('/admin/settings.php');
}
$settings = db()->query('SELECT * FROM system_settings ORDER BY setting_key')->fetchAll();
?>
<h1>System Settings</h1>
<form method="post" class="panel" data-loading><?= csrf_field() ?>
<?php foreach ($settings as $s): ?><div class="field"><label><?= e($s['setting_key']) ?></label><input name="settings[<?= e($s['setting_key']) ?>]" value="<?= e($s['setting_value']) ?>"><small><?= e($s['description']) ?></small></div><?php endforeach; ?>
<button class="primary" data-loading-text="Saving...">Save settings</button>
</form>
<?php include __DIR__ . '/../footer.php'; ?>
