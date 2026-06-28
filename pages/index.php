<?php
require_once __DIR__ . '/../config/config.php';
$title = 'Find Fuel';
$current_page = 'find';

// Read the filters sent by the search form.
$q = trim($_GET['q'] ?? '');
$fuel = (int) ($_GET['fuel_type_id'] ?? 0);
$status = $_GET['status'] ?? '';

// Course concept: this small cookie remembers the last search for one week.
if ($q !== '' || $fuel > 0 || $status !== '') {
    setcookie(
        'fas_last_search',
        json_encode(['q' => $q, 'fuel_type_id' => $fuel, 'status' => $status]),
        time() + 604800,
        APP_BASE,
        '',
        false,
        true
    );
}

require_once __DIR__ . '/../header.php';
$statuses = fuel_status_options();

// Fuel types are loaded from the database so admin changes appear here automatically.
$fuelTypes = db()->query('SELECT * FROM fuel_types WHERE is_active = 1 ORDER BY display_order, name')->fetchAll();

// Main public search query. Extra WHERE parts are added only when a filter is used.
$sql = "SELECT s.*,
        GROUP_CONCAT(CONCAT(ft.name, ':', fs.availability_status) ORDER BY ft.display_order SEPARATOR '||') AS stock,
        SUM(fs.availability_status = 'Available') AS available_count,
        SUM(fs.availability_status = 'Low Stock') AS low_count,
        SUM(fs.availability_status = 'Out of Stock') AS out_count
        FROM stations s
        LEFT JOIN fuel_status fs ON fs.station_id = s.station_id
        LEFT JOIN fuel_types ft ON ft.fuel_type_id = fs.fuel_type_id
        WHERE s.is_active = 1";
$params = [];

if ($q !== '') {
    $sql .= ' AND (s.name LIKE ? OR s.address LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($fuel > 0) {
    $sql .= ' AND EXISTS (SELECT 1 FROM fuel_status x WHERE x.station_id = s.station_id AND x.fuel_type_id = ?';
    $params[] = $fuel;
    if (in_array($status, $statuses, true)) {
        $sql .= ' AND x.availability_status = ?';
        $params[] = $status;
    }
    $sql .= ')';
} elseif (in_array($status, $statuses, true)) {
    $sql .= ' AND EXISTS (SELECT 1 FROM fuel_status x WHERE x.station_id = s.station_id AND x.availability_status = ?)';
    $params[] = $status;
}

$sql .= ' GROUP BY s.station_id ORDER BY s.name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$stations = $stmt->fetchAll();

// These numbers feed the small summary cards above the results.
$stationsWithFuel = count(array_filter($stations, fn($s) => (int) $s['available_count'] > 0));
$lowRows = array_sum(array_map(fn($s) => (int) $s['low_count'], $stations));
$outRows = array_sum(array_map(fn($s) => (int) $s['out_count'], $stations));
?>
<section class="hero hero-panel">
  <h1>Find fuel before you leave home</h1>
  <p>Search current station stock, compare availability by fuel type, and report inaccurate information before drivers waste a trip.</p>
</section>

<form class="panel toolbar" method="get" data-validate data-live-search="<?= APP_BASE ?>/ajax/search_count.php">
  <div class="field">
    <label for="q">Station or location</label>
    <input id="q" name="q" value="<?= e($q) ?>" placeholder="Bole, Piassa, Mexico">
  </div>
  <div class="field">
    <label for="fuel">Fuel type</label>
    <select id="fuel" name="fuel_type_id">
      <option value="0">Any fuel</option>
      <?php foreach ($fuelTypes as $f): ?>
        <option value="<?= (int) $f['fuel_type_id'] ?>" <?= $fuel === (int) $f['fuel_type_id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label for="status">Status</label>
    <select id="status" name="status">
      <option value="">Any status</option>
      <?php foreach ($statuses as $s): ?>
        <option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="primary" type="submit">Search</button>
  <p class="muted live-search-note" data-live-search-output><?= count($stations) ?> matching stations</p>
</form>

<section class="metrics">
  <div class="panel metric"><span>Matching stations</span><strong><?= count($stations) ?></strong></div>
  <div class="panel metric"><span>With available fuel</span><strong><?= $stationsWithFuel ?></strong></div>
  <div class="panel metric"><span>Low stock rows</span><strong><?= $lowRows ?></strong></div>
  <div class="panel metric"><span>Out of stock rows</span><strong><?= $outRows ?></strong></div>
</section>

<?php if ($stations): ?>
  <p class="muted">
    <?= count($stations) ?> station<?= count($stations) === 1 ? '' : 's' ?> found
    <?php if ($q !== '' || $fuel > 0 || $status !== ''): ?>
      &middot; <a href="<?= APP_BASE ?>/pages/index.php">Clear filters</a>
    <?php endif; ?>
  </p>
<?php endif; ?>

<section class="station-grid">
<?php foreach ($stations as $station): ?>
  <article class="card station-card">
    <div class="station-media">
      <span class="station-mark">F</span>
      <span class="station-trust">Verified</span>
    </div>
    <div class="station-card-body">
      <div>
        <h2><?= e($station['name']) ?></h2>
        <p class="station-address"><?= e($station['address']) ?></p>
      </div>
      <div class="count-row">
        <span class="count-available"><?= (int) $station['available_count'] ?> Available</span>
        <span class="count-low"><?= (int) $station['low_count'] ?> Low</span>
        <span class="count-out"><?= (int) $station['out_count'] ?> Out</span>
      </div>
      <div class="inventory-list">
        <?php foreach (explode('||', (string) $station['stock']) as $item): ?>
          <?php if ($item === '') continue; ?>
          <?php [$name, $st] = explode(':', $item); ?>
          <div class="inventory-row">
            <span><?= e($name) ?></span>
            <span class="status-pill <?= e(status_class($st)) ?>"><?= e($st) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="station-card-footer">
        <span><?= e($station['open_hours']) ?> &middot; <?= e($station['phone']) ?></span>
        <a class="card-primary-link arrow-nudge" href="<?= APP_BASE ?>/pages/station_detail.php?id=<?= (int) $station['station_id'] ?>" aria-label="View <?= e($station['name']) ?>">View -&gt;</a>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</section>

<?php if (!$stations): ?>
  <div class="empty-state">
    <span class="empty-icon">0</span>
    <h2>No stations found</h2>
    <p class="muted">Try removing a filter or broadening your search.</p>
    <a class="btn secondary" href="<?= APP_BASE ?>/pages/index.php">Clear filters</a>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../footer.php'; ?>
