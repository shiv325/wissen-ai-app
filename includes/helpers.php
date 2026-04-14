<?php
// includes/helpers.php
// Core business logic helpers

require_once __DIR__ . '/config.php';

/**
 * Determines if a given batch is allowed to come in on a specific date.
 * Alternating bi-weekly schedule:
 *   Batch 1: Week A → Mon/Tue/Wed | Week B → Thu/Fri
 *   Batch 2: Week A → Thu/Fri    | Week B → Mon/Tue/Wed
 */
function isAllowedDay(int $batch, string $date): bool {
    $ts   = strtotime($date);
    $week = ((int)date('W', $ts) % 2) + 1; // 1 or 2
    $day  = date('D', $ts);                // Mon, Tue, ...

    $mwf  = ['Mon', 'Tue', 'Wed'];
    $thf  = ['Thu', 'Fri'];

    if ($batch === 1) {
        return ($week === 1 && in_array($day, $mwf))
            || ($week === 2 && in_array($day, $thf));
    } else {
        return ($week === 1 && in_array($day, $thf))
            || ($week === 2 && in_array($day, $mwf));
    }
}

/**
 * Returns true if date is a public holiday.
 */
function isHoliday(string $date): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id FROM holidays WHERE date = ?");
    $stmt->execute([$date]);
    return (bool)$stmt->fetch();
}

/**
 * Returns true if date is a weekend.
 */
function isWeekend(string $date): bool {
    $day = date('D', strtotime($date));
    return in_array($day, ['Sat', 'Sun']);
}

/**
 * Returns true if booking is still open (before 4 PM previous day).
 */
function isBookingOpen(string $date): bool {
    $cutoff = strtotime($date . ' -1 day ' . BOOKING_CUTOFF_HOUR . ':00:00');
    return time() <= $cutoff;
}


/**
 * Get seat type for a given seat id.
 */
function getSeatInfo(int $seatId): ?array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, seat_label, type, assigned_batch, floor_zone FROM seats WHERE id = ?");
    $stmt->execute([$seatId]);
    return $stmt->fetch() ?: null;
}

/**
 * Get employee info.
 */
function getEmployee(int $employeeId): ?array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, is_active, last_login FROM employees WHERE id = ?");
    $stmt->execute([$employeeId]);
    return $stmt->fetch() ?: null;
}

/**
 * Get employee by email.
 */
function getEmployeeByEmail(string $email): ?array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, password_hash, is_active, last_login FROM employees WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

/**
 * Update employee last login.
 */
function updateLastLogin(int $employeeId): void {
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE employees SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$employeeId]);
}

/**
 * Clean expired booking confirmations.
 */
function purgeExpiredConfirmations(): void {
    $pdo = getDB();
    $pdo->exec("DELETE FROM booking_confirmations WHERE expires_at < NOW()");
}

/**
 * Create booking confirmation.
 */
function createBookingConfirmation(int $employeeId, int $seatId, string $date): string {
    $pdo = getDB();
    purgeExpiredConfirmations();
    
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    
    $stmt = $pdo->prepare("
        INSERT INTO booking_confirmations (employee_id, seat_id, date, confirmation_token, expires_at)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        confirmation_token = VALUES(confirmation_token),
        expires_at = VALUES(expires_at),
        created_at = NOW()
    ");
    $stmt->execute([$employeeId, $seatId, $date, $token, $expiresAt]);
    
    return $token;
}

/**
 * Get booking confirmation by token.
 */
function getBookingConfirmation(string $token): ?array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT bc.*, e.name as employee_name, s.seat_label, s.floor_zone
        FROM booking_confirmations bc
        JOIN employees e ON bc.employee_id = e.id
        JOIN seats s ON bc.seat_id = s.id
        WHERE bc.confirmation_token = ? AND bc.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

/**
 * Confirm booking and create actual booking.
 */
function confirmBooking(string $token): bool {
    $pdo = getDB();
    
    $confirmation = getBookingConfirmation($token);
    if (!$confirmation) {
        return false;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Check if seat is still available
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM bookings 
            WHERE seat_id = ? AND date = ? AND status = 'booked'
        ");
        $stmt->execute([$confirmation['seat_id'], $confirmation['date']]);
        if ($stmt->fetch()['count'] > 0) {
            $pdo->rollback();
            return false;
        }
        
        // Create the actual booking
        $stmt = $pdo->prepare("
            INSERT INTO bookings (employee_id, seat_id, date, status, created_at)
            VALUES (?, ?, ?, 'booked', NOW())
        ");
        $stmt->execute([$confirmation['employee_id'], $confirmation['seat_id'], $confirmation['date']]);
        
        // Remove the confirmation
        $stmt = $pdo->prepare("DELETE FROM booking_confirmations WHERE confirmation_token = ?");
        $stmt->execute([$token]);
        
        $pdo->commit();
        return true;
        
    } catch (PDOException $e) {
        $pdo->rollback();
        return false;
    }
}

/**
 * Check how many bookings an employee has this week.
 */
function getWeeklyBookingCount(int $employeeId, string $date): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt FROM bookings
        WHERE employee_id = ?
          AND YEARWEEK(date, 1) = YEARWEEK(?, 1)
          AND status = 'booked'
    ");
    $stmt->execute([$employeeId, $date]);
    $row = $stmt->fetch();
    return (int)($row['cnt'] ?? 0);
}

/**
 * Get all seats with their status for a given date.
 * Respects batch allocation and floating availability.
 */
function getSeatsForDate(string $date, int $employeeBatch): array {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT
            s.id,
            s.seat_label,
            s.type,
            s.assigned_batch,
            s.floor_zone,
            b.status AS booking_status,
            b.employee_id AS booked_by
        FROM seats s
        LEFT JOIN bookings b ON b.seat_id = s.id AND b.date = ?
        ORDER BY s.type, s.id
    ");
    $stmt->execute([$date]);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $allowed = false;

        if ($row['type'] === 'floating') {
            $allowed = true;
        } elseif ((int)$row['assigned_batch'] === $employeeBatch && isAllowedDay($employeeBatch, $date)) {
            $allowed = true;
        } elseif (!isAllowedDay($employeeBatch, $date)) {
            // Employee's off-day; only floating seats visible as bookable
            $allowed = ($row['type'] === 'floating');
        } else {
            // Fixed seat belongs to other batch
            $allowed = false;
        }

        $status = 'unavailable';
        if ($row['booking_status'] === 'booked') {
            $status = 'booked';
        } elseif ($allowed) {
            $status = 'available';
        }

        $result[] = [
            'id'            => (int)$row['id'],
            'label'         => $row['seat_label'],
            'type'          => $row['type'],
            'zone'          => $row['floor_zone'],
            'assigned_batch'=> $row['assigned_batch'],
            'status'        => $status,
            'booked_by'     => $row['booked_by'],
        ];
    }
    return $result;
}
