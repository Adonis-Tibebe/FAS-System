<?php
ob_start();
$title = 'Staff Login';
$current_page = 'staff_login';
$auth_page = true;
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (login_user(trim($_POST['email'] ?? ''), $_POST['password'] ?? '', ['staff', 'manager'])) {
        redirect($_SESSION['role'] === 'manager' ? '/manager/dashboard.php' : '/staff/dashboard.php');
    }
    $error = 'Invalid email or password.';
}
require_once __DIR__ . '/../header.php';
?>
<section class="panel login-panel">
  <span class="login-badge">Staff &amp; Manager Portal</span>
  <div class="login-mark">F</div>
  <h1>Sign in to FAS</h1>
  <p class="muted">Update fuel stock for your station.</p>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <form method="post" data-validate data-loading>
    <?= csrf_field() ?>
    <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" required autocomplete="username"></div>
    <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" required data-minlength="8"><button type="button" class="password-toggle" data-toggle-password="#password">Show</button></div></div>
    <button class="primary" type="submit" data-loading-text="Logging in...">Sign in</button>
    <div class="login-demo">
      <strong>Demo credentials</strong><br>
      Staff: <code>staff.bole@fas.local</code><br>
      Manager: <code>manager.bole@fas.local</code><br>
      Password: <code>Demo@1234</code>
    </div>
    <p class="muted">Forgot your password? Contact your station manager or central admin.</p>
    <p class="muted" style="text-align:center"><a href="<?= APP_BASE ?>/pages/index.php">Back to public site</a></p>
  </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
