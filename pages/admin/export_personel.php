<?php
session_start();
require_once '../../vendor/autoload.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Cek if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Cek jika request adalah POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi input
    if (!isset($_POST['matra']) || empty($_POST['matra'])) {
        $_SESSION['error'] = 'Pilih minimal satu matra untuk di-export';
        header('Location: dashboard.php');
        exit;
    }

    try {
        // Buat instance Spreadsheet baru
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set judul kolom
        $columns = [
            'A' => 'Nomor Registrasi',
            'B' => 'Nama Lengkap',
            'C' => 'Pangkat',
            'D' => 'Kesatuan',
            'E' => 'Status',
            'F' => 'Tanggal Update'
        ];

        // Tulis header
        foreach ($columns as $col => $label) {
            $sheet->setCellValue($col . '1', $label);
        }

        // Style header
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('4F81BD');
        $sheet->getStyle('A1:F1')->getFont()->getColor()->setRGB('FFFFFF');

        // Buat query berdasarkan matra yang dipilih
        // Base query dengan semua field yang diperlukan
        $query = "SELECT p.*, 
                        CONCAT(p.pangkat, ' ', p.nama) as nama_lengkap,
                        p.nrp as nomor_registrasi,
                        p.matra as kesatuan
                 FROM personnel p";
        
        $where = [];
        $where[] = "status_data = 'approved'"; // Hanya data yang sudah disetujui
        
        if (in_array('all', $_POST['matra'])) {
            // Tidak perlu where clause tambahan
        } elseif (in_array('tni', $_POST['matra'])) {
            $where[] = "jenis = 'TNI'";
        } else {
            $conditions = [];
            foreach ($_POST['matra'] as $matra) {
                switch ($matra) {
                    case 'tni_ad':
                        $conditions[] = "matra = 'AD'";
                        break;
                    case 'tni_au':
                        $conditions[] = "matra = 'AU'";
                        break;
                    case 'tni_al':
                        $conditions[] = "matra = 'AL'";
                        break;
                    case 'polri':
                        $conditions[] = "matra = 'POLRI'";
                        break;
                }
            }
            if (!empty($conditions)) {
                $where[] = "(" . implode(" OR ", $conditions) . ")";
            }
        }

        if (!empty($where)) {
            $query .= " WHERE " . implode(" AND ", $where);
        }
        
        $query .= " GROUP BY pangkat ORDER BY pangkat";

        // Get database connection
        $pdo = getConnection();
        
        // Eksekusi query menggunakan PDO
        $stmt = $pdo->query($query);
        
        if (!$stmt) {
            throw new Exception("Query execution failed");
        }

        // Isi data ke Excel
        $row = 2;
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $sheet->setCellValue('A' . $row, $data['nrp']);
            $sheet->setCellValue('B' . $row, $data['nama_lengkap']);
            $sheet->setCellValue('C' . $row, $data['pangkat']);
            $sheet->setCellValue('D' . $row, $data['kesatuan']);
            $sheet->setCellValue('E' . $row, $data['status_data']);
            $sheet->setCellValue('F' . $row, $data['updated_at']);
            $row++;
        }

        // Auto-size kolom
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set border untuk seluruh data
        $lastRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:F' . $lastRow)->getBorders()
            ->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Set alignment
        $sheet->getStyle('A1:F' . $lastRow)->getAlignment()->setVertical('center');
        foreach (range('A', 'F') as $col) {
            $sheet->getStyle($col . '1:' . $col . $lastRow)->getAlignment()->setHorizontal('center');
        }

        // Generate nama file
        $filename = 'Data_Jumlah_Personel_' . date('Y-m-d_His') . '.xlsx';

        // Set header untuk download
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        // Buat file Excel dan output ke browser
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = 'Terjadi kesalahan saat mengexport data: ' . $e->getMessage();
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
}