<?php
$title = 'Fuel Types';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['fuel_type_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $order = (int) ($_POST['display_order'] ?? 0);
    if ($name !== '') {
        if ($id > 0) {
            db()->prepare('UPDATE fuel_types SET name=?, display_order=?, is_active=? WHERE fuel_type_id=?')->execute([$name, $order, isset($_POST['is_active']) ? 1 : 0, $id]);
            log_audit(current_user_id(), 'edit fuel type', 'fuel_types', $id, $name);
        } else {
            db()->prepare('INSERT INTO fuel_types (name, display_order, is_active) VALUES (?, ?, 1)')->execute([$name, $order]);
            log_audit(current_user_id(), 'create fuel type', 'fuel_types', (int) db()->lastInsertId(), $name);
        }
        flash('Fuel type saved.');
        redirect('/admin/fuel_types.php');
    }
}
$types = db()->query('SELECT * FROM fuel_types ORDER BY display_order, name')->fetchAll();
?>
<h1>Fuel Types</h1>
<section class="panel"><form method="post" data-loading><?= csrf_field() ?><div class="form-grid"><div class="field"><label>Name</label><input name="name" required></div><div class="field"><label>Display order</label><input name="display_order" type="number" value="10"></div></div><button class="primary" data-loading-text="Adding...">Add fuel type</button></form></section>
<div class="table-wrap"><table aria-label="Fuel type lookup table"><thead><tr><th>Name</th><th>Order</th><th>Active</th><th>Save</th></tr></thead><tbody><?php foreach ($types as $t): ?><tr><form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="fuel_type_id" value="<?= (int) $t['fuel_type_id'] ?>"><td><input name="name" value="<?= e($t['name']) ?>"></td><td><input name="display_order" type="number" value="<?= (int) $t['display_order'] ?>"></td><td><label class="switch"><input type="checkbox" name="is_active" <?= (int) $t['is_active'] ? 'checked' : '' ?>><span><?= e(active_label($t['is_active'])) ?></span></label></td><td><button class="secondary" data-loading-text="Saving...">Save</button></td></form></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
