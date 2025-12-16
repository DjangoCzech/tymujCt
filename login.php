<?php
/**
 * Login page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

startSecureSession();

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/trainings.php');
    exit;
}

$error = '';
$debug = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debug[] = "POST request received";
    
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    $debug[] = "Email: " . $email;
    $debug[] = "Password length: " . strlen($password);
    $debug[] = "CSRF token present: " . (!empty($csrfToken) ? 'yes' : 'no');
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Neplatný CSRF token. Obnovte stránku a zkuste to znovu.';
        $debug[] = "CSRF verification FAILED";
    } elseif (empty($email) || empty($password)) {
        $error = 'Vyplňte email a heslo';
        $debug[] = "Email or password empty";
    } else {
        $debug[] = "Calling loginUser()";
        $result = loginUser($email, $password);
        $debug[] = "loginUser() result: " . ($result['ok'] ? 'OK' : 'FAILED - ' . $result['error']);
        
        if ($result['ok']) {
            $debug[] = "Login successful, redirecting...";
            $debug[] = "Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET');
            $debug[] = "Session user_role: " . ($_SESSION['user_role'] ?? 'NOT SET');
            
            header('Location: ' . BASE_URL . '/trainings.php');
            exit;
        } else {
            $error = $result['error'];
        }
    }
}

$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přihlášení - <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/basketball.svg">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><?= APP_NAME ?></h1>
            <h2>Přihlášení</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error" style="display: block;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($debug)): ?>
                <div class="alert alert-info" style="display: block; font-size: 0.85rem;">
                    <strong>Debug info:</strong><br>
                    <?php foreach ($debug as $msg): ?>
                        <?= htmlspecialchars($msg) ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required autofocus 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Heslo:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Přihlásit se</button>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="<?= BASE_URL ?>/register.php" style="color: #007bff;">Nemáte účet? Zaregistrujte se</a>
                </div>
            </form>
            
            <div class="login-footer">
                
            </div>
        </div>
    </div>
</body>
</html>
