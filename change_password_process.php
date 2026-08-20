<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clean any accidental output buffers to guarantee clean JSON
if (ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');

// Database Connection Settings
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'grace_home';

// Reject non-POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// Read JSON Input Payload
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true) ?? [];

$currentPass = trim($input['currentPass'] ?? '');
$newPass     = trim($input['newPass'] ?? '');

// Grab logged-in user identifier from active session
$userIdentifier = $_SESSION['user_id'] 
               ?? $_SESSION['id'] 
               ?? $_SESSION['email'] 
               ?? $_SESSION['user_email'] 
               ?? $_SESSION['phone'] 
               ?? $_SESSION['user_name'] 
               ?? $_SESSION['name']
               ?? null;

// Fallback search if session array structure differs
if (!$userIdentifier && !empty($_SESSION)) {
    foreach ($_SESSION as $val) {
        if (is_string($val) || is_numeric($val)) {
            $userIdentifier = $val;
            break;
        }
    }
}

if (!$userIdentifier) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired or user details missing. Please log in again.']);
    exit;
}

if (empty($currentPass) || empty($newPass)) {
    echo json_encode(['status' => 'error', 'message' => 'Both current and new passwords are required.']);
    exit;
}

if (strlen($newPass) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'New password must be at least 6 characters long.']);
    exit;
}

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Query matched EXACTLY against your users table schema (id, email, phone)
    $stmt = $pdo->prepare("SELECT id, password FROM users WHERE id = :id OR email = :email OR phone = :phone LIMIT 1");
    $stmt->execute([
        'id'    => $userIdentifier,
        'email' => $userIdentifier,
        'phone' => $userIdentifier
    ]);

    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'User account record not found in database.']);
        exit;
    }

    // Verify current password (supports standard password_hash or plain text)
    $isPasswordCorrect = password_verify($currentPass, $user['password']) || ($currentPass === $user['password']);

    if (!$isPasswordCorrect) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
        exit;
    }

    // Hash new password using BCRYPT and update user record
    $hashedPassword = password_hash($newPass, PASSWORD_BCRYPT);
    $updateStmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
    $updateStmt->execute([
        'password' => $hashedPassword,
        'id'       => $user['id']
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
    exit;

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}