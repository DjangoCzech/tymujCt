<?php
/**
 * API: Update user profile
 * POST /api/profile_update.php
 * Body: { nickname, full_name, email, csrf_token }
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

$nickname = trim($data['nickname'] ?? '');
$fullName = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');

// Validate input
if (empty($nickname) || empty($fullName) || empty($email)) {
    echo json_encode(['ok' => false, 'error' => 'Všechna pole jsou povinná']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát emailu']);
    exit;
}

try {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    
    // Check if email is already used by another user
    if (emailExists($email, $userId)) {
        echo json_encode(['ok' => false, 'error' => 'Tento email již používá jiný uživatel']);
        exit;
    }
    
    // Update user
    $stmt = $db->prepare("
        UPDATE users
        SET nickname = ?,
            full_name = ?,
            email = ?
        WHERE id = ?
    ");
    $stmt->execute([$nickname, $fullName, $email, $userId]);
    
    // Update session
    $_SESSION['user_nickname'] = $nickname;
    
    echo json_encode(['ok' => true]);
    
} catch (Exception $e) {
    error_log("Error updating profile: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při ukládání profilu']);
}
