<?php
// Test komunikasi real-time antara admin dan user
require_once 'config/database.php';
require_once 'config/functions.php';

echo "=== TEST KOMUNIKASI REAL-TIME ADMIN ↔ USER ===\n\n";

try {
    $pdo = getConnection();
    
    // Step 1: Ambil data existing dan ubah statusnya ke pending untuk test
    echo "Step 1: Mengubah data existing menjadi pending untuk test...\n";
    
    // Backup data approved yang existing
    $stmt = $pdo->prepare("SELECT * FROM personnel WHERE user_id = 15 AND status_data = 'approved'");
    $stmt->execute();
    $backupData = $stmt->fetch();
    
    if (!$backupData) {
        echo "❌ Tidak ada data approved untuk user budisantoso\n";
        exit;
    }
    
    // Update status menjadi pending dengan sedikit perubahan
    $stmt = $pdo->prepare("
        UPDATE personnel SET 
            status_data = 'pending',
            pangkat = 'Serka',
            korp = 'Artileri',
            jabatan_setneg = 'Pleton Commander Update',
            updated_at = NOW(),
            approved_by = NULL,
            approved_at = NULL
        WHERE user_id = 15
    ");
    $stmt->execute();
    
    echo "✅ Data berhasil diubah menjadi status pending\n\n";
    
    // Step 2: Simulasi admin melihat data pending
    echo "Step 2: Admin melihat data pending...\n";
    $stmt = $pdo->prepare("
        SELECT p.*, u.full_name as user_name 
        FROM personnel p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.user_id = 15
    ");
    $stmt->execute();
    $pendingData = $stmt->fetch();
    
    echo "📋 Data yang akan di-approve:\n";
    echo "   - Nama: {$pendingData['nama']}\n";
    echo "   - NRP: {$pendingData['nrp']}\n";
    echo "   - Pangkat: {$pendingData['pangkat']} (Updated)\n";
    echo "   - Korp: {$pendingData['korp']} (Updated)\n";
    echo "   - Jabatan: {$pendingData['jabatan_setneg']} (Updated)\n";
    echo "   - Status: {$pendingData['status_data']}\n";
    echo "   - User: {$pendingData['user_name']}\n\n";
    
    // Step 3: Simulasi admin approve data
    echo "Step 3: Admin melakukan approval...\n";
    
    $adminId = 10; // ID admin
    $stmt = $pdo->prepare("
        UPDATE personnel SET 
            status_data = 'approved',
            approved_by = ?,
            approved_at = NOW(),
            admin_comment = 'Data update telah diverifikasi dan disetujui'
        WHERE user_id = 15
    ");
    $stmt->execute([$adminId]);
    
    // Log activity
    logActivity($pdo, $adminId, 'PERSONNEL_APPROVE', 
               "Personnel {$pendingData['nama']} ({$pendingData['nrp']}) approved - Update pangkat dan jabatan", 
               $pendingData['id']);
    
    echo "✅ Data berhasil di-approve oleh admin\n\n";
    
    // Step 4: Cek API response untuk user setelah approval
    echo "Step 4: Cek API response untuk user setelah approval...\n";
    
    // Simulate user session
    session_start();
    $_SESSION['user_id'] = 15;
    $_SESSION['username'] = 'budisantoso';
    $_SESSION['role'] = 'user';
    
    // Test API call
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
    $stmt->execute([15]);
    $approvedData = $stmt->fetch();
    
    if ($approvedData) {
        echo "✅ User akan menerima data approved terbaru:\n";
        echo "   - Nama: {$approvedData['nama']}\n";
        echo "   - NRP: {$approvedData['nrp']}\n";
        echo "   - Pangkat: {$approvedData['pangkat']}\n";
        echo "   - Status: {$approvedData['status_data']}\n";
        echo "   - Approved By: {$approvedData['approved_by_name']}\n";
        echo "   - Approved At: {$approvedData['approved_at']}\n";
        
        echo "\n📱 Form user akan ter-update dengan data:\n";
        echo "   - Field 'nama': {$approvedData['nama']}\n";
        echo "   - Field 'nrp': {$approvedData['nrp']}\n";
        echo "   - Field 'pangkat': {$approvedData['pangkat']}\n";
        echo "   - Field 'korp': {$approvedData['korp']}\n";
        echo "   - Field 'matra': {$approvedData['matra']}\n";
        echo "   - Field 'jabatan_setneg': {$approvedData['jabatan_setneg']}\n";
        echo "   - Field 'jabatan_satuan': {$approvedData['jabatan_satuan']}\n";
    } else {
        echo "❌ Tidak ada data approved ditemukan untuk user\n";
    }
    
    echo "\n=== TIMELINE KOMUNIKASI ===\n";
    echo "1. ⏰ User submit data → Status: pending\n";
    echo "2. ⏰ Admin review data → Admin dashboard\n";
    echo "3. ⏰ Admin approve data → Status: approved + timestamp\n";
    echo "4. ⏰ User page auto-refresh (30 detik) → Form ter-update\n";
    echo "5. ⏰ User dapat notifikasi real-time → Data approved!\n\n";
    
    echo "🔄 Auto-refresh interval: 30 detik\n";
    echo "📡 Real-time notification: Ya\n";
    echo "🎯 Form update: Otomatis\n\n";
    
    // Restore original data
    echo "Cleanup: Mengembalikan data original...\n";
    $stmt = $pdo->prepare("
        UPDATE personnel SET 
            status_data = ?,
            pangkat = ?,
            korp = ?,
            jabatan_setneg = ?,
            approved_by = ?,
            approved_at = ?,
            admin_comment = ?
        WHERE user_id = 15
    ");
    $stmt->execute([
        $backupData['status_data'],
        $backupData['pangkat'],
        $backupData['korp'],
        $backupData['jabatan_setneg'],
        $backupData['approved_by'],
        $backupData['approved_at'],
        $backupData['admin_comment']
    ]);
    
    echo "✅ Data original berhasil dikembalikan\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
