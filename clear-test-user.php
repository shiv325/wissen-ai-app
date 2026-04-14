<?php
// Clear test user from database
require_once 'includes/config.php';

echo "Clearing test user...\n";

try {
    $pdo = getDB();
    
    // Delete test user if exists
    $stmt = $pdo->prepare("DELETE FROM employees WHERE email = 'test@example.com'");
    $result = $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "ℹ️ No test user found to delete\n";
    } else {
        echo "✅ Test user deleted successfully\n";
    }
    
    // Also clear any related bookings
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE employee_id IN (SELECT id FROM employees WHERE email = 'test@example.com')");
    $stmt->execute();
    
    echo "✅ Related bookings cleared\n";
    echo "🎉 You can now register with test@example.com\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
