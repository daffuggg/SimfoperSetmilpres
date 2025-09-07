<?php
// config/network-security.php

// Konfigurasi IP yang diizinkan
$allowed_networks = [
    '127.0.0.1',        // localhost
    '::1',              // localhost IPv6
    '192.168.',         // Local network Class C
    '10.',              // Private network Class A
    '172.16.',          // Private network Class B
    '172.17.',
    '172.18.',
    '172.19.',
    '172.20.',
    '172.21.',
    '172.22.',
    '172.23.',
    '172.24.',
    '172.25.',
    '172.26.',
    '172.27.',
    '172.28.',
    '172.29.',
    '172.30.',
    '172.31.',
    // Tambahkan IP kantor spesifik di sini nanti
    // Contoh: '202.134.4.210', // IP Kantor Kemensetneg
];

// Function to get client IP address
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

// Function to check if IP is allowed
function isAllowedIP($client_ip = null) {
    global $allowed_networks;
    
    if ($client_ip === null) {
        $client_ip = getClientIP();
    }
    
    // Allow unknown IPs in development (comment this in production)
    if ($client_ip === 'UNKNOWN') {
        return true; // Change to false in production
    }
    
    // Check against allowed networks
    foreach ($allowed_networks as $network) {
        if (strpos($client_ip, $network) === 0) {
            return true;
        }
    }
    
    return false;
}

// Function to check if request is from local network
function isLocalNetwork($ip = null) {
    if ($ip === null) {
        $ip = getClientIP();
    }
    
    $local_networks = [
        '127.0.0.1',
        '::1',
        '192.168.',
        '10.',
        '172.16.',
        '172.17.',
        '172.18.',
        '172.19.',
        '172.20.',
        '172.21.',
        '172.22.',
        '172.23.',
        '172.24.',
        '172.25.',
        '172.26.',
        '172.27.',
        '172.28.',
        '172.29.',
        '172.30.',
        '172.31.'
    ];
    
    foreach ($local_networks as $network) {
        if (strpos($ip, $network) === 0) {
            return true;
        }
    }
    
    return false;
}

// Function to validate and enforce network security
function enforceNetworkSecurity() {
    $client_ip = getClientIP();
    
    if (!isAllowedIP($client_ip)) {
        // Log unauthorized access attempt
        error_log("Unauthorized access attempt from IP: " . $client_ip);
        
        // Return 403 Forbidden
        http_response_code(403);
        
        // Display error page
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Akses Ditolak</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    background-color: #f5f5f5;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                }
                .error-container {
                    background: white;
                    padding: 40px;
                    border-radius: 10px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    text-align: center;
                    max-width: 400px;
                }
                h1 {
                    color: #e74c3c;
                    margin-bottom: 20px;
                }
                p {
                    color: #555;
                    line-height: 1.6;
                }
                .ip-info {
                    margin-top: 20px;
                    padding: 10px;
                    background: #f8f8f8;
                    border-radius: 5px;
                    font-size: 14px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <h1>403 - Akses Ditolak</h1>
                <p>Maaf, Anda tidak memiliki izin untuk mengakses sistem ini.</p>
                <p>Sistem ini hanya dapat diakses dari jaringan internal yang telah ditentukan.</p>
                <div class="ip-info">
                    IP Address Anda: <?php echo htmlspecialchars($client_ip); ?>
                </div>
                <p style="margin-top: 20px; font-size: 14px;">
                    Jika Anda merasa ini adalah kesalahan, silakan hubungi administrator sistem.
                </p>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

// Function to log access
function logAccess($user_id = null, $action = 'access') {
    $client_ip = getClientIP();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    // This will be implemented with database logging
    // For now, just log to file
    $log_entry = date('Y-m-d H:i:s') . " | IP: $client_ip | User: $user_id | Action: $action | UA: $user_agent\n";
    error_log($log_entry, 3, __DIR__ . '/../logs/access.log');
}

// Function to get network info
function getNetworkInfo() {
    return [
        'client_ip' => getClientIP(),
        'is_allowed' => isAllowedIP(),
        'is_local' => isLocalNetwork(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'referrer' => $_SERVER['HTTP_REFERER'] ?? 'Direct'
    ];
}
?>