<?php
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to continue';
    header('Location: ' . SITE_URL . 'login.php');
    exit;
}
