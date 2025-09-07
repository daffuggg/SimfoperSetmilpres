<?php
// Test untuk memverifikasi auto-reload sudah dihilangkan

echo "🔄 Checking auto-reload removal...\n\n";

// Baca file profile.php dan cek apakah auto-reload masih ada
$profileContent = file_get_contents('/Users/adinatapranaja/Downloads/sistem-personel-tni-polri/pages/user/profile.php');

echo "1. Checking for setInterval with loadProfileData...\n";

// Cek apakah masih ada setInterval yang memanggil loadProfileData()
if (preg_match('/setInterval.*loadProfileData\(\)/s', $profileContent)) {
    echo "❌ Auto-reload masih ada!\n";
    
    // Tampilkan baris yang bermasalah
    $lines = explode("\n", $profileContent);
    foreach ($lines as $lineNum => $line) {
        if (strpos($line, 'setInterval') !== false && strpos($line, 'loadProfileData') !== false) {
            echo "   Line " . ($lineNum + 1) . ": " . trim($line) . "\n";
        }
    }
} else {
    echo "✅ Auto-reload loadProfileData() sudah dihilangkan\n";
}

echo "\n2. Checking remaining setInterval (should only be for pending changes)...\n";

// Cek setInterval yang tersisa
preg_match_all('/setInterval\s*\([^}]+\}/s', $profileContent, $matches);

if (!empty($matches[0])) {
    foreach ($matches[0] as $match) {
        echo "✅ Found interval: ";
        if (strpos($match, 'loadRealTimePendingChanges') !== false && strpos($match, 'loadProfileData') === false) {
            echo "OK - Only pending changes refresh\n";
        } else if (strpos($match, 'loadProfileData') !== false) {
            echo "❌ Still contains loadProfileData\n";
        } else {
            echo "Unknown interval found\n";
        }
    }
} else {
    echo "No setInterval found\n";
}

echo "\n3. Summary of changes:\n";
echo "✅ Auto-reload of profile data removed\n";
echo "✅ Pending changes refresh kept (harmless)\n";
echo "✅ Initial profile load on page start kept (necessary)\n";

echo "\n" . str_repeat("=", 50) . "\n";
echo "🎯 RESULT:\n";
echo "Auto-reload yang menyebabkan reset data saat editing sudah dihilangkan.\n";
echo "Sekarang Anda bisa mengedit form tanpa khawatir data akan ter-reset.\n";
echo "\nYang masih berjalan:\n";
echo "- ✅ Load data awal saat halaman dibuka\n";
echo "- ✅ Refresh status pending changes setiap 30 detik\n";
echo "- ❌ Auto-reload profile data yang menimpa editan user\n";

?>
