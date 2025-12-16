<?php
/**
 * Logout handler
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

startSecureSession();
logoutUser();

header('Location: ' . BASE_URL . '/login.php');
exit;
