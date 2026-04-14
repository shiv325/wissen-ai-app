<?php
// Debug booking request
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = getRequestBody();
    
    echo json_encode([
        'success' => true,
        'received_data' => $body,
        'getRequestBody_result' => getRequestBody(),
        'raw_input' => file_get_contents('php://input'),
        'decoded_input' => json_decode(file_get_contents('php://input'), true)
    ]);
} else {
    echo json_encode(['error' => 'Method not allowed']);
}
?>
