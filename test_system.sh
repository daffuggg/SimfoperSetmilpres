#!/bin/bash

# Test script for Sistema Personel TNI-POLRI

echo "=== TESTING SISTEM PERSONEL TNI-POLRI ==="
echo ""

BASE_URL="http://localhost:8000"

echo "1. Testing Login API..."
echo "Testing admin login:"
curl -s -X POST -d "username=admin&password=admin123" $BASE_URL/api/auth/login.php | head -c 100
echo ""

echo "Testing user login:"
curl -s -X POST -d "username=budisantoso&password=budi123" $BASE_URL/api/auth/login.php | head -c 100
echo ""

echo "2. Testing User Profile API..."
curl -s $BASE_URL/api/user/get-user-profile.php | head -c 100
echo ""

echo "3. Testing Statistics API..."
curl -s $BASE_URL/api/user/get-statistics.php | head -c 100
echo ""

echo "4. Testing Recent Activities API..."
curl -s $BASE_URL/api/user/get-recent-activites.php | head -c 100
echo ""

echo "5. Testing Pages Access..."
echo "Testing admin dashboard:"
curl -s -I $BASE_URL/pages/admin/dashboard.php | grep HTTP
echo "Testing user dashboard:"
curl -s -I $BASE_URL/pages/user/dashboard.php | grep HTTP
echo "Testing user profile page:"
curl -s -I $BASE_URL/pages/user/profile.php | grep HTTP

echo ""
echo "=== TEST COMPLETED ==="
echo "All major components tested!"
echo ""
echo "Available Test Accounts:"
echo "- admin / admin123 (Administrator)"
echo "- budisantoso / budi123 (TNI AD Personnel)"
echo "- saridewi / sari123 (POLRI Personnel)"
echo "- user / user123 (General User)"
echo ""
echo "You can now access the system at: $BASE_URL"
