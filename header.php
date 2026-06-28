<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Every page includes this file, so shared setup is done once here.
$flash = flash();
$title = $title ?? APP_NAME;
$current_page = $current_page ?? '';
$auth_page = $auth_page ?? false;

// Used to underline the current navigation item.
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$active_path = function (string $needle) use ($script): string {
    return str_contains($script, $needle) ? 'active' : '';
};

// Initials are shown in the small user circle after login.
$initials = 'GU';
if (is_logged_in()) {
    $parts = preg_split('/\s+/', trim((string) ($_SESSION['full_name'] ?? 'User')));
    $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3EF%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/variables.css">
  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/components.css">
  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/layout.css">
</head>
<body class="<?= $auth_page ? 'auth-body' : '' ?>">
<?php if (!$auth_page): ?>
<header class="site-shell">
  <div class="site-header">
    <div class="brand-group">
      <a class="brand" href="<?= APP_BASE ?>/pages/index.php">FAS</a>
      <span class="shell-context"><?= is_logged_in() ? ($_SESSION['role'] === 'admin' ? 'Network overview' : 'Station workspace') : 'Fuel Availability System' ?></span>
    </div>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation"><span></span></button>
    <div class="account-strip">
      <?php if (is_logged_in()): ?>
        <span class="role-chip"><?= e($_SESSION['role'] === 'admin' ? 'Central Admin' : ($_SESSION['role'] === 'manager' ? 'Station Manager' : 'Station Staff')) ?></span>
        <span class="avatar"><?= e($initials) ?></span>
        <strong><?= e($_SESSION['full_name'] ?? 'User') ?></strong>
        <form method="post" action="<?= APP_BASE ?>/staff/logout.php" class="inline-form"><?= csrf_field() ?><button class="icon-button" type="submit" aria-label="Logout">Logout</button></form>
      <?php else: ?>
        <a class="login-link" href="<?= APP_BASE ?>/staff/login.php">Staff login</a>
        <a class="btn primary" href="<?= APP_BASE ?>/admin/login.php">Admin login</a>
      <?php endif; ?>
    </div>
  </div>
  <nav class="site-nav" aria-label="Main navigation">
    <?php if (!is_logged_in()): ?>
      <a class="<?= e($active_path('/pages/index.php')) ?>" href="<?= APP_BASE ?>/pages/index.php">Find fuel</a>
    <?php elseif ($_SESSION['role'] === 'admin'): ?>
      <a class="<?= e($active_path('/admin/dashboard.php')) ?>" href="<?= APP_BASE ?>/admin/dashboard.php">Network overview</a>
      <a class="<?= e($active_path('/admin/users.php')) ?>" href="<?= APP_BASE ?>/admin/users.php">Accounts</a>
      <a class="<?= e($active_path('/admin/stations.php')) ?>" href="<?= APP_BASE ?>/admin/stations.php">Stations</a>
      <a class="<?= e($active_path('/admin/fuel_types.php')) ?>" href="<?= APP_BASE ?>/admin/fuel_types.php">Fuel types</a>
      <a class="<?= e($active_path('/admin/reports.php')) ?>" href="<?= APP_BASE ?>/admin/reports.php">Reports</a>
      <a class="<?= e($active_path('/admin/report_view.php')) ?>" href="<?= APP_BASE ?>/admin/report_view.php">Run reports</a>
      <a class="<?= e($active_path('/admin/logs.php')) ?>" href="<?= APP_BASE ?>/admin/logs.php">Login & audit logs</a>
      <a class="<?= e($active_path('/admin/settings.php')) ?>" href="<?= APP_BASE ?>/admin/settings.php">Settings</a>
    <?php elseif ($_SESSION['role'] === 'manager'): ?>
      <a class="<?= e($active_path('/manager/dashboard.php')) ?>" href="<?= APP_BASE ?>/manager/dashboard.php">Dashboard</a>
      <a class="<?= e($active_path('/staff/update.php')) ?>" href="<?= APP_BASE ?>/staff/update.php">Update stock</a>
      <a class="<?= e($active_path('/manager/reports.php')) ?>" href="<?= APP_BASE ?>/manager/reports.php">Reports</a>
      <a class="<?= e($active_path('/manager/staff_manage.php')) ?>" href="<?= APP_BASE ?>/manager/staff_manage.php">Manage staff</a>
    <?php else: ?>
      <a class="<?= e($active_path('/staff/dashboard.php')) ?>" href="<?= APP_BASE ?>/staff/dashboard.php">Dashboard</a>
      <a class="<?= e($active_path('/staff/update.php')) ?>" href="<?= APP_BASE ?>/staff/update.php">Update stock</a>
    <?php endif; ?>
  </nav>
</header>
<?php endif; ?>
<?php if ($flash): ?>
  <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<main class="<?= $auth_page ? 'auth-page' : 'page' ?>">
