#!/bin/bash
# Test script for API functionality with CSRF handling

echo "=== TESTING SISTEM PERSONEL TNI-POLRI API ==="
echo

# Test 1: Get CSRF token from login page
echo "1. Getting CSRF token..."
LOGIN_PAGE=$(curl -s -c cookies.txt "http://localhost:8000/auth/login.php")
CSRF_TOKEN=$(echo "$LOGIN_PAGE" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/name="csrf_token" value="//g' | sed 's/"//g')
echo "CSRF Token: $CSRF_TOKEN"
echo

# Test 2: Login as admin with CSRF token
echo "2. Testing admin login with CSRF..."
LOGIN_RESPONSE=$(curl -s -b cookies.txt -c cookies.txt -X POST "http://localhost:8000/api/auth/login.php" \
    -H "Content-Type: application/x-www-form-urlencoded" \
    -d "username=admin&password=admin123&csrf_token=$CSRF_TOKEN")
echo "Login Response: $LOGIN_RESPONSE"
echo

# Test 3: Get recent activities (should work now)
echo "3. Testing get recent activities..."
ACTIVITIES_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/user/get-recent-activities.php")
echo "Activities Response: $ACTIVITIES_RESPONSE"
echo

# Test 4: Get statistics
echo "4. Testing get statistics..."
STATS_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/user/get-statistics.php")
echo "Statistics Response: $STATS_RESPONSE"
echo

# Test 5: Test upcoming birthdays
echo "5. Testing upcoming birthdays..."
BIRTHDAYS_RESPONSE=$(curl -s -b cookies.txt "http://localhost:8000/api/admin/get-upcoming-birthdays.php")
echo "Birthdays Response: $BIRTHDAYS_RESPONSE"
echo

# Cleanup
rm -f cookies.txt

echo "=== TEST COMPLETED ==="
