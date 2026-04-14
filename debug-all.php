<?php
// Comprehensive debugging script
require_once 'includes/config.php';

echo "<h1>🔍 SmartSeat Debugging Report</h1>\n";

// Test 1: Database Connection
echo "<h2>📊 Database Connection Test</h2>\n";
try {
    $pdo = getDB();
    echo "✅ Database connection: SUCCESS\n";
    
    // Test basic query
    $result = $pdo->query("SELECT 1 as test");
    $row = $result->fetch();
    echo "✅ Basic query: " . ($row['test'] == 1 ? 'SUCCESS' : 'FAILED') . "\n";
    
} catch (Exception $e) {
    echo "❌ Database connection: FAILED\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n\n";
}

// Test 2: Check Required Tables
echo "<h2>📋 Database Tables Check</h2>\n";
try {
    $pdo = getDB();
    $requiredTables = [
        'employees',
        'seats', 
        'bookings',
        'holidays',
        'registration_attempts',
        'password_resets',
        'booking_confirmations'
    ];
    
    $stmt = $pdo->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($requiredTables as $table) {
        $status = in_array($table, $existingTables) ? '✅' : '❌';
        echo "$status $table\n";
    }
    
    echo "\n";
    
} catch (Exception $e) {
    echo "❌ Tables check failed: " . $e->getMessage() . "\n\n";
}

// Test 3: Check Session Configuration
echo "<h2>🔐 Session Configuration</h2>\n";
echo "Session status: " . session_status() . "\n";
echo "Session save path: " . session_save_path() . "\n";
echo "Session cookie settings:\n";
echo "  - httponly: " . (ini_get('session.cookie_httponly') ? 'ON' : 'OFF') . "\n";
echo "  - secure: " . (ini_get('session.cookie_secure') ? 'ON' : 'OFF') . "\n";
echo "  - strict mode: " . (ini_get('session.use_strict_mode') ? 'ON' : 'OFF') . "\n\n";

// Test 4: Check PHP Extensions
echo "<h2>🔧 PHP Extensions</h2>\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'openssl'];
foreach ($requiredExtensions as $ext) {
    $status = extension_loaded($ext) ? '✅' : '❌';
    echo "$status $ext\n";
}
echo "\n";

// Test 5: Check File Permissions
echo "<h2>📁 File Permissions</h2>\n";
$paths = [
    'logs/' => is_dir('logs') && is_writable('logs'),
    'includes/config.php' => is_readable('includes/config.php'),
    'includes/helpers.php' => is_readable('includes/helpers.php'),
    'api/auth/' => is_dir('api/auth'),
];

foreach ($paths as $path => $writable) {
    $status = $writable ? '✅' : '❌';
    echo "$status $path\n";
}
echo "\n";

// Test 6: Test API Endpoints
echo "<h2>🌐 API Endpoints Test</h2>\n";
$endpoints = [
    '/api/auth/me.php',
    '/api/auth/login.php', 
    '/api/auth/register.php',
    '/api/auth/logout.php',
    '/api/seats.php'
];

foreach ($endpoints as $endpoint) {
    $url = "http://localhost/wissen-ai-app$endpoint";
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => 'Content-Type: application/json',
            'timeout' => 5
        ]
    ]);
    
    echo "Testing $endpoint... ";
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo "❌ FAILED\n";
    } else {
        $data = json_decode($response, true);
        if (isset($data['success'])) {
            echo "✅ SUCCESS\n";
        } elseif (isset($data['error'])) {
            echo "⚠️  ERROR: " . $data['error'] . "\n";
        } else {
            echo "✅ RESPONSE\n";
        }
    }
}

echo "\n<h2>🎯 Recommendations</h2>\n";
echo "1. If all tests pass ✅, try registration at: http://localhost/wissen-ai-app/auth.html\n";
echo "2. If database tests fail ❌, check XAMPP MySQL service\n";
echo "3. If API tests fail ❌, check file paths and permissions\n";
echo "4. Clear browser cache and restart XAMPP if needed\n";

echo "\n🚀 Debugging complete!\n";
?>
