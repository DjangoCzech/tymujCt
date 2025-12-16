<?php
/**
 * API: Create new user (ADMIN only)
 * POST /admin/api/user_create.php
 * Body: { nickname, full_name, email, password, role, csrf_token }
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

$nickname = trim($data['nickname'] ?? '');
$fullName = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? 'USER';

// Validate input
if (empty($nickname) || empty($fullName) || empty($email) || empty($password)) {
    echo json_encode(['ok' => false, 'error' => 'Všechna pole jsou povinná']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Neplatný formát emailu']);
    exit;
}

if (strlen($password) < PASSWORD_MIN_LENGTH) {
    echo json_encode(['ok' => false, 'error' => 'Heslo musí mít minimálně ' . PASSWORD_MIN_LENGTH . ' znaků']);
    exit;
}

if (!in_array($role, ['USER', 'EDITOR', 'ADMIN'])) {
    echo json_encode(['ok' => false, 'error' => 'Neplatná role']);
    exit;
}

try {
    $db = getDB();
    
    // Check if email already exists
    if (emailExists($email)) {
        echo json_encode(['ok' => false, 'error' => 'Uživatel s tímto emailem již existuje']);
        exit;
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $db->prepare("
        INSERT INTO users (nickname, full_name, email, password_hash, role, is_active)
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$nickname, $fullName, $email, $passwordHash, $role]);
    
    $userId = $db->lastInsertId();
    
    echo json_encode([
        'ok' => true,
        'user_id' => $userId
    ]);
    
} catch (Exception $e) {
    error_log("Error creating user: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při vytváření uživatele']);
}
