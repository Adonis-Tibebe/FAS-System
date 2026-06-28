<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$type = $_GET['type'] ?? 'network';
$rows = [];
$headers = [];
if ($type === 'activity') {
    $headers = ['Station','Open','Resolved','Dismissed','Avg Resolution Hours'];
    $sql = "SELECT s.name Station, SUM(r.status='open') Open, SUM(r.status='resolved') Resolved, SUM(r.status='dismissed') Dismissed, ROUND(AVG(TIMESTAMPDIFF(HOUR,r.created_at,r.resolved_at)),1) AvgResolutionHours FROM stations s LEFT JOIN reports r ON r.station_id=s.station_id GROUP BY s.station_id ORDER BY s.name";
    $rows = db()->query($sql)->fetchAll(PDO::FETCH_NUM);
} elseif ($type === 'logs') {
    $headers = ['Date','Success','Failure','Locked'];
    $sql = "SELECT DATE(created_at) LogDate, SUM(outcome='success') Success, SUM(outcome='failure') Failure, SUM(outcome='locked') Locked FROM login_logs GROUP BY DATE(created_at) ORDER BY LogDate DESC";
    $rows = db()->query($sql)->fetchAll(PDO::FETCH_NUM);
} else {
    $headers = ['Station','Available','Low Stock','Out of Stock','Stale'];
    $sql = "SELECT s.name Station, COUNT(CASE WHEN fs.availability_status='Available' THEN 1 END) Available, COUNT(CASE WHEN fs.availability_status='Low Stock' THEN 1 END) LowStock, COUNT(CASE WHEN fs.availability_status='Out of Stock' THEN 1 END) OutOfStock, IF(MAX(fs.last_updated) < DATE_SUB(NOW(), INTERVAL 24 HOUR),'Yes','No') Stale FROM stations s LEFT JOIN fuel_status fs ON fs.station_id=s.station_id GROUP BY s.station_id ORDER BY s.name";
    $rows = db()->query($sql)->fetchAll(PDO::FETCH_NUM);
}
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="fas-report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) fputcsv($out, $row);
    exit;
}
$title = 'Reports';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
$reportTitles = [
    'network' => ['Network status', 'Per-station fuel availability snapshot and stale update check.'],
    'activity' => ['Report activity', 'Open, resolved, and dismissed report totals by station.'],
    'logs' => ['Login and audit summary', 'Daily security summary from recorded login attempts.'],
];
?>
<p class="page-kicker">Central Admin &middot; Reporting module</p>
<div class="page-title-row">
  <div>
    <h1>Run reports</h1>
    <p class="muted">Three operational reports backed by plain aggregate SQL queries.</p>
  </div>
  <a class="btn outline" href="?type=<?= e($type) ?>&csv=1">Export CSV</a>
</div>
<div class="report-choice-grid">
  <?php foreach ($reportTitles as $key => $copy): ?>
    <a class="report-choice <?= $type === $key ? 'active' : '' ?>" href="?type=<?= e($key) ?>">
      <h2><?= e($copy[0]) ?></h2>
      <p class="muted"><?= e($copy[1]) ?></p>
    </a>
  <?php endforeach; ?>
</div>
<section class="panel">
  <div class="panel-header">
    <div>
      <h2><?= e($reportTitles[$type][0] ?? 'Report') ?></h2>
      <p class="muted"><?= count($rows) ?> rows generated just now.</p>
    </div>
  </div>
  <div class="table-wrap"><table aria-label="<?= e($title) ?> results"><thead><tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= e($cell ?? '0') ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php if (!$rows): ?><div class="empty-state"><span class="empty-icon">0</span><h2>No data yet</h2><p class="muted">This report will populate once the system has matching records.</p></div><?php endif; ?>
<?php include __DIR__ . '/../footer.php'; ?>
