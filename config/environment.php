<?php
// config/environment.php
// Load environment variables

function loadEnvironment($filePath = null) {
    if ($filePath === null) {
        $filePath = __DIR__ . '/../.env';
    }
    
    if (!file_exists($filePath)) {
        return false;
    }
    
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            // Remove quotes if present
            if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                $value = substr($value, 1, -1);
            }
            
            if (!array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
            }
            
            if (!array_key_exists($name, $_SERVER)) {
                $_SERVER[$name] = $value;
            }
            
            putenv("$name=$value");
        }
    }
    
    return true;
}

// Helper function to get environment variable with default
function env($key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    
    if ($value === false) {
        return $default;
    }
    
    // Convert string booleans to actual booleans
    if (strtolower($value) === 'true') {
        return true;
    }
    
    if (strtolower($value) === 'false') {
        return false;
    }
    
    // Convert string null to actual null
    if (strtolower($value) === 'null') {
        return null;
    }
    
    return $value;
}

// Load environment variables
loadEnvironment();
?>
