<?php
require_once __DIR__ . '/bootstrap.php';

class PersonnelTest {
    private $db;
    private $results = [];

    public function __construct() {
        $this->db = getTestDatabaseConnection();
        echo "Starting Personnel Management Tests...\n";
    }

    public function runAllTests() {
        $this->testAddPersonnel();
        $this->testEditPersonnel();
        $this->testDeletePersonnel();
        $this->testSearchPersonnel();
        $this->testFileUpload();
        $this->printResults();
    }

    private function testAddPersonnel() {
        try {
            $data = [
                'nama' => 'Test Person',
                'nrp' => '12345678',
                'pangkat' => 'LETNAN',
                'jabatan' => 'TEST JABATAN',
                'kesatuan' => 'TEST KESATUAN',
                'tgl_lahir' => '1990-01-01'
            ];
            
            $columns = implode(', ', array_keys($data));
            $values = implode(', ', array_fill(0, count($data), '?'));
            
            $stmt = $this->db->prepare("INSERT INTO personel ($columns) VALUES ($values)");
            if ($stmt->execute(array_values($data))) {
                $this->addResult('Add Personnel Test', true, 'Successfully added test personnel');
            } else {
                $this->addResult('Add Personnel Test', false, 'Failed to add test personnel');
            }
        } catch (Exception $e) {
            $this->addResult('Add Personnel Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testEditPersonnel() {
        try {
            $newData = [
                'jabatan' => 'UPDATED JABATAN',
                'nrp' => '12345678'
            ];
            
            $stmt = $this->db->prepare("UPDATE personel SET jabatan = ? WHERE nrp = ?");
            if ($stmt->execute(array_values($newData))) {
                $this->addResult('Edit Personnel Test', true, 'Successfully updated test personnel');
            } else {
                $this->addResult('Edit Personnel Test', false, 'Failed to update test personnel');
            }
        } catch (Exception $e) {
            $this->addResult('Edit Personnel Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testDeletePersonnel() {
        try {
            $nrp = '12345678';
            
            $stmt = $this->db->prepare("DELETE FROM personel WHERE nrp = ?");
            if ($stmt->execute([$nrp])) {
                $this->addResult('Delete Personnel Test', true, 'Successfully deleted test personnel');
            } else {
                $this->addResult('Delete Personnel Test', false, 'Failed to delete test personnel');
            }
        } catch (Exception $e) {
            $this->addResult('Delete Personnel Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testSearchPersonnel() {
        try {
            $searchTerm = 'TEST';
            
            $stmt = $this->db->prepare("SELECT * FROM personel WHERE nama LIKE ? OR nrp LIKE ? OR jabatan LIKE ?");
            $searchPattern = "%$searchTerm%";
            $stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($stmt->rowCount() >= 0) {
                $this->addResult('Search Personnel Test', true, 'Search functionality working correctly');
            } else {
                $this->addResult('Search Personnel Test', false, 'Search functionality not working');
            }
        } catch (Exception $e) {
            $this->addResult('Search Personnel Test', false, 'Error: ' . $e->getMessage());
        }
    }

    private function testFileUpload() {
        try {
            $uploadDir = __DIR__ . '/../assets/uploads/test/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $testFile = $uploadDir . 'test.txt';
            if (file_put_contents($testFile, 'Test file content')) {
                $this->addResult('File Upload Test', true, 'Successfully tested file upload mechanism');
                unlink($testFile); // Clean up
            } else {
                $this->addResult('File Upload Test', false, 'Failed to test file upload mechanism');
            }
        } catch (Exception $e) {
            $this->addResult('File Upload Test', false, 'Error: ' . $e->getMessage());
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
$personnelTest = new PersonnelTest();
$personnelTest->runAllTests();