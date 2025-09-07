<?php
// Test approval functionality

session_start();

// Mock admin session
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

require_once 'config/database.php';

try {
    $pdo = getConnection();
    echo "✅ Database connection successful\n";
    
    // Check if we have personnel data to approve
    $stmt = $pdo->prepare("SELECT id, nama, nrp, status_data FROM personnel WHERE status_data = 'pending' LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        echo "❌ No pending personnel found. Let's create one for testing...\n";
        
        // Insert test personnel with pending status
        $insertSql = "INSERT INTO personnel (nama, nrp, pangkat, matra, status_data) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insertSql);
        $stmt->execute(['Test Personnel', 'NRP123456', 'Kapten', 'TNI AD', 'pending']);
        
        $personnelId = $pdo->lastInsertId();
        echo "✅ Created test personnel with ID: $personnelId\n";
    } else {
        $personnelId = $personnel['id'];
        echo "✅ Found pending personnel: {$personnel['nama']} (ID: $personnelId)\n";
    }
    
    // Now test the approval API directly
    echo "\n🔄 Testing approval API...\n";
    
    // Simulate POST data
    $_SERVER['REQUEST_METHOD'] = 'POST';
    
    // Create test input
    $testInput = json_encode([
        'personnel_id' => $personnelId,
        'action' => 'approve',
        'comment' => 'Test approval'
    ]);
    
    // Temporarily override php://input
    file_put_contents('php://temp', $testInput);
    
    // Capture output
    ob_start();
    
    try {
        // Include the API file
        include 'api/admin/approve-personnel.php';
        
        $output = ob_get_contents();
        echo "API Response: $output\n";
        
    } catch (Exception $e) {
        echo "❌ API Error: " . $e->getMessage() . "\n";
    }
    
    ob_end_clean();
    
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
