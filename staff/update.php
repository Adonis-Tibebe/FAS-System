<?php
$title = 'Update Fuel Stock';
$current_page = 'staff';
require_once __DIR__ . '/../header.php';
require_role('staff', 'manager', 'admin');
$statuses = fuel_status_options();
$station_id = $_SESSION['role'] === 'admin' ? (int) ($_GET['station_id'] ?? $_POST['station_id'] ?? 0) : (int) $_SESSION['station_id'];
require_own_station($station_id);
if ($station_id <= 0) { include __DIR__ . '/../404.php'; exit; }
$stationStmt = db()->prepare('SELECT * FROM stations WHERE station_id = ?');
$stationStmt->execute([$station_id]);
$station = $stationStmt->fetch();
$fuelTypes = db()->query('SELECT * FROM fuel_types WHERE is_active = 1 ORDER BY display_order')->fetchAll();
$currentStmt = db()->prepare('SELECT fuel_type_id, availability_status FROM fuel_status WHERE station_id = ?');
$currentStmt->execute([$station_id]);
$current = array_column($currentStmt->fetchAll(), 'availability_status', 'fuel_type_id');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $submitted = $_POST['status'] ?? [];
    foreach ($fuelTypes as $fuel) {
        $fid = (int) $fuel['fuel_type_id'];
        if (!isset($submitted[$fid]) || !in_array($submitted[$fid], $statuses, true)) {
            $errors['status'] = 'Every fuel type must have a valid status.';
        }
    }
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            foreach ($fuelTypes as $fuel) {
                $fid = (int) $fuel['fuel_type_id'];
                $new = $submitted[$fid];
                if (($current[$fid] ?? null) === $new) continue;
                $up = $pdo->prepare('INSERT INTO fuel_status (station_id, fuel_type_id, availability_status, last_updated, updated_by) VALUES (?, ?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE availability_status = VALUES(availability_status), last_updated = NOW(), updated_by = VALUES(updated_by)');
                $up->execute([$station_id, $fid, $new, current_user_id()]);
                $hist = $pdo->prepare('INSERT INTO fuel_status_history (station_id, fuel_type_id, availability_status, changed_by) VALUES (?, ?, ?, ?)');
                $hist->execute([$station_id, $fid, $new, current_user_id()]);
            }
            log_audit(current_user_id(), 'update fuel stock', 'stations', $station_id, 'Bulk stock update');
            $pdo->commit();
            flash('Fuel stock updated.');
            redirect('/staff/dashboard.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['status'] = 'Update failed. Please try again.';
        }
    }
}
?>
<section>
  <p class="page-kicker">Staff &middot; Own station</p>
  <div class="page-title-row">
    <div>
      <h1>Update fuel availability</h1>
      <p class="muted">Set the current stock status for each fuel type sold at <?= e($station['name']) ?>. Changes appear on the public listing immediately.</p>
    </div>
    <a class="btn outline" href="<?= APP_BASE ?>/staff/dashboard.php">Back to dashboard</a>
  </div>
  <?php if (isset($errors['status'])): ?><p class="error"><?= e($errors['status']) ?></p><?php endif; ?>
  <form class="panel" method="post" data-loading>
    <?= csrf_field() ?><input type="hidden" name="station_id" value="<?= $station_id ?>">
    <div class="panel-header">
      <h2>Current fuel status</h2>
      <span class="muted">Station ID: <?= e($station['station_code'] ?? ('ST-' . $station_id)) ?></span>
    </div>
    <div class="table-wrap"><table aria-label="Bulk update fuel availability"><thead><tr><th>Fuel Type</th><th>Availability</th></tr></thead><tbody>
      <?php foreach ($fuelTypes as $fuel): $fid = (int) $fuel['fuel_type_id']; $now = $current[$fid] ?? 'Out of Stock'; ?>
        <tr data-status="<?= e($now) ?>">
          <td>
            <strong><?= e($fuel['name']) ?></strong><br>
            <span class="status-pill <?= e(status_class($now)) ?>"><?= e($now) ?></span>
          </td>
          <td>
            <div class="status-options" role="radiogroup" aria-label="<?= e($fuel['name']) ?> status">
              <?php foreach ($statuses as $s): $optionClass = $s === 'Available' ? 'available' : ($s === 'Low Stock' ? 'low' : 'out'); ?>
                <label class="status-option <?= e($optionClass) ?>">
                  <input type="radio" name="status[<?= $fid ?>]" value="<?= e($s) ?>" <?= ($now === $s) ? 'checked' : '' ?>>
                  <span><?= e($s) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="notice">Saving a changed status updates the public listing and records the change in the station history.</p>
    <p class="actions"><a class="btn outline" href="<?= APP_BASE ?>/staff/dashboard.php">Cancel</a><button class="primary" type="submit" data-loading-text="Saving...">Save changes</button></p>
  </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
