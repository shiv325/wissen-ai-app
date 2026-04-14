<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/email.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$token = $_GET['token'] ?? '';

if ($token === '') {
    jsonResponse(['error' => 'Confirmation token is required'], 400);
}

$confirmation = getBookingConfirmation($token);
if (!$confirmation) {
    jsonResponse(['error' => 'Invalid or expired confirmation token'], 404);
}

if (confirmBooking($token)) {
    // Send confirmation email
    $bookingDetails = [
        'employee_name' => $confirmation['employee_name'],
        'seat_label' => $confirmation['seat_label'],
        'floor_zone' => $confirmation['floor_zone'],
        'date' => $confirmation['date']
    ];
    
    // Get employee email for sending confirmation
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT email FROM employees WHERE id = ?");
    $stmt->execute([$confirmation['employee_id']]);
    $employee = $stmt->fetch();
    
    if ($employee) {
        sendBookingConfirmedEmail($employee['email'], $bookingDetails);
    }
    
    jsonResponse([
        'success' => true,
        'message' => 'Booking confirmed successfully!',
        'booking' => [
            'seat_label' => $confirmation['seat_label'],
            'zone' => $confirmation['floor_zone'],
            'date' => $confirmation['date'],
            'employee_name' => $confirmation['employee_name']
        ]
    ]);
} else {
    jsonResponse(['error' => 'Failed to confirm booking. Seat may no longer be available.'], 409);
}
