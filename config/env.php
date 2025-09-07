<?php
// config/environment.php
// Environment variable loader

/**
 * Load environment variables from .env file
 */
function loadEnv($file = '.env') {
    if (!file_exists($file)) {
        return false;
    }
    
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        // Remove quotes if present
        if (preg_match('/^"(.*)"$/', $value, $matches)) {
            $value = $matches[1];
        } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
            $value = $matches[1];
        }
        
        // Set environment variable
        $_ENV[$name] = $value;
        putenv("$name=$value");
    }
    
    return true;
}

/**
 * Get environment variable with default value
 */
function env($key, $default = null) {
    $value = getenv($key);
    
    if ($value === false) {
        $value = $_ENV[$key] ?? $default;
    }
    
    // Convert string booleans
    if (is_string($value)) {
        switch (strtolower($value)) {
            case 'true':
            case '1':
            case 'yes':
                return true;
            case 'false':
            case '0':
            case 'no':
                return false;
        }
    }
    
    return $value;
}

// Auto-load environment variables
loadEnv(__DIR__ . '/../.env');
?>
