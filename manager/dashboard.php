<?php
$title = 'Manager Dashboard';
$current_page = 'manager';
require_once __DIR__ . '/../header.php';
require_role('manager');
$station_id = (int) $_SESSION['station_id'];
$counts = db()->prepare("SELECT
  SUM(status='open') open_count,
  SUM(status='resolved') resolved_count,
  SUM(status='dismissed') dismissed_count
  FROM reports WHERE station_id = ?");
$counts->execute([$station_id]);
$counts = $counts->fetch();
$staff = db()->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id = u.role_id WHERE r.role_name = 'staff' AND u.station_id = ? AND u.is_active = 1");
$staff->execute([$station_id]);
?>
<h1>Manager Dashboard</h1>
<section class="metrics">
  <div class="panel metric"><span>Open reports</span><strong><?= (int) $counts['open_count'] ?></strong></div>
  <div class="panel metric"><span>Resolved reports</span><strong><?= (int) $counts['resolved_count'] ?></strong></div>
  <div class="panel metric"><span>Active staff</span><strong><?= (int) $staff->fetchColumn() ?></strong></div>
</section>
<p class="actions"><a class="btn primary" href="<?= APP_BASE ?>/staff/update.php">Update stock</a><a class="btn secondary" href="<?= APP_BASE ?>/manager/reports.php">Resolve reports</a><a class="btn secondary" href="<?= APP_BASE ?>/manager/staff_manage.php">Manage staff</a></p>
<?php include __DIR__ . '/../footer.php'; ?>
