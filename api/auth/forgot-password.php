<?php

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/email.php';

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

$pdo = getDB();

// Rate limiting: max 3 password reset requests per hour per email
$body = getRequestBody();
$email = trim(strtolower($body['email'] ?? ''));

if ($email === '') {
    jsonResponse(['error' => 'Email is required'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Invalid email format'], 400);
}

// Check rate limiting
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM password_resets pr JOIN employees e ON pr.employee_id = e.id WHERE e.email = ? AND pr.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
$stmt->execute([$email]);
$recentRequests = $stmt->fetch()['count'];

if ($recentRequests >= 3) {
    jsonResponse(['error' => 'Too many password reset requests. Please try again later.'], 429);
}

// Check if email exists
$employee = getEmployeeByEmail($email);
if (!$employee) {
    // Don't reveal if email exists or not for security
    jsonResponse([
        'success' => true,
        'message' => 'If an account with this email exists, a password reset link has been sent.'
    ]);
}

// Generate reset token
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Clean old tokens for this employee
$stmt = $pdo->prepare("DELETE FROM password_resets WHERE employee_id = ?");
$stmt->execute([$employee['id']]);

// Insert new reset token
$stmt = $pdo->prepare("
    INSERT INTO password_resets (employee_id, token, expires_at, created_at)
    VALUES (?, ?, ?, NOW())
");
$stmt->execute([$employee['id'], $token, $expiresAt]);

// Send password reset email
$emailSent = sendPasswordResetEmail($email, $token);

jsonResponse([
    'success' => true,
    'message' => 'Password reset link has been sent to your email.',
    'demo_token' => $token, // Remove this in production
    'email_sent' => $emailSent
]);
