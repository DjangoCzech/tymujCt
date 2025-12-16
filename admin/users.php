<?php
/**
 * Admin: User management page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();
requireRole('ADMIN');

$currentUser = getCurrentUser();
$csrfToken = generateCSRFToken();

// Get all users
$db = getDB();
$stmt = $db->query("
    SELECT id, nickname, full_name, email, role, is_active, created_at
    FROM users
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa uživatelů - <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/basketball.svg">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="<?= BASE_URL ?>/trainings.php"><?= APP_NAME ?></a>
            </div>
            <div class="navbar-menu">
                <a href="<?= BASE_URL ?>/trainings.php">Tréninky</a>
                <a href="<?= BASE_URL ?>/editor/trainings_form.php">Přidat trénink</a>
                <a href="<?= BASE_URL ?>/admin/users.php" class="active">Uživatelé</a>
                <a href="<?= BASE_URL ?>/profile.php">Profil</a>
                <a href="<?= BASE_URL ?>/logout.php">Odhlásit</a>
            </div>
            <div class="navbar-user">
                <?= htmlspecialchars($currentUser['nickname']) ?>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Správa uživatelů</h1>
            <button class="btn btn-primary" id="btn-add-user">+ Přidat uživatele</button>
        </div>
        
        <div id="admin-alert"></div>
        
        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Přezdívka</th>
                        <th>Celé jméno</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Vytvořen</th>
                        <th>Akce</th>
                    </tr>
                </thead>
                <tbody id="users-table">
                    <?php foreach ($users as $user): ?>
                        <tr data-user-id="<?= $user['id'] ?>">
                            <td><?= htmlspecialchars($user['nickname']) ?></td>
                            <td><?= htmlspecialchars($user['full_name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge badge-<?= $user['role'] === 'ADMIN' ? 'danger' : ($user['role'] === 'EDITOR' ? 'warning' : 'info') ?>">
                                    <?= $user['role'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge badge-success">Aktivní</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Čeká na aktivaci</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d.m.Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary btn-edit-user" 
                                        data-user-id="<?= $user['id'] ?>"
                                        data-nickname="<?= htmlspecialchars($user['nickname']) ?>"
                                        data-full-name="<?= htmlspecialchars($user['full_name']) ?>"
                                        data-email="<?= htmlspecialchars($user['email']) ?>"
                                        data-role="<?= $user['role'] ?>"
                                        data-is-active="<?= $user['is_active'] ?>">
                                    Upravit
                                </button>
                                <?php if ($user['id'] != $currentUser['id']): ?>
                                    <button class="btn btn-sm btn-danger btn-delete-user" 
                                            data-user-id="<?= $user['id'] ?>"
                                            data-nickname="<?= htmlspecialchars($user['nickname']) ?>">
                                        Smazat
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- User modal -->
    <div id="user-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modal-title">Přidat uživatele</h2>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <div id="modal-alert"></div>
                <form id="user-form">
                    <input type="hidden" id="user-id" name="user_id">
                    
                    <div class="form-group">
                        <label for="user-nickname">Přezdívka:</label>
                        <input type="text" id="user-nickname" name="nickname" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="user-full-name">Celé jméno:</label>
                        <input type="text" id="user-full-name" name="full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="user-email">Email:</label>
                        <input type="email" id="user-email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="user-password">Heslo:</label>
                        <input type="password" id="user-password" name="password">
                        <small id="password-hint">Ponechte prázdné pro zachování stávajícího hesla</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="user-role">Role:</label>
                        <select id="user-role" name="role" required>
                            <option value="USER">USER</option>
                            <option value="EDITOR">EDITOR</option>
                            <option value="ADMIN">ADMIN</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="user-is-active" name="is_active" value="1" checked>
                            Aktivní účet
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Uložit</button>
                    <button type="button" class="btn btn-secondary modal-close">Zrušit</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
    </script>
    <script src="<?= BASE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
