<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
logoutAdmin();
header('Location: ' . BASE_URL . '/admin/login.php');
exit;