<?php
// Simple landing redirect so users can open /fas-system directly.
require_once __DIR__ . '/config/config.php';
header('Location: ' . APP_BASE . '/pages/index.php');
exit;
