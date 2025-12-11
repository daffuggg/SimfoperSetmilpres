# PowerShell script untuk menjalankan test suite

Write-Host "===================================" -ForegroundColor Cyan
Write-Host "Running All Test Suites" -ForegroundColor Cyan
Write-Host "===================================" -ForegroundColor Cyan

# Buat direktori untuk hasil test jika belum ada
$testResultsDir = "test_results"
if (-not (Test-Path -Path $testResultsDir)) {
    New-Item -ItemType Directory -Path $testResultsDir
}

# Format timestamp
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"

# Jalankan test autentikasi
Write-Host "`nRunning Authentication Tests..." -ForegroundColor Green
php tests/auth_test.php | Tee-Object -FilePath "$testResultsDir\auth_test_$timestamp.log"

# Jalankan test manajemen personel
Write-Host "`nRunning Personnel Management Tests..." -ForegroundColor Green
php tests/personnel_test.php | Tee-Object -FilePath "$testResultsDir\personnel_test_$timestamp.log"

# Tampilkan ringkasan
Write-Host "`n===================================" -ForegroundColor Cyan
Write-Host "Test Summary" -ForegroundColor Cyan
Write-Host "===================================" -ForegroundColor Cyan

Get-Content "$testResultsDir\auth_test_$timestamp.log", "$testResultsDir\personnel_test_$timestamp.log" | Select-String "Summary:"

Write-Host "`nTest logs saved in test_results directory" -ForegroundColor Green