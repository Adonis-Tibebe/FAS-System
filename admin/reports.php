<?php
$title = 'All Reports';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['report_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['resolved','dismissed'], true)) {
        db()->prepare('UPDATE reports SET status=?, resolved_by=?, resolved_at=NOW(), resolution_note=? WHERE report_id=?')->execute([$status, current_user_id(), trim($_POST['resolution_note'] ?? ''), $id]);
        log_audit(current_user_id(), 'resolve report', 'reports', $id, $status);
        flash('Report updated.');
        redirect('/admin/reports.php');
    }
}
$reports = db()->query('SELECT r.*, s.name station_name, ft.name fuel_name FROM reports r JOIN stations s ON s.station_id=r.station_id LEFT JOIN fuel_types ft ON ft.fuel_type_id=r.fuel_type_id ORDER BY r.created_at DESC')->fetchAll();
?>
<h1>All Reports</h1>
<div class="table-wrap"><table aria-label="All submitted accuracy reports"><thead><tr><th>Date</th><th>Station</th><th>Fuel</th><th>Issue</th><th>Description</th><th>Status</th><th>Resolve</th></tr></thead><tbody>
<?php foreach ($reports as $r): ?><tr><td><?= e(relative_time($r['created_at'])) ?></td><td><?= e($r['station_name']) ?></td><td><?= e($r['fuel_name'] ?? 'General') ?></td><td><?= e($r['issue_type']) ?></td><td title="<?= e($r['description']) ?>"><?= e(short_text($r['description'])) ?></td><td><span class="status-pill"><?= e($r['status']) ?></span></td><td><?php if ($r['status'] === 'open'): ?><form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>"><input name="resolution_note" placeholder="Resolution note"><button class="success" name="status" value="resolved" data-loading-text="Resolving...">Resolve</button> <button class="danger" name="status" value="dismissed">Dismiss</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$reports): ?><tr><td colspan="7" class="empty-state"><span class="empty-icon">OK</span><strong>No reports yet</strong><p class="muted">All submitted reports will appear here.</p></td></tr><?php endif; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
