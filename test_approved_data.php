<?php
// Test direct query untuk data approved
require_once 'config/database.php';
require_once 'config/functions.php';

echo "Testing data approved langsung dari database...\n\n";

try {
    $pdo = getConnection();
    
    // Test untuk user budisantoso (ID 15)
    $userId = 15;
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            u.role,
            ua.full_name as approved_by_name
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users ua ON p.approved_by = ua.id
        WHERE p.user_id = ? AND p.status_data = 'approved'
        ORDER BY p.approved_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();

    if ($personnel) {
        echo "✅ User budisantoso (ID: 15) - Data approved ditemukan:\n";
        echo "Nama: {$personnel['nama']}\n";
        echo "NRP: {$personnel['nrp']}\n";
        echo "Pangkat: {$personnel['pangkat']}\n";
        echo "Korp: {$personnel['korp']}\n";
        echo "Matra: {$personnel['matra']}\n";
        echo "Jabatan Setneg: {$personnel['jabatan_setneg']}\n";
        echo "Jabatan Satuan: {$personnel['jabatan_satuan']}\n";
        echo "Satker: {$personnel['satker']}\n";
        echo "Pendidikan: {$personnel['pendidikan_umum']}\n";
        echo "Status Kawin: {$personnel['status_kawin']}\n";
        echo "Approved At: {$personnel['approved_at']}\n";
        
        // Format untuk JSON response
        echo "\n--- Formatted JSON Response ---\n";
        $response = [
            'success' => true,
            'data' => [
                'profile' => $personnel,
                'has_data' => true
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "❌ User budisantoso (ID: 15) - Tidak ada data approved\n";
    }

    // Test untuk user saridewi (ID 16)
    echo "\n" . str_repeat("=", 50) . "\n\n";
    
    $userId = 16;
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();

    if ($personnel) {
        echo "✅ User saridewi (ID: 16) - Data approved ditemukan:\n";
        echo "Nama: {$personnel['nama']}\n";
        echo "NRP: {$personnel['nrp']}\n";
        echo "Pangkat: {$personnel['pangkat']}\n";
        echo "Status: {$personnel['status_data']}\n";
        echo "Approved At: {$personnel['approved_at']}\n";
    } else {
        echo "❌ User saridewi (ID: 16) - Tidak ada data approved\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
