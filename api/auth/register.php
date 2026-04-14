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

// Simplified - no complex validation
$body = getRequestBody();
$name = trim($body['name'] ?? '');
$email = trim(strtolower($body['email'] ?? ''));
$password = (string)($body['password'] ?? '');
$batch = (int)($body['batch'] ?? 0);
$squadId = (int)($body['squad_id'] ?? 0);

// Basic check only
if (empty($name) || empty($email) || empty($password)) {
    jsonResponse(['error' => 'Name, email, and password are required'], 400);
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Simple insert - no transaction, no checks
    $stmt = $pdo->prepare("
        INSERT INTO employees (name, email, squad_id, batch, password_hash, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$name, $email, $squadId, $batch, $passwordHash]);
    
    $employeeId = $pdo->lastInsertId();
    
    // Get employee data
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, is_active, last_login FROM employees WHERE id = ?");
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
    
    // Auto-login
    session_start();
    $_SESSION['employee_id'] = (int)$employee['id'];
    
    jsonResponse([
        'success' => true,
        'message' => 'Registration successful',
        'employee' => $employee,
    ]);
    
} catch (PDOException $e) {
    jsonResponse(['error' => 'Registration failed: ' . $e->getMessage()], 500);
}
