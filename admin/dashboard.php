<?php
$title = 'Admin Dashboard';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_role('admin');
$metrics = [
  'Stations' => db()->query('SELECT COUNT(*) FROM stations')->fetchColumn(),
  'Active Users' => db()->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn(),
  'Open Reports' => db()->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn(),
  'Low/Out Stock Rows' => db()->query("SELECT COUNT(*) FROM fuel_status WHERE availability_status <> 'Available'")->fetchColumn(),
];
$stations = db()->query("SELECT s.station_id, s.name, COUNT(CASE WHEN fs.availability_status='Available' THEN 1 END) available_count, COUNT(CASE WHEN fs.availability_status='Low Stock' THEN 1 END) low_count, COUNT(CASE WHEN fs.availability_status='Out of Stock' THEN 1 END) out_count FROM stations s LEFT JOIN fuel_status fs ON fs.station_id=s.station_id GROUP BY s.station_id ORDER BY s.name")->fetchAll();
?>
<h1>Network Dashboard</h1>
<section class="metrics"><?php foreach ($metrics as $label => $value): ?><div class="panel metric"><span><?= e($label) ?></span><strong><?= (int) $value ?></strong></div><?php endforeach; ?></section>
<p class="actions"><a class="btn secondary" href="<?= APP_BASE ?>/admin/users.php">Users</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/stations.php">Stations</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/fuel_types.php">Fuel Types</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/reports.php">Reports</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/report_view.php">Report View</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/logs.php">Logs</a><a class="btn secondary" href="<?= APP_BASE ?>/admin/settings.php">Settings</a></p>
<input class="table-filter" id="station-search" data-table-filter="#station-health" placeholder="Filter stations...">
<div class="table-wrap"><table id="station-health" aria-label="Network station fuel health"><thead><tr><th>Station</th><th>Fuel Summary</th><th>View</th></tr></thead><tbody>
<?php foreach ($stations as $s): ?><tr><td><?= e($s['name']) ?></td><td><span class="count-available"><?= (int) $s['available_count'] ?> Available</span> <span class="count-low"><?= (int) $s['low_count'] ?> Low</span> <span class="count-out"><?= (int) $s['out_count'] ?> Out</span></td><td><a class="btn secondary" href="<?= APP_BASE ?>/pages/station_detail.php?id=<?= (int) $s['station_id'] ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
