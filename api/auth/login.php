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

$body = getRequestBody();
$email = trim(strtolower($body['email'] ?? ''));
$password = (string)($body['password'] ?? '');

if ($email === '' || $password === '') {
    jsonResponse(['error' => 'Email and password are required'], 400);
}

// Simple login - just check email exists and password matches
$pdo = getDB();
$stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, password_hash, is_active, last_login FROM employees WHERE email = ?");
$stmt->execute([$email]);
$employee = $stmt->fetch();

if (!$employee || !password_verify($password, $employee['password_hash'] ?? '')) {
    jsonResponse(['error' => 'Invalid email or password'], 401);
}

// Simple session
session_start();
$_SESSION['employee_id'] = (int)$employee['id'];

unset($employee['password_hash']);

jsonResponse([
    'success' => true,
    'message' => 'Login successful',
    'employee' => $employee,
]);
