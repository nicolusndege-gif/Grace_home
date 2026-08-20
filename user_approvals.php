<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Verify Admin Session
if (!isset($_SESSION['account_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Database Connection Setup
require_once __DIR__ . '/db.php';
if (!isset($conn) && !isset($pdo)) {
    @include_once __DIR__ . '/db_connect.php';
}

// Handle AJAX Request: Add New User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    header('Content-Type: application/json');

    $firstName  = trim($_POST['first_name'] ?? '');
    $secondName = trim($_POST['second_name'] ?? '');
    $thirdName  = trim($_POST['third_name'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $email      = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone      = trim($_POST['phone'] ?? '');
    $plainPass  = $_POST['password'] ?? '';
    $status     = trim($_POST['status'] ?? 'approved');

    $allowedGenders  = ['male', 'female', 'other'];
    $allowedStatuses = ['pending', 'approved', 'blocked'];

    if (empty($firstName) || empty($secondName) || !$email || empty($phone) || empty($plainPass)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields with valid data.']);
        exit;
    }

    if (!in_array($gender, $allowedGenders, true) || !in_array($status, $allowedStatuses, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid gender or status selection.']);
        exit;
    }

    $hashedPassword = password_hash($plainPass, PASSWORD_BCRYPT);
    $thirdNameValue = !empty($thirdName) ? $thirdName : null;

    try {
        // Check for duplicate email
        $emailExists = false;
        if (isset($pdo)) {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $chk->execute([$email]);
            $emailExists = (bool)$chk->fetch();
        } elseif (isset($conn)) {
            $chk = $conn->prepare("SELECT id FROM users WHERE email = ?");
            if ($chk) {
                $chk->bind_param("s", $email);
                $chk->execute();
                $chk->store_result();
                $emailExists = ($chk->num_rows > 0);
                $chk->close();
            }
        }

        if ($emailExists) {
            echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
            exit;
        }

        // Insert new user
        $inserted = false;
        if (isset($pdo)) {
            $stmt = $pdo->prepare("INSERT INTO users (first_name, second_name, third_name, gender, email, phone, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $inserted = $stmt->execute([$firstName, $secondName, $thirdNameValue, $gender, $email, $phone, $hashedPassword, $status]);
        } elseif (isset($conn)) {
            $stmt = $conn->prepare("INSERT INTO users (first_name, second_name, third_name, gender, email, phone, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssssssss", $firstName, $secondName, $thirdNameValue, $gender, $email, $phone, $hashedPassword, $status);
                $inserted = $stmt->execute();
                $stmt->close();
            }
        }

        if ($inserted) {
            echo json_encode(['success' => true, 'message' => 'New user account created successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to register new user in database.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle AJAX Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    $userId = (int)($_POST['user_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');

    $allowedStatuses = ['pending', 'approved', 'blocked'];
    if ($userId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid user or status selected.']);
        exit;
    }

    try {
        $updated = false;
        if (isset($pdo)) {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $updated = $stmt->execute([$newStatus, $userId]);
        } elseif (isset($conn)) {
            $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $newStatus, $userId);
                $updated = $stmt->execute();
                $stmt->close();
            }
        }

        if ($updated) {
            echo json_encode(['success' => true, 'message' => "User status updated to " . ucfirst($newStatus) . "."]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update user status in database.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Fetch Accounts Data & Summary Counters
$usersList = [];
$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'blocked' => 0];

try {
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT id, first_name, second_name, third_name, gender, email, phone, status, created_at FROM users ORDER BY created_at DESC");
        $usersList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif (isset($conn)) {
        $res = $conn->query("SELECT id, first_name, second_name, third_name, gender, email, phone, status, created_at FROM users ORDER BY created_at DESC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $usersList[] = $row;
            }
        }
    }

    foreach ($usersList as $u) {
        $counts['all']++;
        $st = strtolower($u['status'] ?? 'pending');
        if (isset($counts[$st])) {
            $counts[$st]++;
        }
    }
} catch (Exception $e) {
    $usersList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Approvals & Account Management - Grace Mwatate</title>

     <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- Font Awesome 6 & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- SweetAlert2 CSS & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: var(--page-bg, #f8fafc);
            color: var(--card-text, #0f172a);
        }

        /* Main Content Wrapper */
        .admin-main-wrapper {
            margin-left: 260px;
            padding: 28px;
            min-height: 100vh;
            box-sizing: border-box;
            transition: margin-left 0.3s ease;
        }

        body:has(.admin-sidebar.collapsed) .admin-main-wrapper,
        .admin-sidebar.collapsed ~ .admin-main-wrapper {
            margin-left: 80px;
        }

        .page-header-container {
            margin-top: 80px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--card-text, #0f172a);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-header-title i {
            color: #2251cc;
        }

        .btn-add-user {
            background-color: #2251cc;
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(34, 81, 204, 0.2);
        }

        .btn-add-user:hover {
            background-color: #1a40a8;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(34, 81, 204, 0.3);
        }

        /* Counter Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--sidebar-border, #e2e8f0);
            border-radius: 14px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }

        .summary-card:hover, .summary-card.active {
            transform: translateY(-2px);
            border-color: #2251cc;
            box-shadow: 0 6px 16px rgba(34, 81, 204, 0.08);
        }

        .summary-info .label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--sidebar-color, #64748b);
            letter-spacing: 0.5px;
        }

        .summary-info .val {
            font-size: 26px;
            font-weight: 700;
            margin-top: 4px;
        }

        .summary-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        /* Data Table Card Container */
        .table-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--sidebar-border, #e2e8f0);
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .table-toolbar {
            padding: 18px 24px;
            border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            min-width: 280px;
        }

        .search-box input {
            width: 100%;
            padding: 10px 14px 10px 38px;
            border-radius: 10px;
            border: 1px solid var(--sidebar-border, #cbd5e1);
            background-color: var(--page-bg, #f8fafc);
            color: var(--card-text, #0f172a);
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }

        .search-box input:focus {
            border-color: #2251cc;
            background-color: #ffffff;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
        }

        /* Table Styling */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .custom-table th {
            background-color: var(--sidebar-hover-bg, #f8fafc);
            color: var(--sidebar-color, #64748b);
            font-weight: 700;
            padding: 14px 20px;
            border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 11px;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
            color: var(--card-text, #0f172a);
            vertical-align: middle;
            white-space: nowrap;
        }

        .custom-table tr:hover {
            background-color: rgba(34, 81, 204, 0.02);
        }

        /* User Identity Avatar Badge */
        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2251cc, #4f46e5);
            color: #ffffff;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(34, 81, 204, 0.2);
        }

        .user-name {
            font-weight: 600;
            color: var(--card-text, #0f172a);
            line-height: 1.2;
        }

        .user-sub {
            font-size: 11px;
            color: var(--sidebar-color, #64748b);
            margin-top: 2px;
        }

        /* Status Pills */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .status-pill.pending {
            background-color: rgba(245, 158, 11, 0.12);
            color: #d97706;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .status-pill.approved {
            background-color: rgba(16, 185, 129, 0.12);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .status-pill.blocked {
            background-color: rgba(239, 68, 68, 0.12);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* Action Buttons */
        .action-btns {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-act {
            border: none;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-approve {
            background-color: #10b981;
            color: #ffffff;
        }

        .btn-approve:hover {
            background-color: #059669;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
        }

        .btn-block {
            background-color: #ef4444;
            color: #ffffff;
        }

        .btn-block:hover {
            background-color: #dc2626;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3);
        }

        .btn-reset {
            background-color: #f59e0b;
            color: #ffffff;
        }

        .btn-reset:hover {
            background-color: #d97706;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);
        }

        .empty-state {
            padding: 48px 20px;
            text-align: center;
            color: var(--sidebar-color, #64748b);
        }

        .empty-state i {
            font-size: 40px;
            color: #cbd5e1;
            margin-bottom: 12px;
        }

        /* Pagination Styles */
        .table-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--sidebar-border, #e2e8f0);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .pagination-container {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .page-btn {
            border: 1px solid var(--sidebar-border, #cbd5e1);
            background-color: var(--card-bg, #ffffff);
            color: var(--card-text, #0f172a);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
        }

        .page-btn:hover:not(:disabled) {
            border-color: #2251cc;
            color: #2251cc;
            background-color: rgba(34, 81, 204, 0.04);
        }

        .page-btn.active {
            background-color: #2251cc;
            color: #ffffff;
            border-color: #2251cc;
            font-weight: 600;
        }

        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* SweetAlert Form Custom Styling */
        .swal-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            text-align: left;
            margin-top: 10px;
        }

        .swal-form-grid .full-width {
            grid-column: span 2;
        }

        .swal-form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .swal-form-group label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }

        .swal-form-group input, .swal-form-group select {
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
            width: 100%;
        }

        .swal-form-group input:focus, .swal-form-group select:focus {
            border-color: #2251cc;
        }

        @media (max-width: 992px) {
            .admin-main-wrapper {
                margin-left: 0 !important;
                padding: 16px;
            }
            .page-header-container {
                margin-top: 75px;
            }
            .search-box {
                width: 100%;
            }
            .table-footer {
                flex-direction: column;
                align-items: center;
                gap: 12px;
            }
            .swal-form-grid {
                grid-template-columns: 1fr;
            }
            .swal-form-grid .full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>

    <!-- Independent Standalone Core Layout Components -->
    <?php include __DIR__ . '/adminsidebar.php'; ?>
    <?php include __DIR__ . '/navbar.php'; ?>

    <!-- Main Content Area -->
    <main class="admin-main-wrapper">

        <!-- Page Header -->
        <div class="page-header-container">
            <div>
                <h1 class="page-header-title">
                    <i class="fa-solid fa-user-check"></i>
                    User Approvals
                </h1>
                <p style="margin: 4px 0 0 0; color: var(--sidebar-color, #64748b); font-size: 13px;">
                    Review, approve, or suspend user registration requests in real-time.
                </p>
            </div>
            <button class="btn-add-user" onclick="openAddUserModal()">
                <i class="fa-solid fa-user-plus"></i> Add New User
            </button>
        </div>

        <!-- Metric Counter Cards -->
        <div class="summary-grid">
            <div class="summary-card active" onclick="filterByStatus('all')">
                <div class="summary-info">
                    <div class="label">Total Users</div>
                    <div class="val" style="color: #2251cc;"><?= $counts['all'] ?></div>
                </div>
                <div class="summary-icon" style="background-color: rgba(34, 81, 204, 0.12); color: #2251cc;">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>

            <div class="summary-card" onclick="filterByStatus('pending')">
                <div class="summary-info">
                    <div class="label">Pending Approval</div>
                    <div class="val" style="color: #f59e0b;"><?= $counts['pending'] ?></div>
                </div>
                <div class="summary-icon" style="background-color: rgba(245, 158, 11, 0.12); color: #f59e0b;">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="summary-card" onclick="filterByStatus('approved')">
                <div class="summary-info">
                    <div class="label">Approved Accounts</div>
                    <div class="val" style="color: #10b981;"><?= $counts['approved'] ?></div>
                </div>
                <div class="summary-icon" style="background-color: rgba(16, 185, 129, 0.12); color: #10b981;">
                    <i class="fa-solid fa-user-check"></i>
                </div>
            </div>

            <div class="summary-card" onclick="filterByStatus('blocked')">
                <div class="summary-info">
                    <div class="label">Blocked / Suspended</div>
                    <div class="val" style="color: #ef4444;"><?= $counts['blocked'] ?></div>
                </div>
                <div class="summary-icon" style="background-color: rgba(239, 68, 68, 0.12); color: #ef4444;">
                    <i class="fa-solid fa-user-slash"></i>
                </div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="table-card">
            
            <div class="table-toolbar">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, email, or phone..." onkeyup="filterTable()">
                </div>
                <div style="font-size: 13px; color: var(--sidebar-color, #64748b); font-weight: 500;">
                    Showing <span id="visibleCount" style="font-weight: 700; color: var(--card-text, #0f172a);"><?= count($usersList) ?></span> accounts
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table" id="usersTable">
                    <thead>
                        <tr>
                            <th style="width: 60px; text-align: center;">S/No</th>
                            <th>User Profile</th>
                            <th>Gender</th>
                            <th>Contact Info</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (empty($usersList)): ?>
                            <tr id="emptyDbRow">
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-folder-open"></i>
                                        <div style="font-weight: 600; font-size: 15px;">No Registered Accounts Found</div>
                                        <div style="font-size: 13px; margin-top: 4px;">User registration requests will appear here.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($usersList as $index => $user): 
                                $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['second_name'] ?? '') . ' ' . ($user['third_name'] ?? ''));
                                $initial = !empty($user['first_name']) ? strtoupper(substr($user['first_name'], 0, 1)) : 'U';
                                $status = strtolower($user['status'] ?? 'pending');
                                $regDate = !empty($user['created_at']) ? date('M d, Y - h:i A', strtotime($user['created_at'])) : 'N/A';
                            ?>
                                <tr class="user-row" data-status="<?= htmlspecialchars($status) ?>" data-search="<?= htmlspecialchars(strtolower($fullName . ' ' . $user['email'] . ' ' . $user['phone'])) ?>">
                                    
                                    <td class="sno-cell" style="text-align: center; font-weight: 600; color: var(--sidebar-color, #64748b);">
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <div class="user-cell">
                                            <div class="avatar-circle"><?= $initial ?></div>
                                            <div>
                                                <div class="user-name"><?= htmlspecialchars($fullName) ?></div>
                                                <div class="user-sub">ID: #<?= $user['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td style="text-transform: capitalize; font-weight: 500;">
                                        <i class="fa-solid fa-venus-mars" style="color: #94a3b8; margin-right: 4px;"></i>
                                        <?= htmlspecialchars($user['gender'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <div style="font-weight: 500; color: var(--card-text, #0f172a);"><?= htmlspecialchars($user['email']) ?></div>
                                        <div class="user-sub"><i class="fa-solid fa-phone" style="font-size: 10px;"></i> <?= htmlspecialchars($user['phone'] ?? 'N/A') ?></div>
                                    </td>

                                    <td style="color: var(--sidebar-color, #64748b); font-weight: 500;">
                                        <?= $regDate ?>
                                    </td>

                                    <td>
                                        <span class="status-pill <?= $status ?>">
                                            <i class="fa-solid <?= $status === 'approved' ? 'fa-circle-check' : ($status === 'pending' ? 'fa-hourglass-half' : 'fa-circle-xmark') ?>"></i>
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>

                                    <td style="text-align: right;">
                                        <div class="action-btns" style="justify-content: flex-end;">
                                            <?php if ($status !== 'approved'): ?>
                                                <button class="btn-act btn-approve" onclick="confirmStatusChange(<?= $user['id'] ?>, 'approved', '<?= htmlspecialchars(addslashes($fullName)) ?>')">
                                                    <i class="fa-solid fa-check"></i> Approve
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($status !== 'blocked'): ?>
                                                <button class="btn-act btn-block" onclick="confirmStatusChange(<?= $user['id'] ?>, 'blocked', '<?= htmlspecialchars(addslashes($fullName)) ?>')">
                                                    <i class="fa-solid fa-ban"></i> Block
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($status !== 'pending'): ?>
                                                <button class="btn-act btn-reset" onclick="confirmStatusChange(<?= $user['id'] ?>, 'pending', '<?= htmlspecialchars(addslashes($fullName)) ?>')">
                                                    <i class="fa-solid fa-rotate-left"></i> Reset
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Dynamic No Search Results Found Row -->
                        <tr id="noResultsRow" style="display: none;">
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="fa-solid fa-magnifying-glass-minus"></i>
                                    <div style="font-weight: 600; font-size: 15px;">No Matching Users Found</div>
                                    <div style="font-size: 13px; margin-top: 4px;">No accounts matched your search or status query. Try adjusting your filters.</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Pagination Controls -->
            <div class="table-footer">
                <div style="font-size: 13px; color: var(--sidebar-color, #64748b);">
                    Page <span id="currentPageNum" style="font-weight: 600; color: var(--card-text, #0f172a);">1</span> of <span id="totalPagesNum" style="font-weight: 600; color: var(--card-text, #0f172a);">1</span>
                </div>
                <div class="pagination-container">
                    <button class="page-btn" id="prevBtn" onclick="changePage(-1)"><i class="fa-solid fa-chevron-left"></i> Prev</button>
                    <div id="pageNumbers" style="display: flex; gap: 4px;"></div>
                    <button class="page-btn" id="nextBtn" onclick="changePage(1)">Next <i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>

        </div>

    </main>

    <script>
    let currentFilter = 'all';
    let currentPage = 1;
    const recordsPerPage = 10;
    let filteredRows = [];

    document.addEventListener("DOMContentLoaded", function() {
        filterTable();
    });

    function filterByStatus(status) {
        currentFilter = status;
        
        // Highlight active counter card
        document.querySelectorAll('.summary-card').forEach(card => {
            card.classList.remove('active');
        });
        if (event && event.currentTarget) {
            event.currentTarget.classList.add('active');
        }

        currentPage = 1;
        filterTable();
    }

    function filterTable() {
        const query = document.getElementById('searchInput').value.toLowerCase().trim();
        const allRows = Array.from(document.querySelectorAll('.user-row'));
        
        filteredRows = [];

        // Determine matches and apply serial numbers sequentially
        allRows.forEach((row) => {
            const rowStatus = row.getAttribute('data-status');
            const searchData = row.getAttribute('data-search');

            const matchesStatus = (currentFilter === 'all') || (rowStatus === currentFilter);
            const matchesSearch = (searchData.includes(query));

            if (matchesStatus && matchesSearch) {
                filteredRows.push(row);
                // Update S/No dynamically for matched rows
                row.querySelector('.sno-cell').textContent = filteredRows.length;
            } else {
                row.style.display = 'none';
            }
        });

        // Toggle "No Results Found" view
        const noResultsRow = document.getElementById('noResultsRow');
        if (noResultsRow) {
            if (filteredRows.length === 0 && allRows.length > 0) {
                noResultsRow.style.display = '';
            } else {
                noResultsRow.style.display = 'none';
            }
        }

        document.getElementById('visibleCount').textContent = filteredRows.length;
        renderPagination();
    }

    function renderPagination() {
        const totalPages = Math.ceil(filteredRows.length / recordsPerPage) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        // Hide all filtered rows first
        filteredRows.forEach(row => row.style.display = 'none');

        // Show rows for current page index
        const start = (currentPage - 1) * recordsPerPage;
        const end = start + recordsPerPage;
        const pageRows = filteredRows.slice(start, end);
        
        pageRows.forEach(row => row.style.display = '');

        // Update indicators
        document.getElementById('currentPageNum').textContent = filteredRows.length > 0 ? currentPage : 0;
        document.getElementById('totalPagesNum').textContent = filteredRows.length > 0 ? totalPages : 0;

        document.getElementById('prevBtn').disabled = (currentPage === 1 || filteredRows.length === 0);
        document.getElementById('nextBtn').disabled = (currentPage === totalPages || filteredRows.length === 0);

        // Render direct page number buttons
        const pageNumbersContainer = document.getElementById('pageNumbers');
        pageNumbersContainer.innerHTML = '';

        if (filteredRows.length > 0) {
            for (let i = 1; i <= totalPages; i++) {
                const btn = document.createElement('button');
                btn.className = `page-btn ${i === currentPage ? 'active' : ''}`;
                btn.textContent = i;
                btn.onclick = function() {
                    currentPage = i;
                    renderPagination();
                };
                pageNumbersContainer.appendChild(btn);
            }
        }
    }

    function changePage(direction) {
        currentPage += direction;
        renderPagination();
    }

    function openAddUserModal() {
        Swal.fire({
            title: 'Add New User',
            html: `
                <div class="swal-form-grid">
                    <div class="swal-form-group">
                        <label>First Name *</label>
                        <input type="text" id="new_first_name" placeholder="Nicolus" required>
                    </div>
                    <div class="swal-form-group">
                        <label>Second Name *</label>
                        <input type="text" id="new_second_name" placeholder="Ndege" required>
                    </div>
                    <div class="swal-form-group full-width">
                        <label>Third Name (Optional)</label>
                        <input type="text" id="new_third_name" placeholder="Smith">
                    </div>
                    <div class="swal-form-group">
                        <label>Gender *</label>
                        <select id="new_gender">
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="swal-form-group">
                        <label>Account Status *</label>
                        <select id="new_status">
                            <option value="approved" selected>Approved</option>
                            <option value="pending">Pending</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <div class="swal-form-group full-width">
                        <label>Email Address *</label>
                        <input type="email" id="new_email" placeholder="example@gmail.com" required>
                    </div>
                    <div class="swal-form-group full-width">
                        <label>Phone Number *</label>
                        <input type="text" id="new_phone" placeholder="+254..." required>
                    </div>
                    <div class="swal-form-group full-width">
                        <label>Password *</label>
                        <input type="password" id="new_password" placeholder="••••••••" required>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Create Account',
            confirmButtonColor: '#2251cc',
            cancelButtonColor: '#64748b',
            focusConfirm: false,
            borderRadius: '16px',
            preConfirm: () => {
                const firstName  = document.getElementById('new_first_name').value.trim();
                const secondName = document.getElementById('new_second_name').value.trim();
                const thirdName  = document.getElementById('new_third_name').value.trim();
                const gender     = document.getElementById('new_gender').value;
                const status     = document.getElementById('new_status').value;
                const email      = document.getElementById('new_email').value.trim();
                const phone      = document.getElementById('new_phone').value.trim();
                const password   = document.getElementById('new_password').value;

                if (!firstName || !secondName || !email || !phone || !password) {
                    Swal.showValidationMessage('Please fill in all required fields.');
                    return false;
                }

                return {
                    first_name: firstName,
                    second_name: secondName,
                    third_name: thirdName,
                    gender: gender,
                    status: status,
                    email: email,
                    phone: phone,
                    password: password
                };
            }
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                submitNewUser(result.value);
            }
        });
    }

    function submitNewUser(userData) {
        Swal.fire({
            title: 'Creating User Account...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const formData = new FormData();
        formData.append('action', 'add_user');
        for (const key in userData) {
            formData.append(key, userData[key]);
        }

        fetch('user_approvals.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Created!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', data.message || 'Failed to create user.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', 'Server communication failure.', 'error');
        });
    }

    function confirmStatusChange(userId, newStatus, userName) {
        let actionColor = '#10b981';
        let actionWord = 'Approve';
        
        if (newStatus === 'blocked') {
            actionColor = '#ef4444';
            actionWord = 'Block';
        } else if (newStatus === 'pending') {
            actionColor = '#f59e0b';
            actionWord = 'Reset to Pending';
        }

        Swal.fire({
            title: `${actionWord} User Account?`,
            text: `Are you sure you want to change status of "${userName}" to ${newStatus.toUpperCase()}?`,
            icon: newStatus === 'blocked' ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: actionColor,
            cancelButtonColor: '#64748b',
            confirmButtonText: `Yes, ${actionWord}`,
            cancelButtonText: 'Cancel',
            borderRadius: '16px'
        }).then((result) => {
            if (result.isConfirmed) {
                updateUserStatus(userId, newStatus);
            }
        });
    }

    function updateUserStatus(userId, newStatus) {
        Swal.fire({
            title: 'Updating status...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('user_id', userId);
        formData.append('status', newStatus);

        fetch('user_approvals.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', data.message || 'Action failed.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', 'Server communication failure.', 'error');
        });
    }
    </script>

</body>
</html>