<?php
/**
 * Edit training page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();
requireLogin();
requireRole('EDITOR');

$csrfToken = generateCSRFToken();

// Get training ID
$trainingId = (int)($_GET['id'] ?? 0);

if (!$trainingId) {
    header('Location: ' . BASE_URL . '/trainings.php');
    exit;
}

// Get training data
$db = getDB();
$stmt = $db->prepare("
    SELECT 
        t.*,
        a.name AS activity_name
    FROM trainings t
    JOIN activities a ON t.activity_id = a.id
    WHERE t.id = ?
");
$stmt->execute([$trainingId]);
$training = $stmt->fetch();

if (!$training) {
    header('Location: ' . BASE_URL . '/trainings.php');
    exit;
}

// Get all activities
$stmt = $db->query("SELECT id, name FROM activities ORDER BY name");
$activities = $stmt->fetchAll();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upravit trénink - <?= APP_NAME ?></title>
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
                <?php if (hasRole('ADMIN')): ?>
                    <a href="<?= BASE_URL ?>/admin/users.php">Uživatelé</a>
                <?php endif; ?>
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
            <h1>Upravit trénink</h1>
        </div>

        <div id="form-alert"></div>

        <form id="edit-training-form" class="form-card">
            <div class="form-group">
                <label for="activity_id">Aktivita: *</label>
                <select id="activity_id" name="activity_id" required>
                    <option value="">-- Vyberte aktivitu --</option>
                    <?php foreach ($activities as $activity): ?>
                        <option value="<?= $activity['id'] ?>" 
                                <?= $activity['id'] == $training['activity_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($activity['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Datum: *</label>
                    <input type="date" id="start_date" name="start_date" 
                           value="<?= date('Y-m-d', strtotime($training['start_datetime'])) ?>" required>
                </div>

                <div class="form-group">
                    <label for="start_time">Začátek: *</label>
                    <input type="time" id="start_time" name="start_time" 
                           value="<?= date('H:i', strtotime($training['start_datetime'])) ?>" required>
                </div>

                <div class="form-group">
                    <label for="end_time">Konec: *</label>
                    <input type="time" id="end_time" name="end_time" 
                           value="<?= date('H:i', strtotime($training['end_datetime'])) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="location">Místo:</label>
                <input type="text" id="location" name="location" 
                       value="<?= htmlspecialchars($training['location'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="note">Poznámka:</label>
                <textarea id="note" name="note" rows="3"><?= htmlspecialchars($training['note'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Uložit změny</button>
                <a href="<?= BASE_URL ?>/trainings.php" class="btn btn-secondary">Zrušit</a>
            </div>
        </form>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
        const TRAINING_ID = <?= $trainingId ?>;

        document.getElementById('edit-training-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(e.target);
            const data = {
                training_id: TRAINING_ID,
                activity_id: formData.get('activity_id'),
                start_date: formData.get('start_date'),
                start_time: formData.get('start_time'),
                end_time: formData.get('end_time'),
                location: formData.get('location'),
                note: formData.get('note'),
                csrf_token: CSRF_TOKEN
            };

            try {
                const response = await fetch(BASE_URL + '/api/trainings_update.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.ok) {
                    showAlert('success', 'Trénink byl úspěšně upraven!');
                    setTimeout(() => {
                        window.location.href = BASE_URL + '/trainings.php';
                    }, 1000);
                } else {
                    showAlert('error', result.error);
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('error', 'Chyba při ukládání tréninku');
            }
        });

        function showAlert(type, message) {
            const alertDiv = document.getElementById('form-alert');
            alertDiv.className = 'alert alert-' + type;
            alertDiv.textContent = message;
            alertDiv.style.display = 'block';
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>
</body>
</html>
