<?php
/**
 * Index page - redirect to trainings or login
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/trainings.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
