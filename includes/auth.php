<?php
/**
 * Authentication and authorization functions
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

/**
 * Start secure session
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Check if user has required role
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['user_role'];
    
    // ADMIN has all permissions
    if ($userRole === 'ADMIN') {
        return true;
    }
    
    // EDITOR has USER permissions too
    if ($userRole === 'EDITOR' && ($role === 'EDITOR' || $role === 'USER')) {
        return true;
    }
    
    return $userRole === $role;
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        http_response_code(403);
        die('Nemáte oprávnění pro tuto akci.');
    }
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, nickname, full_name, email, role, is_active
        FROM users
        WHERE id = ? AND is_active = 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Login user
 */
function loginUser($email, $password) {
    $db = getDB();
    
    // DEBUG
    error_log("LOGIN ATTEMPT: email=$email");
    
    // Check if account is locked
    $stmt = $db->prepare("
        SELECT id, nickname, full_name, email, password_hash, role, is_active,
               login_attempts, login_locked_until
        FROM users
        WHERE email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    // DEBUG
    error_log("USER FOUND: " . ($user ? "yes (ID: {$user['id']})" : "no"));
    if ($user) {
        error_log("PASSWORD HASH FROM DB: " . $user['password_hash']);
        error_log("PASSWORD VERIFY: " . (password_verify($password, $user['password_hash']) ? "MATCH" : "NO MATCH"));
    }
    
    if (!$user) {
        return ['ok' => false, 'error' => 'Neplatné přihlašovací údaje'];
    }
    
    // Check if account is locked
    if ($user['login_locked_until'] && strtotime($user['login_locked_until']) > time()) {
        $minutes = ceil((strtotime($user['login_locked_until']) - time()) / 60);
        return ['ok' => false, 'error' => "Účet je dočasně uzamčen. Zkuste to za $minutes minut."];
    }
    
    // Check if account is active
    if (!$user['is_active']) {
        return ['ok' => false, 'error' => 'Tento účet je deaktivován'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        // Increment login attempts
        $attempts = $user['login_attempts'] + 1;
        $lockUntil = null;
        
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', strtotime('+' . LOGIN_LOCK_MINUTES . ' minutes'));
        }
        
        $stmt = $db->prepare("
            UPDATE users
            SET login_attempts = ?,
                login_locked_until = ?
            WHERE id = ?
        ");
        $stmt->execute([$attempts, $lockUntil, $user['id']]);
        
        if ($lockUntil) {
            return ['ok' => false, 'error' => 'Příliš mnoho neúspěšných pokusů. Účet byl uzamčen na ' . LOGIN_LOCK_MINUTES . ' minut.'];
        }
        
        return ['ok' => false, 'error' => 'Neplatné přihlašovací údaje'];
    }
    
    // Reset login attempts
    $stmt = $db->prepare("
        UPDATE users
        SET login_attempts = 0,
            login_locked_until = NULL
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_nickname'] = $user['nickname'];
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    return ['ok' => true, 'user' => [
        'id' => $user['id'],
        'nickname' => $user['nickname'],
        'email' => $user['email'],
        'role' => $user['role']
    ]];
}

/**
 * Logout user
 */
function logoutUser() {
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * Check if email exists
 */
function emailExists($email, $excludeUserId = null) {
    $db = getDB();
    
    if ($excludeUserId) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $excludeUserId]);
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
    }
    
    return $stmt->fetch() !== false;
}
