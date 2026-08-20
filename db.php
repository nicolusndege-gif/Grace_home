<?php
// Database Credentials
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'grace_home';

try {
    // Single centralized PDO instance
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Return a clean JSON error response if DB connection fails
    header('Content-Type: application/json');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database Connection Failed: ' . $e->getMessage()
    ]);
    exit;
}