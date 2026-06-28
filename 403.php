<?php $title = 'Access denied'; include __DIR__ . '/header.php'; ?>
<section class="error-page">
  <div class="error-card">
    <span class="error-symbol">!</span>
    <h1>You do not have access to this page</h1>
    <p class="muted">This section is protected by role-based access. Sign in with the correct Staff, Manager, or Admin account to continue.</p>
    <a class="btn primary" href="<?= APP_BASE ?>/pages/index.php">Back to find fuel</a>
    <p class="muted">Error 403 &middot; Forbidden</p>
  </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
