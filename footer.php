</main>
<?php if (!($auth_page ?? false)): ?>
<footer class="site-footer">
  <p>&copy; <?= date('Y') ?> Fuel Availability System. All rights reserved.</p>
</footer>
<?php endif; ?>
<script src="<?= APP_BASE ?>/assets/js/main.js"></script>
<script src="<?= APP_BASE ?>/assets/js/validate.js"></script>
</body>
</html>
