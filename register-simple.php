<?php
// Simple registration endpoint for testing
require_once 'includes/config.php';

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

// Simple validation without complex checks
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$batch = (int)($_POST['batch'] ?? 0);
$squadId = (int)($_POST['squad_id'] ?? 0);

// Basic validation
if (empty($name) || empty($email) || empty($password)) {
    jsonResponse(['error' => 'Name, email, and password are required'], 400);
}

if ($password !== $confirmPassword) {
    jsonResponse(['error' => 'Passwords do not match'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Invalid email format'], 400);
}

if (!in_array($batch, [1, 2])) {
    jsonResponse(['error' => 'Batch must be 1 or 2'], 400);
}

// Check if email exists
$stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(['error' => 'Email already registered'], 409);
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Insert new employee
    $stmt = $pdo->prepare("
        INSERT INTO employees (name, email, squad_id, batch, password_hash, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$name, $email, $squadId, $batch, $passwordHash]);
    
    $employeeId = $pdo->lastInsertId();
    
    // Get newly created employee data
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, is_active, last_login FROM employees WHERE id = ?");
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
    
    // Auto-login user
    session_start();
    $_SESSION['employee_id'] = (int)$employee['id'];
    
    unset($employee['password_hash']);
    
    jsonResponse([
        'success' => true,
        'message' => 'Registration successful',
        'employee' => $employee,
    ]);
    
} catch (PDOException $e) {
    jsonResponse(['error' => 'Registration failed: ' . $e->getMessage()], 500);
}
?>
