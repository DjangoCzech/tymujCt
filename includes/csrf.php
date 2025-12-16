<?php
/**
 * CSRF protection functions
 */

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Get CSRF token from request (POST or JSON)
 */
function getCSRFTokenFromRequest() {
    // Check POST data
    if (isset($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    
    // Check JSON body
    $json = file_get_contents('php://input');
    if ($json) {
        $data = json_decode($json, true);
        if (isset($data['csrf_token'])) {
            return $data['csrf_token'];
        }
    }
    
    return null;
}

/**
 * Require valid CSRF token or die
 */
function requireCSRFToken() {
    $token = getCSRFTokenFromRequest();
    if (!$token || !verifyCSRFToken($token)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Neplatný CSRF token']);
        exit;
    }
}
