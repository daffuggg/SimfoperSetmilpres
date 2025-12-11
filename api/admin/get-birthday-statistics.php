<?php
// File: api/admin/get-birthday-statistics.php
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';
require_once '../../config/functions.php';

// Verifikasi bahwa pengguna adalah admin
verifyAdminAccess();

try {
    $pdo = getConnection();
    
    // Query untuk mendapatkan statistik ulang tahun per bulan
    $query = "
        SELECT 
            MONTH(tanggal_lahir) as bulan,
            GROUP_CONCAT(
                JSON_OBJECT(
                    'nama', nama,
                    'tanggal_lahir', tanggal_lahir,
                    'pangkat', pangkat,
                    'matra', matra
                )
                ORDER BY DAY(tanggal_lahir)
                SEPARATOR '||'
            ) as personel_data
        FROM personnel
        WHERE 
            tanggal_lahir IS NOT NULL 
            AND status_kepegawaian = 'Aktif'
            AND status_data = 'approved'
        GROUP BY MONTH(tanggal_lahir)
        ORDER BY MONTH(tanggal_lahir)
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $birthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data dengan nama bulan dalam bahasa Indonesia
    $namaBulan = [
        1 => 'Januari', 
        2 => 'Februari', 
        3 => 'Maret', 
        4 => 'April', 
        5 => 'Mei', 
        6 => 'Juni', 
        7 => 'Juli', 
        8 => 'Agustus', 
        9 => 'September', 
        10 => 'Oktober', 
        11 => 'November', 
        12 => 'Desember'
    ];
    
    $months = [];
    foreach ($birthdays as $data) {
        $personelArray = [];
        if (!empty($data['personel_data'])) {
            $personelDataArray = explode('||', $data['personel_data']);
            foreach ($personelDataArray as $personJson) {
                $person = json_decode($personJson, true);
                if ($person) {
                    $personelArray[] = $person;
                }
            }
        }
        
        $months[] = [
            'month_name' => $namaBulan[(int)$data['bulan']],
            'personnel' => $personelArray
        ];
    }
    
    // Tambahkan bulan yang tidak memiliki ulang tahun
    $completeData = [];
    for ($i = 1; $i <= 12; $i++) {
        $found = false;
        foreach ($months as $monthData) {
            if ($monthData['month_name'] === $namaBulan[$i]) {
                $completeData[] = $monthData;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $completeData[] = [
                'month_name' => $namaBulan[$i],
                'personnel' => []
            ];
        }
    }
    
    // Pastikan output adalah JSON yang valid
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'months' => $completeData
    ]);
    
} catch (Exception $e) {
    error_log("Error in get-birthday-statistics.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan saat mengambil data statistik ulang tahun'
    ]);
}