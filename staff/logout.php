<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/index.php');
}
csrf_verify();
logout_user();
session_start();
flash('You have been logged out.');
redirect('/pages/index.php');
