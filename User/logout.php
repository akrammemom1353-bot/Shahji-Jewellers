<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); // Allow graceful logout even if token expired, or verify
}
logout_user();
flash('auth', 'You have been logged out safely.', 'ok');
redirect('index.php');
