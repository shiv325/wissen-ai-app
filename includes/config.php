<?php
// includes/config.php
// Database configuration - update with your credentials

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_seat_booking');

define('BOOKING_CUTOFF_HOUR', 16); // 4 PM previous day cutoff

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            // Test basic connection first
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            
            // Add error reporting for debugging
            ini_set('display_errors', 1);
            error_reporting(E_ALL);
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            
            // Test connection with a simple query
            $pdo->query("SELECT 1");
            
        } catch (PDOException $e) {
            // Log detailed error for debugging
            error_log("Database connection error: " . $e->getMessage());
            error_log("DSN: " . $dsn);
            error_log("User: " . DB_USER);
            error_log("Database: " . DB_NAME);
            
            http_response_code(500);
            echo json_encode([
                'error' => 'Database connection failed: ' . $e->getMessage(),
                'dsn' => $dsn,
                'user' => DB_USER,
                'database' => DB_NAME
            ]);
            exit;
        }
    }
    return $pdo;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data);
    exit;
}

function getRequestBody(): array {
    $raw = file_get_contents('php://input');
    
    // Check if input is empty
    if (empty($raw)) {
        error_log("Empty input received");
        return [];
    }
    
    $decoded = json_decode($raw, true);
    
    // Check for JSON errors
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON decode error: " . json_last_error_msg());
        error_log("Raw input was: " . $raw);
        return [];
    }
    
    // Log for debugging
    error_log("Raw input: " . $raw);
    error_log("Decoded: " . json_encode($decoded));
    
    return $decoded ?? [];
}

// Session management
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// Authentication middleware
function requireAuth(): ?array {
    startSecureSession();
    
    if (!isset($_SESSION['employee_id'])) {
        jsonResponse(['error' => 'Authentication required'], 401);
    }
    
    // Get employee directly since getEmployee() is in helpers.php
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch, is_active, last_login FROM employees WHERE id = ?");
    $stmt->execute([(int)$_SESSION['employee_id']]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        session_destroy();
        jsonResponse(['error' => 'Invalid session'], 401);
    }
    
    return $employee;
}

// CSRF protection
function generateCSRFToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken(string $token): bool {
    startSecureSession();
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
