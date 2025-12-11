<?php
// File: api/admin/birthday-management.php
// API untuk manajemen dan statistik ulang tahun personel

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

try {
    $pdo = getConnection();
    $action = $_GET['action'] ?? 'upcoming'; // Default action
    
    switch ($action) {
        case 'statistics':
            // Get monthly statistics
            $query = "
                SELECT 
                    MONTH(tanggal_lahir) as bulan,
                    COUNT(*) as jumlah,
                    GROUP_CONCAT(nama ORDER BY tanggal_lahir SEPARATOR ', ') as personel
                FROM personnel 
                WHERE 
                    status_kepegawaian = 'Aktif'
                    AND status_data = 'approved'
                GROUP BY MONTH(tanggal_lahir)
                ORDER BY MONTH(tanggal_lahir)
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            $birthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format data dengan nama bulan dalam bahasa Indonesia
            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            
            $completeData = [];
            for ($i = 1; $i <= 12; $i++) {
                $found = false;
                foreach ($birthdays as $data) {
                    if ((int)$data['bulan'] === $i) {
                        $completeData[] = [
                            'bulan' => $namaBulan[$i],
                            'jumlah' => (int)$data['jumlah'],
                            'personel' => $data['personel']
                        ];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $completeData[] = [
                        'bulan' => $namaBulan[$i],
                        'jumlah' => 0,
                        'personel' => ''
                    ];
                }
            }
            
            sendResponse(true, [
                'statistics' => $completeData,
                'total' => array_sum(array_column($completeData, 'jumlah'))
            ]);
            break;
            
        case 'upcoming':
            // Get upcoming birthdays
            $query = "
                SELECT 
                    id,
                    nama,
                    pangkat,
                    kesatuan,
                    tanggal_lahir,
                    DATEDIFF(
                        DATE_ADD(
                            tanggal_lahir,
                            INTERVAL YEAR(CURDATE()) - YEAR(tanggal_lahir)
                            + IF(DATE_FORMAT(CURDATE(), '%m%d') > DATE_FORMAT(tanggal_lahir, '%m%d'), 1, 0)
                            YEAR
                        ),
                        CURDATE()
                    ) as days_until_birthday
                FROM personnel
                WHERE 
                    status_kepegawaian = 'Aktif'
                    AND status_data = 'approved'
                HAVING days_until_birthday >= 0
                ORDER BY days_until_birthday ASC
                LIMIT 10
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            $upcomingBirthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $formatted = array_map(function($birthday) {
                return [
                    'id' => $birthday['id'],
                    'nama' => $birthday['nama'],
                    'pangkat' => $birthday['pangkat'],
                    'kesatuan' => $birthday['kesatuan'],
                    'tanggal_lahir' => $birthday['tanggal_lahir'],
                    'hari_tersisa' => $birthday['days_until_birthday'],
                    'pesan' => sprintf(
                        '%s akan berulang tahun dalam %d hari',
                        $birthday['nama'],
                        $birthday['days_until_birthday']
                    )
                ];
            }, $upcomingBirthdays);
            
            sendResponse(true, [
                'upcoming' => $formatted,
                'count' => count($formatted)
            ]);
            break;
            
        default:
            sendResponse(false, null, 'Invalid action specified');
    }
    
} catch (Exception $e) {
    sendResponse(false, null, 'Error: ' . $e->getMessage());
}