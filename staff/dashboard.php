<?php
$title = 'Staff Dashboard';
$current_page = 'staff';
require_once __DIR__ . '/../header.php';
require_role('staff', 'manager');
$station_id = (int) $_SESSION['station_id'];
$station = db()->prepare('SELECT * FROM stations WHERE station_id = ?');
$station->execute([$station_id]);
$station = $station->fetch();
$stock = db()->prepare('SELECT ft.name, fs.availability_status, fs.last_updated FROM fuel_types ft LEFT JOIN fuel_status fs ON fs.fuel_type_id = ft.fuel_type_id AND fs.station_id = ? WHERE ft.is_active = 1 ORDER BY ft.display_order');
$stock->execute([$station_id]);
$reports = db()->prepare("SELECT COUNT(*) FROM reports WHERE station_id = ? AND status = 'open'");
$reports->execute([$station_id]);
$openReports = db()->prepare("SELECT r.created_at, r.issue_type, r.description, ft.name fuel_name
    FROM reports r
    LEFT JOIN fuel_types ft ON ft.fuel_type_id = r.fuel_type_id
    WHERE r.station_id = ? AND r.status = 'open'
    ORDER BY r.created_at DESC
    LIMIT 8");
$openReports->execute([$station_id]);
$openReportRows = $openReports->fetchAll();
?>
<h1><?= e($station['name']) ?> Dashboard</h1>
<section class="metrics">
  <div class="panel metric"><span>Open reports</span><strong><?= (int) $reports->fetchColumn() ?></strong></div>
  <div class="panel metric"><span>Your role</span><strong><?= e(ucfirst($_SESSION['role'])) ?></strong></div>
</section>
<p class="actions"><a class="btn primary" href="<?= APP_BASE ?>/staff/update.php">Update fuel stock</a><?php if ($_SESSION['role'] === 'manager'): ?><a class="btn secondary" href="<?= APP_BASE ?>/manager/dashboard.php">Manager tools</a><?php endif; ?></p>
<div class="table-wrap"><table aria-label="Current fuel stock for assigned station"><thead><tr><th>Fuel</th><th>Status</th><th>Last Updated</th></tr></thead><tbody>
<?php foreach ($stock as $row): $st = $row['availability_status'] ?? 'Out of Stock'; ?><tr data-status="<?= e($st) ?>"><td><?= e($row['name']) ?></td><td><span class="status-pill <?= e(status_class($st)) ?>"><?= e($st) ?></span></td><td><?= e(relative_time($row['last_updated'] ?? null)) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<section class="panel">
  <h2>Open Visitor Reports</h2>
  <p class="muted">Read-only station reports so staff can notice issues before the manager resolves them.</p>
  <div class="table-wrap"><table aria-label="Open visitor reports for assigned station"><thead><tr><th>Date</th><th>Fuel</th><th>Issue</th><th>Description</th></tr></thead><tbody>
    <?php foreach ($openReportRows as $report): ?><tr><td><?= e(relative_time($report['created_at'])) ?></td><td><?= e($report['fuel_name'] ?? 'General') ?></td><td><?= e($report['issue_type']) ?></td><td title="<?= e($report['description']) ?>"><?= e(short_text($report['description'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$openReportRows): ?><tr><td colspan="4" class="empty-state"><strong>No open reports</strong><p class="muted">Everything is clear for now.</p></td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
