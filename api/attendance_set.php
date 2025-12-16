<?php
/**
 * API: Set attendance status for a training
 * POST /api/attendance_set.php
 * Body: { training_id, status: 'YES'|'NO'|null, csrf_token }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/db.php';

startSecureSession();
requireLogin();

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

$trainingId = $data['training_id'] ?? null;
$status = $data['status'] ?? null;

// Validate input
if (!$trainingId) {
    echo json_encode(['ok' => false, 'error' => 'Chybí ID tréninku']);
    exit;
}

// Validate status (YES, NO, or null)
if ($status !== null && $status !== 'YES' && $status !== 'NO') {
    echo json_encode(['ok' => false, 'error' => 'Neplatný status']);
    exit;
}

try {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    
    // Check if training exists and is active
    $stmt = $db->prepare("
        SELECT id, status
        FROM trainings
        WHERE id = ?
    ");
    $stmt->execute([$trainingId]);
    $training = $stmt->fetch();
    
    if (!$training) {
        echo json_encode(['ok' => false, 'error' => 'Trénink nebyl nalezen']);
        exit;
    }
    
    if ($training['status'] === 'cancelled') {
        echo json_encode(['ok' => false, 'error' => 'Tento trénink byl zrušen']);
        exit;
    }
    
    // Check if attendance record exists
    $stmt = $db->prepare("
        SELECT id
        FROM attendance
        WHERE training_id = ? AND user_id = ?
    ");
    $stmt->execute([$trainingId, $userId]);
    $attendance = $stmt->fetch();
    
    if ($attendance) {
        // Update existing record
        $stmt = $db->prepare("
            UPDATE attendance
            SET status = ?,
                updated_at = NOW()
            WHERE training_id = ? AND user_id = ?
        ");
        $stmt->execute([$status, $trainingId, $userId]);
    } else {
        // Insert new record
        $stmt = $db->prepare("
            INSERT INTO attendance (training_id, user_id, status)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$trainingId, $userId, $status]);
    }
    
    echo json_encode(['ok' => true]);
    
} catch (Exception $e) {
    error_log("Error setting attendance: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při ukládání účasti']);
}
