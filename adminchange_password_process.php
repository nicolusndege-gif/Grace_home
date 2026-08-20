<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure clean JSON response
if (ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');

// Reject non-POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// Parse incoming JSON payload
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true) ?? [];

$currentPass = trim($input['currentPass'] ?? '');
$newPass     = trim($input['newPass'] ?? '');

if (empty($currentPass) || empty($newPass)) {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}

if (strlen($newPass) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'New password must be at least 6 characters long.']);
    exit;
}

// Database Connection
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'grace_home';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Check all session possibilities or fallback to primary admin account
    $adminEmail = $_SESSION['admin_email'] 
               ?? $_SESSION['user_email'] 
               ?? $_SESSION['email'] 
               ?? 'ndegenicolas87@gmail.com';

    $adminId = $_SESSION['admin_id'] 
            ?? $_SESSION['account_id'] 
            ?? $_SESSION['user_id'] 
            ?? $_SESSION['id'] 
            ?? 1;

    // Fetch the admin record
    $stmt = $pdo->prepare("SELECT id, password, email FROM admins WHERE id = :id OR email = :email LIMIT 1");
    $stmt->execute([
        'id'    => $adminId,
        'email' => $adminEmail
    ]);
    $admin = $stmt->fetch();

    if (!$admin) {
        echo json_encode(['status' => 'error', 'message' => 'Admin account not found in database.']);
        exit;
    }

    // Verify current password against hash (or plain text fallback)
    $isPasswordCorrect = password_verify($currentPass, $admin['password']) || ($currentPass === $admin['password']);

    if (!$isPasswordCorrect) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
        exit;
    }

    // Hash new password using BCrypt and update
    $hashedPassword = password_hash($newPass, PASSWORD_BCRYPT);
    $updateStmt = $pdo->prepare("UPDATE admins SET password = :password WHERE id = :id");
    $updateStmt->execute([
        'password' => $hashedPassword,
        'id'       => $admin['id']
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Admin password updated successfully!']);
    exit;

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}