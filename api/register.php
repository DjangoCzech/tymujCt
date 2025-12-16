<?php
/**
 * API: Register new user
 * POST /api/register.php
 * Body: { nickname, full_name, email, password, csrf_token }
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

// Verify CSRF
requireCSRFToken();

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

$nickname = trim($data['nickname'] ?? '');
$fullName = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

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

try {
    $db = getDB();
    
    // Check if email already exists
    if (emailExists($email)) {
        echo json_encode(['ok' => false, 'error' => 'Uživatel s tímto emailem již existuje']);
        exit;
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate activation token
    $activationToken = bin2hex(random_bytes(32));
    
    // Insert new user with role USER and is_active = 0 (waiting for activation)
    $stmt = $db->prepare("
        INSERT INTO users (nickname, full_name, email, password_hash, role, is_active, activation_token)
        VALUES (?, ?, ?, ?, 'USER', 0, ?)
    ");
    $stmt->execute([$nickname, $fullName, $email, $passwordHash, $activationToken]);
    
    $userId = $db->lastInsertId();
    
    // Send activation email
    require_once __DIR__ . '/../includes/mailer.php';
    $activationLink = BASE_URL . '/activate.php?token=' . $activationToken;
    $emailSent = sendActivationEmail($email, $nickname, $activationLink);
    
    // For development/testing: include activation link in response if email fails
    $response = [
        'ok' => true,
        'user_id' => $userId,
        'message' => 'Registrace byla úspěšná! Na váš email jsme odeslali aktivační odkaz.'
    ];
    
    if (!$emailSent) {
        $response['activation_link'] = $activationLink;
        $response['message'] = 'Registrace byla úspěšná! Email se nepodařilo odeslat. Použijte tento odkaz pro aktivaci.';
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Error registering user: " . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Chyba při registraci: ' . $e->getMessage()]);
}
