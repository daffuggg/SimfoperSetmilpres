<?php
// Test form population untuk pendidikan
require_once 'config/database.php';
require_once 'config/functions.php';

try {
    $pdo = getConnection();
    
    // Get data untuk user budisantoso
    $stmt = $pdo->prepare("
        SELECT 
            pendidikan_umum,
            jurusan,
            status_kawin
        FROM personnel 
        WHERE user_id = 15 AND status_data = 'approved'
    ");
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "Data dari database:\n";
    echo "Pendidikan Umum: '{$data['pendidikan_umum']}'\n";
    echo "Jurusan: '{$data['jurusan']}'\n";
    echo "Status Kawin: '{$data['status_kawin']}'\n\n";
    
    // Test mapping
    $pendidikanMapping = [
        'SMA' => 'SMA/SMK',
        'SMK' => 'SMA/SMK',
        'S1' => 'S1',
        'S2' => 'S2',
        'S3' => 'S3'
    ];
    
    $statusKawinMapping = [
        'Menikah' => 'K-1',
        'Belum Menikah' => 'TK',
        'Tidak Kawin' => 'TK'
    ];
    
    echo "Hasil mapping:\n";
    $mappedPendidikan = $pendidikanMapping[$data['pendidikan_umum']] ?? $data['pendidikan_umum'];
    $mappedStatus = $statusKawinMapping[$data['status_kawin']] ?? $data['status_kawin'];
    
    echo "Pendidikan Umum: '{$data['pendidikan_umum']}' -> '{$mappedPendidikan}'\n";
    echo "Status Kawin: '{$data['status_kawin']}' -> '{$mappedStatus}'\n";
    
    // Simulasi JavaScript console.log untuk debugging
    echo "\nJavaScript console output yang diharapkan:\n";
    echo "Mapping pendidikan_umum: {$data['pendidikan_umum']} -> {$mappedPendidikan}\n";
    echo "Setting jurusan = {$data['jurusan']}\n";
    echo "Mapping status_kawin: {$data['status_kawin']} -> {$mappedStatus}\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
