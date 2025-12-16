<?php
/**
 * User profile page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/db.php';

startSecureSession();
requireLogin();

$currentUser = getCurrentUser();
$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?= APP_NAME ?></title>    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/basketball.svg">    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="<?= BASE_URL ?>/trainings.php"><?= APP_NAME ?></a>
            </div>
            <div class="navbar-menu">
                <a href="<?= BASE_URL ?>/trainings.php">Tréninky</a>
                <?php if (hasRole('EDITOR')): ?>
                    <a href="<?= BASE_URL ?>/editor/trainings_form.php">Přidat trénink</a>
                <?php endif; ?>
                <?php if (hasRole('ADMIN')): ?>
                    <a href="<?= BASE_URL ?>/admin/users.php">Uživatelé</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/profile.php" class="active">Profil</a>
                <a href="<?= BASE_URL ?>/logout.php">Odhlásit</a>
            </div>
            <div class="navbar-user">
                <?= htmlspecialchars($currentUser['nickname']) ?>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Můj profil</h1>
        
        <div class="card">
            <div id="profile-alert"></div>
            
            <form id="profile-form">
                <div class="form-group">
                    <label for="nickname">Přezdívka:</label>
                    <input type="text" id="nickname" name="nickname" required 
                           value="<?= htmlspecialchars($currentUser['nickname']) ?>">
                </div>
                
                <div class="form-group">
                    <label for="full_name">Celé jméno:</label>
                    <input type="text" id="full_name" name="full_name" required 
                           value="<?= htmlspecialchars($currentUser['full_name']) ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required 
                           value="<?= htmlspecialchars($currentUser['email']) ?>">
                </div>
                
                <div class="form-group">
                    <label>Role:</label>
                    <input type="text" value="<?= $currentUser['role'] ?>" disabled>
                </div>
                
                <button type="submit" class="btn btn-primary">Uložit změny</button>
                <a href="<?= BASE_URL ?>/trainings.php" class="btn btn-secondary">Zpět</a>
            </form>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
    </script>
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
