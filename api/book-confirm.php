<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/email.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$employee = requireAuth();

$ body = getRequestBody();
$seatId = (int)($body['seat_id'] ?? 0);
$date = $body['date'] ?? '';

if ($seatId <= 0 || $date === '') {
    jsonResponse(['error' => 'Seat ID and date are required'], 400);
}

// Validate date format and business rules
if (!strtotime($date)) {
    jsonResponse(['error' => 'Invalid date format'], 400);
}

if (isWeekend($date) || isHoliday($date)) {
    jsonResponse(['error' => 'Cannot book seats on weekends or holidays'], 400);
}

if (!isBookingOpen($date)) {
    jsonResponse(['error' => 'Booking window closed. Bookings must be made before 4 PM the previous working day'], 400);
}

// Check weekly booking limit
$weeklyCount = getWeeklyBookingCount($employee['id'], $date);
if ($weeklyCount >= 3) {
    jsonResponse(['error' => 'Weekly booking limit reached (3 bookings per week)'], 400);
}

// Check if employee already has a booking for this date
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM bookings 
    WHERE employee_id = ? AND date = ? AND status = 'booked'
");
$stmt->execute([$employee['id'], $date]);
if ($stmt->fetch()['count'] > 0) {
    jsonResponse(['error' => 'You already have a booking for this date'], 400);
}

// Get seat info and check availability
$seat = getSeatInfo($seatId);
if (!$seat) {
    jsonResponse(['error' => 'Seat not found'], 404);
}

// Check if seat is available for this employee's batch
if ($seat['type'] === 'fixed' && (int)$seat['assigned_batch'] !== $employee['batch']) {
    jsonResponse(['error' => 'This seat is not available for your batch'], 403);
}

if ($seat['type'] === 'fixed' && !isAllowedDay($employee['batch'], $date)) {
    jsonResponse(['error' => 'Fixed seats are only available on your batch days'], 403);
}

// Check if seat is already booked
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM bookings 
    WHERE seat_id = ? AND date = ? AND status = 'booked'
");
$stmt->execute([$seatId, $date]);
if ($stmt->fetch()['count'] > 0) {
    jsonResponse(['error' => 'Seat is already booked'], 409);
}

// Create booking confirmation
$token = createBookingConfirmation($employee['id'], $seatId, $date);

// Send confirmation email
$bookingDetails = [
    'employee_name' => $employee['name'],
    'seat_label' => $seat['seat_label'],
    'floor_zone' => $seat['floor_zone'],
    'date' => $date,
    'confirmation_token' => $token,
    'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes'))
];

$emailSent = sendBookingConfirmationEmail($employee['email'], $bookingDetails);

jsonResponse([
    'success' => true,
    'message' => 'Booking confirmation created. Please check your email for confirmation link.',
    'confirmation_token' => $token,
    'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
    'seat' => [
        'id' => $seat['id'],
        'label' => $seat['seat_label'],
        'zone' => $seat['floor_zone'],
        'type' => $seat['type']
    ],
    'date' => $date,
    'email_sent' => $emailSent
]);
