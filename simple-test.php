<?php
// Simple database test
echo "Starting database test...\n";

// Test 1: Check if MySQL extension is loaded
if (!extension_loaded('pdo_mysql')) {
    echo "❌ PDO MySQL extension not loaded\n";
    exit;
} else {
    echo "✅ PDO MySQL extension loaded\n";
}

// Test 2: Try basic connection
try {
    $dsn = "mysql:host=localhost;dbname=smart_seat_booking;charset=utf8mb4";
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "✅ Basic PDO connection successful\n";
    
    // Test 3: Try simple query
    $result = $pdo->query("SELECT 1 as test");
    $row = $result->fetch();
    if ($row['test'] == 1) {
        echo "✅ Simple query successful\n";
    }
    
    // Test 4: Check if tables exist
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "📋 Tables found: " . implode(', ', $tables) . "\n";
    
    if (!in_array('employees', $tables)) {
        echo "❌ 'employees' table missing\n";
    } else {
        echo "✅ 'employees' table exists\n";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
}

echo "Test complete.\n";
?>
