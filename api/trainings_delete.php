<?php
/**
 * API: Delete training
 * POST /api/trainings_delete.php
 * Body: { training_id, csrf_token }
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

$trainingId = $data['training_id'] ?? null;

if (!$trainingId) {
    echo json_encode(['ok' => false, 'error' => 'Chybí ID tréninku']);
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
    
    // Delete training (cascade will delete attendance and reminders)
    $stmt = $db->prepare("DELETE FROM trainings WHERE id = ?");
    $stmt->execute([$trainingId]);
    
    echo json_encode(['ok' => true]);
    
} catch (Exception $e) {
    error_log("Error deleting training: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při mazání tréninku']);
}
