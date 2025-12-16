<?php
/**
 * API: Bulk create trainings with recurrence rule
 * POST /api/trainings_bulk_create.php
 * Body: { 
 *   activity_id, 
 *   day_of_week: 0-6 (0=Sunday, 4=Thursday),
 *   time_from: 'HH:MM',
 *   time_to: 'HH:MM',
 *   date_from: 'YYYY-MM-DD',
 *   date_to: 'YYYY-MM-DD',
 *   location,
 *   note,
 *   csrf_token
 * }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();
requireRole('EDITOR');

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// Verify CSRF
requireCSRFToken();

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

$activityId = $data['activity_id'] ?? null;
$dayOfWeek = $data['day_of_week'] ?? null;
$timeFrom = $data['time_from'] ?? null;
$timeTo = $data['time_to'] ?? null;
$dateFrom = $data['date_from'] ?? null;
$dateTo = $data['date_to'] ?? null;
$location = $data['location'] ?? '';
$note = $data['note'] ?? '';

// Validate input
if ($activityId === null || $dayOfWeek === null || !$timeFrom || !$timeTo || !$dateFrom || !$dateTo) {
    echo json_encode(['ok' => false, 'error' => 'Chybí povinné údaje']);
    exit;
}

// Validate day of week (0-6)
$dayOfWeek = intval($dayOfWeek);
if ($dayOfWeek < 0 || $dayOfWeek > 6) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný den v týdnu (0-6)']);
    exit;
}

// Validate dates
$startDate = DateTime::createFromFormat('Y-m-d', $dateFrom);
$endDate = DateTime::createFromFormat('Y-m-d', $dateTo);

if (!$startDate || !$endDate) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát data']);
    exit;
}

if ($endDate < $startDate) {
    echo json_encode(['ok' => false, 'error' => 'Datum konce musí být později než datum začátku']);
    exit;
}

try {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    
    // Check if activity exists
    $stmt = $db->prepare("SELECT id FROM activities WHERE id = ?");
    $stmt->execute([$activityId]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Aktivita nebyla nalezena']);
        exit;
    }
    
    $created = 0;
    $skipped = 0;
    
    // Iterate through all dates in range
    $currentDate = clone $startDate;
    
    while ($currentDate <= $endDate) {
        // Check if current date matches the desired day of week
        $currentDayOfWeek = intval($currentDate->format('w'));
        
        if ($currentDayOfWeek === $dayOfWeek) {
            // Create datetime strings
            $startDatetime = $currentDate->format('Y-m-d') . ' ' . $timeFrom . ':00';
            $endDatetime = $currentDate->format('Y-m-d') . ' ' . $timeTo . ':00';
            
            // Check if this training already exists
            $stmt = $db->prepare("
                SELECT id
                FROM trainings
                WHERE activity_id = ? AND start_datetime = ?
            ");
            $stmt->execute([$activityId, $startDatetime]);
            
            if ($stmt->fetch()) {
                $skipped++;
            } else {
                // Insert new training
                $stmt = $db->prepare("
                    INSERT INTO trainings (activity_id, start_datetime, end_datetime, location, note, status, created_by)
                    VALUES (?, ?, ?, ?, ?, 'active', ?)
                ");
                $stmt->execute([
                    $activityId,
                    $startDatetime,
                    $endDatetime,
                    $location,
                    $note,
                    $userId
                ]);
                $created++;
            }
        }
        
        // Move to next day
        $currentDate->modify('+1 day');
    }
    
    echo json_encode([
        'ok' => true,
        'created' => $created,
        'skipped' => $skipped
    ]);
    
} catch (Exception $e) {
    error_log("Error bulk creating trainings: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při hromadném vytváření tréninků']);
}
