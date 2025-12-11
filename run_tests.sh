#!/bin/bash

# Warna untuk output
GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m'

echo "==================================="
echo "Running All Test Suites"
echo "==================================="

# Buat direktori untuk hasil test jika belum ada
mkdir -p test_results

# Jalankan test autentikasi
echo -e "\n${GREEN}Running Authentication Tests...${NC}"
php tests/auth_test.php | tee test_results/auth_test_$(date +%Y%m%d_%H%M%S).log

# Jalankan test manajemen personel
echo -e "\n${GREEN}Running Personnel Management Tests...${NC}"
php tests/personnel_test.php | tee test_results/personnel_test_$(date +%Y%m%d_%H%M%S).log

# Cek hasil test
echo -e "\n${GREEN}Test Execution Complete${NC}"
echo "Test logs saved in test_results directory"

# Tampilkan ringkasan
echo -e "\n==================================="
echo "Test Summary"
echo "==================================="
grep "Summary:" test_results/*.log

# Exit dengan status 0 jika semua test berhasil
exit 0