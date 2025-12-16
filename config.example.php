<?php
/**
 * Configuration file for Training Planner
 * 
 * INSTRUCTIONS:
 * 1. Copy this file to config.php
 * 2. Fill in your actual database and email settings
 * 3. Never commit config.php to GIT!
 */

// Timezone setting
date_default_timezone_set('Europe/Prague');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'd388414_trainpl');
define('DB_USER', 'your_database_username');  // CHANGE THIS
define('DB_PASS', 'your_database_password');  // CHANGE THIS
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('BASE_URL', 'http://localhost/tymujCt');  // Change this to your actual URL
define('APP_NAME', 'Plánovač tréninků');

// Security settings
define('SESSION_NAME', 'training_planner_session');
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 6);

// Email settings
define('MAIL_FROM_EMAIL', 'noreply@example.com');  // CHANGE THIS
define('MAIL_FROM_NAME', 'Plánovač tréninků');
define('MAIL_USE_SMTP', false);  // Set to true to use SMTP instead of mail()

// SMTP settings (if MAIL_USE_SMTP is true)
define('SMTP_HOST', 'smtp.example.com');  // CHANGE THIS if using SMTP
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@example.com');  // CHANGE THIS if using SMTP
define('SMTP_PASSWORD', 'your-smtp-password');  // CHANGE THIS if using SMTP
define('SMTP_ENCRYPTION', 'tls');  // tls or ssl

// Reminder settings
define('REMINDER_HOURS_BEFORE', 24);  // Send reminder 24 hours before training
define('REMINDER_WINDOW_MINUTES', 15);  // Check for trainings in this window

// Login rate limiting
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 5);

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Session configuration
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
// Uncomment the following line if using HTTPS:
// ini_set('session.cookie_secure', '1');
