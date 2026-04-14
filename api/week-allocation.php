<?php
// api/week-allocation.php
// GET /api/week-allocation.php?week=YYYY-WWW&employee_id=INT
// Returns week-wise seat allocation view

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$week       = $_GET['week'] ?? '';
$employeeId = (int)($_GET['employee_id'] ?? 0);

// --- Validate week format ---
if (!$week || !preg_match('/^\d{4}-W\d{1,2}$/', $week)) {
    jsonResponse(['error' => 'Invalid week format (expected YYYY-WWW)'], 400);
}

// --- Validate employee ---
if ($employeeId <= 0) {
    jsonResponse(['error' => 'Missing employee_id'], 400);
}

$employee = getEmployee($employeeId);
if (!$employee) {
    jsonResponse(['error' => 'Employee not found'], 404);
}

// --- Parse week and get date range ---
$weekParts = explode('-W', $week);
$year = (int)$weekParts[0];
$weekNumber = (int)$weekParts[1];

$monday = new DateTime();
$monday->setISODate($year, $weekNumber);
$friday = clone $monday;
$friday->modify('+4 days');

$weekDays = [];
$currentDay = clone $monday;
$dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

for ($i = 0; $i < 5; $i++) {
    $dateStr = $currentDay->format('Y-m-d');
    $dayName = $dayNames[$i];
    
    $weekDays[] = [
        'date' => $dateStr,
        'day_name' => $dayName,
        'is_holiday' => isHoliday($dateStr) || isWeekend($dateStr),
        'batch_allowed' => isAllowedDay($employee['batch'], $dateStr),
        'booking_open' => isBookingOpen($dateStr),
        'seats' => getSeatsForDate($dateStr, $employee['batch'])
    ];
    
    $currentDay->modify('+1 day');
}

// --- Get weekly summary ---
$totalSeats = 50; // 40 fixed + 10 floating
$availableSeatsPerDay = [];
$bookedSeatsPerDay = [];

foreach ($weekDays as $day) {
    $available = 0;
    $booked = 0;
    
    foreach ($day['seats'] as $seat) {
        if ($seat['status'] === 'available') {
            $available++;
        } elseif ($seat['status'] === 'booked') {
            $booked++;
        }
    }
    
    $availableSeatsPerDay[$day['date']] = $available;
    $bookedSeatsPerDay[$day['date']] = $booked;
}

// --- Get employee's bookings for the week ---
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT b.date, s.seat_label, s.type, s.floor_zone
    FROM bookings b
    JOIN seats s ON s.id = b.seat_id
    WHERE b.employee_id = ? AND b.date BETWEEN ? AND ?
    ORDER BY b.date
");
$stmt->execute([$employeeId, $monday->format('Y-m-d'), $friday->format('Y-m-d')]);
$myBookings = $stmt->fetchAll();

jsonResponse([
    'week' => $week,
    'employee' => $employee,
    'date_range' => [
        'start' => $monday->format('Y-m-d'),
        'end' => $friday->format('Y-m-d'),
        'start_display' => $monday->format('M j, Y'),
        'end_display' => $friday->format('M j, Y')
    ],
    'days' => $weekDays,
    'summary' => [
        'total_seats' => $totalSeats,
        'available_per_day' => $availableSeatsPerDay,
        'booked_per_day' => $bookedSeatsPerDay,
        'my_bookings' => $myBookings,
        'weekly_bookings_count' => getWeeklyBookingCount($employeeId, $monday->format('Y-m-d'))
    ],
    'batch_schedule' => [
        'employee_batch' => $employee['batch'],
        'schedule' => $employee['batch'] === 1 
            ? 'Mon-Wed (Week A) / Thu-Fri (Week B)'
            : 'Thu-Fri (Week A) / Mon-Wed (Week B)'
    ]
]);
