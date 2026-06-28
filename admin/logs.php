<?php
$title = 'Logs';
$current_page = 'admin';
require_once __DIR__ . '/../header.php';
require_role('admin');
$login = db()->query('SELECT l.*, u.full_name FROM login_logs l LEFT JOIN users u ON u.user_id=l.user_id ORDER BY l.created_at DESC LIMIT 100')->fetchAll();
$audit = db()->query('SELECT a.*, u.full_name FROM audit_logs a JOIN users u ON u.user_id=a.user_id ORDER BY a.created_at DESC LIMIT 100')->fetchAll();
?>
<h1>Login Logs</h1>
<div class="table-wrap"><table aria-label="Recent login attempts"><thead><tr><th>Date</th><th>Email</th><th>User</th><th>Outcome</th><th>IP</th></tr></thead><tbody><?php foreach ($login as $l): ?><tr><td><?= e(relative_time($l['created_at'])) ?></td><td><?= e($l['email_attempted']) ?></td><td><?= e($l['full_name'] ?? 'Unknown') ?></td><td><?= e($l['outcome']) ?></td><td><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<h1>Audit Logs</h1>
<div class="table-wrap"><table aria-label="Recent audit events"><thead><tr><th>Date</th><th>User</th><th>Action</th><th>Target</th><th>Details</th></tr></thead><tbody><?php foreach ($audit as $a): ?><tr><td><?= e(relative_time($a['created_at'])) ?></td><td><?= e($a['full_name']) ?></td><td><?= e($a['action']) ?></td><td><?= e($a['target_table']) ?> #<?= (int) $a['target_id'] ?></td><td><?= e($a['details']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../footer.php'; ?>
