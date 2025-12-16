<?php
/**
 * Trainings list page - main dashboard
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/db.php';

startSecureSession();
requireLogin();

$currentUser = getCurrentUser();
$csrfToken = generateCSRFToken();

// Get filter (upcoming or history)
$filter = $_GET['filter'] ?? 'upcoming';

// Get all activities for filter
$db = getDB();
$stmt = $db->query("SELECT id, name FROM activities ORDER BY name");
$activities = $stmt->fetchAll();

// Get trainings with attendance data
$now = date('Y-m-d H:i:s');

if ($filter === 'history') {
    $stmt = $db->prepare("
        SELECT 
            t.id,
            t.activity_id,
            t.start_datetime,
            t.end_datetime,
            t.location,
            t.note,
            t.status,
            a.name AS activity_name,
            my_att.status AS my_status,
            COUNT(DISTINCT CASE WHEN att.status = 'YES' THEN att.user_id END) AS count_yes,
            COUNT(DISTINCT CASE WHEN att.status = 'NO' THEN att.user_id END) AS count_no,
            COUNT(DISTINCT CASE WHEN att.status IS NULL THEN att.user_id END) AS count_null
        FROM trainings t
        JOIN activities a ON t.activity_id = a.id
        LEFT JOIN attendance my_att ON t.id = my_att.training_id AND my_att.user_id = ?
        LEFT JOIN attendance att ON t.id = att.training_id
        WHERE t.start_datetime < ?
        GROUP BY t.id
        ORDER BY t.start_datetime DESC
        LIMIT 50
    ");
    $stmt->execute([$currentUser['id'], $now]);
} else {
    $stmt = $db->prepare("
        SELECT 
            t.id,
            t.activity_id,
            t.start_datetime,
            t.end_datetime,
            t.location,
            t.note,
            t.status,
            a.name AS activity_name,
            my_att.status AS my_status,
            COUNT(DISTINCT CASE WHEN att.status = 'YES' THEN att.user_id END) AS count_yes,
            COUNT(DISTINCT CASE WHEN att.status = 'NO' THEN att.user_id END) AS count_no,
            COUNT(DISTINCT CASE WHEN att.status IS NULL THEN att.user_id END) AS count_null
        FROM trainings t
        JOIN activities a ON t.activity_id = a.id
        LEFT JOIN attendance my_att ON t.id = my_att.training_id AND my_att.user_id = ?
        LEFT JOIN attendance att ON t.id = att.training_id
        WHERE t.start_datetime >= ?
        GROUP BY t.id
        ORDER BY t.start_datetime ASC
    ");
    $stmt->execute([$currentUser['id'], $now]);
}

$trainings = $stmt->fetchAll();

// For each training, get list of users with their attendance
$trainingAttendance = [];
foreach ($trainings as $training) {
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.nickname,
            u.full_name,
            COALESCE(att.status, 'NULL') AS attendance_status
        FROM users u
        LEFT JOIN attendance att ON att.user_id = u.id AND att.training_id = ?
        WHERE u.is_active = 1
        ORDER BY u.full_name
    ");
    $stmt->execute([$training['id']]);
    $attendees = $stmt->fetchAll();
    
    $trainingAttendance[$training['id']] = [
        'yes' => [],
        'no' => [],
        'null' => []
    ];
    
    foreach ($attendees as $attendee) {
        $status = $attendee['attendance_status'];
        if ($status === 'YES') {
            $trainingAttendance[$training['id']]['yes'][] = $attendee['full_name'];
        } elseif ($status === 'NO') {
            $trainingAttendance[$training['id']]['no'][] = $attendee['full_name'];
        } else {
            $trainingAttendance[$training['id']]['null'][] = $attendee['full_name'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tréninky - <?= APP_NAME ?></title>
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
                <?php if (hasRole('EDITOR')): ?>
                    <a href="<?= BASE_URL ?>/editor/trainings_form.php">Přidat trénink</a>
                <?php endif; ?>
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
            <h1>Tréninky</h1>
            <div class="filter-tabs">
                <a href="?filter=upcoming" class="filter-tab <?= $filter === 'upcoming' ? 'active' : '' ?>">
                    Nadcházející
                </a>
                <a href="?filter=history" class="filter-tab <?= $filter === 'history' ? 'active' : '' ?>">
                    Historie
                </a>
            </div>
        </div>

        <?php if (empty($trainings)): ?>
            <div class="alert alert-info">
                <?php if ($filter === 'upcoming'): ?>
                    Žádné nadcházející tréninky.
                <?php else: ?>
                    Žádné historické tréninky.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="trainings-list" id="trainings-list">
                <?php foreach ($trainings as $training): ?>
                    <?php
                        $startDate = new DateTime($training['start_datetime']);
                        $endDate = new DateTime($training['end_datetime']);
                        $isCancelled = $training['status'] === 'cancelled';
                        
                        // Czech day names
                        $czechDays = [
                            'Monday' => 'pondělí',
                            'Tuesday' => 'úterý',
                            'Wednesday' => 'středa',
                            'Thursday' => 'čtvrtek',
                            'Friday' => 'pátek',
                            'Saturday' => 'sobota',
                            'Sunday' => 'neděle'
                        ];
                        $dayName = $czechDays[$startDate->format('l')] ?? $startDate->format('l');
                    ?>
                    <div class="training-card <?= $isCancelled ? 'cancelled' : '' ?>" data-training-id="<?= $training['id'] ?>">
                        <div class="training-header">
                            <div class="training-activity">
                                <?= htmlspecialchars($training['activity_name']) ?>
                                <?php if ($isCancelled): ?>
                                    <span class="badge badge-danger">Zrušeno</span>
                                <?php endif; ?>
                            </div>
                            <div class="training-actions">
                                <a href="<?= BASE_URL ?>/calendar.php?training_id=<?= $training['id'] ?>" 
                                   class="btn btn-sm btn-secondary" title="Stáhnout ICS">
                                    📅 Kalendář
                                </a>
                                <?php if (hasRole('EDITOR')): ?>
                                    <a href="<?= BASE_URL ?>/editor/training_edit.php?id=<?= $training['id'] ?>" 
                                       class="btn btn-sm btn-primary">
                                        ✏️ Upravit
                                    </a>
                                    <button class="btn btn-sm btn-danger delete-training" 
                                            data-training-id="<?= $training['id'] ?>">
                                        Smazat
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="training-datetime">
                            <strong><?= $startDate->format('d.m.Y') ?> (<?= $dayName ?>)</strong><br>
                            <?= $startDate->format('H:i') ?> - <?= $endDate->format('H:i') ?>
                        </div>
                        
                        <?php if ($training['location']): ?>
                            <div class="training-location">
                                📍 <?= htmlspecialchars($training['location']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($training['note']): ?>
                            <div class="training-note">
                                💬 <?= nl2br(htmlspecialchars($training['note'])) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!$isCancelled): ?>
                            <div class="training-attendance">
                                <div class="attendance-buttons">
                                    <button class="btn-attendance <?= $training['my_status'] === 'YES' ? 'active' : '' ?>" 
                                            data-training-id="<?= $training['id'] ?>"
                                            data-status="YES">
                                        ✓ Půjdu
                                    </button>
                                    <button class="btn-attendance <?= $training['my_status'] === 'NO' ? 'active' : '' ?>"
                                            data-training-id="<?= $training['id'] ?>"
                                            data-status="NO">
                                        ✗ Nepůjdu
                                    </button>
                                    <button class="btn-attendance <?= $training['my_status'] === null ? 'active' : '' ?>"
                                            data-training-id="<?= $training['id'] ?>"
                                            data-status="">
                                        ○ Zrušit volbu
                                    </button>
                                </div>
                                
                                <div class="attendance-stats">
                                    <span class="stat stat-yes">✓ <?= $training['count_yes'] ?></span>
                                    <span class="stat stat-no">✗ <?= $training['count_no'] ?></span>
                                    <span class="stat stat-null">○ <?= $training['count_null'] ?></span>
                                </div>
                                
                                <!-- Detailed attendance lists -->
                                <div class="attendance-details">
                                    <?php 
                                    $attendanceData = $trainingAttendance[$training['id']];
                                    ?>
                                    
                                    <?php if (!empty($attendanceData['yes'])): ?>
                                        <div class="attendance-group">
                                            <strong class="attendance-group-title attendance-yes">✓ Půjdou (<?= count($attendanceData['yes']) ?>):</strong>
                                            <div class="attendance-names">
                                                <?php foreach ($attendanceData['yes'] as $name): ?>
                                                    <span class="attendance-badge badge-yes"><?= htmlspecialchars($name) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($attendanceData['no'])): ?>
                                        <div class="attendance-group">
                                            <strong class="attendance-group-title attendance-no">✗ Nepůjdou (<?= count($attendanceData['no']) ?>):</strong>
                                            <div class="attendance-names">
                                                <?php foreach ($attendanceData['no'] as $name): ?>
                                                    <span class="attendance-badge badge-no"><?= htmlspecialchars($name) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($attendanceData['null'])): ?>
                                        <div class="attendance-group">
                                            <strong class="attendance-group-title attendance-null">○ Nerozhodli se (<?= count($attendanceData['null']) ?>):</strong>
                                            <div class="attendance-names">
                                                <?php foreach ($attendanceData['null'] as $name): ?>
                                                    <span class="attendance-badge badge-null"><?= htmlspecialchars($name) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const CSRF_TOKEN = '<?= $csrfToken ?>';
    </script>
    <script src="<?= BASE_URL ?>/assets/js/trainings.js"></script>
</body>
</html>
