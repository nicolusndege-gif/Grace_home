<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection (PDO)
require_once 'db.php';

// Helper function to resolve absolute/relative image paths safely
function resolveFilePath($fileName, $subDir) {
    if (empty($fileName)) return false;
    if (file_exists($fileName)) return $fileName;
    $prefixedPath = 'uploads/' . $subDir . '/' . ltrim($fileName, '/');
    if (file_exists($prefixedPath)) return $prefixedPath;
    return $prefixedPath;
}

// Auto-create database table if not exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `staff_members` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `staff_code` VARCHAR(20) NOT NULL UNIQUE,
      `first_name` VARCHAR(100) NOT NULL,
      `middle_name` VARCHAR(100) DEFAULT NULL,
      `surname` VARCHAR(100) NOT NULL,
      `gender` ENUM('Male', 'Female', 'Other') NOT NULL DEFAULT 'Male',
      `dob` DATE DEFAULT NULL,
      `id_number` VARCHAR(50) DEFAULT NULL,
      `phone` VARCHAR(30) NOT NULL,
      `email` VARCHAR(150) DEFAULT NULL,
      `assigned_role` VARCHAR(100) NOT NULL DEFAULT 'Caregiver',
      `department` VARCHAR(100) NOT NULL DEFAULT 'Child Care',
      `employment_type` ENUM('Full-time', 'Part-time', 'Contract', 'Volunteer') NOT NULL DEFAULT 'Full-time',
      `hire_date` DATE NOT NULL,
      `status` ENUM('Active', 'On Leave', 'Suspended', 'Terminated') NOT NULL DEFAULT 'Active',
      `profile_photo` VARCHAR(255) DEFAULT NULL,
      `address` TEXT DEFAULT NULL,
      `emergency_contact_name` VARCHAR(150) DEFAULT NULL,
      `emergency_contact_phone` VARCHAR(30) DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {
    // Fail silently
}

// ------------------- AJAX POST HANDLERS -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // 1. ADD NEW STAFF MEMBER WITH ROLE ASSIGNMENT
    if ($action === 'add_staff') {
        $first_name = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $id_number = trim($_POST['id_number'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $assigned_role = trim($_POST['assigned_role'] ?? 'Caregiver');
        $department = $_POST['department'] ?? 'Child Care';
        $employment_type = $_POST['employment_type'] ?? 'Full-time';
        $hire_date = !empty($_POST['hire_date']) ? $_POST['hire_date'] : date('Y-m-d');
        $status = $_POST['status'] ?? 'Active';
        $address = trim($_POST['address'] ?? '');
        $e_name = trim($_POST['emergency_contact_name'] ?? '');
        $e_phone = trim($_POST['emergency_contact_phone'] ?? '');

        if (empty($first_name) || empty($surname) || empty($phone) || empty($assigned_role)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in required fields (First Name, Surname, Phone, Assigned Role).']);
            exit;
        }

        // Generate unique Staff ID (e.g. STF-8492)
        $staff_code = 'STF-' . rand(1000, 9999);

        // Photo Upload Logic
        $photoPath = null;
        if (!empty($_FILES['profile_photo']['name'])) {
            $uploadDir = 'uploads/staff_photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                $newFileName = 'staff_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $target = $uploadDir . $newFileName;
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target)) {
                    $photoPath = $target;
                }
            }
        }

        $stmt = $pdo->prepare("INSERT INTO staff_members 
            (staff_code, first_name, middle_name, surname, gender, dob, id_number, phone, email, assigned_role, department, employment_type, hire_date, status, profile_photo, address, emergency_contact_name, emergency_contact_phone) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if ($stmt->execute([$staff_code, $first_name, $middle_name, $surname, $gender, $dob, $id_number, $phone, $email, $assigned_role, $department, $employment_type, $hire_date, $status, $photoPath, $address, $e_name, $e_phone])) {
            echo json_encode(['status' => 'success', 'message' => "Staff registered successfully with Role: {$assigned_role} (Code: {$staff_code})"]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add staff member into database.']);
        }
        exit;
    }

    // 2. EDIT STAFF MEMBER & ASSIGNED ROLE
    if ($action === 'edit_staff') {
        $id = intval($_POST['staff_id'] ?? 0);
        $first_name = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $id_number = trim($_POST['id_number'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $assigned_role = trim($_POST['assigned_role'] ?? 'Caregiver');
        $department = $_POST['department'] ?? 'Child Care';
        $employment_type = $_POST['employment_type'] ?? 'Full-time';
        $hire_date = !empty($_POST['hire_date']) ? $_POST['hire_date'] : date('Y-m-d');
        $status = $_POST['status'] ?? 'Active';
        $address = trim($_POST['address'] ?? '');
        $e_name = trim($_POST['emergency_contact_name'] ?? '');
        $e_phone = trim($_POST['emergency_contact_phone'] ?? '');

        if ($id <= 0 || empty($first_name) || empty($surname) || empty($phone) || empty($assigned_role)) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide valid staff information and select an assigned role.']);
            exit;
        }

        // Check for new Photo
        $photoSql = "";
        $params = [$first_name, $middle_name, $surname, $gender, $dob, $id_number, $phone, $email, $assigned_role, $department, $employment_type, $hire_date, $status, $address, $e_name, $e_phone];

        if (!empty($_FILES['profile_photo']['name'])) {
            $uploadDir = 'uploads/staff_photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                $newFileName = 'staff_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $target = $uploadDir . $newFileName;
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target)) {
                    $photoSql = ", profile_photo = ?";
                    $params[] = $target;
                }
            }
        }

        $params[] = $id;

        $stmt = $pdo->prepare("UPDATE staff_members SET 
            first_name = ?, middle_name = ?, surname = ?, gender = ?, dob = ?, id_number = ?, phone = ?, email = ?, 
            assigned_role = ?, department = ?, employment_type = ?, hire_date = ?, status = ?, 
            address = ?, emergency_contact_name = ?, emergency_contact_phone = ? {$photoSql} 
            WHERE id = ?");

        if ($stmt->execute($params)) {
            echo json_encode(['status' => 'success', 'message' => 'Staff profile and assigned role updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update staff record.']);
        }
        exit;
    }

    // 3. DELETE STAFF MEMBER
    if ($action === 'delete_staff') {
        $id = intval($_POST['staff_id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid staff ID.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM staff_members WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(['status' => 'success', 'message' => 'Staff record deleted successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete staff record.']);
        }
        exit;
    }
}

// ------------------- AJAX GET HANDLERS -------------------
if (isset($_GET['fetch_staff_details']) && isset($_GET['staff_id'])) {
    header('Content-Type: application/json');
    $sId = intval($_GET['staff_id']);
    $stmt = $pdo->prepare("SELECT * FROM staff_members WHERE id = ?");
    $stmt->execute([$sId]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($staff) {
        $photo = resolveFilePath($staff['profile_photo'], 'staff_photos');
        $staff['photo_url'] = $photo ? $photo : 'uploads/photos/default_avatar.png';
        echo json_encode(['status' => 'success', 'data' => $staff]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Staff member not found.']);
    }
    exit;
}

// ------------------- ENTRIES & PAGINATION LOGIC -------------------
$allowed_entries = [10, 25, 50, 100];
if (isset($_GET['limit']) && in_array((int)$_GET['limit'], $allowed_entries)) {
    $limit = (int)$_GET['limit'];
    $_SESSION['staff_entries_limit'] = $limit;
} elseif (isset($_SESSION['staff_entries_limit'])) {
    $limit = $_SESSION['staff_entries_limit'];
} else {
    $limit = 10;
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$totalStaff = $pdo->query("SELECT COUNT(*) FROM staff_members")->fetchColumn();
$activeStaff = $pdo->query("SELECT COUNT(*) FROM staff_members WHERE status = 'Active'")->fetchColumn();
$leaveStaff = $pdo->query("SELECT COUNT(*) FROM staff_members WHERE status = 'On Leave'")->fetchColumn();
$totalPages = max(1, ceil($totalStaff / $limit));

// Fetch Paginated Staff Records
$stmt = $pdo->prepare("SELECT * FROM staff_members ORDER BY id DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Personnel & Role Directory</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="shortcut icon" type="image/png" href="logo.png">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        }
    </script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --app-bg: #f8fafc;
            --card-bg: #ffffff;
            --input-bg: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --btn-secondary-bg: #f1f5f9;
            --btn-secondary-text: #334155;
            --btn-secondary-hover: #e2e8f0;
        }

        html.dark, [data-theme="dark"] {
            --app-bg: #0b0f19;
            --card-bg: #151c2c;
            --input-bg: #1e293b;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --border-color: #1e293b;
            --btn-secondary-bg: #334155;
            --btn-secondary-text: #f8fafc;
            --btn-secondary-hover: #475569;
        }

        body {
            background-color: var(--app-bg);
            color: var(--text-primary);
            transition: background-color 0.2s ease, color 0.2s ease, padding-left 0.3s ease;
            overflow-x: hidden;
        }

        /* Sidebar & Header Alignment Fixes */
        @media (min-width: 1024px) {
            body {
                padding-left: 16rem !important; /* Pushes content 256px right to clear the fixed sidebar */
            }
        }

        /* Clearance for top fixed navbar */
        main, 
        .main-workspace, 
        .content-area,
        div.flex-1 {
            padding-top: 5rem !important;
            margin-top: 0 !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .themed-card {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .themed-input {
            background-color: var(--input-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .themed-btn-secondary {
            background-color: var(--btn-secondary-bg);
            color: var(--btn-secondary-text);
        }

        .themed-btn-secondary:hover { background-color: var(--btn-secondary-hover); }

        .themed-text-muted { color: var(--text-secondary); }

        .workspace-scroll::-webkit-scrollbar { width: 6px; }
        .workspace-scroll::-webkit-scrollbar-track { background: transparent; }
        .workspace-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.4); border-radius: 4px; }

        .top-summary-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .top-summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
        }

        .top-card-1 { border-left: 5px solid #3b82f6 !important; }
        .top-card-2 { border-left: 5px solid #10b981 !important; }
        .top-card-3 { border-left: 5px solid #f59e0b !important; }

        @keyframes movingPulseWave {
            0% { transform: translate(-50%, -50%) scale(0.8); opacity: 0.15; }
            50% { transform: translate(-30%, -30%) scale(1.3); opacity: 0.35; }
            100% { transform: translate(-50%, -50%) scale(0.8); opacity: 0.15; }
        }

        .pulse-glow-bg {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            filter: blur(40px);
            pointer-events: none;
            z-index: 0;
            animation: movingPulseWave 4s infinite ease-in-out;
        }

        .top-card-1 .pulse-glow-bg { background: rgba(59, 130, 246, 0.4); }
        .top-card-2 .pulse-glow-bg { background: rgba(16, 185, 129, 0.4); animation-delay: 1.3s; }
        .top-card-3 .pulse-glow-bg { background: rgba(245, 158, 11, 0.4); animation-delay: 2.6s; }

        .staff-row { transition: all 0.2s ease; }

        /* Unique Professional Pagination Button Styles */
        .btn-paginate-nav {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
            font-weight: 800;
            border-radius: 0.75rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
            border: 1px solid var(--border-color);
            background-color: var(--card-bg);
            color: var(--text-primary);
        }

        .btn-paginate-nav:hover:not(:disabled) {
            background-color: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }

        .btn-paginate-nav:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            box-shadow: none;
        }

        .page-num-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.25rem;
            height: 2.25rem;
            padding: 0 0.5rem;
            font-size: 0.75rem;
            font-weight: 800;
            border-radius: 0.75rem;
            transition: all 0.2s ease;
            border: 1px solid var(--border-color);
            background-color: var(--card-bg);
            color: var(--text-primary);
        }

        .page-num-pill:hover:not(.active) {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .page-num-pill.active {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff !important;
            border-color: #2563eb;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            transform: scale(1.05);
        }
    </style>
</head>
<body class="h-full font-sans antialiased">

    <!-- MAIN APP WRAPPER -->
    <div class="flex h-screen overflow-hidden">
        
        <!-- INCLUDE USER SIDEBAR -->
        <?php include_once 'usersidebar.php'; ?>

        <!-- MAIN CONTENT AREA -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            
            <!-- INCLUDE USER NAVBAR -->
            <?php include_once 'usernavbar.php'; ?>

            <!-- SCROLLABLE CONTAINER -->
            <main class="flex-1 overflow-y-auto workspace-scroll p-4 sm:p-6 lg:p-8 main-workspace">
                <div class="max-w-[1700px] mx-auto space-y-6">

                    <!-- TOP KPI SUMMARY CARDS -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        
                        <!-- CARD 1: TOTAL STAFF -->
                        <div class="top-summary-card top-card-1 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                            <div class="pulse-glow-bg"></div>
                            <div class="relative z-10">
                                <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Total Staff Personnel</p>
                                <h3 class="text-3xl font-black mt-1 text-blue-600 dark:text-blue-400"><?= number_format($totalStaff) ?></h3>
                                <span class="text-[11px] font-bold text-blue-500 flex items-center gap-1 mt-1">
                                    <i class="fa-solid fa-users"></i> Registered Home Staff
                                </span>
                            </div>
                            <div class="relative z-10 w-12 h-12 bg-blue-50 dark:bg-blue-950/80 rounded-2xl flex items-center justify-center text-blue-600 dark:text-blue-400 text-2xl font-bold">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                        </div>

                        <!-- CARD 2: ACTIVE STAFF -->
                        <div class="top-summary-card top-card-2 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                            <div class="pulse-glow-bg"></div>
                            <div class="relative z-10">
                                <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Active Staff</p>
                                <h3 class="text-3xl font-black mt-1 text-emerald-600 dark:text-emerald-400"><?= number_format($activeStaff) ?></h3>
                                <span class="text-[11px] font-bold text-emerald-500 flex items-center gap-1 mt-1">
                                    <i class="fa-solid fa-user-check"></i> On Duty Active
                                </span>
                            </div>
                            <div class="relative z-10 w-12 h-12 bg-emerald-50 dark:bg-emerald-950/80 rounded-2xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-2xl font-bold">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                        </div>

                        <!-- CARD 3: ON LEAVE -->
                        <div class="top-summary-card top-card-3 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                            <div class="pulse-glow-bg"></div>
                            <div class="relative z-10">
                                <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">On Leave</p>
                                <h3 class="text-3xl font-black mt-1 text-amber-600 dark:text-amber-400"><?= number_format($leaveStaff) ?></h3>
                                <span class="text-[11px] font-bold text-amber-500 flex items-center gap-1 mt-1">
                                    <i class="fa-solid fa-calendar-minus"></i> Away / Off Duty
                                </span>
                            </div>
                            <div class="relative z-10 w-12 h-12 bg-amber-50 dark:bg-amber-950/80 rounded-2xl flex items-center justify-center text-amber-600 dark:text-amber-400 text-2xl font-bold">
                                <i class="fa-solid fa-business-time"></i>
                            </div>
                        </div>
                    </div>

                    <!-- CONTROL BAR & SEARCH -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 themed-card p-6 rounded-2xl border shadow-sm">
                        <div>
                            <h1 class="text-2xl font-black tracking-tight flex items-center gap-3">
                                <i class="fa-solid fa-id-badge text-blue-600 dark:text-blue-400"></i>
                                <span>Staff Personnel Directory</span>
                            </h1>
                            <p class="text-xs themed-text-muted mt-1 font-medium">Assign staff roles, departments, contact info, and manage employment status.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                            <!-- ENTRIES PER PAGE DROPDOWN -->
                            <div class="flex items-center gap-2 bg-slate-100/80 dark:bg-slate-800/80 p-1.5 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-[11px] font-extrabold themed-text-muted pl-2">Show:</span>
                                <select onchange="changeEntriesLimit(this.value)" class="themed-input border rounded-lg px-2 py-1 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                                    <?php foreach ($allowed_entries as $entryOption): ?>
                                        <option value="<?= $entryOption ?>" <?= $limit === $entryOption ? 'selected' : '' ?>><?= $entryOption ?> entries</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="relative flex-1 md:w-64">
                                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 themed-text-muted text-sm"></i>
                                <input type="text" 
                                       id="staffSearch" 
                                       onkeyup="filterStaffTable()" 
                                       placeholder="Search name, role, code..." 
                                       autocomplete="off"
                                       class="w-full themed-input border rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm transition">
                            </div>

                            <button onclick="openAddStaffModal()" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-2 flex-shrink-0">
                                <i class="fa-solid fa-user-plus"></i> Register Staff
                            </button>
                        </div>
                    </div>

                    <!-- STAFF TABLE DIRECTORY -->
                    <div class="themed-card rounded-2xl border shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse" id="staffTable">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-slate-800 text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 bg-slate-50/80 dark:bg-slate-800/50">
                                        <th class="p-4 text-center w-12">S/No</th>
                                        <th class="p-4">Staff Member</th>
                                        <th class="p-4">Gender</th>
                                        <th class="p-4">Assigned Role & Department</th>
                                        <th class="p-4">Contact Details</th>
                                        <th class="p-4">Employment</th>
                                        <th class="p-4">Status</th>
                                        <th class="p-4 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-xs font-medium">
                                    <?php if (empty($staffList)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-12 themed-text-muted">
                                                <i class="fa-solid fa-user-slash text-3xl mb-2"></i>
                                                <p class="font-bold">No staff records found in system.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $sNo = $offset + 1;
                                        foreach ($staffList as $staff): 
                                            $fullName = trim($staff['first_name'] . ' ' . $staff['middle_name'] . ' ' . $staff['surname']);
                                            $photoPath = resolveFilePath($staff['profile_photo'], 'staff_photos');
                                            $photoUrl = $photoPath ? $photoPath : 'uploads/photos/default_avatar.png';
                                            
                                            $statusBadge = 'bg-emerald-50 dark:bg-emerald-950/80 text-emerald-600 border-emerald-200 dark:border-emerald-800';
                                            if ($staff['status'] === 'On Leave') $statusBadge = 'bg-amber-50 dark:bg-amber-950/80 text-amber-600 border-amber-200 dark:border-amber-800';
                                            if ($staff['status'] === 'Suspended') $statusBadge = 'bg-rose-50 dark:bg-rose-950/80 text-rose-600 border-rose-200 dark:border-rose-800';
                                            if ($staff['status'] === 'Terminated') $statusBadge = 'bg-slate-100 dark:bg-slate-800 text-slate-500 border-slate-300 dark:border-slate-700';
                                        ?>
                                            <tr class="staff-row hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition" data-search="<?= strtolower($fullName . ' ' . $staff['staff_code'] . ' ' . $staff['assigned_role']) ?>">
                                                <!-- SERIAL NUMBER -->
                                                <td class="p-4 text-center font-extrabold text-slate-400 font-mono">
                                                    <?= sprintf('%02d', $sNo++) ?>
                                                </td>

                                                <td class="p-4">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-10 rounded-full border-2 border-blue-500 p-0.5 overflow-hidden flex-shrink-0 bg-slate-100 dark:bg-slate-700">
                                                            <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo" class="w-full h-full rounded-full object-cover" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fullName) ?>&background=3b82f6&color=fff';">
                                                        </div>
                                                        <div>
                                                            <h4 class="font-bold text-sm text-slate-800 dark:text-slate-100 line-clamp-1"><?= htmlspecialchars($fullName) ?></h4>
                                                            <span class="text-[10px] font-mono text-blue-600 dark:text-blue-400 font-bold"><?= htmlspecialchars($staff['staff_code']) ?></span>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td class="p-4 font-bold text-slate-600 dark:text-slate-300">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <i class="fa-solid <?= $staff['gender'] === 'Male' ? 'fa-mars text-blue-500' : ($staff['gender'] === 'Female' ? 'fa-venus text-pink-500' : 'fa-genderless') ?>"></i>
                                                        <?= htmlspecialchars($staff['gender']) ?>
                                                    </span>
                                                </td>

                                                <td class="p-4">
                                                    <span class="inline-block px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-blue-50 dark:bg-blue-950/80 text-blue-600 border border-blue-200 dark:border-blue-800">
                                                        <i class="fa-solid fa-user-gear mr-1"></i> <?= htmlspecialchars($staff['assigned_role']) ?>
                                                    </span>
                                                    <div class="text-[10px] themed-text-muted mt-1 font-semibold"><i class="fa-solid fa-building mr-1"></i><?= htmlspecialchars($staff['department']) ?></div>
                                                </td>

                                                <td class="p-4">
                                                    <div class="font-bold"><i class="fa-solid fa-phone text-blue-500 mr-1 text-[10px]"></i> <?= htmlspecialchars($staff['phone']) ?></div>
                                                    <div class="text-[10px] themed-text-muted"><i class="fa-solid fa-envelope mr-1 text-[10px]"></i> <?= htmlspecialchars($staff['email'] ?: 'N/A') ?></div>
                                                </td>

                                                <td class="p-4">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-slate-100 dark:bg-slate-800 border">
                                                        <?= htmlspecialchars($staff['employment_type']) ?>
                                                    </span>
                                                    <div class="text-[10px] themed-text-muted mt-0.5">Hired: <?= date('d M Y', strtotime($staff['hire_date'])) ?></div>
                                                </td>

                                                <td class="p-4">
                                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black border <?= $statusBadge ?>">
                                                        <?= htmlspecialchars($staff['status']) ?>
                                                    </span>
                                                </td>

                                                <td class="p-4 text-center">
                                                    <div class="flex items-center justify-center gap-2">
                                                        <button onclick="viewStaffProfile(<?= $staff['id'] ?>)" title="View Details" class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/80 text-blue-600 hover:bg-blue-100 flex items-center justify-center transition">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </button>
                                                        <button onclick="openEditStaffModal(<?= $staff['id'] ?>)" title="Edit Staff & Role" class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/80 text-amber-600 hover:bg-amber-100 flex items-center justify-center transition">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </button>
                                                        <button onclick="deleteStaff(<?= $staff['id'] ?>, '<?= addslashes($fullName) ?>')" title="Delete Record" class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/80 text-rose-600 hover:bg-rose-100 flex items-center justify-center transition">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- UNIQUE MODERN PAGINATION CONTROLS AT BOTTOM -->
                        <div class="flex flex-col md:flex-row items-center justify-between gap-4 p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                            <!-- INFO COUNTER -->
                            <div class="text-xs font-bold themed-text-muted flex items-center gap-1.5">
                                <i class="fa-solid fa-list-ol text-blue-600 dark:text-blue-400"></i>
                                <span>
                                    Showing <strong class="text-blue-600 dark:text-blue-400"><?= $totalStaff > 0 ? $offset + 1 : 0 ?></strong> 
                                    to <strong class="text-blue-600 dark:text-blue-400"><?= min($offset + $limit, $totalStaff) ?></strong> 
                                    of <strong class="text-blue-600 dark:text-blue-400"><?= $totalStaff ?></strong> entries
                                </span>
                            </div>

                            <!-- PAGINATION BUTTONS WITH HIGHLIGHTED ACTIVE NUMBER -->
                            <div class="flex items-center gap-2">
                                <!-- PREVIOUS BUTTON -->
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>&limit=<?= $limit ?>" class="btn-paginate-nav">
                                        <i class="fa-solid fa-arrow-left"></i> Previous
                                    </a>
                                <?php else: ?>
                                    <button disabled class="btn-paginate-nav">
                                        <i class="fa-solid fa-arrow-left"></i> Previous
                                    </button>
                                <?php endif; ?>

                                <!-- NUMBERED PAGES -->
                                <div class="flex items-center gap-1">
                                    <?php 
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);
                                    
                                    if ($startPage > 1): ?>
                                        <a href="?page=1&limit=<?= $limit ?>" class="page-num-pill">1</a>
                                        <?php if ($startPage > 2): ?><span class="px-1 text-slate-400 font-bold">...</span><?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <a href="?page=<?= $i ?>&limit=<?= $limit ?>" class="page-num-pill <?= $i === $page ? 'active' : '' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($endPage < $totalPages): ?>
                                        <?php if ($endPage < $totalPages - 1): ?><span class="px-1 text-slate-400 font-bold">...</span><?php endif; ?>
                                        <a href="?page=<?= $totalPages ?>&limit=<?= $limit ?>" class="page-num-pill"><?= $totalPages ?></a>
                                    <?php endif; ?>
                                </div>

                                <!-- NEXT BUTTON -->
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?= $page + 1 ?>&limit=<?= $limit ?>" class="btn-paginate-nav">
                                        Next <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                <?php else: ?>
                                    <button disabled class="btn-paginate-nav">
                                        Next <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: REGISTER / EDIT STAFF & ROLE ASSIGNMENT -->
    <div id="staffModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="themed-card w-full max-w-2xl rounded-2xl border shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between bg-blue-50/50 dark:bg-blue-950/30">
                <h3 id="staffModalTitle" class="text-sm font-black text-blue-600 dark:text-blue-400 flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i> Register New Staff Member
                </h3>
                <button onclick="closeStaffModal()" class="w-8 h-8 rounded-lg themed-btn-secondary flex items-center justify-center text-xs font-bold">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="staffForm" onsubmit="saveStaff(event)" class="p-6 overflow-y-auto space-y-4 workspace-scroll">
                <input type="hidden" id="staffId" name="staff_id">
                <input type="hidden" id="staffAction" name="action" value="add_staff">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">First Name *</label>
                        <input type="text" id="firstName" name="first_name" required placeholder="Nicolus" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Middle Name</label>
                        <input type="text" id="middleName" name="middle_name" placeholder="Ndege" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Surname *</label>
                        <input type="text" id="surname" name="surname" required placeholder="Ochieng" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Gender *</label>
                        <select id="gender" name="gender" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Date of Birth</label>
                        <input type="date" id="dob" name="dob" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">National ID / Passport</label>
                        <input type="text" id="idNumber" name="id_number" placeholder="12345678" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Phone Number *</label>
                        <input type="text" id="phone" name="phone" required placeholder="+254 700 000000" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="staff@home.org" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- ASSIGNED ROLE SELECTOR -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-blue-50/50 dark:bg-blue-950/30 rounded-xl border border-blue-200 dark:border-blue-800">
                    <div>
                        <label class="block text-xs font-black text-blue-600 dark:text-blue-400 mb-1">
                            <i class="fa-solid fa-user-gear mr-1"></i> Assign Staff Role *
                        </label>
                        <select id="assignedRole" name="assigned_role" required class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                            <option value="Chairman">Chairman</option>
                            <option value="Head Caregiver">Head Caregiver</option>
                            <option value="Caregiver / Nanny">Caregiver / Nanny</option>
                            <option value="Nurse / Medical Specialist">Nurse / Medical Specialist</option>
                            <option value="Social Worker">Social Worker</option>
                            <option value="Counselor / Psychologist">Counselor / Psychologist</option>
                            <option value="Kitchen Supervisor">Kitchen Supervisor</option>
                            <option value="Chef / Cook">Chef / Cook</option>
                            <option value="Teacher / Tutor">Teacher / Tutor</option>
                            <option value="Administrator">Administrator</option>
                            <option value="Driver / Logistics">Driver / Logistics</option>
                            <option value="Security Officer">Security Officer</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Department</label>
                        <select id="department" name="department" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                            <option value="Executive Governance">Executive Governance</option>
                            <option value="Child Care">Child Care</option>
                            <option value="Medical & Health">Medical & Health</option>
                            <option value="Administration">Administration</option>
                            <option value="Kitchen & Nutrition">Kitchen & Nutrition</option>
                            <option value="Social Work">Social Work</option>
                            <option value="Security & Logistics">Security & Logistics</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Employment Type</label>
                        <select id="employmentType" name="employment_type" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Contract">Contract</option>
                            <option value="Volunteer">Volunteer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Hire Date</label>
                        <input type="date" id="hireDate" name="hire_date" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Status</label>
                        <select id="status" name="status" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                            <option value="Active">Active</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Suspended">Suspended</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Emergency Contact Person</label>
                        <input type="text" id="emergencyName" name="emergency_contact_name" placeholder="Contact Name" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Emergency Contact Phone</label>
                        <input type="text" id="emergencyPhone" name="emergency_contact_phone" placeholder="Contact Phone" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Profile Passport Photo</label>
                    <input type="file" id="profilePhoto" name="profile_photo" accept="image/*" class="w-full themed-input border rounded-xl p-2 text-xs font-bold file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Residential Address / Notes</label>
                    <textarea id="address" name="address" rows="2" placeholder="Residential location address..." class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" onclick="closeStaffModal()" class="px-4 py-2 themed-btn-secondary rounded-xl text-xs font-bold transition">Cancel</button>
                    <button type="submit" id="saveStaffBtn" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-2">
                        <span id="saveBtnSpinner" class="hidden"><i class="fa-solid fa-spinner fa-spin"></i></span>
                        <span id="saveBtnText">Save Staff Record</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: VIEW FULL STAFF DOSSIER -->
    <div id="viewStaffModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="themed-card w-full max-w-lg rounded-2xl border shadow-2xl overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between bg-blue-50/50 dark:bg-blue-950/30">
                <h3 class="text-sm font-black text-blue-600 dark:text-blue-400 flex items-center gap-2">
                    <i class="fa-solid fa-id-card"></i> Staff Personnel Dossier
                </h3>
                <button onclick="closeViewStaffModal()" class="w-8 h-8 rounded-lg themed-btn-secondary flex items-center justify-center text-xs font-bold">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full border-2 border-blue-500 p-0.5 overflow-hidden flex-shrink-0 bg-slate-100 dark:bg-slate-700">
                        <img id="viewPhoto" src="" alt="Staff Photo" class="w-full h-full rounded-full object-cover">
                    </div>
                    <div>
                        <h3 id="viewName" class="text-lg font-black">---</h3>
                        <span id="viewCode" class="text-xs font-mono font-extrabold text-blue-600">---</span>
                        <div class="mt-1"><span id="viewStatusBadge" class="px-2 py-0.5 rounded text-[10px] font-black border">---</span></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl">
                    <div><span class="themed-text-muted">Assigned Role:</span> <strong id="viewRole" class="text-blue-600 dark:text-blue-400">---</strong></div>
                    <div><span class="themed-text-muted">Department:</span> <strong id="viewDepartment">---</strong></div>
                    <div><span class="themed-text-muted">Gender:</span> <strong id="viewGender">---</strong></div>
                    <div><span class="themed-text-muted">National ID:</span> <strong id="viewIdNum">---</strong></div>
                    <div><span class="themed-text-muted">Phone:</span> <strong id="viewPhone">---</strong></div>
                    <div><span class="themed-text-muted">Email:</span> <strong id="viewEmail">---</strong></div>
                    <div><span class="themed-text-muted">Employment:</span> <strong id="viewEmpType">---</strong></div>
                    <div><span class="themed-text-muted">Hire Date:</span> <strong id="viewHireDate">---</strong></div>
                </div>

                <div class="text-xs space-y-1">
                    <div><span class="themed-text-muted">Emergency Contact:</span> <strong id="viewEmergency">---</strong></div>
                    <div><span class="themed-text-muted">Address:</span> <p id="viewAddress" class="font-medium text-slate-700 dark:text-slate-300">---</p></div>
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" onclick="closeViewStaffModal()" class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold shadow transition">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT CONTROLLERS -->
    <script>
        // Dynamic Entries Limit Switcher
        function changeEntriesLimit(limit) {
            window.location.href = `?page=1&limit=${limit}`;
        }

        // Live Table Search Filter
        function filterStaffTable() {
            const query = document.getElementById('staffSearch').value.toLowerCase().trim();
            const rows = document.querySelectorAll('.staff-row');

            rows.forEach(row => {
                const text = row.getAttribute('data-search');
                if (text.includes(query)) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        // Open Add Modal
        function openAddStaffModal() {
            document.getElementById('staffModalTitle').innerHTML = '<i class="fa-solid fa-user-plus"></i> Register New Staff Member';
            document.getElementById('staffAction').value = 'add_staff';
            document.getElementById('staffId').value = '';
            document.getElementById('staffForm').reset();
            document.getElementById('hireDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('staffModal').classList.remove('hidden');
        }

        // Close Modals
        function closeStaffModal() {
            document.getElementById('staffModal').classList.add('hidden');
        }

        function closeViewStaffModal() {
            document.getElementById('viewStaffModal').classList.add('hidden');
        }

        // Open Edit Modal & Fetch Data via AJAX
        function openEditStaffModal(staffId) {
            Swal.fire({
                title: 'Loading staff profile...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch(`staff_members.php?fetch_staff_details=1&staff_id=${staffId}`)
                .then(res => res.json())
                .then(res => {
                    Swal.close();
                    if (res.status === 'success') {
                        const s = res.data;
                        document.getElementById('staffModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Edit Staff Personnel & Role';
                        document.getElementById('staffAction').value = 'edit_staff';
                        document.getElementById('staffId').value = s.id;
                        document.getElementById('firstName').value = s.first_name || '';
                        document.getElementById('middleName').value = s.middle_name || '';
                        document.getElementById('surname').value = s.surname || '';
                        document.getElementById('gender').value = s.gender || 'Male';
                        document.getElementById('dob').value = s.dob || '';
                        document.getElementById('idNumber').value = s.id_number || '';
                        document.getElementById('phone').value = s.phone || '';
                        document.getElementById('email').value = s.email || '';
                        document.getElementById('assignedRole').value = s.assigned_role || 'Chairman';
                        document.getElementById('department').value = s.department || 'Executive Governance';
                        document.getElementById('employmentType').value = s.employment_type || 'Full-time';
                        document.getElementById('hireDate').value = s.hire_date || '';
                        document.getElementById('status').value = s.status || 'Active';
                        document.getElementById('emergencyName').value = s.emergency_contact_name || '';
                        document.getElementById('emergencyPhone').value = s.emergency_contact_phone || '';
                        document.getElementById('address').value = s.address || '';

                        document.getElementById('staffModal').classList.remove('hidden');
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                });
        }

        // View Staff Profile Dossier
        function viewStaffProfile(staffId) {
            Swal.fire({
                title: 'Fetching dossier...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch(`staff_members.php?fetch_staff_details=1&staff_id=${staffId}`)
                .then(res => res.json())
                .then(res => {
                    Swal.close();
                    if (res.status === 'success') {
                        const s = res.data;
                        const fullName = `${s.first_name} ${s.middle_name || ''} ${s.surname}`.trim();

                        document.getElementById('viewName').textContent = fullName;
                        document.getElementById('viewCode').textContent = s.staff_code;
                        document.getElementById('viewPhoto').src = s.photo_url;
                        document.getElementById('viewRole').textContent = s.assigned_role;
                        document.getElementById('viewDepartment').textContent = s.department;
                        document.getElementById('viewGender').textContent = s.gender;
                        document.getElementById('viewIdNum').textContent = s.id_number || 'N/A';
                        document.getElementById('viewPhone').textContent = s.phone;
                        document.getElementById('viewEmail').textContent = s.email || 'N/A';
                        document.getElementById('viewEmpType').textContent = s.employment_type;
                        document.getElementById('viewHireDate').textContent = s.hire_date;
                        document.getElementById('viewEmergency').textContent = `${s.emergency_contact_name || 'N/A'} (${s.emergency_contact_phone || 'N/A'})`;
                        document.getElementById('viewAddress').textContent = s.address || 'No residential address logged.';

                        const badge = document.getElementById('viewStatusBadge');
                        badge.textContent = s.status;
                        badge.className = `px-2 py-0.5 rounded text-[10px] font-black border ${s.status === 'Active' ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-amber-50 text-amber-600 border-amber-200'}`;

                        document.getElementById('viewStaffModal').classList.remove('hidden');
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                });
        }

        // Form Submit Handler
        function saveStaff(e) {
            e.preventDefault();
            const form = document.getElementById('staffForm');
            const formData = new FormData(form);

            document.getElementById('saveBtnSpinner').classList.remove('hidden');
            document.getElementById('saveBtnText').textContent = 'Saving...';
            document.getElementById('saveStaffBtn').disabled = true;

            fetch('staff_members.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                document.getElementById('saveBtnSpinner').classList.add('hidden');
                document.getElementById('saveBtnText').textContent = 'Save Staff Record';
                document.getElementById('saveStaffBtn').disabled = false;

                if (data.status === 'success') {
                    closeStaffModal();
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            });
        }

        // Delete Handler with Confirmation
        function deleteStaff(staffId, staffName) {
            Swal.fire({
                title: 'Delete Staff Record?',
                text: `Are you sure you want to remove ${staffName} from the database?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete Record'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_staff');
                    formData.append('staff_id', staffId);

                    fetch('staff_members.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire('Deleted!', data.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>