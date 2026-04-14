<?php
// Test request body parsing
require_once 'includes/config.php';

echo "=== Request Body Test ===\n";

// Test 1: Simulate JSON input
$jsonInput = '{"name":"Test User","email":"test@example.com","password":"password123","confirm_password":"password123","batch":1,"squad_id":1}';

// Temporarily override php://input for testing
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['CONTENT_TYPE'] = 'application/json';

// Create a temporary file with the JSON content
file_put_contents('php://input', $jsonInput);

echo "Input JSON: " . $jsonInput . "\n";

// Test getRequestBody function
$body = getRequestBody();
echo "Parsed Body:\n";
echo json_encode($body, JSON_PRETTY_PRINT) . "\n";

echo "=== Test Complete ===\n";
?>
