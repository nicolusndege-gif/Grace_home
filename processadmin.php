<?php
header('Content-Type: application/json');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Database Connection via PDO
require_once __DIR__ . '/db.php';

// PHPMailer Autoload or Manual Include
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// Robust Email Function with detailed error reporting
function sendAdminEmail($toEmail, $subject, $title, $messageBody, $password = null, &$errorMessage = '') {
    $mail = new PHPMailer(true);

    try {
        // Server Settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'nicodevsolutions87@gmail.com';
        $mail->Password   = 'rmky yizr bgey yelw'; // Gmail App Password
        
        // SSL Configuration for Localhost Compatibility
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
        $mail->Port       = 465;
        $mail->Timeout    = 15;

        // Bypass Local SSL Verification Restrictions
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            )
        );

        // Recipients
        $mail->setFrom('nicodevsolutions87@gmail.com', 'Grace Home Admin Portal');
        $mail->addAddress($toEmail);

        $passwordDisplay = $password ? htmlspecialchars($password) : '(Unchanged / Hidden)';

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 20px; }
                    .email-card { max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
                    .email-header { background: #2251cc; padding: 24px; text-align: center; color: #ffffff; }
                    .email-header h2 { margin: 0; font-size: 20px; font-weight: 700; }
                    .email-body { padding: 24px; color: #334155; line-height: 1.6; }
                    .credentials-box { background: #f1f5f9; border-left: 4px solid #2251cc; padding: 16px; margin: 18px 0; border-radius: 6px; }
                    .cred-item { font-size: 14px; margin: 6px 0; color: #0f172a; }
                    .cred-label { font-weight: 700; color: #475569; width: 90px; display: inline-block; }
                    .email-footer { background: #f8fafc; padding: 16px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
                </style>
            </head>
            <body>
                <div class='email-card'>
                    <div class='email-header'>
                        <h2>Grace Home Portal Access</h2>
                    </div>
                    <div class='email-body'>
                        <h3 style='color: #0f172a; margin-top:0;'>{$title}</h3>
                        <p>{$messageBody}</p>
                        
                        <div class='credentials-box'>
                            <p style='margin:0 0 10px 0; font-size: 12px; font-weight:700; color: #64748b; text-transform: UPPERCASE;'>Your Account Credentials</p>
                            <div class='cred-item'><span class='cred-label'>Email:</span> <strong>{$toEmail}</strong></div>
                            <div class='cred-item'><span class='cred-label'>Password:</span> <strong>{$passwordDisplay}</strong></div>
                        </div>

                        <p style='margin-top: 20px; font-size: 13px; color: #64748b;'>Please keep these credentials safe and update your password after logging in.</p>
                    </div>
                    <div class='email-footer'>
                        &copy; " . date('Y') . " Grace Home Admin System. All rights reserved.
                    </div>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        $errorMessage = $mail->ErrorInfo;
        return false;
    }
}

// 1. ADD NEW ADMIN
if ($action === 'create') {
    $email = trim($_POST['email'] ?? '');
    $rawPassword = $_POST['password'] ?? '';

    if (empty($email) || empty($rawPassword)) {
        echo json_encode(['status' => 'error', 'message' => 'Email and temporary password are required.']);
        exit;
    }

    $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'An admin account with this email already exists.']);
        exit;
    }

    $hashedPassword = password_hash($rawPassword, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO admins (email, password) VALUES (?, ?)");

    if ($stmt->execute([$email, $hashedPassword])) {
        $mailError = '';
        $sent = sendAdminEmail(
            $email,
            "Your Admin Login Credentials - Grace Home Portal",
            "Welcome to the Admin Management System",
            "Your administrator account has been created successfully. Below are your login details:",
            $rawPassword,
            $mailError
        );

        if ($sent) {
            echo json_encode(['status' => 'success', 'message' => 'Admin added and login credentials emailed successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Admin created, but email failed: ' . $mailError]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to create admin account.']);
    }
    exit;
}

// 2. RESEND CREDENTIALS (Generates fresh secure temp password & emails it)
if ($action === 'resend_credentials') {
    $adminId = intval($_POST['admin_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();

    if (!$admin) {
        echo json_encode(['status' => 'error', 'message' => 'Admin account not found.']);
        exit;
    }

    // Generate a fresh random temporary password
    $newTempPass = 'Grace#' . rand(100000, 999999);
    $hashedPassword = password_hash($newTempPass, PASSWORD_BCRYPT);

    $updateStmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
    if ($updateStmt->execute([$hashedPassword, $adminId])) {
        $mailError = '';
        $sent = sendAdminEmail(
            $admin['email'],
            "Resent Credentials - Grace Home Portal",
            "Admin Login Credentials",
            "Your login credentials have been reset and re-issued as requested. Use the new password below to log in:",
            $newTempPass,
            $mailError
        );

        if ($sent) {
            echo json_encode(['status' => 'success', 'message' => 'New credentials generated and emailed successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Password reset in DB, but email dispatch failed: ' . $mailError]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update credentials in database.']);
    }
    exit;
}

// 3. UPDATE ADMIN
if ($action === 'update') {
    $adminId = intval($_POST['admin_id'] ?? 0);
    $email = trim($_POST['email'] ?? '');
    $rawPassword = $_POST['password'] ?? '';

    if ($adminId <= 0 || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters provided.']);
        exit;
    }

    if (!empty($rawPassword)) {
        $hashedPassword = password_hash($rawPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE admins SET email = ?, password = ? WHERE id = ?");
        $executed = $stmt->execute([$email, $hashedPassword, $adminId]);
    } else {
        $stmt = $pdo->prepare("UPDATE admins SET email = ? WHERE id = ?");
        $executed = $stmt->execute([$email, $adminId]);
    }

    if ($executed) {
        $mailError = '';
        sendAdminEmail(
            $email,
            "Updated Login Credentials - Grace Home Portal",
            "Admin Account Credentials Updated",
            "Your admin account details have been updated by the administrator.",
            !empty($rawPassword) ? $rawPassword : null,
            $mailError
        );
        echo json_encode(['status' => 'success', 'message' => 'Admin details updated successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update admin account.']);
    }
    exit;
}

// 4. DELETE ADMIN
if ($action === 'delete') {
    $adminId = intval($_POST['admin_id'] ?? 0);

    if ($adminId === 1) {
        echo json_encode(['status' => 'error', 'message' => 'CRITICAL: Primary Admin (ID 1) cannot be deleted.']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");

    if ($stmt->execute([$adminId])) {
        echo json_encode(['status' => 'success', 'message' => 'Admin account deleted successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete admin account.']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request action.']);