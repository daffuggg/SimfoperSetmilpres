<?php
/**
 * Document Debugging and Repair Tool
 * This script diagnoses issues with document records and paths,
 * and attempts to fix them.
 */

// Start session and include required files
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/document_manager.php';

// Only admin can access this tool
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can use this tool.");
}

// Initialize database
$db = new Database();
$conn = $db->getConnection();

// Function to diagnose document issues
function diagnoseDocuments($conn) {
    echo "<h2>Diagnosing Document Issues</h2>";
    
    // 1. Check if document table exists
    try {
        $stmt = $conn->query("SHOW TABLES LIKE 'personnel_documents'");
        $tableExists = $stmt->rowCount() > 0;
        
        echo "<p>Document table exists: " . ($tableExists ? "Yes" : "No") . "</p>";
        
        if (!$tableExists) {
            echo "<p>Creating document table...</p>";
            $conn->exec("CREATE TABLE IF NOT EXISTS `personnel_documents` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `personnel_id` int(11) NOT NULL,
                `document_type` varchar(100) NOT NULL,
                `file_name` varchar(255) NOT NULL,
                `file_path` varchar(500) NOT NULL,
                `file_size` int(11) NOT NULL,
                `uploaded_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `personnel_id` (`personnel_id`),
                KEY `document_type` (`document_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            
            echo "<p>Document table created.</p>";
        }
    } catch (PDOException $e) {
        echo "<p>Error checking table: " . $e->getMessage() . "</p>";
    }
    
    // 2. Count documents
    try {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM personnel_documents");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Total documents in database: " . $count['count'] . "</p>";
    } catch (PDOException $e) {
        echo "<p>Error counting documents: " . $e->getMessage() . "</p>";
    }
    
    // 3. Check document paths
    try {
        $stmt = $conn->query("SELECT id, personnel_id, document_type, file_path FROM personnel_documents");
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Personnel ID</th><th>Document Type</th><th>Path</th><th>File Exists</th></tr>";
        
        $invalidPaths = 0;
        
        foreach ($documents as $doc) {
            $fullPath = __DIR__ . '/../' . $doc['file_path'];
            $exists = file_exists($fullPath);
            
            if (!$exists) {
                $invalidPaths++;
            }
            
            echo "<tr>";
            echo "<td>" . $doc['id'] . "</td>";
            echo "<td>" . $doc['personnel_id'] . "</td>";
            echo "<td>" . $doc['document_type'] . "</td>";
            echo "<td>" . $doc['file_path'] . "</td>";
            echo "<td style='color:" . ($exists ? "green" : "red") . "'>" . ($exists ? "Yes" : "No") . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        echo "<p>Invalid paths found: " . $invalidPaths . " out of " . count($documents) . "</p>";
    } catch (PDOException $e) {
        echo "<p>Error checking document paths: " . $e->getMessage() . "</p>";
    }
    
    // 4. Check upload directories
    echo "<h3>Upload Directory Structure</h3>";
    $baseDir = __DIR__ . '/../uploads/documents';
    
    if (!is_dir($baseDir)) {
        echo "<p>Base document directory does not exist! Creating...</p>";
        mkdir($baseDir, 0755, true);
        echo "<p>Created directory: " . $baseDir . "</p>";
    } else {
        echo "<p>Base document directory exists: " . $baseDir . "</p>";
    }
    
    $userDir = $baseDir . '/user';
    if (!is_dir($userDir)) {
        echo "<p>User document directory does not exist! Creating...</p>";
        mkdir($userDir, 0755, true);
        echo "<p>Created directory: " . $userDir . "</p>";
    } else {
        echo "<p>User document directory exists: " . $userDir . "</p>";
    }
    
    // 5. Create test document for diagnostics
    echo "<h3>Creating Test Document</h3>";
    
    try {
        // Get the first user
        $stmt = $conn->query("SELECT id FROM users WHERE role='user' LIMIT 1");
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $userId = $user['id'];
            
            // Get personnel ID for this user
            $stmt = $conn->prepare("SELECT id FROM personnel WHERE user_id = ?");
            $stmt->execute([$userId]);
            $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($personnel) {
                $personnelId = $personnel['id'];
                
                // Create user directory
                $userSpecificDir = $userDir . '/' . $userId;
                if (!is_dir($userSpecificDir)) {
                    mkdir($userSpecificDir, 0755, true);
                    echo "<p>Created directory: " . $userSpecificDir . "</p>";
                }
                
                // Create test document
                $testFile = $userSpecificDir . '/TEST_DOCUMENT.txt';
                $content = "This is a test document created on " . date('Y-m-d H:i:s');
                file_put_contents($testFile, $content);
                
                echo "<p>Created test document: " . $testFile . "</p>";
                
                // Add record to database
                $relativePath = 'uploads/documents/user/' . $userId . '/TEST_DOCUMENT.txt';
                
                // Check if test document already exists in database
                $stmt = $conn->prepare("SELECT id FROM personnel_documents WHERE personnel_id = ? AND document_type = 'TEST_DOCUMENT'");
                $stmt->execute([$personnelId]);
                $existingDoc = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingDoc) {
                    // Update existing document
                    $stmt = $conn->prepare("
                        UPDATE personnel_documents 
                        SET file_path = ?, file_name = ?, uploaded_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$relativePath, 'TEST_DOCUMENT.txt', $existingDoc['id']]);
                    echo "<p>Updated test document record in database.</p>";
                } else {
                    // Insert new document
                    $stmt = $conn->prepare("
                        INSERT INTO personnel_documents 
                        (personnel_id, document_type, file_name, file_path, file_size, uploaded_at)
                        VALUES (?, 'TEST_DOCUMENT', 'TEST_DOCUMENT.txt', ?, ?, NOW())
                    ");
                    $stmt->execute([$personnelId, $relativePath, strlen($content)]);
                    echo "<p>Added test document record to database.</p>";
                }
                
                echo "<p>Test document created successfully for Personnel ID " . $personnelId . ".</p>";
                echo "<p>You can try viewing this document to test the system.</p>";
                
            } else {
                echo "<p>No personnel found for the user.</p>";
            }
        } else {
            echo "<p>No user found to create test document.</p>";
        }
    } catch (PDOException $e) {
        echo "<p>Error creating test document: " . $e->getMessage() . "</p>";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Diagnostics - Admin SIMFOPERS TNI POLRI</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f5f7fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #2a5298;
            border-bottom: 2px solid #eaecef;
            padding-bottom: 10px;
        }
        
        h2 {
            color: #3a6abb;
            margin-top: 30px;
        }
        
        h3 {
            color: #4a7bcc;
            margin-top: 25px;
        }
        
        p {
            margin: 10px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        th, td {
            text-align: left;
            padding: 10px;
        }
        
        tr:nth-child(even) {
            background-color: #f2f4f8;
        }
        
        a {
            display: inline-block;
            background: #3a6abb;
            color: #fff;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            margin-top: 20px;
        }
        
        a:hover {
            background: #2a5298;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Document Diagnostics and Repair Tool</h1>
        <p>This tool helps diagnose and fix issues with document handling in the system.</p>
        
        <?php diagnoseDocuments($conn); ?>
        
        <a href="../pages/admin/dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</body>
</html>