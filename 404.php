<?php $title = 'Not found'; include __DIR__ . '/header.php'; ?>
<section class="error-page">
  <div class="error-card">
    <span class="error-symbol">?</span>
    <h1>We could not find that page</h1>
    <p class="muted">The link may be old, the station may be inactive, or the record may no longer exist.</p>
    <a class="btn primary" href="<?= APP_BASE ?>/pages/index.php">Back to find fuel</a>
    <p class="muted">Error 404 &middot; Not found</p>
  </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
