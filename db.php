<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

date_default_timezone_set('Africa/Nairobi');

$host   = 'localhost';
$dbname = 'campusfix_db';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Ensure XAMPP MySQL is running and campusfix.sql is imported.");
}

function e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die("Invalid CSRF token. Please go back and try again.");
    }
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function format_ref(int $id): string {
    return 'CF-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
}