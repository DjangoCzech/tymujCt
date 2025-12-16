<?php
/**
 * Editor: Create/manage trainings form
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();
requireRole('EDITOR');

$currentUser = getCurrentUser();
$csrfToken = generateCSRFToken();

// Get activities
$db = getDB();
$stmt = $db->query("SELECT id, name FROM activities ORDER BY name");
$activities = $stmt->fetchAll();

$daysOfWeek = [
    0 => 'Neděle',
    1 => 'Pondělí',
    2 => 'Úterý',
    3 => 'Středa',
    4 => 'Čtvrtek',
    5 => 'Pátek',
    6 => 'Sobota'
];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přidat trénink - <?= APP_NAME ?></title>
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
                <a href="<?= BASE_URL ?>/editor/trainings_form.php" class="active">Přidat trénink</a>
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
        <h1>Správa tréninků</h1>
        
        <div class="tabs">
            <button class="tab-button active" data-tab="single">Jeden trénink</button>
            <button class="tab-button" data-tab="bulk">Hromadné vytvoření</button>
        </div>
        
        <!-- Single training form -->
        <div class="tab-content active" id="tab-single">
            <div class="card">
                <h2>Vytvořit jeden trénink</h2>
                <div id="single-alert"></div>
                
                <form id="single-form">
                    <div class="form-group">
                        <label for="single-activity">Aktivita:</label>
                        <select id="single-activity" name="activity_id" required>
                            <?php foreach ($activities as $activity): ?>
                                <option value="<?= $activity['id'] ?>"><?= htmlspecialchars($activity['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="single-date">Datum:</label>
                            <input type="date" id="single-date" name="date" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="single-time-from">Čas od:</label>
                            <input type="time" id="single-time-from" name="time_from" value="19:00" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="single-time-to">Čas do:</label>
                            <input type="time" id="single-time-to" name="time_to" value="20:00" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="single-location">Místo:</label>
                        <input type="text" id="single-location" name="location" placeholder="Sportovní hala...">
                    </div>
                    
                    <div class="form-group">
                        <label for="single-note">Poznámka:</label>
                        <textarea id="single-note" name="note" rows="3" placeholder="Volitelná poznámka..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Vytvořit trénink</button>
                    <a href="<?= BASE_URL ?>/trainings.php" class="btn btn-secondary">Zpět</a>
                </form>
            </div>
        </div>
        
        <!-- Bulk training form -->
        <div class="tab-content" id="tab-bulk">
            <div class="card">
                <h2>Hromadné vytvoření tréninků</h2>
                <p>Vytvořte tréninky podle pravidla opakování (např. každý čtvrtek po dobu 6 měsíců).</p>
                
                <div id="bulk-alert"></div>
                
                <form id="bulk-form">
                    <div class="form-group">
                        <label for="bulk-activity">Aktivita:</label>
                        <select id="bulk-activity" name="activity_id" required>
                            <?php foreach ($activities as $activity): ?>
                                <option value="<?= $activity['id'] ?>"><?= htmlspecialchars($activity['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="bulk-day-of-week">Den v týdnu:</label>
                        <select id="bulk-day-of-week" name="day_of_week" required>
                            <?php foreach ($daysOfWeek as $dayNum => $dayName): ?>
                                <option value="<?= $dayNum ?>" <?= $dayNum === 4 ? 'selected' : '' ?>>
                                    <?= $dayName ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bulk-time-from">Čas od:</label>
                            <input type="time" id="bulk-time-from" name="time_from" value="19:00" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="bulk-time-to">Čas do:</label>
                            <input type="time" id="bulk-time-to" name="time_to" value="20:00" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bulk-date-from">Datum od:</label>
                            <input type="date" id="bulk-date-from" name="date_from" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="bulk-date-to">Datum do:</label>
                            <input type="date" id="bulk-date-to" name="date_to" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="bulk-location">Místo:</label>
                        <input type="text" id="bulk-location" name="location" placeholder="Sportovní hala...">
                    </div>
                    
                    <div class="form-group">
                        <label for="bulk-note">Poznámka:</label>
                        <textarea id="bulk-note" name="note" rows="3" placeholder="Volitelná poznámka..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Vytvořit tréninky</button>
                    <a href="<?= BASE_URL ?>/trainings.php" class="btn btn-secondary">Zpět</a>
                </form>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
    </script>
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
