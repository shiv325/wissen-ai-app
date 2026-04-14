<?php

require_once __DIR__ . '/../../includes/config.php';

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

$body = getRequestBody();
$token = $body['token'] ?? '';
$password = $body['password'] ?? '';
$confirmPassword = $body['confirm_password'] ?? '';

if ($token === '' || $password === '') {
    jsonResponse(['error' => 'Token and password are required'], 400);
}

if (strlen($password) < 8) {
    jsonResponse(['error' => 'Password must be at least 8 characters long'], 400);
}

if ($password !== $confirmPassword) {
    jsonResponse(['error' => 'Passwords do not match'], 400);
}

// Validate reset token
$stmt = $pdo->prepare("
    SELECT pr.*, e.id as employee_id, e.email 
    FROM password_resets pr
    JOIN employees e ON pr.employee_id = e.id
    WHERE pr.token = ? AND pr.expires_at > NOW()
");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    jsonResponse(['error' => 'Invalid or expired reset token'], 404);
}

try {
    $pdo->beginTransaction();
    
    // Update password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE employees SET password_hash = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$passwordHash, $reset['employee_id']]);
    
    // Remove all reset tokens for this employee
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE employee_id = ?");
    $stmt->execute([$reset['employee_id']]);
    
    $pdo->commit();
    
    jsonResponse([
        'success' => true,
        'message' => 'Password reset successful. You can now login with your new password.'
    ]);
    
} catch (PDOException $e) {
    $pdo->rollback();
    jsonResponse(['error' => 'Password reset failed. Please try again.'], 500);
}
