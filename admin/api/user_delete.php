<?php
/**
 * API: Delete user (ADMIN only)
 * POST /admin/api/user_delete.php
 * Body: { user_id, csrf_token }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/db.php';

startSecureSession();
requireRole('ADMIN');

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

$userId = $data['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['ok' => false, 'error' => 'Chybí ID uživatele']);
    exit;
}

// Prevent deleting yourself
if ($userId == $_SESSION['user_id']) {
    echo json_encode(['ok' => false, 'error' => 'Nemůžete smazat svůj vlastní účet']);
    exit;
}

try {
    $db = getDB();
    
    // Check if user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'Uživatel nebyl nalezen']);
        exit;
    }
    
    // Delete user (attendance and reminders will cascade)
    // Note: trainings created_by will remain (RESTRICT foreign key)
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    echo json_encode(['ok' => true]);
    
} catch (Exception $e) {
    error_log("Error deleting user: " . $e->getMessage());
    
    // Check if error is due to foreign key constraint
    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        echo json_encode(['ok' => false, 'error' => 'Tento uživatel vytvořil tréninky a nemůže být smazán. Můžete ho deaktivovat.']);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Chyba při mazání uživatele']);
    }
}
