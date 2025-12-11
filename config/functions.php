<?php
// config/functions.php

// Check user session
function checkUserSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, null, 'Unauthorized access', 401);
        exit;
    }
    return $_SESSION['user_id'];
}

// Send JSON response
function sendResponse($success, $data = null, $message = '', $httpCode = 200) {
    // Check if headers already sent to avoid "Headers already sent" warning
    if (!headers_sent()) {
        header('Content-Type: application/json');
        http_response_code($httpCode);
    }
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

// Calculate duration from date
function calculateDuration($dateString) {
    if (!$dateString) return null;
    
    try {
        $startDate = new DateTime($dateString);
        $currentDate = new DateTime();
        $diff = $startDate->diff($currentDate);
        
        $years = $diff->y;
        $months = $diff->m;
        
        if ($years > 0) {
            return $years . ' tahun ' . ($months > 0 ? $months . ' bulan' : '');
        } else {
            return $months . ' bulan';
        }
    } catch (Exception $e) {
        return null;
    }
}

// Log activity - Fixed table name and improved function
function logActivity($pdo, $userId, $action, $description, $personnelId = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, personnel_id, action, description, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $personnelId, $action, $description]);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

// Get client IP address (moved from network-security.php)
function getClientIP() {
    $ipaddress = '';
    
    // Check for IP from shared internet
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    }
    // Check for IP passed from proxy
    elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    }
    elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    }
    elseif (isset($_SERVER['HTTP_FORWARDED'])) {
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    }
    elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    }
    else {
        $ipaddress = 'UNKNOWN';
    }
    
    // Handle multiple IPs (take the first one)
    if (strpos($ipaddress, ',') !== false) {
        $ips = explode(',', $ipaddress);
        $ipaddress = trim($ips[0]);
    }
    
    return $ipaddress;
}

// Enable CORS if needed
function enableCORS() {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        exit(0);
    }
}
?>