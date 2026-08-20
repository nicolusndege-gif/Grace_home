<?php
session_start();
header('Content-Type: application/json');

// 1. Include Centralized Database Connector ($pdo)
require_once __DIR__ . '/db.php';

// 2. Include PHPMailer Library Files
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- HELPER: HIGH-DELIVERABILITY SMTP EMAIL SENDER ---
function sendEmail($to, $subject, $bodyHTML, $altText = '') {
    $mail = new PHPMailer(true);
    try {
        // Server Settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'nicodevsolutions87@gmail.com'; 
        $mail->Password   = 'rmky yizr bgey yelw'; // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Sender & Recipient
        $mail->setFrom('nicodevsolutions87@gmail.com', 'Grace Home Support');
        $mail->addReplyTo('nicodevsolutions87@gmail.com', 'Grace Home Support');
        $mail->addAddress($to);

        // Message Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHTML;
        $mail->AltBody = !empty($altText) ? $altText : strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $bodyHTML));

        // Anti-Spam Optimization Headers
        $mail->XMailer = 'Microsoft Outlook 16.0'; // Spoofs trusted client header
        $domain = 'gmail.com';
        $mail->MessageID = sprintf("<%s.%s@%s>", base64_encode(pack('N', time())), base64_encode(pack('N', rand())), $domain);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// --- HELPER: KENYAN PHONE FORMATTER ---
function formatKenyanPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 1) === '0' && strlen($phone) === 10) {
        return '+254' . substr($phone, 1);
    } elseif (substr($phone, 0, 3) === '254' && strlen($phone) === 12) {
        return '+' . $phone;
    } elseif (strlen($phone) === 9) {
        return '+254' . $phone;
    }
    return '+' . $phone;
}

// --- HELPER: EMAIL TEMPLATE GENERATOR ---
function renderEmailTemplate($title, $preheader, $contentHtml) {
    return "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>{$title}</title>
    </head>
    <body style='margin: 0; padding: 0; background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
        <!-- Preheader Text (Hidden in body, visible in inbox preview) -->
        <div style='display: none; max-height: 0px; overflow: hidden;'>{$preheader}&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;</div>
        
        <table border='0' cellpadding='0' cellspacing='0' width='100%' style='margin: 20px 0;'>
            <tr>
                <td align='center'>
                    <table border='0' cellpadding='0' cellspacing='0' width='100%' style='max-width: 520px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #e1e8ed;'>
                        <!-- Header -->
                        <tr>
                            <td align='center' style='background-color: #2251cc; padding: 28px 20px;'>
                                <h1 style='color: #ffffff; margin: 0; font-size: 22px; font-weight: 700; letter-spacing: 0.5px;'>Grace Home Portal</h1>
                            </td>
                        </tr>
                        <!-- Body -->
                        <tr>
                            <td style='padding: 32px 28px; color: #334155; line-height: 1.6; font-size: 15px;'>
                                {$contentHtml}
                            </td>
                        </tr>
                        <!-- Footer -->
                        <tr>
                            <td style='background-color: #f8fafc; padding: 20px 28px; border-top: 1px solid #edf2f7; text-align: center; color: #64748b; font-size: 12px;'>
                                <p style='margin: 0 0 6px 0;'>&copy; " . date('Y') . " Grace Home Administration. All rights reserved.</p>
                                <p style='margin: 0;'>This is an automated system security email. Please do not reply directly to this message.</p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// --- 1. USER REGISTRATION ---
if ($action === 'register') {
    $firstName  = trim($_POST['first_name'] ?? '');
    $secondName = trim($_POST['second_name'] ?? '');
    $thirdName  = trim($_POST['third_name'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $email      = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone      = formatKenyanPhone(trim($_POST['phone'] ?? ''));
    $password   = $_POST['password'] ?? '';

    if (!$firstName || !$secondName || !$email || !$password) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }

    // Check duplicate email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'An account with this email address already exists.']);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO users (first_name, second_name, third_name, gender, email, phone, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    if ($stmt->execute([$firstName, $secondName, $thirdName, $gender, $email, $phone, $hashedPassword])) {
        
        // Notify Primary Admin
        $fullName = trim("{$firstName} {$secondName} {$thirdName}");
        $adminContent = "
            <h2 style='margin-top: 0; color: #1e293b; font-size: 18px;'>New Registration Request</h2>
            <p>A new staff user account has been created and requires administrative approval:</p>
            <div style='background-color: #f1f5f9; border-left: 4px solid #2251cc; padding: 14px; border-radius: 4px; margin: 18px 0;'>
                <p style='margin: 0 0 6px 0;'><strong>Full Name:</strong> {$fullName}</p>
                <p style='margin: 0 0 6px 0;'><strong>Email Address:</strong> {$email}</p>
                <p style='margin: 0;'><strong>Phone Number:</strong> {$phone}</p>
            </div>
            <p>Please log in to your Admin Portal to approve or reject this request.</p>";

        $adminMailHTML = renderEmailTemplate("New User Registration", "New account registration request from {$fullName}", $adminContent);
        sendEmail('ndegenicolas87@gmail.com', "Action Required: Registration Request - {$fullName}", $adminMailHTML);

        echo json_encode(['status' => 'success', 'message' => 'Registration successful! Your account is currently pending administrator approval.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Registration failed due to a system error. Please try again.']);
    }
    exit;
}

// --- 2. USER & ADMIN LOGIN ---
if ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Strict Boolean Parsing
    $isAdmin  = (isset($_POST['is_admin']) && ($_POST['is_admin'] === 'true' || $_POST['is_admin'] === '1' || $_POST['is_admin'] === true));

    $table = $isAdmin ? 'admins' : 'users';

    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE LOWER(email) = LOWER(?)");
    $stmt->execute([$email]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address or password.']);
        exit;
    }

    // Password verification with plain-text fallback auto-hash
    $passwordValid = password_verify($password, $account['password']);
    
    if (!$passwordValid && $password === $account['password']) {
        $passwordValid = true;
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $updateHash = $pdo->prepare("UPDATE {$table} SET password = ? WHERE id = ?");
        $updateHash->execute([$newHash, $account['id']]);
    }

    if (!$passwordValid) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address or password.']);
        exit;
    }

    // Check account status for standard staff
    if (!$isAdmin) {
        if ($account['status'] === 'pending') {
            echo json_encode(['status' => 'error', 'message' => 'Your account is pending administrator approval.']);
            exit;
        }
        if ($account['status'] === 'blocked') {
            echo json_encode(['status' => 'error', 'message' => 'Your access has been revoked by an administrator.']);
            exit;
        }
    }

    // Generate 6-digit OTP
    $otp = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $update = $pdo->prepare("UPDATE {$table} SET otp_code = ?, otp_expiry = ? WHERE id = ?");
    $update->execute([$otp, $expiry, $account['id']]);

    $_SESSION['temp_account_id'] = $account['id'];
    $_SESSION['temp_account_type'] = $isAdmin ? 'admin' : 'user';

    // Send OTP email
    $otpContent = "
        <h2 style='margin-top: 0; color: #1e293b; font-size: 18px;'>Login Verification Code</h2>
        <p>Use the following 6-digit Security Code to verify your login attempt:</p>
        <div style='text-align: center; margin: 24px 0;'>
            <span style='display: inline-block; background-color: #f1f5f9; color: #2251cc; font-size: 32px; font-weight: 800; letter-spacing: 8px; padding: 12px 28px; border-radius: 8px; border: 1px dashed #2251cc;'>{$otp}</span>
        </div>
        <p style='color: #64748b; font-size: 13px;'>This authorization code will expire in <strong>5 minutes</strong>. Do not share this code with anyone.</p>";

    $otpMailHTML = renderEmailTemplate("Verification Code", "Your authorization code is {$otp}", $otpContent);
    sendEmail($account['email'], "{$otp} is your Grace Home verification code", $otpMailHTML, "Your login verification code is: {$otp}");

    echo json_encode(['status' => 'otp_required', 'message' => 'An authentication code has been sent to your email address.']);
    exit;
}

// --- 3. VERIFY OTP ---
if ($action === 'verify_otp') {
    $otpInput = trim($_POST['otp'] ?? '');
    $tempId   = $_SESSION['temp_account_id'] ?? null;
    $type     = $_SESSION['temp_account_type'] ?? 'user';

    if (!$tempId) {
        echo json_encode(['status' => 'error', 'message' => 'Your session has expired. Please log in again.']);
        exit;
    }

    $table = ($type === 'admin') ? 'admins' : 'users';

    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
    $stmt->execute([$tempId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($account && $account['otp_code'] === $otpInput && strtotime($account['otp_expiry']) > time()) {
        // Clear consumed OTP
        $pdo->prepare("UPDATE {$table} SET otp_code = NULL, otp_expiry = NULL WHERE id = ?")->execute([$account['id']]);

        $_SESSION['account_id'] = $account['id'];
        $_SESSION['account_type'] = $type;
        
        unset($_SESSION['temp_account_id'], $_SESSION['temp_account_type']);

        $redirect = ($type === 'admin') ? 'admindashboard.php' : 'dashboard.php';
        echo json_encode(['status' => 'success', 'redirect' => $redirect]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired verification code.']);
    }
    exit;
}

// --- 4. RESEND OTP ---
if ($action === 'resend_otp') {
    $tempId = $_SESSION['temp_account_id'] ?? null;
    $type   = $_SESSION['temp_account_type'] ?? 'user';

    if (!$tempId) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please start the sign-in process again.']);
        exit;
    }

    $table = ($type === 'admin') ? 'admins' : 'users';

    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
    $stmt->execute([$tempId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found. Please log in again.']);
        exit;
    }

    $otp = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $pdo->prepare("UPDATE {$table} SET otp_code = ?, otp_expiry = ? WHERE id = ?")->execute([$otp, $expiry, $account['id']]);

    $resendContent = "
        <h2 style='margin-top: 0; color: #1e293b; font-size: 18px;'>New Verification Code</h2>
        <p>Here is your replacement security verification code as requested:</p>
        <div style='text-align: center; margin: 24px 0;'>
            <span style='display: inline-block; background-color: #f1f5f9; color: #2251cc; font-size: 32px; font-weight: 800; letter-spacing: 8px; padding: 12px 28px; border-radius: 8px; border: 1px dashed #2251cc;'>{$otp}</span>
        </div>
        <p style='color: #64748b; font-size: 13px;'>This code is valid for <strong>5 minutes</strong>. If you did not request this, please secure your account immediately.</p>";

    $resendMailHTML = renderEmailTemplate("New Verification Code", "Your new authorization code is {$otp}", $resendContent);
    sendEmail($account['email'], "{$otp} is your NEW Grace Home verification code", $resendMailHTML, "Your new verification code is: {$otp}");

    echo json_encode(['status' => 'success', 'message' => 'A fresh verification code has been dispatched to your email address.']);
    exit;
}