<?php
// Simple database test
require_once 'includes/config.php';

echo "Testing database connection...\n";

try {
    $pdo = getDB();
    echo "✅ Database connection successful\n";
    
    // Test if tables exist
    $tables = ['employees', 'registration_attempts', 'password_resets', 'booking_confirmations', 'seats', 'bookings'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $exists = $stmt->fetch();
        
        if ($exists) {
            echo "✅ Table '$table' exists\n";
        } else {
            echo "❌ Table '$table' missing\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\nTest complete.\n";
?>
