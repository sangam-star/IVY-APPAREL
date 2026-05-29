<?php
session_name('ADMINSESSID');
session_start();
$_SESSION = [];
session_destroy();

session_name('PHPSESSID');
session_start();
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_role'], $_SESSION['session_meta'], $_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
session_write_close();

session_name('ADMINSESSID');
session_start();
session_regenerate_id(true);
$_SESSION['success'] = 'You have been logged out successfully.';
header('Location: login.php');
exit;
