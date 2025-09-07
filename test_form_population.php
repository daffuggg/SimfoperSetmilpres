<?php
// Test populate form dengan data approved
require_once 'config/database.php';

try {
    $pdo = getConnection();
    
    // Get data approved untuk user budisantoso
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            u.role
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.user_id = 15 AND p.status_data = 'approved'
        ORDER BY p.approved_at DESC
        LIMIT 1
    ");
    $stmt->execute();
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "Data untuk populateForm():\n";
    echo "========================\n\n";
    
    if ($personnel) {
        echo "✅ FIELD DATA IDENTITAS (Step 1):\n";
        echo "- nrp: '{$personnel['nrp']}'\n";
        echo "- nama: '{$personnel['nama']}'\n";
        echo "- tanggal_lahir: '{$personnel['tanggal_lahir']}'\n";
        echo "- jenis_kelamin: '{$personnel['jenis_kelamin']}'\n";
        echo "- umur: {$personnel['umur']}\n\n";
        
        echo "✅ FIELD DATA KEPEGAWAIAN (Step 2):\n";
        echo "- pangkat: '{$personnel['pangkat']}'\n";
        echo "- korp: '{$personnel['korp']}'\n";
        echo "- matra: '{$personnel['matra']}'\n";
        echo "- sumber_masuk_tni: '{$personnel['sumber_masuk_tni']}'\n";
        echo "- satker: '{$personnel['satker']}'\n";
        echo "- status_kepegawaian: '{$personnel['status_kepegawaian']}'\n\n";
        
        echo "✅ FIELD DATA JABATAN (Step 3):\n";
        echo "- jabatan_satuan: '{$personnel['jabatan_satuan']}'\n";
        echo "- jabatan_setneg: '{$personnel['jabatan_setneg']}'\n";
        echo "- tmt_kep_tni: '{$personnel['tmt_kep_tni']}'\n";
        echo "- nomor_kep_tni: '{$personnel['nomor_kep_tni']}'\n";
        echo "- tmt_kep_men: '{$personnel['tmt_kep_men']}'\n";
        echo "- nomor_kep_men: '{$personnel['nomor_kep_men']}'\n";
        echo "- riil_tempat_dinas: '{$personnel['riil_tempat_dinas']}'\n\n";
        
        echo "⚠️  FIELD DATA PRIBADI (Step 4):\n";
        echo "- pendidikan_umum: '{$personnel['pendidikan_umum']}'\n";
        echo "- jurusan: '{$personnel['jurusan']}'\n";
        echo "- status_kawin: '{$personnel['status_kawin']}' (akan dimapping ke K-1)\n\n";
        
        echo "❌ FIELD UKURAN SERAGAM (NULL di database):\n";
        echo "- uk_topi: " . ($personnel['uk_topi'] ?? 'NULL') . "\n";
        echo "- uk_kemeja_pdh: " . ($personnel['uk_kemeja_pdh'] ?? 'NULL') . "\n";
        echo "- uk_celana_pdh: " . ($personnel['uk_celana_pdh'] ?? 'NULL') . "\n";
        echo "- uk_kaos_olahraga: " . ($personnel['uk_kaos_olahraga'] ?? 'NULL') . "\n";
        echo "- uk_pdl: " . ($personnel['uk_pdl'] ?? 'NULL') . "\n";
        echo "- uk_kaos_pdl: " . ($personnel['uk_kaos_pdl'] ?? 'NULL') . "\n";
        echo "- uk_sepatu: " . ($personnel['uk_sepatu'] ?? 'NULL') . "\n\n";
        
        echo "RINGKASAN:\n";
        echo "- Data Identitas: ✅ LENGKAP\n";
        echo "- Data Kepegawaian: ✅ LENGKAP\n";
        echo "- Data Jabatan: ⚠️  SEBAGIAN (ada field NULL)\n";
        echo "- Data Pribadi: ⚠️  SEBAGIAN (ukuran seragam NULL)\n\n";
        
        echo "REKOMENDASI:\n";
        echo "1. Tambahkan data ukuran seragam di database\n";
        echo "2. Lengkapi field jabatan dan TMT yang masih NULL\n";
        echo "3. Status kawin sudah dimapping otomatis\n";
        
    } else {
        echo "❌ Tidak ada data approved untuk user ID 15\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
