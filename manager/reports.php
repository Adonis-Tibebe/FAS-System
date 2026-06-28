<?php
$title = 'Station Reports';
$current_page = 'manager';
require_once __DIR__ . '/../header.php';
require_role('manager');
$station_id = (int) $_SESSION['station_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $report_id = (int) ($_POST['report_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['resolved', 'dismissed'], true)) {
        $check = db()->prepare('SELECT station_id FROM reports WHERE report_id = ?');
        $check->execute([$report_id]);
        require_own_station((int) $check->fetchColumn());
        $stmt = db()->prepare('UPDATE reports SET status = ?, resolved_by = ?, resolved_at = NOW(), resolution_note = ? WHERE report_id = ?');
        $stmt->execute([$status, current_user_id(), trim($_POST['resolution_note'] ?? ''), $report_id]);
        log_audit(current_user_id(), 'resolve report', 'reports', $report_id, $status);
        flash('Report updated.');
        redirect('/manager/reports.php');
    }
}
$stmt = db()->prepare('SELECT r.*, s.name station_name, ft.name fuel_name FROM reports r JOIN stations s ON s.station_id = r.station_id LEFT JOIN fuel_types ft ON ft.fuel_type_id = r.fuel_type_id WHERE r.station_id = ? ORDER BY r.created_at DESC');
$stmt->execute([$station_id]);
?>
<h1>Reports for Your Station</h1>
<div class="table-wrap"><table aria-label="Reports submitted for this station"><thead><tr><th>Date</th><th>Fuel</th><th>Issue</th><th>Description</th><th>Status</th><th>Resolve</th></tr></thead><tbody>
<?php foreach ($stmt as $r): ?><tr>
<td><?= e(relative_time($r['created_at'])) ?></td><td><?= e($r['fuel_name'] ?? 'General') ?></td><td><?= e($r['issue_type']) ?></td><td title="<?= e($r['description']) ?>"><?= e(short_text($r['description'])) ?></td><td><span class="status-pill"><?= e($r['status']) ?></span></td>
<td><?php if ($r['status'] === 'open'): ?><form method="post" data-loading><?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>"><div class="field"><label>Note</label><input name="resolution_note"></div><button class="success" name="status" value="resolved" data-loading-text="Resolving...">Resolve</button> <button class="danger" name="status" value="dismissed">Dismiss</button></form><?php endif; ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
