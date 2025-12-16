<?php
/**
 * API: Create single training
 * POST /api/trainings_create.php
 * Body: { activity_id, start_datetime, end_datetime, location, note, csrf_token }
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
$startDatetime = $data['start_datetime'] ?? null;
$endDatetime = $data['end_datetime'] ?? null;
$location = $data['location'] ?? '';
$note = $data['note'] ?? '';

// Validate input
if (!$activityId || !$startDatetime || !$endDatetime) {
    echo json_encode(['ok' => false, 'error' => 'Chybí povinné údaje']);
    exit;
}

// Validate datetime format
$start = DateTime::createFromFormat('Y-m-d H:i', $startDatetime);
$end = DateTime::createFromFormat('Y-m-d H:i', $endDatetime);

if (!$start || !$end) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát data a času']);
    exit;
}

if ($end <= $start) {
    echo json_encode(['ok' => false, 'error' => 'Čas konce musí být později než čas začátku']);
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
    
    // Check for duplicate
    $stmt = $db->prepare("
        SELECT id
        FROM trainings
        WHERE activity_id = ? AND start_datetime = ?
    ");
    $stmt->execute([$activityId, $start->format('Y-m-d H:i:s')]);
    
    if ($stmt->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Trénink v tento čas již existuje']);
        exit;
    }
    
    // Insert training
    $stmt = $db->prepare("
        INSERT INTO trainings (activity_id, start_datetime, end_datetime, location, note, status, created_by)
        VALUES (?, ?, ?, ?, ?, 'active', ?)
    ");
    $stmt->execute([
        $activityId,
        $start->format('Y-m-d H:i:s'),
        $end->format('Y-m-d H:i:s'),
        $location,
        $note,
        $userId
    ]);
    
    $trainingId = $db->lastInsertId();
    
    echo json_encode([
        'ok' => true,
        'training_id' => $trainingId
    ]);
    
} catch (Exception $e) {
    error_log("Error creating training: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při vytváření tréninku']);
}
