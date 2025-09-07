<?php
// api/admin/get-upcoming-birthdays.php
session_start();
header('Content-Type: application/json');
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden - Admin access required']);
    exit;
}

try {
    $pdo = getConnection();
    
    // Get upcoming birthdays using the view
    $query = "SELECT * FROM upcoming_birthdays ORDER BY days_until_birthday ASC LIMIT 10";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $birthdays = $stmt->fetchAll();
    
    // Format the response
    $formatted_birthdays = [];
    foreach ($birthdays as $birthday) {
        $formatted_birthdays[] = [
            'id' => $birthday['id'],
            'nama' => $birthday['nama'],
            'pangkat' => $birthday['pangkat'],
            'matra' => $birthday['matra'],
            'tanggal_lahir' => $birthday['tanggal_lahir'],
            'days_until_birthday' => $birthday['days_until_birthday'],
            'formatted_date' => date('d/m/Y', strtotime($birthday['tanggal_lahir']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'birthdays' => $formatted_birthdays,
        'count' => count($formatted_birthdays)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
