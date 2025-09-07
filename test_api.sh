#!/bin/bash
# Test script for API functionality

echo "=== TESTING SISTEM PERSONEL TNI-POLRI API ==="
echo

# Test 1: Login as admin
echo "1. Testing admin login..."
LOGIN_RESPONSE=$(curl -s -c cookies.txt -X POST "http://localhost:8000/api/auth/login.php" \
    -H "Content-Type: application/x-www-form-urlencoded" \
    -d "username=admin&password=admin123")
echo "Login Response: $LOGIN_RESPONSE"
echo

# Test 2: Get admin dashboard stats
echo "2. Testing admin dashboard access..."
DASHBOARD_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/pages/admin/dashboard.php" -w "HTTP Status: %{http_code}")
echo "Dashboard Status: $DASHBOARD_RESPONSE"
echo

# Test 3: Get recent activities
echo "3. Testing get recent activities..."
ACTIVITIES_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/user/get-recent-activities.php")
echo "Activities Response: $ACTIVITIES_RESPONSE"
echo

# Test 4: Get statistics
echo "4. Testing get statistics..."
STATS_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/user/get-statistics.php")
echo "Statistics Response: $STATS_RESPONSE"
echo

# Test 5: Test upcoming birthdays view
echo "5. Testing upcoming birthdays view..."
BIRTHDAYS_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/admin/get-upcoming-birthdays.php")
echo "Birthdays Response: $BIRTHDAYS_RESPONSE"
echo

# Cleanup
rm -f cookies.txt

echo "=== TEST COMPLETED ==="
