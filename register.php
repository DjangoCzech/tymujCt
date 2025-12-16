<?php
/**
 * Registration page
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

$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrace - <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/basketball.svg">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><?= APP_NAME ?></h1>
            <h2>Registrace nového účtu</h2>
            
            <div id="register-alert"></div>
            
            <form id="register-form">
                <div class="form-group">
                    <label for="nickname">Přezdívka:</label>
                    <input type="text" id="nickname" name="nickname" required autofocus>
                    <small>Jak se bude zobrazovat vaše jméno v aplikaci</small>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Celé jméno:</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Heslo:</label>
                    <input type="password" id="password" name="password" required minlength="<?= PASSWORD_MIN_LENGTH ?>">
                    <small>Minimálně <?= PASSWORD_MIN_LENGTH ?> znaků</small>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Potvrzení hesla:</label>
                    <input type="password" id="password_confirm" name="password_confirm" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Zaregistrovat se</button>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="<?= BASE_URL ?>/login.php">Už máte účet? Přihlaste se</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
        
        document.getElementById('register-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const password = formData.get('password');
            const passwordConfirm = formData.get('password_confirm');
            
            // Check password match
            if (password !== passwordConfirm) {
                showAlert('error', 'Hesla se neshodují');
                return;
            }
            
            const data = {
                nickname: formData.get('nickname'),
                full_name: formData.get('full_name'),
                email: formData.get('email'),
                password: password,
                csrf_token: CSRF_TOKEN
            };
            
            try {
                const response = await fetch(BASE_URL + '/api/register.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.ok) {
                    let message = result.message;
                    
                    // If activation link is provided (email failed), show clickable link
                    //if (result.activation_link) {
                    //    message += '<br><br><a href="' + result.activation_link + '" style="color: #007bff; font-weight: bold;">Klikněte zde pro aktivaci</a>';
                    //}
                    
                    showAlert('success', message);
                    document.getElementById('register-form').reset();
                } else {
                    showAlert('error', result.error);
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('error', 'Chyba při registraci');
            }
        });
        
        function showAlert(type, message) {
            const alertDiv = document.getElementById('register-alert');
            alertDiv.className = 'alert alert-' + type;
            alertDiv.innerHTML = message;
            alertDiv.style.display = 'block';
        }
    </script>
</body>
</html>
