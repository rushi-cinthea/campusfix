<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

date_default_timezone_set('Africa/Nairobi');

$host   = 'sql202.infinityfree.com';
$dbname = 'if0_43637004_campusfix';
$dbuser = 'if0_43637004';
$dbpass = 'Rushicynthia12';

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
    die("Database connection failed. Please try again later.");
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

function validate_kyu_email(string $raw_email): array {
    $email = strtolower(trim($raw_email));

    if (preg_match('/\s/', $email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['valid' => false, 'error' => 'Invalid email format. Remove spaces and enter a valid @kyu.ac.ke address.'];
    }

    if (!preg_match('/^[a-z0-9._-]+@kyu\.ac\.ke$/', $email)) {
        return ['valid' => false, 'error' => 'Only official Kirinyaga University (@kyu.ac.ke) emails are allowed.'];
    }

    if (preg_match('/\.students?@kyu\.ac\.ke$/', $email)) {
        $role = 'reporter';
    } elseif (preg_match('/^tech\.[a-z0-9._-]+@kyu\.ac\.ke$/', $email)) {
        $role = 'technician';
    } else {
        $role = 'coordinator';
    }

    return [
        'valid' => true,
        'email' => $email,
        'role'  => $role
    ];
}