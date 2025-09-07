#!/usr/bin/env php
<?php
// setup.php - Database setup script

require_once __DIR__ . '/config/database.php';

echo "=== SISTEM PERSONEL TNI-POLRI DATABASE SETUP ===\n\n";

try {
    // Try to connect without database first
    $conn_check = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn_check->connect_error) {
        throw new Exception("Connection failed: " . $conn_check->connect_error);
    }
    
    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
    if ($conn_check->query($sql) === TRUE) {
        echo "✓ Database '" . DB_NAME . "' created or already exists\n";
    } else {
        throw new Exception("Error creating database: " . $conn_check->error);
    }
    
    $conn_check->close();
    
    // Now connect to the database
    $conn = getDBConnection();
    echo "✓ Connected to database successfully\n";
    
    // Read and execute simple schema first
    $schema_file = __DIR__ . '/database/schema_simple.sql';
    if (!file_exists($schema_file)) {
        throw new Exception("Schema file not found: $schema_file");
    }
    
    echo "Creating tables...\n";
    $schema_sql = file_get_contents($schema_file);
    
    // Execute schema using multi_query for better handling
    if ($conn->multi_query($schema_sql)) {
        do {
            // Store first result set
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->next_result());
        echo "✓ Database tables created successfully\n";
    } else {
        throw new Exception("Error creating tables: " . $conn->error);
    }
    
    // Execute foreign keys
    $foreign_keys_file = __DIR__ . '/database/foreign_keys.sql';
    if (file_exists($foreign_keys_file)) {
        echo "Creating foreign key constraints...\n";
        $foreign_keys_sql = file_get_contents($foreign_keys_file);
        
        $fk_statements = array_filter(array_map('trim', explode(';', $foreign_keys_sql)));
        
        foreach ($fk_statements as $statement) {
            if (empty($statement) || strpos($statement, '--') === 0) continue;
            
            if ($conn->query($statement) === FALSE) {
                // Don't fail on duplicate foreign key constraints
                if (strpos($conn->error, 'Duplicate') === false && 
                    strpos($conn->error, 'already exists') === false &&
                    strpos($conn->error, 'foreign key constraint already exists') === false) {
                    echo "Warning creating foreign key: " . $conn->error . "\n";
                }
            }
        }
        
        echo "✓ Foreign key constraints created successfully\n";
    }
    
    // Execute triggers
    $triggers_file = __DIR__ . '/database/triggers.sql';
    if (file_exists($triggers_file)) {
        echo "Creating triggers...\n";
        $triggers_sql = file_get_contents($triggers_file);
        
        // Use multi_query for triggers since they have BEGIN/END blocks
        if ($conn->multi_query($triggers_sql)) {
            do {
                // Store first result set
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->next_result());
            echo "✓ Triggers created successfully\n";
        } else {
            echo "Warning creating triggers: " . $conn->error . "\n";
        }
    }
    
    // Execute views
    $views_file = __DIR__ . '/database/views.sql';
    if (file_exists($views_file)) {
        echo "Creating views...\n";
        $views_sql = file_get_contents($views_file);
        
        $view_statements = array_filter(array_map('trim', explode(';', $views_sql)));
        
        foreach ($view_statements as $statement) {
            if (empty($statement) || strpos($statement, '--') === 0) continue;
            
            if ($conn->query($statement) === FALSE) {
                echo "Warning creating view: " . $conn->error . "\n";
            }
        }
        
        echo "✓ Views created successfully\n";
    }
    
    // Check if we need to create default admin user
    $admin_check = getSingleRow($conn, "SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    
    if (!$admin_check) {
        // Create default admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO users (username, password, role, full_name, is_active) VALUES ('admin', ?, 'admin', 'Administrator', 1)";
        executeQuery($conn, $insert_admin, [$admin_password]);
        echo "✓ Default admin user created (username: admin, password: admin123)\n";
    } else {
        echo "✓ Admin user already exists\n";
    }
    
    // Insert sample data if needed
    $sample_file = __DIR__ . '/database/sample_data.sql';
    if (file_exists($sample_file)) {
        echo "\nDo you want to insert sample data? (y/n): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        
        if (trim(strtolower($line)) === 'y') {
            $sample_sql = file_get_contents($sample_file);
            $sample_statements = array_filter(array_map('trim', explode(';', $sample_sql)));
            
            foreach ($sample_statements as $statement) {
                if (empty($statement) || strpos($statement, '--') === 0) continue;
                
                if ($conn->query($statement) === FALSE) {
                    echo "Warning: " . $conn->error . "\n";
                }
            }
            echo "✓ Sample data inserted successfully\n";
        }
    }
    
    echo "\n=== SETUP COMPLETED SUCCESSFULLY ===\n";
    echo "You can now access the system at: http://localhost/sistem-personel-tni-polri/\n";
    echo "Default admin login: admin / admin123\n\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
