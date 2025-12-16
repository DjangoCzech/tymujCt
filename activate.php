<?php
/**
 * Account activation page
 * Activates user account via email link
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

startSecureSession();

$token = $_GET['token'] ?? '';
$success = false;
$error = '';

if (empty($token)) {
    $error = 'Chybí aktivační token';
} else {
    try {
        $db = getDB();
        
        // Find user by activation token
        $stmt = $db->prepare("
            SELECT id, nickname, email, is_active
            FROM users
            WHERE activation_token = ?
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'Neplatný nebo vypršelý aktivační odkaz';
        } elseif ($user['is_active']) {
            $error = 'Tento účet je již aktivován';
        } else {
            // Activate account
            $stmt = $db->prepare("
                UPDATE users
                SET is_active = 1,
                    activation_token = NULL
                WHERE id = ?
            ");
            $stmt->execute([$user['id']]);
            
            $success = true;
        }
    } catch (Exception $e) {
        error_log("Activation error: " . $e->getMessage());
        $error = 'Chyba při aktivaci účtu';
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivace účtu - <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/basketball.svg">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><?= APP_NAME ?></h1>
            <h2>Aktivace účtu</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success" style="display: block;">
                    <strong>✓ Úspěch!</strong><br>
                    Váš účet byl úspěšně aktivován.<br>
                    Nyní se můžete přihlásit.
                </div>
                
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary btn-block" style="margin-top: 20px;">
                    Přejít na přihlášení
                </a>
            <?php else: ?>
                <div class="alert alert-error" style="display: block;">
                    <strong>✗ Chyba!</strong><br>
                    <?= htmlspecialchars($error) ?>
                </div>
                
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-secondary btn-block" style="margin-top: 20px;">
                    Zpět na registraci
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
