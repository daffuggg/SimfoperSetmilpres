<?php
/**
 * Auth Helper Functions
 * Provides enhanced authentication functionality for document viewing
 */

/**
 * Generate a temporary authentication token for document viewing
 * @param int $userId The user ID
 * @param string $role The user role
 * @param int $expires Token expiry time in seconds (default 1 hour)
 * @return string The generated token
 */
function generateDocumentViewToken($userId, $role, $expires = 3600) {
    // Create token data
    $tokenData = [
        'user_id' => $userId,
        'role' => $role,
        'expires' => time() + $expires
    ];
    
    // Add a random element for security
    $tokenData['nonce'] = bin2hex(random_bytes(8));
    
    // Serialize and encode the data
    $tokenJson = json_encode($tokenData);
    $encodedToken = base64_encode($tokenJson);
    
    return $encodedToken;
}

/**
 * Validate a document view token
 * @param string $token The token to validate
 * @return array|false The token data if valid, false otherwise
 */
function validateDocumentViewToken($token) {
    try {
        // Decode the token
        $jsonData = base64_decode($token);
        if (!$jsonData) {
            error_log("Token decode failed");
            return false;
        }
        
        // Parse the JSON
        $tokenData = json_decode($jsonData, true);
        if (!$tokenData) {
            error_log("Token JSON parse failed");
            return false;
        }
        
        // Check if token is expired
        if (!isset($tokenData['expires']) || $tokenData['expires'] < time()) {
            error_log("Token expired");
            return false;
        }
        
        // Check required fields
        if (!isset($tokenData['user_id']) || !isset($tokenData['role'])) {
            error_log("Token missing required fields");
            return false;
        }
        
        return $tokenData;
    } catch (Exception $e) {
        error_log("Token validation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Set secure session cookie parameters
 * Call this function before session_start()
 */
function setSecureSessionParams() {
    // Cookie parameters for enhanced security
    $params = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $params['lifetime'],
        'path' => '/',
        'domain' => $params['domain'],
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

/**
 * Create a more persistent session for document viewing
 */
function setupDocumentViewingSession() {
    // Extend session lifetime
    ini_set('session.gc_maxlifetime', 3600); // 1 hour
    
    // Regenerate session ID to prevent fixation attacks
    if (!isset($_SESSION['document_viewing_initialized'])) {
        session_regenerate_id(true);
        $_SESSION['document_viewing_initialized'] = true;
        $_SESSION['document_viewing_time'] = time();
    }
}