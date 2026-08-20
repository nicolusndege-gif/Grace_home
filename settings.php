<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Parameters
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'grace_home';

$message = '';
$messageType = '';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Retrieve active session identifier
    $userIdentifier = $_SESSION['user_id'] 
                    ?? $_SESSION['id'] 
                    ?? $_SESSION['email'] 
                    ?? $_SESSION['user_email'] 
                    ?? $_SESSION['phone'] 
                    ?? null;

    if (!$userIdentifier && !empty($_SESSION)) {
        foreach ($_SESSION as $val) {
            if (is_string($val) || is_numeric($val)) {
                $userIdentifier = $val;
                break;
            }
        }
    }

    if (!$userIdentifier) {
        header("Location: index.php");
        exit;
    }

    // Fetch user details from database based on exact table schema
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id OR email = :email OR phone = :phone LIMIT 1");
    $stmt->execute([
        'id'    => $userIdentifier,
        'email' => $userIdentifier,
        'phone' => $userIdentifier
    ]);
    $currentUser = $stmt->fetch();

    if (!$currentUser) {
        session_destroy();
        header("Location: index.php");
        exit;
    }

    // Handle Profile Update Request matching table columns
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $firstName  = trim($_POST['first_name'] ?? '');
        $secondName = trim($_POST['second_name'] ?? '');
        $thirdName  = trim($_POST['third_name'] ?? '');
        $gender     = trim($_POST['gender'] ?? 'other');
        $phone      = trim($_POST['phone'] ?? '');

        if (!empty($firstName) && !empty($secondName) && !empty($phone)) {
            $updateStmt = $pdo->prepare("UPDATE users SET first_name = :fn, second_name = :sn, third_name = :tn, gender = :gender, phone = :phone WHERE id = :id");
            $updateStmt->execute([
                'fn'     => $firstName,
                'sn'     => $secondName,
                'tn'     => !empty($thirdName) ? $thirdName : null,
                'gender' => $gender,
                'phone'  => $phone,
                'id'     => $currentUser['id']
            ]);

            // Refresh session name if available
            $_SESSION['user_name'] = $firstName . ' ' . $secondName;

            // Refresh local user array data for immediate view render
            $currentUser['first_name']  = $firstName;
            $currentUser['second_name'] = $secondName;
            $currentUser['third_name']  = $thirdName;
            $currentUser['gender']      = $gender;
            $currentUser['phone']       = $phone;

            $message = "Your profile details have been updated successfully!";
            $messageType = "success";
        } else {
            $message = "First name, second name, and phone number are required fields.";
            $messageType = "error";
        }
    }

    // Handle Account Deletion Request
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_account') {
        $deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $deleteStmt->execute(['id' => $currentUser['id']]);

        session_unset();
        session_destroy();
        header("Location: index.php?msg=account_deleted");
        exit;
    }

} catch (PDOException $e) {
    $message = "Database Error: " . $e->getMessage();
    $messageType = "error";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Grace Mwatate Children's Home</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- FontAwesome Icons & SweetAlert2 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-blue: #0000bd;
            --bg-light: #f4f6f9;
            --text-dark: #1e293b;
            --border-color: #e2e8f0;
            --user-sidebar-width: 260px;
            --user-sidebar-collapsed-width: 70px;
            --danger-red: #ef4444;
            --danger-hover: #dc2626;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding-top: 80px;
            padding-left: var(--user-sidebar-width);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            transition: padding-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }

        body.sidebar-collapsed {
            padding-left: var(--user-sidebar-collapsed-width);
        }

        .settings-container {
            padding: 28px 40px;
            width: 100%;
            margin: 0;
        }

        .page-header {
            margin-bottom: 24px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header p {
            margin: 6px 0 0 0;
            font-size: 14px;
            color: #64748b;
        }

        /* Tabs UI */
        .settings-tabs {
            display: flex;
            gap: 8px;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 28px;
            overflow-x: auto;
        }

        .tab-btn {
            background: none;
            border: none;
            padding: 14px 22px;
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .tab-btn:hover {
            color: var(--primary-blue);
        }

        .tab-btn.active {
            color: var(--primary-blue);
            border-bottom-color: var(--primary-blue);
        }

        .tab-btn.danger-tab:hover, .tab-btn.danger-tab.active {
            color: var(--danger-red);
            border-bottom-color: var(--danger-red);
        }

        /* Tab Panels */
        .tab-panel {
            display: none;
            background: #ffffff;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            width: 100%;
        }

        .tab-panel.active {
            display: block;
        }

        .panel-header {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .panel-header h3 {
            margin: 0;
            font-size: 18px;
            color: #0f172a;
        }

        .panel-header p {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: #64748b;
        }

        /* Forms Layout */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: span 3;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
        }

        .form-group input, .form-group select, .form-group textarea {
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            background: #fff;
            transition: all 0.2s;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0,0,189,0.1);
        }

        .btn-action {
            background: var(--primary-blue);
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.2s;
        }

        .btn-action:hover {
            opacity: 0.9;
        }

        .btn-secondary {
            background: #64748b;
        }

        .btn-danger {
            background: var(--danger-red);
        }

        .btn-danger:hover {
            background: var(--danger-hover);
        }

        .actions-row {
            margin-top: 32px;
            display: flex;
            gap: 12px;
            align-items: center;
        }

        /* Information Cards & Text Panels */
        .info-card {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .info-card h4 {
            margin: 0 0 8px 0;
            color: #1e293b;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-card p, .info-card ul {
            margin: 0;
            font-size: 13px;
            color: #475569;
            line-height: 1.6;
        }

        .info-card ul {
            padding-left: 20px;
            margin-top: 8px;
        }

        .alert-box {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-box.success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-box.error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

        @media (max-width: 1200px) {
            .form-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .form-group.full-width {
                grid-column: span 2;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-left: 0 !important;
            }
            .settings-container {
                padding: 16px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>

    <!-- Include Navbar and Sidebar Component Files -->
    <?php 
        if (file_exists('usernavbar.php')) include 'usernavbar.php'; 
        if (file_exists('usersidebar.php')) include 'usersidebar.php'; 
    ?>

    <div class="settings-container">
        <div class="page-header">
            <h2><i class="fa-solid fa-gears"></i> Account Settings & System Control</h2>
            <p>Manage your account settings, organizational information, security details, and system preferences.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?= $messageType ?>">
                <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i> 
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Settings Nav Tabs -->
        <div class="settings-tabs">
            <button class="tab-btn active" onclick="switchTab('profile', this)">
                <i class="fa-solid fa-user-pen"></i> Edit Profile Details
            </button>
            <button class="tab-btn" onclick="switchTab('organization', this)">
                <i class="fa-solid fa-building-columns"></i> Organization Info
            </button>
            <button class="tab-btn" onclick="switchTab('security', this)">
                <i class="fa-solid fa-shield-halved"></i> Security & Privacy
            </button>
            <button class="tab-btn" onclick="switchTab('terms', this)">
                <i class="fa-solid fa-file-contract"></i> Terms & Policies
            </button>
            <button class="tab-btn danger-tab" onclick="switchTab('danger', this)">
                <i class="fa-solid fa-user-slash"></i> Account Control
            </button>
        </div>

        <!-- Tab 1: Profile Management -->
        <div class="tab-panel active" id="tab-profile">
            <div class="panel-header">
                <h3>Personal Information</h3>
                <p>Update your personal identity details maintained within the Grace Mwatate portal database.</p>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-grid">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" value="<?= htmlspecialchars($currentUser['first_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Second Name *</label>
                        <input type="text" name="second_name" value="<?= htmlspecialchars($currentUser['second_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Third Name (Optional)</label>
                        <input type="text" name="third_name" value="<?= htmlspecialchars($currentUser['third_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" required>
                            <option value="male" <?= ($currentUser['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= ($currentUser['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= ($currentUser['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Email Address (Primary Unique Identifier)</label>
                        <input type="email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="actions-row">
                    <button type="submit" class="btn-action">
                        <i class="fa-solid fa-floppy-disk"></i> Save Profile Changes
                    </button>
                    <button type="button" class="btn-action btn-secondary" onclick="openChangePasswordModal()">
                        <i class="fa-solid fa-key"></i> Quick Password Update
                    </button>
                </div>
            </form>
        </div>

        <!-- Tab 2: Organization Info Panel -->
        <div class="tab-panel" id="tab-organization">
            <div class="panel-header">
                <h3>Grace Mwatate Children's Home Information</h3>
                <p>System operational context and institutional registration details.</p>
            </div>
            
            <div class="form-grid" style="margin-bottom: 24px;">
                <div class="form-group">
                    <label>Institution Name</label>
                    <input type="text" value="Grace Mwatate Children's Home" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label>Location & County</label>
                    <input type="text" value="Mwatate, Taita Taveta County, Kenya" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label>Your Assigned Role/Status</label>
                    <input type="text" value="<?= htmlspecialchars(strtoupper($currentUser['status'] ?? 'APPROVED')) ?>" readonly style="background: #f1f5f9; font-weight:700; color:var(--primary-blue);">
                </div>
                <div class="form-group">
                    <label>Registration / Join Date</label>
                    <input type="text" value="<?= htmlspecialchars($currentUser['created_at'] ?? 'N/A') ?>" readonly style="background: #f1f5f9;">
                </div>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-circle-info"></i> About the System</h4>
                <p>
                    The Grace Mwatate Children's Home portal handles automated records management, child welfare tracking, attendance, health documentation, and administrative reporting. All actions performed on this account are indexed under system logs.
                </p>
            </div>
        </div>

        <!-- Tab 3: Security & Privacy Panel -->
        <div class="tab-panel" id="tab-security">
            <div class="panel-header">
                <h3>Security & Privacy Settings</h3>
                <p>Manage authentication controls and active session parameters.</p>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-lock"></i> Authentication & Access Control</h4>
                <p>Your password must contain a minimum of 6 characters. We recommend updating your account credential periodically to maintain data security.</p>
                <div style="margin-top: 14px;">
                    <button class="btn-action" onclick="openChangePasswordModal()">
                        <i class="fa-solid fa-shield-halved"></i> Change Account Password
                    </button>
                </div>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-passport"></i> Session & Device Management</h4>
                <p>You are currently logged in through an active session token. In case of suspicious activity, immediately terminate your session or change your account password.</p>
            </div>
        </div>

        <!-- Tab 4: Terms & Policies -->
        <div class="tab-panel" id="tab-terms">
            <div class="panel-header">
                <h3>Terms of Service & Child Data Protection Compliance</h3>
                <p>Review administrative rules, compliance guidelines, and privacy regulations.</p>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-shield-cat"></i> Child Protection & Data Confidentiality Policy</h4>
                <p>All user records, health documentation, financial entries, and minor profiles hosted in this system are protected under statutory child protection laws and data protection directives:</p>
                <ul>
                    <li>Users are prohibited from exporting or sharing confidential child records with unauthorized third parties.</li>
                    <li>System logs record all record modifications and child profile exports.</li>
                    <li>Account credentials must not be shared among staff members.</li>
                </ul>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-scale-balanced"></i> System Terms of Service</h4>
                <p>By operating this administrative portal, you commit to maintaining authentic records, promptly logging attendance, updating health profiles accurately, and upholding the integrity of Grace Mwatate Children's Home operations.</p>
            </div>
        </div>

        <!-- Tab 5: Danger Zone (Account Control) -->
        <div class="tab-panel" id="tab-danger">
            <div class="panel-header">
                <h3 style="color: var(--danger-red);"><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</h3>
                <p>Irreversible account management actions.</p>
            </div>

            <div class="info-card" style="border-color: #fecaca; background-color: #fff5f5;">
                <h4 style="color: #b91c1c;"><i class="fa-solid fa-user-xmark"></i> Delete User Account</h4>
                <p style="color: #7f1d1d;">
                    Deleting your account permanently removes your profile, access tokens, and administrative credentials from the database. This action cannot be reversed.
                </p>
                <div style="margin-top: 16px;">
                    <button type="button" class="btn-action btn-danger" onclick="confirmAccountDeletion()">
                        <i class="fa-solid fa-trash-can"></i> Request Permanent Account Deletion
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Hidden form for triggering account deletion -->
    <form id="deleteAccountForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_account">
    </form>

    <script>
        function switchTab(tabName, element) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(panel => panel.classList.remove('active'));

            element.classList.add('active');
            document.getElementById('tab-' + tabName).classList.add('active');
        }

        // Toggle password visibility in modal
        function toggleModalPasswordVisibility(inputId, iconEl) {
            const input = document.getElementById(inputId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                iconEl.classList.remove('fa-eye');
                iconEl.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                iconEl.classList.remove('fa-eye-slash');
                iconEl.classList.add('fa-eye');
            }
        }

        // Open Change Password Modal
        function openChangePasswordModal() {
            if (typeof Swal === 'undefined') {
                alert("SweetAlert2 library is required.");
                return;
            }

            Swal.fire({
                title: 'Change Account Password',
                html: `
                    <div style="text-align: left; font-size: 13px; display: flex; flex-direction: column; gap: 14px; margin-top: 10px;">
                        <div>
                            <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Current Password</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="password" id="swal-curr-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important;" placeholder="Enter current password">
                                <i class="fa-solid fa-eye" onclick="toggleModalPasswordVisibility('swal-curr-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                            </div>
                        </div>
                        <div>
                            <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">New Password</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="password" id="swal-new-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important;" placeholder="Enter new password">
                                <i class="fa-solid fa-eye" onclick="toggleModalPasswordVisibility('swal-new-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                            </div>
                        </div>
                        <div>
                            <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Confirm New Password</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="password" id="swal-confirm-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important;" placeholder="Confirm new password">
                                <i class="fa-solid fa-eye" onclick="toggleModalPasswordVisibility('swal-confirm-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                            </div>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update Password',
                confirmButtonColor: '#0000bd',
                cancelButtonColor: '#64748b',
                focusConfirm: false,
                preConfirm: () => {
                    const currentPass = document.getElementById('swal-curr-pass').value;
                    const newPass = document.getElementById('swal-new-pass').value;
                    const confirmPass = document.getElementById('swal-confirm-pass').value;

                    if (!currentPass || !newPass || !confirmPass) {
                        Swal.showValidationMessage('Please fill in all password fields');
                        return false;
                    }
                    if (newPass.length < 6) {
                        Swal.showValidationMessage('New password must be at least 6 characters long');
                        return false;
                    }
                    if (newPass !== confirmPass) {
                        Swal.showValidationMessage('New passwords do not match');
                        return false;
                    }
                    return { currentPass: currentPass, newPass: newPass };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.showLoading();
                    fetch('change_password_process.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(result.value)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Success!', text: data.message, confirmButtonColor: '#0000bd' });
                        } else {
                            Swal.fire({ icon: 'error', title: 'Update Failed', text: data.message, confirmButtonColor: '#0000bd' });
                        }
                    })
                    .catch(() => {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Could not connect to change_password_process.php', confirmButtonColor: '#0000bd' });
                    });
                }
            });
        }

        // Account Deletion Alert Confirmation
        function confirmAccountDeletion() {
            Swal.fire({
                title: 'Are you sure?',
                text: "This action will permanently delete your user account and log you out. This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete my account'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteAccountForm').submit();
                }
            });
        }
    </script>
</body>
</html>