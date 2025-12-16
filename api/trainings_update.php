<?php
/**
 * API: Update existing training
 * POST /api/trainings_update.php
 * Body: { training_id, activity_id, start_date, start_time, end_time, location, note, csrf_token }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// Must be logged in and have EDITOR or ADMIN role
requireLogin();
requireRole('EDITOR');

// Verify CSRF
requireCSRFToken();

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

$trainingId = (int)($data['training_id'] ?? 0);
$activityId = (int)($data['activity_id'] ?? 0);
$startDate = $data['start_date'] ?? '';
$startTime = $data['start_time'] ?? '';
$endTime = $data['end_time'] ?? '';
$location = trim($data['location'] ?? '');
$note = trim($data['note'] ?? '');

// Validate
if (!$trainingId) {
    echo json_encode(['ok' => false, 'error' => 'ID tréninku je povinné']);
    exit;
}

if (!$activityId) {
    echo json_encode(['ok' => false, 'error' => 'Aktivita je povinná']);
    exit;
}

if (empty($startDate) || empty($startTime) || empty($endTime)) {
    echo json_encode(['ok' => false, 'error' => 'Datum a časy jsou povinné']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát data']);
    exit;
}

// Validate time format
if (!preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát času']);
    exit;
}

try {
    $db = getDB();
    
    // Check if training exists
    $stmt = $db->prepare("SELECT id FROM trainings WHERE id = ?");
    $stmt->execute([$trainingId]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Trénink nebyl nalezen']);
        exit;
    }
    
    // Check if activity exists
    $stmt = $db->prepare("SELECT id FROM activities WHERE id = ?");
    $stmt->execute([$activityId]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Aktivita neexistuje']);
        exit;
    }
    
    // Create datetime strings
    $startDatetime = $startDate . ' ' . $startTime . ':00';
    $endDatetime = $startDate . ' ' . $endTime . ':00';
    
    // Validate that end time is after start time
    if (strtotime($endDatetime) <= strtotime($startDatetime)) {
        echo json_encode(['ok' => false, 'error' => 'Konec tréninku musí být po začátku']);
        exit;
    }
    
    // Update training
    $stmt = $db->prepare("
        UPDATE trainings 
        SET 
            activity_id = ?,
            start_datetime = ?,
            end_datetime = ?,
            location = ?,
            note = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $activityId,
        $startDatetime,
        $endDatetime,
        $location,
        $note,
        $trainingId
    ]);
    
    echo json_encode([
        'ok' => true,
        'training_id' => $trainingId,
        'message' => 'Trénink byl úspěšně upraven'
    ]);
    
} catch (Exception $e) {
    error_log("Error updating training: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při ukládání tréninku: ' . $e->getMessage()]);
}
