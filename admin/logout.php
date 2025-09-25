<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

admin_logout();
header('Location: ' . APP_BASE_URL . '/admin/login.php');
exit;


