<?php

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$employee = requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get profile
    jsonResponse([
        'success' => true,
        'employee' => $employee
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update profile
    $body = getRequestBody();
    $name = trim($body['name'] ?? '');
    $currentPassword = $body['current_password'] ?? '';
    $newPassword = $body['new_password'] ?? '';
    $confirmPassword = $body['confirm_password'] ?? '';
    
    $pdo = getDB();
    
    // Validate name update
    if ($name !== '') {
        if (strlen($name) < 2 || strlen($name) > 100) {
            jsonResponse(['error' => 'Name must be between 2 and 100 characters'], 400);
        }
        
        $stmt = $pdo->prepare("UPDATE employees SET name = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$name, $employee['id']]);
        
        $employee['name'] = $name;
    }
    
    // Validate password update
    if ($currentPassword !== '' || $newPassword !== '') {
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            jsonResponse(['error' => 'Current password, new password, and confirmation are required for password change'], 400);
        }
        
        if (strlen($newPassword) < 8) {
            jsonResponse(['error' => 'New password must be at least 8 characters long'], 400);
        }
        
        if ($newPassword !== $confirmPassword) {
            jsonResponse(['error' => 'New passwords do not match'], 400);
        }
        
        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM employees WHERE id = ?");
        $stmt->execute([$employee['id']]);
        $currentHash = $stmt->fetch()['password_hash'];
        
        if (!password_verify($currentPassword, $currentHash)) {
            jsonResponse(['error' => 'Current password is incorrect'], 401);
        }
        
        // Update password
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE employees SET password_hash = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newHash, $employee['id']]);
    }
    
    jsonResponse([
        'success' => true,
        'message' => 'Profile updated successfully',
        'employee' => $employee
    ]);
}
