<?php
require_once __DIR__ . '/bootstrap.php';

class AuthTest {
    private $db;
    private $results = [];

    public function __construct() {
        $this->db = getTestDatabaseConnection();
        echo "Starting Authentication Tests...\n";
    }

    public function runAllTests() {
        $this->testValidLogin();
        $this->testInvalidLogin();
        $this->testLogout();
        $this->testCSRFProtection();
        $this->printResults();
    }

    private function testValidLogin() {
        try {
            // Test valid credentials
            $username = "admin";
            $password = "admin123";
            
            $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $this->addResult('Valid Login Test', true, 'Login successful with valid credentials');
            } else {
                $this->addResult('Valid Login Test', false, 'Login failed with valid credentials');
            }
        } catch (Exception $e) {
            $this->addResult('Valid Login Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testInvalidLogin() {
        try {
            // Test invalid credentials
            $username = "invalid";
            $password = "wrong123";
            
            $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($password, $user['password'] ?? '')) {
                $this->addResult('Invalid Login Test', true, 'Successfully rejected invalid credentials');
            } else {
                $this->addResult('Invalid Login Test', false, 'Failed to reject invalid credentials');
            }
        } catch (Exception $e) {
            $this->addResult('Invalid Login Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testLogout() {
        try {
            session_start();
            $_SESSION['user_id'] = 1;
            session_destroy();
            
            if (!isset($_SESSION['user_id'])) {
                $this->addResult('Logout Test', true, 'Session successfully destroyed');
            } else {
                $this->addResult('Logout Test', false, 'Session not properly destroyed');
            }
        } catch (Exception $e) {
            $this->addResult('Logout Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testCSRFProtection() {
        try {
            // Test CSRF token generation and validation
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
            
            if (isset($_SESSION['csrf_token']) && strlen($_SESSION['csrf_token']) === 64) {
                $this->addResult('CSRF Protection Test', true, 'CSRF token generated and stored correctly');
            } else {
                $this->addResult('CSRF Protection Test', false, 'CSRF token not properly handled');
            }
        } catch (Exception $e) {
            $this->addResult('CSRF Protection Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function addResult($test, $passed, $message) {
        $this->results[] = [
            'test' => $test,
            'passed' => $passed,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    private function printResults() {
        echo "\nTest Results:\n";
        echo str_repeat('=', 80) . "\n";
        
        foreach ($this->results as $result) {
            $status = $result['passed'] ? "\033[32mPASS\033[0m" : "\033[31mFAIL\033[0m";
            echo sprintf(
                "%s | %s | %s | %s\n",
                $result['timestamp'],
                str_pad($result['test'], 20),
                $status,
                $result['message']
            );
        }
        
        echo str_repeat('=', 80) . "\n";
        
        // Calculate summary
        $total = count($this->results);
        $passed = count(array_filter($this->results, fn($r) => $r['passed']));
        $failed = $total - $passed;
        
        echo sprintf("\nSummary: Total: %d | Passed: %d | Failed: %d\n", $total, $passed, $failed);
    }
}

// Run the tests
$authTest = new AuthTest();
$authTest->runAllTests();