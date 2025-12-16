<?php
/**
 * API: Update user (ADMIN only)
 * POST /admin/api/user_update.php
 * Body: { user_id, nickname, full_name, email, role, is_active, password (optional), csrf_token }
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
$nickname = trim($data['nickname'] ?? '');
$fullName = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$role = $data['role'] ?? 'USER';
$isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
$password = $data['password'] ?? '';

// Validate input
if (!$userId) {
    echo json_encode(['ok' => false, 'error' => 'Chybí ID uživatele']);
    exit;
}

if (empty($nickname) || empty($fullName) || empty($email)) {
    echo json_encode(['ok' => false, 'error' => 'Všechna pole jsou povinná']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát emailu']);
    exit;
}

if (!in_array($role, ['USER', 'EDITOR', 'ADMIN'])) {
    echo json_encode(['ok' => false, 'error' => 'Neplatná role']);
    exit;
}

if ($password && strlen($password) < PASSWORD_MIN_LENGTH) {
    echo json_encode(['ok' => false, 'error' => 'Heslo musí mít minimálně ' . PASSWORD_MIN_LENGTH . ' znaků']);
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
    
    // Check if email is used by another user
    if (emailExists($email, $userId)) {
        echo json_encode(['ok' => false, 'error' => 'Tento email již používá jiný uživatel']);
        exit;
    }
    
    // Check if account is being activated (was inactive, now active)
    $stmt = $db->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $oldUser = $stmt->fetch();
    $wasInactive = !$oldUser['is_active'];
    $willBeActive = $isActive == 1;
    $sendActivationEmail = $wasInactive && $willBeActive;
    
    // Update user
    if ($password) {
        // Update with new password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            UPDATE users
            SET nickname = ?,
                full_name = ?,
                email = ?,
                password_hash = ?,
                role = ?,
                is_active = ?,
                activation_token = NULL
            WHERE id = ?
        ");
        $stmt->execute([$nickname, $fullName, $email, $passwordHash, $role, $isActive, $userId]);
    } else {
        // Update without changing password
        $stmt = $db->prepare("
            UPDATE users
            SET nickname = ?,
                full_name = ?,
                email = ?,
                role = ?,
                is_active = ?,
                activation_token = NULL
            WHERE id = ?
        ");
        $stmt->execute([$nickname, $fullName, $email, $role, $isActive, $userId]);
    }
    
    // Send email if account was just activated by admin
    if ($sendActivationEmail) {
        require_once __DIR__ . '/../../includes/mailer.php';
        sendAccountActivatedEmail($email, $nickname);
    }
    
    echo json_encode(['ok' => true]);
    
} catch (Exception $e) {
    error_log("Error updating user: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při aktualizaci uživatele']);
}
