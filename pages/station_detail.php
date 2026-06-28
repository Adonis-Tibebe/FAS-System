<?php
$title = 'Station Detail';
$current_page = 'find';
require_once __DIR__ . '/../header.php';
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM stations WHERE station_id = ? AND is_active = 1');
$stmt->execute([$id]);
$station = $stmt->fetch();
if (!$station) {
    http_response_code(404);
    echo '<section class="empty-state"><span class="empty-icon">404</span><h1>Station not found</h1><p class="muted">This station may have been removed or deactivated.</p><a class="btn primary" href="' . APP_BASE . '/pages/index.php">Back to search</a></section>';
    include __DIR__ . '/../footer.php';
    exit;
}
$stock = db()->prepare('SELECT ft.name, fs.* FROM fuel_types ft LEFT JOIN fuel_status fs ON fs.fuel_type_id = ft.fuel_type_id AND fs.station_id = ? WHERE ft.is_active = 1 ORDER BY ft.display_order');
$stock->execute([$id]);
$rows = $stock->fetchAll();
$available = 0; $low = 0; $out = 0;
foreach ($rows as $row) {
    $st = $row['availability_status'] ?? 'Out of Stock';
    if ($st === 'Available') $available++;
    if ($st === 'Low Stock') $low++;
    if ($st === 'Out of Stock') $out++;
}
$overall = overall_status($available, $low, $out);
$history = db()->prepare('SELECT h.changed_at, ft.name, h.availability_status, u.full_name FROM fuel_status_history h JOIN fuel_types ft ON ft.fuel_type_id = h.fuel_type_id LEFT JOIN users u ON u.user_id = h.changed_by WHERE h.station_id = ? AND h.changed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY h.changed_at DESC');
$history->execute([$id]);
?>
<section class="panel">
  <p><a href="<?= APP_BASE ?>/pages/index.php">Back to all stations</a></p>
  <div class="detail-title">
    <h1><?= e($station['name']) ?></h1>
    <span class="status-pill <?= e(status_class($overall)) ?>"><?= e($overall) ?></span>
  </div>
  <div class="info-grid">
    <div class="info-box"><small>Address</small><?= e($station['address']) ?></div>
    <div class="info-box"><small>Open hours</small><?= e($station['open_hours']) ?></div>
    <div class="info-box"><small>Phone</small><?= e($station['phone']) ?></div>
  </div>
  <div class="actions"><a class="btn outline" href="<?= APP_BASE ?>/pages/report.php?station_id=<?= $id ?>">Report a problem</a></div>
</section>
<h2>Current Stock</h2>
<div class="table-wrap"><table aria-label="Current stock by fuel type"><thead><tr><th>Fuel Type</th><th>Status</th><th>Last Updated</th></tr></thead><tbody>
<?php foreach ($rows as $row): $st = $row['availability_status'] ?? 'Out of Stock'; ?>
<tr data-status="<?= e($st) ?>"><td><?= e($row['name']) ?></td><td><span class="status-pill <?= e(status_class($st)) ?>"><?= e($st) ?></span></td><td><?= e(relative_time($row['last_updated'] ?? null)) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p><button type="button" class="disclosure" data-disclosure="#history">7-day history </button></p>
<div id="history" hidden class="table-wrap"><table aria-label="Seven day fuel status history"><thead><tr><th>Date</th><th>Fuel</th><th>Status</th><th>Changed By</th></tr></thead><tbody>
<?php foreach ($history as $h): ?><tr><td><?= e(relative_time($h['changed_at'])) ?></td><td><?= e($h['name']) ?></td><td><span class="status-pill <?= e(status_class($h['availability_status'])) ?>"><?= e($h['availability_status']) ?></span></td><td><?= e($h['full_name'] ?? 'System') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
