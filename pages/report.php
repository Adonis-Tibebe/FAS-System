<?php
$title = 'Submit Report';
$current_page = 'find';
require_once __DIR__ . '/../header.php';
require_once __DIR__ . '/../includes/validate.php';
$station_id = (int) ($_GET['station_id'] ?? $_POST['station_id'] ?? 0);
$stationStmt = db()->prepare('SELECT * FROM stations WHERE station_id = ? AND is_active = 1');
$stationStmt->execute([$station_id]);
$station = $stationStmt->fetch();
if (!$station) {
    http_response_code(404);
    echo '<section class="empty-state"><span class="empty-icon">404</span><h1>Station not found</h1><p class="muted">Choose a valid active station before submitting a report.</p><a class="btn primary" href="' . APP_BASE . '/pages/index.php">Back to search</a></section>';
    include __DIR__ . '/../footer.php';
    exit;
}
$fuelTypes = db()->query('SELECT * FROM fuel_types WHERE is_active = 1 ORDER BY display_order')->fetchAll();
$issues = ['No Fuel', 'Wrong Status', 'Wrong Location Info', 'Other'];
$errors = [];
$old = ['reporter_name' => '', 'fuel_type_id' => '', 'issue_type' => 'Wrong Status', 'description' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = array_merge($old, $_POST);
    $fuel_id = (int) ($_POST['fuel_type_id'] ?? 0);
    if ($fuel_id > 0 && !in_array($fuel_id, array_map(fn($f) => (int) $f['fuel_type_id'], $fuelTypes), true)) $errors['fuel_type_id'] = 'Choose a valid fuel type.';
    if (!in_array($_POST['issue_type'] ?? '', $issues, true)) $errors['issue_type'] = 'Choose a valid issue type.';
    $descError = validate_report_description($_POST['description'] ?? '');
    if ($descError) $errors['description'] = $descError;
    $cool = (int) setting('report_cooldown_minutes', '10');
    $check = db()->prepare('SELECT COUNT(*) FROM reports WHERE station_id = ? AND ip_address = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)');
    $check->execute([$station_id, request_ip(), $cool]);
    if ((int) $check->fetchColumn() > 0) $errors['cooldown'] = 'This station was already reported from your connection recently. Thank you, the team can review it.';
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO reports (station_id, fuel_type_id, reporter_name, issue_type, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$station_id, $fuel_id ?: null, trim($_POST['reporter_name'] ?? '') ?: null, $_POST['issue_type'], trim($_POST['description']), request_ip()]);
        flash('Report submitted. Thank you for helping keep station data accurate.');
        redirect('/pages/station_detail.php?id=' . $station_id);
    }
}
?>
<section class="panel">
  <p><a href="<?= APP_BASE ?>/pages/station_detail.php?id=<?= $station_id ?>">Back to station detail</a></p>
  <h1>Report an Issue</h1>
  <p class="muted"><strong><?= e($station['name']) ?></strong></p>
  <?php if (isset($errors['cooldown'])): ?><p class="error"><?= e($errors['cooldown']) ?></p><?php endif; ?>
  <form method="post" data-validate data-loading>
    <?= csrf_field() ?><input type="hidden" name="station_id" value="<?= $station_id ?>">
    <div class="form-grid">
      <div class="field"><label for="reporter">Your name (optional)</label><input id="reporter" name="reporter_name" value="<?= e($old['reporter_name']) ?>"></div>
      <div class="field"><label for="fuel">Fuel type</label><select id="fuel" name="fuel_type_id"><option value="">General station issue</option><?php foreach ($fuelTypes as $f): ?><option value="<?= (int) $f['fuel_type_id'] ?>" <?= (int) $old['fuel_type_id'] === (int) $f['fuel_type_id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?></select><?= isset($errors['fuel_type_id']) ? '<small class="error">' . e($errors['fuel_type_id']) . '</small>' : '' ?></div>
    </div>
    <div class="field"><label for="issue">Issue type</label><select id="issue" name="issue_type" required><?php foreach ($issues as $issue): ?><option <?= $old['issue_type'] === $issue ? 'selected' : '' ?>><?= e($issue) ?></option><?php endforeach; ?></select><?= isset($errors['issue_type']) ? '<small class="error">' . e($errors['issue_type']) . '</small>' : '' ?></div>
    <div class="field"><label for="desc">Description</label><textarea id="desc" name="description" required data-minlength="10" data-count="#counter" maxlength="500"><?= e($old['description']) ?></textarea><small id="counter">0/500</small><?= isset($errors['description']) ? '<small class="error">' . e($errors['description']) . '</small>' : '' ?></div>
    <button class="primary" type="submit" data-loading-text="Submitting...">Submit report</button>
  </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
