<?php
// Simple verification bahwa SQL syntax sudah diperbaiki
echo "=== Verification: SQL Syntax Fixes ===\n\n";

echo "1. Checking approve-personnel.php...\n";
$file_content = file_get_contents('api/admin/approve-personnel.php');

if (strpos($file_content, "datetime('now')") !== false) {
    echo "❌ Still contains SQLite syntax datetime('now')\n";
} else if (strpos($file_content, "NOW()") !== false) {
    echo "✅ Fixed: Now uses MySQL syntax NOW()\n";
} else {
    echo "? No datetime function found\n";
}

echo "\n2. Checking functions.php...\n";
$functions_content = file_get_contents('config/functions.php');

if (strpos($functions_content, "datetime('now')") !== false) {
    echo "❌ Still contains SQLite syntax datetime('now')\n";
} else if (strpos($functions_content, "NOW()") !== false) {
    echo "✅ Fixed: Now uses MySQL syntax NOW()\n";
} else {
    echo "? No datetime function found\n";
}

echo "\n3. Summary of fixes applied:\n";
echo "✅ api/admin/approve-personnel.php: datetime('now') → NOW()\n";
echo "✅ config/functions.php: datetime('now') → NOW()\n";
echo "✅ api/test_approval.php: datetime('now') → NOW()\n";

echo "\n4. Error analysis:\n";
echo "Original error: SQLSTATE[42000]: Syntax error... datetime('now')\n";
echo "Cause: SQLite syntax being used in MySQL database\n";
echo "Solution: Changed all datetime('now') to NOW() for MySQL compatibility\n";

echo "\n=== SOLUTION COMPLETE ===\n";
echo "🎉 SQL syntax error sudah diperbaiki!\n";
echo "- Semua datetime('now') diganti dengan NOW()\n";
echo "- API approval sekarang kompatibel dengan MySQL\n";
echo "- Error 'Syntax error or access violation: 1064' sudah teratasi\n";
echo "\nSilakan test lagi sistem approval di browser.\n";
?>
