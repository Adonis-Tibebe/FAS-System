<?php
$title = 'Stations';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_once __DIR__ . '/../includes/validate.php';
require_role('admin');
$errors = [];
function save_station_photo(array $file, array &$errors): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $errors['photo'] = 'Photo upload failed.'; return null; }
    if ($file['size'] > 2 * 1024 * 1024) { $errors['photo'] = 'Photo must be 2MB or smaller.'; return null; }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) { $errors['photo'] = 'Use JPG, PNG, or WEBP.'; return null; }
    $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']);
    if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { $errors['photo'] = 'Uploaded file is not a real image.'; return null; }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/stations/' . $name);
    return 'uploads/stations/' . $name;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['station_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    required($errors, 'name', $name, 'Name');
    required($errors, 'address', $address, 'Address');
    if (!is_valid_phone($phone)) $errors['phone'] = 'Use an Ethiopian mobile phone format.';
    $photo = save_station_photo($_FILES['photo'] ?? [], $errors);
    if (!$errors) {
        if ($id > 0) {
            $sql = 'UPDATE stations SET name=?, address=?, phone=?, open_hours=?, is_active=?' . ($photo ? ', photo_path=?' : '') . ' WHERE station_id=?';
            $params = [$name, $address, $phone, trim($_POST['open_hours'] ?? ''), isset($_POST['is_active']) ? 1 : 0];
            if ($photo) $params[] = $photo;
            $params[] = $id;
            db()->prepare($sql)->execute($params);
            log_audit(current_user_id(), 'edit station', 'stations', $id, $name);
        } else {
            db()->prepare('INSERT INTO stations (name,address,phone,open_hours,photo_path,is_active) VALUES (?,?,?,?,?,1)')->execute([$name, $address, $phone, trim($_POST['open_hours'] ?? ''), $photo]);
            log_audit(current_user_id(), 'create station', 'stations', (int) db()->lastInsertId(), $name);
        }
        flash('Station saved.');
        redirect('/admin/stations.php');
    }
}
$stations = db()->query('SELECT * FROM stations ORDER BY name')->fetchAll();
?>
<h1>Stations</h1>
<?php foreach ($errors as $err): ?><p class="error"><?= e($err) ?></p><?php endforeach; ?>
<section class="panel"><h2>Add station</h2><form method="post" enctype="multipart/form-data" data-validate data-loading><?= csrf_field() ?><div class="form-grid"><div class="field"><label>Name</label><input name="name" required></div><div class="field"><label>Address</label><input name="address" required></div><div class="field"><label>Phone</label><input name="phone" placeholder="0911000000"></div><div class="field"><label>Open hours</label><input name="open_hours"></div><div class="field"><label>Photo</label><input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp"></div></div><button class="primary" data-loading-text="Creating...">Create station</button></form></section>
<input class="table-filter" data-table-filter="#stations-table" placeholder="Filter stations...">
<div class="table-wrap"><table id="stations-table" aria-label="Station management table"><thead><tr><th>Name</th><th>Address</th><th>Phone</th><th>Open</th><th>Active</th><th>Save</th></tr></thead><tbody>
<?php foreach ($stations as $s): ?><tr><form method="post" enctype="multipart/form-data" data-loading><?= csrf_field() ?><input type="hidden" name="station_id" value="<?= (int) $s['station_id'] ?>"><td><input name="name" value="<?= e($s['name']) ?>"></td><td><input name="address" value="<?= e($s['address']) ?>"></td><td><input name="phone" value="<?= e($s['phone']) ?>"></td><td><input name="open_hours" value="<?= e($s['open_hours']) ?>"></td><td><label class="switch"><input type="checkbox" name="is_active" <?= (int) $s['is_active'] ? 'checked' : '' ?>><span><?= e(active_label($s['is_active'])) ?></span></label><input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp"></td><td><button class="secondary" data-loading-text="Saving...">Save</button></td></form></tr><?php endforeach; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
