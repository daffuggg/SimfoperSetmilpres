<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

try {
    $export_type = $_POST['export_type'] ?? 'full';
    
    // Buat instance Spreadsheet baru
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $pdo = getConnection();

    if ($export_type === 'full') {
        // Export data lengkap personel
        // Informasi dasar
        $sheet->setCellValue('A1', 'NRP');
        $sheet->setCellValue('B1', 'Nama Lengkap');
        $sheet->setCellValue('C1', 'Pangkat');
        $sheet->setCellValue('D1', 'Matra');
        $sheet->setCellValue('E1', 'Status Kepegawaian');
        $sheet->setCellValue('F1', 'Tanggal Lahir');
        $sheet->setCellValue('G1', 'Umur');
        $sheet->setCellValue('H1', 'Jenis Kelamin');
        
        // Informasi kepegawaian
        $sheet->setCellValue('I1', 'Korp');
        $sheet->setCellValue('J1', 'Sumber Masuk TNI/POLRI');
        $sheet->setCellValue('K1', 'TMT TNI/POLRI'); 
        $sheet->setCellValue('L1', 'Masa Kerja');
        $sheet->setCellValue('M1', 'Satuan Kerja');
        
        // Informasi jabatan
        $sheet->setCellValue('N1', 'Jabatan Satuan');
        $sheet->setCellValue('O1', 'TMT KEP PANG/SPRIN');
        $sheet->setCellValue('P1', 'Nomor KEP PANG/SPRIN');
        $sheet->setCellValue('Q1', 'Lama Jabatan Satuan');
        $sheet->setCellValue('R1', 'Jabatan Setneg');
        $sheet->setCellValue('S1', 'TMT KEP MEN');
        $sheet->setCellValue('T1', 'Nomor KEP MEN');
        $sheet->setCellValue('U1', 'Lama Jabatan Setneg');
        $sheet->setCellValue('V1', 'Riil Tempat Dinas');
        
        // Informasi pribadi
        $sheet->setCellValue('W1', 'Pendidikan Umum');
        $sheet->setCellValue('X1', 'Jurusan');
        $sheet->setCellValue('Y1', 'Status Kawin');
        $sheet->setCellValue('Z1', 'Agama');
        $sheet->setCellValue('AA1', 'Alamat');
        $sheet->setCellValue('AB1', 'No Telepon');
        $sheet->setCellValue('AC1', 'Email');
        
        // Informasi ukuran seragam
        $sheet->setCellValue('AD1', 'Ukuran Topi');
        $sheet->setCellValue('AE1', 'Ukuran Kemeja PDH');
        $sheet->setCellValue('AF1', 'Ukuran Celana PDH');
        $sheet->setCellValue('AG1', 'Ukuran Kaos Olahraga');
        $sheet->setCellValue('AH1', 'Ukuran PDL');
        $sheet->setCellValue('AI1', 'Ukuran Kaos PDL');
        $sheet->setCellValue('AJ1', 'Ukuran Sepatu');
        
        // Informasi sistem
        $sheet->setCellValue('AK1', 'Tanggal Update');
        $sheet->setCellValue('AL1', 'Status Data');
        
        // Style header
        $sheet->getStyle('A1:AL1')->getFont()->setBold(true);
        $sheet->getStyle('A1:AL1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('4F81BD');
        $sheet->getStyle('A1:AL1')->getFont()->getColor()->setRGB('FFFFFF');

        // Query data - Mengambil semua kolom
        $query = "SELECT p.*,
                        p.nama as nama_lengkap,
                        DATE_FORMAT(p.tmt_masuk_tni, '%d-%m-%Y') as tmt_masuk_tni_formatted,
                        DATE_FORMAT(p.tmt_kep_tni, '%d-%m-%Y') as tmt_kep_tni_formatted,
                        DATE_FORMAT(p.tmt_kep_men, '%d-%m-%Y') as tmt_kep_men_formatted,
                        DATE_FORMAT(p.tanggal_lahir, '%d-%m-%Y') as tanggal_lahir_formatted,
                        CONCAT(
                            TIMESTAMPDIFF(YEAR, p.tmt_masuk_tni, CURDATE()), ' Tahun ',
                            TIMESTAMPDIFF(MONTH, p.tmt_masuk_tni, CURDATE()) % 12, ' Bulan'
                        ) as masa_kerja_formatted,
                        CONCAT(
                            TIMESTAMPDIFF(YEAR, p.tmt_kep_tni, CURDATE()), ' Tahun ',
                            TIMESTAMPDIFF(MONTH, p.tmt_kep_tni, CURDATE()) % 12, ' Bulan'
                        ) as lama_jabat_tni_formatted,
                        CONCAT(
                            TIMESTAMPDIFF(YEAR, p.tmt_kep_men, CURDATE()), ' Tahun ',
                            TIMESTAMPDIFF(MONTH, p.tmt_kep_men, CURDATE()) % 12, ' Bulan'
                        ) as lama_jabat_setneg_formatted
                 FROM personnel p
                 WHERE status_data = 'approved' AND status_kepegawaian = 'Aktif'";
        
        // Apply filter based on selected personnel type if set
        if (isset($_POST['personnel_type'])) {
            switch ($_POST['personnel_type']) {
                case 'tni':
                    $query .= " AND matra LIKE 'TNI%'";
                    error_log("Export Full TNI data: Filter LIKE 'TNI%' applied");
                    break;
                case 'tni_ad':
                    $query .= " AND matra = 'TNI AD'";
                    error_log("Export Full TNI AD data: Filter = 'TNI AD' applied");
                    break;
                case 'tni_au':
                    $query .= " AND matra = 'TNI AU'";
                    error_log("Export Full TNI AU data: Filter = 'TNI AU' applied");
                    break;
                case 'tni_al':
                    $query .= " AND matra = 'TNI AL'";
                    error_log("Export Full TNI AL data: Filter = 'TNI AL' applied");
                    break;
                case 'polri':
                    $query .= " AND matra = 'POLRI'";
                    error_log("Export Full POLRI data: Filter = 'POLRI' applied");
                    break;
                case 'all':
                    // Tidak perlu tambahan filter, tampilkan semua
                    error_log("Export Full ALL data: No additional filter applied");
                    break;
            }
        }
        
        // Legacy support for older matra filter method
        else if (isset($_POST['matra']) && !empty($_POST['matra'])) {
            $conditions = [];
            
            foreach ($_POST['matra'] as $matra) {
                if ($matra === 'tni_all') {
                    // Jika TNI (Semua) dipilih, langsung set query untuk semua TNI
                    $query .= " AND matra IN ('AD', 'AU', 'AL')";
                    // Langsung return karena kita hanya ingin data TNI
                    break;
                } else {
                    // Jika bukan TNI (Semua), tambahkan ke conditions untuk di-proses nanti
                    switch ($matra) {
                        case 'AD':
                            $conditions[] = "matra = 'AD'";
                            break;
                        case 'AU':
                            $conditions[] = "matra = 'AU'";
                            break;
                        case 'AL':
                            $conditions[] = "matra = 'AL'";
                            break;
                        case 'POLRI':
                            $conditions[] = "matra = 'POLRI'";
                            break;
                    }
                }
            }

            // Jika ada conditions dan bukan TNI (Semua) yang dipilih
            if (!empty($conditions) && !in_array('tni_all', $_POST['matra'])) {
                $query .= " AND (" . implode(" OR ", $conditions) . ")";
            }
        }

        $stmt = $pdo->query($query);
        
        $row = 2;
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Informasi dasar
            $sheet->setCellValue('A' . $row, $data['nrp']);
            $sheet->setCellValue('B' . $row, $data['nama_lengkap']);
            $sheet->setCellValue('C' . $row, $data['pangkat']);
            $sheet->setCellValue('D' . $row, $data['matra']);
            $sheet->setCellValue('E' . $row, $data['status_kepegawaian']);
            $sheet->setCellValue('F' . $row, $data['tanggal_lahir_formatted'] ?? '');
            $sheet->setCellValue('G' . $row, $data['umur']);
            $sheet->setCellValue('H' . $row, $data['jenis_kelamin']);
            
            // Informasi kepegawaian
            $sheet->setCellValue('I' . $row, $data['korp']);
            $sheet->setCellValue('J' . $row, $data['sumber_masuk_tni']);
            $sheet->setCellValue('K' . $row, $data['tmt_masuk_tni_formatted'] ?? '');
            $sheet->setCellValue('L' . $row, $data['masa_kerja_formatted'] ?? '');
            $sheet->setCellValue('M' . $row, $data['satker']);
            
            // Informasi jabatan
            $sheet->setCellValue('N' . $row, $data['jabatan_satuan']);
            $sheet->setCellValue('O' . $row, $data['tmt_kep_tni_formatted'] ?? '');
            $sheet->setCellValue('P' . $row, $data['nomor_kep_tni']);
            $sheet->setCellValue('Q' . $row, $data['lama_jabat_tni_formatted'] ?? '');
            $sheet->setCellValue('R' . $row, $data['jabatan_setneg']);
            $sheet->setCellValue('S' . $row, $data['tmt_kep_men_formatted'] ?? '');
            $sheet->setCellValue('T' . $row, $data['nomor_kep_men']);
            $sheet->setCellValue('U' . $row, $data['lama_jabat_setneg_formatted'] ?? '');
            $sheet->setCellValue('V' . $row, $data['riil_tempat_dinas']);
            
            // Informasi pribadi
            $sheet->setCellValue('W' . $row, $data['pendidikan_umum']);
            $sheet->setCellValue('X' . $row, $data['jurusan']);
            $sheet->setCellValue('Y' . $row, $data['status_kawin']);
            $sheet->setCellValue('Z' . $row, $data['agama'] ?? '');
            $sheet->setCellValue('AA' . $row, $data['alamat'] ?? '');
            $sheet->setCellValue('AB' . $row, $data['no_telp'] ?? '');
            $sheet->setCellValue('AC' . $row, $data['email'] ?? '');
            
            // Informasi ukuran seragam
            $sheet->setCellValue('AD' . $row, $data['uk_topi']);
            $sheet->setCellValue('AE' . $row, $data['uk_kemeja_pdh']);
            $sheet->setCellValue('AF' . $row, $data['uk_celana_pdh']);
            $sheet->setCellValue('AG' . $row, $data['uk_kaos_olahraga']);
            $sheet->setCellValue('AH' . $row, $data['uk_pdl']);
            $sheet->setCellValue('AI' . $row, $data['uk_kaos_pdl']);
            $sheet->setCellValue('AJ' . $row, $data['uk_sepatu']);
            
            // Informasi sistem
            $sheet->setCellValue('AK' . $row, $data['updated_at']);
            $sheet->setCellValue('AL' . $row, $data['status_data']);
            
            $row++;
        }

        // Auto-size columns untuk semua kolom
        foreach (range('A', 'Z') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        foreach (range('AA', 'AL') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Set column widths untuk kolom text yang panjang
        $sheet->getColumnDimension('R')->setWidth(50); // Jabatan Setneg
        $sheet->getColumnDimension('AA')->setWidth(50); // Alamat

        // Set filename based on personnel type
        $personnel_type = $_POST['personnel_type'] ?? 'all';
        $personnel_text = '';
        
        switch ($personnel_type) {
            case 'tni':
                $personnel_text = 'TNI';
                break;
            case 'tni_ad':
                $personnel_text = 'TNI_AD';
                break;
            case 'tni_au':
                $personnel_text = 'TNI_AU';
                break;
            case 'tni_al':
                $personnel_text = 'TNI_AL';
                break;
            case 'polri':
                $personnel_text = 'POLRI';
                break;
            default:
                $personnel_text = 'TNI_POLRI';
                break;
        }
        
        $filename = 'Data_Personel_Lengkap_' . $personnel_text . '_' . date('Y-m-d_His') . '.xlsx';
        $lastCol = 'AL';
    } else {
        // Export ringkasan jumlah personel
        $sheet->setCellValue('A1', 'Pangkat');
        $sheet->setCellValue('B1', 'Matra');
        $sheet->setCellValue('C1', 'Jumlah Personel');

        // Style header
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('4F81BD');
        $sheet->getStyle('A1:C1')->getFont()->getColor()->setRGB('FFFFFF');

        // Build query based on selected personnel type
        $query = "SELECT pangkat, matra, COUNT(*) as jumlah 
                 FROM personnel 
                 WHERE status_data = 'approved' AND status_kepegawaian = 'Aktif'";

        if (isset($_POST['personnel_type'])) {
            switch ($_POST['personnel_type']) {
                case 'tni':
                    $query .= " AND matra LIKE 'TNI%'";
                    error_log("Export TNI data: Filter LIKE 'TNI%' applied");
                    break;
                case 'tni_ad':
                    $query .= " AND matra = 'TNI AD'";
                    error_log("Export TNI AD data: Filter = 'TNI AD' applied");
                    break;
                case 'tni_au':
                    $query .= " AND matra = 'TNI AU'";
                    error_log("Export TNI AU data: Filter = 'TNI AU' applied");
                    break;
                case 'tni_al':
                    $query .= " AND matra = 'TNI AL'";
                    error_log("Export TNI AL data: Filter = 'TNI AL' applied");
                    break;
                case 'polri':
                    $query .= " AND matra = 'POLRI'";
                    error_log("Export POLRI data: Filter = 'POLRI' applied");
                    break;
                case 'all':
                    // Tidak perlu tambahan filter, tampilkan semua
                    error_log("Export ALL data: No additional filter applied");
                    break;
            }
        }
        
        $query .= " GROUP BY pangkat, matra ORDER BY FIELD(matra, 'TNI AD', 'TNI AU', 'TNI AL', 'POLRI'), pangkat";
        
        // Debug log the full query for troubleshooting
        error_log("Export summary query: " . $query);
        
        $stmt = $pdo->query($query);
        
        $row = 2;
        $totalPersonel = 0;
        $matraSubtotals = [];

        // Debug hasil query
        $rowCount = 0;
        $resultData = [];
        
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rowCount++;
            $resultData[] = $data;
            
            // Nilai matra dari database sudah dalam format yang benar (TNI AD, TNI AU, TNI AL, POLRI)
            // tidak perlu dikonversi lagi
            $displayMatra = $data['matra'];
            
            // Debug log untuk memantau data yang diekspor
            error_log("Export row #{$rowCount}: Pangkat={$data['pangkat']}, Matra={$displayMatra}, Jumlah={$data['jumlah']}");
            
            $sheet->setCellValue('A' . $row, $data['pangkat']);
            $sheet->setCellValue('B' . $row, $displayMatra);
            $sheet->setCellValue('C' . $row, $data['jumlah']);
            
            $totalPersonel += $data['jumlah'];
            if (!isset($matraSubtotals[$displayMatra])) {
                $matraSubtotals[$displayMatra] = 0;
            }
            $matraSubtotals[$displayMatra] += $data['jumlah'];
            
            $row++;
        }
        
        // Add subtotals for each matra
        $sheet->setCellValue('A' . $row, 'SUBTOTAL PER MATRA:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($matraSubtotals as $matra => $subtotal) {
            $sheet->setCellValue('A' . $row, $matra);
            $sheet->setCellValue('C' . $row, $subtotal);
            $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
            $row++;
        }
        
        // Add grand total
        $row++;
        $sheet->setCellValue('A' . $row, 'TOTAL KESELURUHAN');
        $sheet->setCellValue('C' . $row, $totalPersonel);
        $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);

        // Auto-size columns
        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set filename based on personnel type
        $personnel_type = $_POST['personnel_type'] ?? 'all';
        $personnel_text = '';
        
        switch ($personnel_type) {
            case 'tni':
                $personnel_text = 'TNI';
                break;
            case 'tni_ad':
                $personnel_text = 'TNI_AD';
                break;
            case 'tni_au':
                $personnel_text = 'TNI_AU';
                break;
            case 'tni_al':
                $personnel_text = 'TNI_AL';
                break;
            case 'polri':
                $personnel_text = 'POLRI';
                break;
            default:
                $personnel_text = 'TNI_POLRI';
                break;
        }
        
        $filename = 'Ringkasan_Jumlah_Personel_' . $personnel_text . '_' . date('Y-m-d_His') . '.xlsx';
        $lastCol = 'C';
    }

    // Set border untuk seluruh data
    $lastRow = $sheet->getHighestRow();
    $sheet->getStyle('A1:' . $lastCol . $lastRow)->getBorders()
        ->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    // Set alignment
    $sheet->getStyle('A1:' . $lastCol . $lastRow)->getAlignment()
        ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
        ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
    // Set text wrapping untuk kolom text panjang
    $sheet->getStyle('R2:R' . $lastRow)->getAlignment()->setWrapText(true); // Jabatan Setneg
    $sheet->getStyle('AA2:AA' . $lastRow)->getAlignment()->setWrapText(true); // Alamat

    // Clean any existing output
    if (ob_get_length()) ob_end_clean();

    // Set headers untuk download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    // Simpan file Excel
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();

} catch (\Exception $e) {
    $_SESSION['error'] = 'Terjadi kesalahan saat mengexport data: ' . $e->getMessage();
    header('Location: dashboard.php');
    exit();
}
?>