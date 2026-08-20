<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check
if (!isset($_SESSION['account_id']) && !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/db.php';

// Create upload directories if they don't exist
$photoDir = __DIR__ . '/uploads/photos/';
$docDir = __DIR__ . '/uploads/documents/';
if (!is_dir($photoDir)) mkdir($photoDir, 0777, true);
if (!is_dir($docDir)) mkdir($docDir, 0777, true);

// Handle Form Submission (Add, Edit, & Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // --- ADD CHILD PROCESS ---
    if ($_POST['action'] === 'add_child') {
        $firstName = trim($_POST['first_name'] ?? '');
        $secondName = trim($_POST['second_name'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? 'Male';
        $dateJoined = $_POST['date_joined'] ?? date('Y-m-d');
        $educationLevel = $_POST['education_level'] ?? '';
        $schoolName = trim($_POST['school_name'] ?? '');
        $currentGrade = trim($_POST['current_grade'] ?? '');
        $religion = trim($_POST['religion'] ?? '');
        $county = trim($_POST['county'] ?? '');
        $townArea = trim($_POST['town_area'] ?? '');
        $reason = trim($_POST['reason_for_admission'] ?? '');
        $hasDisability = $_POST['has_disability'] ?? 'No';
        $disabilityDetails = trim($_POST['disability_details'] ?? '');

        // Passport Photo Upload Handler
        $passportPhotoName = 'default_avatar.png';
        if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['passport_photo']['name'], PATHINFO_EXTENSION));
            $allowedPhotoExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
            if (in_array($ext, $allowedPhotoExts)) {
                $passportPhotoName = 'photo_' . time() . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['passport_photo']['tmp_name'], $photoDir . $passportPhotoName);
            }
        }

        // Additional Document Upload Handler
        $docFileName = null;
        if (isset($_FILES['additional_document']) && $_FILES['additional_document']['error'] === UPLOAD_ERR_OK) {
            $docExt = strtolower(pathinfo($_FILES['additional_document']['name'], PATHINFO_EXTENSION));
            $allowedDocExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
            if (in_array($docExt, $allowedDocExts)) {
                $docFileName = 'doc_' . time() . '_' . uniqid() . '.' . $docExt;
                move_uploaded_file($_FILES['additional_document']['tmp_name'], $docDir . $docFileName);
            }
        }

        try {
            $sql = "INSERT INTO children (first_name, second_name, surname, passport_photo, dob, gender, date_joined, education_level, school_name, current_grade, religion, county, town_area, reason_for_admission, has_disability, disability_details, additional_document) 
                    VALUES (:first_name, :second_name, :surname, :passport_photo, :dob, :gender, :date_joined, :education_level, :school_name, :current_grade, :religion, :county, :town_area, :reason_for_admission, :has_disability, :disability_details, :additional_document)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':first_name' => $firstName,
                ':second_name' => $secondName,
                ':surname' => $surname,
                ':passport_photo' => $passportPhotoName,
                ':dob' => $dob,
                ':gender' => $gender,
                ':date_joined' => $dateJoined,
                ':education_level' => $educationLevel,
                ':school_name' => $schoolName,
                ':current_grade' => $currentGrade,
                ':religion' => $religion,
                ':county' => $county,
                ':town_area' => $townArea,
                ':reason_for_admission' => $reason,
                ':has_disability' => $hasDisability,
                ':disability_details' => $disabilityDetails,
                ':additional_document' => $docFileName
            ]);

            $_SESSION['swal_success'] = "Child record added successfully!";
            header("Location: add_child.php");
            exit;

        } catch (PDOException $e) {
            $_SESSION['swal_error'] = "Database error: " . $e->getMessage();
            header("Location: add_child.php");
            exit;
        }
    }

    // --- EDIT CHILD PROCESS ---
    if ($_POST['action'] === 'edit_child') {
        $childId = (int)($_POST['child_id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $secondName = trim($_POST['second_name'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? 'Male';
        $dateJoined = $_POST['date_joined'] ?? date('Y-m-d');
        $educationLevel = $_POST['education_level'] ?? '';
        $schoolName = trim($_POST['school_name'] ?? '');
        $currentGrade = trim($_POST['current_grade'] ?? '');
        $religion = trim($_POST['religion'] ?? '');
        $county = trim($_POST['county'] ?? '');
        $townArea = trim($_POST['town_area'] ?? '');
        $reason = trim($_POST['reason_for_admission'] ?? '');
        $hasDisability = $_POST['has_disability'] ?? 'No';
        $disabilityDetails = trim($_POST['disability_details'] ?? '');

        // Fetch current records to retain existing files if new ones aren't uploaded
        $stmtExisting = $pdo->prepare("SELECT passport_photo, additional_document FROM children WHERE id = ?");
        $stmtExisting->execute([$childId]);
        $existing = $stmtExisting->fetch(PDO::FETCH_ASSOC);

        $passportPhotoName = $existing['passport_photo'] ?? 'default_avatar.png';
        if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['passport_photo']['name'], PATHINFO_EXTENSION));
            $allowedPhotoExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
            if (in_array($ext, $allowedPhotoExts)) {
                $passportPhotoName = 'photo_' . time() . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['passport_photo']['tmp_name'], $photoDir . $passportPhotoName);
            }
        }

        $docFileName = $existing['additional_document'] ?? null;
        if (isset($_FILES['additional_document']) && $_FILES['additional_document']['error'] === UPLOAD_ERR_OK) {
            $docExt = strtolower(pathinfo($_FILES['additional_document']['name'], PATHINFO_EXTENSION));
            $allowedDocExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
            if (in_array($docExt, $allowedDocExts)) {
                $docFileName = 'doc_' . time() . '_' . uniqid() . '.' . $docExt;
                move_uploaded_file($_FILES['additional_document']['tmp_name'], $docDir . $docFileName);
            }
        }

        try {
            $sql = "UPDATE children SET 
                        first_name = :first_name, 
                        second_name = :second_name, 
                        surname = :surname, 
                        passport_photo = :passport_photo, 
                        dob = :dob, 
                        gender = :gender, 
                        date_joined = :date_joined, 
                        education_level = :education_level, 
                        school_name = :school_name, 
                        current_grade = :current_grade, 
                        religion = :religion, 
                        county = :county, 
                        town_area = :town_area, 
                        reason_for_admission = :reason_for_admission, 
                        has_disability = :has_disability, 
                        disability_details = :disability_details, 
                        additional_document = :additional_document
                    WHERE id = :id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':first_name' => $firstName,
                ':second_name' => $secondName,
                ':surname' => $surname,
                ':passport_photo' => $passportPhotoName,
                ':dob' => $dob,
                ':gender' => $gender,
                ':date_joined' => $dateJoined,
                ':education_level' => $educationLevel,
                ':school_name' => $schoolName,
                ':current_grade' => $currentGrade,
                ':religion' => $religion,
                ':county' => $county,
                ':town_area' => $townArea,
                ':reason_for_admission' => $reason,
                ':has_disability' => $hasDisability,
                ':disability_details' => $disabilityDetails,
                ':additional_document' => $docFileName,
                ':id' => $childId
            ]);

            $_SESSION['swal_success'] = "Child details updated successfully!";
            header("Location: add_child.php");
            exit;

        } catch (PDOException $e) {
            $_SESSION['swal_error'] = "Database update error: " . $e->getMessage();
            header("Location: add_child.php");
            exit;
        }
    }

    // --- DELETE CHILD PROCESS (AJAX) ---
    if ($_POST['action'] === 'delete_child') {
        $childId = (int)($_POST['child_id'] ?? 0);
        if ($childId > 0) {
            $stmt = $pdo->prepare("DELETE FROM children WHERE id = ?");
            $stmt->execute([$childId]);
            echo json_encode(['status' => 'success', 'message' => 'Record deleted successfully']);
            exit;
        }
    }
}

// Fetch all children for listing
$childrenList = [];
try {
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT *, TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age FROM children ORDER BY id DESC");
        $childrenList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Graceful error fallback
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add &amp; Manage Children</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">

    <!-- Font Awesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: var(--app-bg, #f4f6fa);
            color: var(--text-primary, #0f172a);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .page-wrapper {
            margin-left: var(--user-sidebar-width, 260px);
            padding: 28px;
            margin-top: 64px;
            min-height: calc(100vh - 64px);
            box-sizing: border-box;
            transition: margin-left 0.3s ease;
        }

        .action-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }

        .page-title-box h1 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
        }

        .page-title-box p {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: var(--text-secondary, #64748b);
        }

        /* Loading Spinner Overlay */
        #loadingSpinnerOverlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            flex-direction: column;
            color: #ffffff;
            font-weight: 600;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(255, 255, 255, 0.2);
            border-top: 5px solid var(--active-highlight, #dfff00);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-bottom: 12px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Controls Row: Search & Entries Selector */
        .table-controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .entries-selector {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text-secondary, #64748b);
            font-weight: 600;
        }

        .entries-selector select {
            padding: 8px 12px;
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 10px;
            background: var(--card-bg, #ffffff);
            color: var(--text-primary, #0f172a);
            outline: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .search-container {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 14px;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 8px var(--shadow-color);
            width: 100%;
            max-width: 380px;
        }

        .search-container i {
            color: var(--text-secondary, #64748b);
        }

        .search-input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            font-size: 14px;
            color: var(--text-primary, #0f172a);
        }

        .btn-add-child {
            background-color: #0000bd;
            color: #ffffff;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 189, 0.25);
            transition: all 0.2s ease;
        }

        .btn-add-child:hover {
            background-color: #00008b;
            transform: translateY(-2px);
        }

        /* Table Card & Layout */
        .kids-table-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 16px;
            box-shadow: 0 4px 12px var(--shadow-color);
            overflow: hidden;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .kids-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .kids-table th {
            background: var(--app-bg, #f8fafc);
            padding: 16px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-secondary, #64748b);
            border-bottom: 1px solid var(--border-color, #e2e8f0);
        }

        .kids-table tbody tr {
            border-bottom: 1px solid var(--border-color, #e2e8f0);
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .kids-table tbody tr:hover {
            background-color: rgba(0, 0, 189, 0.03);
        }

        .kids-table td {
            padding: 14px 16px;
            font-size: 14px;
            vertical-align: middle;
            color: var(--text-primary, #0f172a);
        }

        .row-index {
            font-weight: 700;
            color: var(--text-primary, #0f172a);
        }

        .child-profile-cell {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .child-avatar-img {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--border-color, #e2e8f0);
        }

        .child-full-name {
            font-weight: 700;
            color: var(--text-primary, #0f172a);
        }

        .edu-badge {
            background: rgba(0, 0, 189, 0.08);
            color: #0000bd;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
        }

        .action-btn-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .icon-action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: #ffffff;
            cursor: pointer;
            transition: transform 0.2s ease, opacity 0.2s ease;
            text-decoration: none;
        }

        .icon-action-btn:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }

        .btn-print { background-color: #10b981; }
        .btn-edit { background-color: #6366f1; }
        .btn-delete { background-color: #ef4444; }

        /* Pagination Bar */
        .pagination-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-top: 1px solid var(--border-color, #e2e8f0);
            flex-wrap: wrap;
            gap: 12px;
        }

        .pagination-info {
            font-size: 13px;
            color: var(--text-secondary, #64748b);
            font-weight: 500;
        }

        .pagination-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .page-btn {
            border: 1px solid var(--border-color, #cbd5e1);
            background: var(--card-bg, #ffffff);
            color: var(--text-primary, #0f172a);
            min-width: 36px;
            height: 36px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            padding: 0 10px;
        }

        .page-btn:hover:not(:disabled) {
            background-color: rgba(0, 0, 189, 0.08);
            border-color: #0000bd;
            color: #0000bd;
        }

        .page-btn.active {
            background-color: #0000bd !important;
            color: #ffffff !important;
            border-color: #0000bd !important;
            box-shadow: 0 2px 6px rgba(0, 0, 189, 0.3);
        }

        .page-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        /* Modal Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
            text-align: left;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .form-control {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            outline: none;
        }

        @media (max-width: 992px) {
            .page-wrapper { margin-left: 0; padding: 16px; }
            .table-controls { flex-direction: column; align-items: stretch; }
            .search-container { max-width: 100%; }
        }
    </style>
</head>
<body>

    <!-- Include Standalone Sidebar & Navbar -->
    <?php include __DIR__ . '/usersidebar.php'; ?>
    <?php include __DIR__ . '/usernavbar.php'; ?>

    <!-- Page Loading Spinner -->
    <div id="loadingSpinnerOverlay">
        <div class="spinner"></div>
        <span>Processing Record...</span>
    </div>

    <!-- Main Container -->
    <main class="page-wrapper">

        <div class="action-header">
            <div class="page-title-box">
                <h1>Children Registry</h1>
                <p>Register, edit, search, and manage child profiles</p>
            </div>
            <button type="button" class="btn-add-child" onclick="openAddChildModal()">
                <i class="fa-solid fa-user-plus"></i>
                <span>Add New Child</span>
            </button>
        </div>

        <!-- Controls: Page Entries Selector & Realtime Search -->
        <div class="table-controls">
            <div class="entries-selector">
                <label for="entriesPerPage">Show</label>
                <select id="entriesPerPage" onchange="changeEntriesPerPage()">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span>entries per page</span>
            </div>

            <div class="search-container">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="liveSearchInput" class="search-input" placeholder="Search name, age, grade, location..." onkeyup="filterChildrenTable()">
            </div>
        </div>

        <!-- Children List Table View -->
        <div class="kids-table-card">
            <div class="table-responsive">
                <table class="kids-table" id="childrenTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Child Details</th>
                            <th>Education Level</th>
                            <th>Gender</th>
                            <th>Age</th>
                            <th>Date Joined</th>
                            <th style="text-align: right; width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="childrenTableBody">
                        <?php if (empty($childrenList)): ?>
                            <tr id="noRecordsRow">
                                <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 32px;">
                                    No children registered in the system yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($childrenList as $child): 
                                $fullName = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']);
                                $photoPath = !empty($child['passport_photo']) && file_exists(__DIR__ . '/uploads/photos/' . $child['passport_photo']) 
                                    ? 'uploads/photos/' . htmlspecialchars($child['passport_photo']) 
                                    : 'https://via.placeholder.com/100';
                            ?>
                                <tr class="child-row" 
                                    onclick="showChildDetailsModal(<?= htmlspecialchars(json_encode($child)) ?>)" 
                                    data-search="<?= strtolower(htmlspecialchars($fullName . ' ' . $child['education_level'] . ' ' . $child['gender'] . ' ' . $child['age'] . ' Yrs ' . $child['county'] . ' ' . $child['town_area'])) ?>">
                                    <td class="row-index"><?= $i++ ?></td>
                                    <td>
                                        <div class="child-profile-cell">
                                            <img src="<?= $photoPath ?>" alt="Avatar" class="child-avatar-img">
                                            <span class="child-full-name"><?= htmlspecialchars($fullName) ?></span>
                                        </div>
                                    </td>
                                    <td><span class="edu-badge"><?= htmlspecialchars($child['education_level'] ?: 'Not Enrolled') ?></span></td>
                                    <td style="font-weight: 600;"><?= htmlspecialchars($child['gender']) ?></td>
                                    <td style="font-weight: 700;"><?= $child['age'] !== null ? $child['age'] . ' Yrs' : 'N/A' ?></td>
                                    <td><?= date('Y-m-d', strtotime($child['date_joined'])) ?></td>
                                    <td onclick="event.stopPropagation();">
                                        <div class="action-btn-group">
                                            <a href="printkids_profile.php?id=<?= $child['id'] ?>" target="_blank" class="icon-action-btn btn-print" title="Print Profile PDF">
                                                <i class="fa-solid fa-print"></i>
                                            </a>
                                            <button type="button" class="icon-action-btn btn-edit" onclick="openEditChildModal(<?= htmlspecialchars(json_encode($child)) ?>)" title="Edit Record">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <button type="button" class="icon-action-btn btn-delete" onclick="confirmDeleteChild(<?= $child['id'] ?>)" title="Delete Record">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Footer -->
            <div class="pagination-wrapper">
                <div class="pagination-info" id="paginationInfo">Showing 0 to 0 of 0 entries</div>
                <div class="pagination-buttons" id="paginationNav">
                    <button class="page-btn" id="prevBtn" onclick="prevPage()"><i class="fa-solid fa-chevron-left"></i> Previous</button>
                    <div id="pageNumbers" style="display: flex; gap: 4px;"></div>
                    <button class="page-btn" id="nextBtn" onclick="nextPage()">Next <i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>
        </div>

    </main>

    <script>
    // SweetAlert Session Flash Messages
    <?php if (isset($_SESSION['swal_success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '<?= $_SESSION['swal_success'] ?>',
            confirmButtonColor: '#0000bd'
        });
        <?php unset($_SESSION['swal_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['swal_error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '<?= $_SESSION['swal_error'] ?>',
            confirmButtonColor: '#ef4444'
        });
        <?php unset($_SESSION['swal_error']); ?>
    <?php endif; ?>

    // Global Pagination State Variables
    let currentPage = 1;
    let entriesPerPage = 10;
    let visibleRows = [];

    document.addEventListener("DOMContentLoaded", function() {
        initPagination();
    });

    function initPagination() {
        const rows = Array.from(document.querySelectorAll('#childrenTableBody tr.child-row'));
        visibleRows = rows.filter(row => row.style.display !== 'none');
        currentPage = 1;
        renderPagination();
    }

    function changeEntriesPerPage() {
        entriesPerPage = parseInt(document.getElementById('entriesPerPage').value, 10);
        currentPage = 1;
        renderPagination();
    }

    function renderPagination() {
        const totalEntries = visibleRows.length;
        const totalPages = Math.ceil(totalEntries / entriesPerPage) || 1;

        if (currentPage > totalPages) currentPage = totalPages;

        const startIndex = (currentPage - 1) * entriesPerPage;
        const endIndex = Math.min(startIndex + entriesPerPage, totalEntries);

        // Hide all rows, then show current page slice
        const allRows = document.querySelectorAll('#childrenTableBody tr.child-row');
        allRows.forEach(row => row.style.display = 'none');

        for (let i = startIndex; i < endIndex; i++) {
            if (visibleRows[i]) {
                visibleRows[i].style.display = '';
            }
        }

        // Update Info Text
        const info = document.getElementById('paginationInfo');
        if (totalEntries === 0) {
            info.innerText = 'Showing 0 to 0 of 0 entries';
        } else {
            info.innerText = `Showing ${startIndex + 1} to ${endIndex} of ${totalEntries} entries`;
        }

        // Prev & Next state
        document.getElementById('prevBtn').disabled = (currentPage === 1);
        document.getElementById('nextBtn').disabled = (currentPage === totalPages || totalEntries === 0);

        // Render Numeric Page Buttons
        const pageNumbersContainer = document.getElementById('pageNumbers');
        pageNumbersContainer.innerHTML = '';

        for (let p = 1; p <= totalPages; p++) {
            const btn = document.createElement('button');
            btn.className = `page-btn ${p === currentPage ? 'active' : ''}`;
            btn.innerText = p;
            btn.onclick = function() {
                currentPage = p;
                renderPagination();
            };
            pageNumbersContainer.appendChild(btn);
        }
    }

    function prevPage() {
        if (currentPage > 1) {
            currentPage--;
            renderPagination();
        }
    }

    function nextPage() {
        const totalPages = Math.ceil(visibleRows.length / entriesPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            renderPagination();
        }
    }

    // Dynamic Predictive Search Engine integrated with Pagination
    function filterChildrenTable() {
        const query = document.getElementById('liveSearchInput').value.toLowerCase().trim();
        const allRows = Array.from(document.querySelectorAll('#childrenTableBody tr.child-row'));

        visibleRows = allRows.filter(row => {
            const searchData = row.getAttribute('data-search') || '';
            return searchData.includes(query);
        });

        currentPage = 1;
        renderPagination();
    }

    // Modal Form Helper Controls
    function handleDisabilityToggle(select, targetId = 'disabilityDetailsBox') {
        const detailsContainer = document.getElementById(targetId);
        if (detailsContainer) {
            detailsContainer.style.display = select.value === 'Yes' ? 'block' : 'none';
        }
    }

    function handleEduLevelChange(select, targetGradeId = 'form_current_grade') {
        const gradeInput = document.getElementById(targetGradeId);
        if (!gradeInput) return;
        
        const level = select.value;
        if (level === 'ECDE / Kindergarten') {
            gradeInput.placeholder = 'e.g., PP1, PP2, Playgroup';
        } else if (level === 'Primary') {
            gradeInput.placeholder = 'e.g., Grade 1 to Grade 6';
        } else if (level === 'Junior Secondary') {
            gradeInput.placeholder = 'e.g., Grade 7, Grade 8, Grade 9';
        } else if (level === 'Senior Secondary') {
            gradeInput.placeholder = 'e.g., Form 1, Form 2, Form 3, Form 4';
        } else if (level === 'Tertiary / University') {
            gradeInput.placeholder = 'e.g., Year 1, Year 2, Diploma';
        } else {
            gradeInput.placeholder = 'Enter Grade / Form / Year';
        }
    }

    // Open Modal to Add Child
    function openAddChildModal() {
        Swal.fire({
            title: 'Register New Child',
            width: '850px',
            html: `
                <form id="addChildForm" action="add_child.php" method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
                    <input type="hidden" name="action" value="add_child">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" class="form-control" required placeholder="First name">
                        </div>
                        <div class="form-group">
                            <label>Second Name</label>
                            <input type="text" name="second_name" class="form-control" placeholder="Middle name">
                        </div>
                        <div class="form-group">
                            <label>Surname *</label>
                            <input type="text" name="surname" class="form-control" required placeholder="Surname">
                        </div>
                        <div class="form-group">
                            <label>Passport Photo (Image/PDF)</label>
                            <input type="file" name="passport_photo" class="form-control" accept="image/*,.pdf">
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="dob" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" class="form-control" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date Joined *</label>
                            <input type="date" name="date_joined" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Education Level</label>
                            <select name="education_level" class="form-control" onchange="handleEduLevelChange(this, 'add_current_grade')">
                                <option value="">Select Level</option>
                                <option value="ECDE / Kindergarten">ECDE / Kindergarten</option>
                                <option value="Primary">Primary</option>
                                <option value="Junior Secondary">Junior Secondary</option>
                                <option value="Senior Secondary">Senior Secondary</option>
                                <option value="Tertiary / University">Tertiary / University</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>School Name</label>
                            <input type="text" name="school_name" class="form-control" placeholder="School name">
                        </div>
                        <div class="form-group">
                            <label>Current Grade / Form / Year</label>
                            <input type="text" name="current_grade" id="add_current_grade" class="form-control" placeholder="Grade/Form/Year">
                        </div>
                        <div class="form-group">
                            <label>Religion</label>
                            <input type="text" name="religion" class="form-control" placeholder="e.g. Christian, Islam">
                        </div>
                        <div class="form-group">
                            <label>County of Origin</label>
                            <input type="text" name="county" class="form-control" placeholder="County">
                        </div>
                        <div class="form-group">
                            <label>Town / Area</label>
                            <input type="text" name="town_area" class="form-control" placeholder="Town / Sub-location">
                        </div>
                        <div class="form-group">
                            <label>Has Disability?</label>
                            <select name="has_disability" class="form-control" onchange="handleDisabilityToggle(this, 'addDisabilityDetailsBox')">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                            </select>
                        </div>
                        <div class="form-group" id="addDisabilityDetailsBox" style="display: none; grid-column: span 2;">
                            <label>Disability Details</label>
                            <input type="text" name="disability_details" class="form-control" placeholder="State disability details...">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Reason for Admission</label>
                            <textarea name="reason_for_admission" class="form-control" rows="2" placeholder="State reason for admission..."></textarea>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Upload Supporting Document (Optional PDF/Word/Image)</label>
                            <input type="file" name="additional_document" class="form-control" accept=".pdf,.doc,.docx,image/*">
                        </div>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonText: 'Save Child Record',
            confirmButtonColor: '#0000bd',
            focusConfirm: false,
            preConfirm: () => {
                const form = document.getElementById('addChildForm');
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return false;
                }
                document.getElementById('loadingSpinnerOverlay').style.display = 'flex';
                form.submit();
            }
        });
    }

    // Open Modal to Edit Child (Pre-populated)
    function openEditChildModal(child) {
        Swal.fire({
            title: `Edit Child Record (${child.first_name})`,
            width: '850px',
            html: `
                <form id="editChildForm" action="add_child.php" method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
                    <input type="hidden" name="action" value="edit_child">
                    <input type="hidden" name="child_id" value="${child.id}">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" class="form-control" value="${child.first_name || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Second Name</label>
                            <input type="text" name="second_name" class="form-control" value="${child.second_name || ''}">
                        </div>
                        <div class="form-group">
                            <label>Surname *</label>
                            <input type="text" name="surname" class="form-control" value="${child.surname || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Passport Photo (Change Image/PDF)</label>
                            <input type="file" name="passport_photo" class="form-control" accept="image/*,.pdf">
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="dob" class="form-control" value="${child.dob || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" class="form-control" required>
                                <option value="Male" ${child.gender === 'Male' ? 'selected' : ''}>Male</option>
                                <option value="Female" ${child.gender === 'Female' ? 'selected' : ''}>Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date Joined *</label>
                            <input type="date" name="date_joined" class="form-control" value="${child.date_joined || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Education Level</label>
                            <select name="education_level" class="form-control" onchange="handleEduLevelChange(this, 'edit_current_grade')">
                                <option value="">Select Level</option>
                                <option value="ECDE / Kindergarten" ${child.education_level === 'ECDE / Kindergarten' ? 'selected' : ''}>ECDE / Kindergarten</option>
                                <option value="Primary" ${child.education_level === 'Primary' ? 'selected' : ''}>Primary</option>
                                <option value="Junior Secondary" ${child.education_level === 'Junior Secondary' ? 'selected' : ''}>Junior Secondary</option>
                                <option value="Senior Secondary" ${child.education_level === 'Senior Secondary' ? 'selected' : ''}>Senior Secondary</option>
                                <option value="Tertiary / University" ${child.education_level === 'Tertiary / University' ? 'selected' : ''}>Tertiary / University</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>School Name</label>
                            <input type="text" name="school_name" class="form-control" value="${child.school_name || ''}">
                        </div>
                        <div class="form-group">
                            <label>Current Grade / Form / Year</label>
                            <input type="text" name="current_grade" id="edit_current_grade" class="form-control" value="${child.current_grade || ''}">
                        </div>
                        <div class="form-group">
                            <label>Religion</label>
                            <input type="text" name="religion" class="form-control" value="${child.religion || ''}">
                        </div>
                        <div class="form-group">
                            <label>County of Origin</label>
                            <input type="text" name="county" class="form-control" value="${child.county || ''}">
                        </div>
                        <div class="form-group">
                            <label>Town / Area</label>
                            <input type="text" name="town_area" class="form-control" value="${child.town_area || ''}">
                        </div>
                        <div class="form-group">
                            <label>Has Disability?</label>
                            <select name="has_disability" class="form-control" onchange="handleDisabilityToggle(this, 'editDisabilityDetailsBox')">
                                <option value="No" ${child.has_disability === 'No' ? 'selected' : ''}>No</option>
                                <option value="Yes" ${child.has_disability === 'Yes' ? 'selected' : ''}>Yes</option>
                            </select>
                        </div>
                        <div class="form-group" id="editDisabilityDetailsBox" style="display: ${child.has_disability === 'Yes' ? 'block' : 'none'}; grid-column: span 2;">
                            <label>Disability Details</label>
                            <input type="text" name="disability_details" class="form-control" value="${child.disability_details || ''}">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Reason for Admission</label>
                            <textarea name="reason_for_admission" class="form-control" rows="2">${child.reason_for_admission || ''}</textarea>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Replace Document (Optional PDF/Word/Image)</label>
                            <input type="file" name="additional_document" class="form-control" accept=".pdf,.doc,.docx,image/*">
                        </div>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonText: 'Update Record',
            confirmButtonColor: '#6366f1',
            focusConfirm: false,
            preConfirm: () => {
                const form = document.getElementById('editChildForm');
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return false;
                }
                document.getElementById('loadingSpinnerOverlay').style.display = 'flex';
                form.submit();
            }
        });
    }

    // View Detailed Child Information Popup Modal
    function showChildDetailsModal(child) {
        const fullName = `${child.first_name} ${child.second_name || ''} ${child.surname}`.trim();
        const photoPath = child.passport_photo && child.passport_photo !== 'default_avatar.png' 
            ? 'uploads/photos/' + child.passport_photo 
            : 'https://via.placeholder.com/120';

        const docLink = child.additional_document 
            ? `<a href="uploads/documents/${child.additional_document}" download class="btn-add-child" style="font-size: 12px; padding: 6px 12px; text-decoration: none;"><i class="fa-solid fa-download"></i> Download Attached Document</a>` 
            : `<span style="color: var(--text-secondary); font-size: 13px;">No documents attached</span>`;

        Swal.fire({
            title: `Child Profile Details`,
            width: '650px',
            html: `
                <div style="display: flex; gap: 20px; align-items: center; text-align: left; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 16px;">
                    <img src="${photoPath}" style="width: 90px; height: 90px; border-radius: 14px; object-fit: cover; border: 2px solid #0000bd;">
                    <div>
                        <h3 style="margin: 0; font-size: 20px; color: #0f172a;">${fullName}</h3>
                        <div style="color: #64748b; font-size: 13px; margin-top: 4px;">Education: <strong>${child.education_level || 'N/A'}</strong></div>
                        <div style="color: #64748b; font-size: 13px;">Grade/Form: <strong>${child.current_grade || 'N/A'}</strong></div>
                    </div>
                </div>
                <div style="text-align: left; font-size: 13px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div><strong>Date of Birth:</strong> ${child.dob} (${child.age || 'N/A'} Yrs)</div>
                    <div><strong>Gender:</strong> ${child.gender}</div>
                    <div><strong>Date Joined:</strong> ${child.date_joined}</div>
                    <div><strong>Religion:</strong> ${child.religion || 'N/A'}</div>
                    <div><strong>County:</strong> ${child.county || 'N/A'}</div>
                    <div><strong>Town/Area:</strong> ${child.town_area || 'N/A'}</div>
                    <div><strong>School:</strong> ${child.school_name || 'N/A'}</div>
                    <div><strong>Disability:</strong> ${child.has_disability} ${child.disability_details ? '(' + child.disability_details + ')' : ''}</div>
                </div>
                <div style="text-align: left; margin-top: 14px; font-size: 13px;">
                    <strong>Reason for Admission:</strong>
                    <p style="margin: 4px 0; color: #475569;">${child.reason_for_admission || 'None specified'}</p>
                </div>
                <div style="text-align: left; margin-top: 14px;">
                    <strong>Document File:</strong>
                    <div style="margin-top: 6px;">${docLink}</div>
                </div>
            `,
            confirmButtonText: 'Close',
            confirmButtonColor: '#0000bd'
        });
    }

    // Delete Record with AJAX Confirmation via SweetAlert2
    function confirmDeleteChild(childId) {
        Swal.fire({
            title: 'Delete Child Record?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingSpinnerOverlay').style.display = 'flex';
                
                const formData = new FormData();
                formData.append('action', 'delete_child');
                formData.append('child_id', childId);

                fetch('add_child.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('loadingSpinnerOverlay').style.display = 'none';
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Child record removed.',
                            confirmButtonColor: '#0000bd'
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to delete record.',
                            confirmButtonColor: '#ef4444'
                        });
                    }
                })
                .catch(() => {
                    document.getElementById('loadingSpinnerOverlay').style.display = 'none';
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'An unexpected error occurred.',
                        confirmButtonColor: '#ef4444'
                    });
                });
            }
        });
    }
    </script>

</body>
</html>