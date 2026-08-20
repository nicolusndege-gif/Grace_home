<?php
// Start session safely if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection (PDO)
require_once 'db.php';

// Helper function to resolve absolute/relative file paths safely
function resolveFilePath($fileName, $subDir) {
    if (empty($fileName)) return false;
    if (file_exists($fileName)) return $fileName;
    $prefixedPath = 'uploads/' . $subDir . '/' . ltrim($fileName, '/');
    if (file_exists($prefixedPath)) return $prefixedPath;
    return $prefixedPath;
}

// Ensure medical database tables exist automatically on load
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `child_health_profiles` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `child_id` INT(11) NOT NULL,
      `blood_group` VARCHAR(10) DEFAULT 'Unknown',
      `allergies` TEXT DEFAULT NULL,
      `chronic_conditions` TEXT DEFAULT NULL,
      `regular_medication` TEXT DEFAULT NULL,
      `emergency_contact_name` VARCHAR(150) DEFAULT NULL,
      `emergency_contact_phone` VARCHAR(50) DEFAULT NULL,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `unique_child` (`child_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `health_logs` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `child_id` INT(11) NOT NULL,
      `record_type` VARCHAR(50) NOT NULL DEFAULT 'Checkup',
      `record_date` DATE NOT NULL,
      `weight_kg` DECIMAL(5,2) DEFAULT NULL,
      `height_cm` DECIMAL(5,2) DEFAULT NULL,
      `temperature_c` DECIMAL(4,1) DEFAULT NULL,
      `diagnosis_summary` VARCHAR(255) DEFAULT NULL,
      `prescribed_meds` TEXT DEFAULT NULL,
      `attending_doctor` VARCHAR(150) DEFAULT NULL,
      `next_appointment_date` DATE DEFAULT NULL,
      `notes` TEXT DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `health_documents` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `child_id` INT(11) NOT NULL,
      `document_title` VARCHAR(255) NOT NULL,
      `document_category` VARCHAR(100) NOT NULL DEFAULT 'Lab Report',
      `file_path` VARCHAR(255) NOT NULL,
      `file_size` VARCHAR(50) DEFAULT NULL,
      `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {
    // Suppress creation errors if user permissions are constrained
}

// ------------------- AJAX API POST HANDLERS -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // 1. Save / Update Health Baseline Profile
    if ($action === 'save_health_profile') {
        $child_id = intval($_POST['child_id'] ?? 0);
        $blood = trim($_POST['blood_group'] ?? 'Unknown');
        $allergies = trim($_POST['allergies'] ?? 'None');
        $conditions = trim($_POST['chronic_conditions'] ?? 'None');
        $meds = trim($_POST['regular_medication'] ?? 'None');
        $e_name = trim($_POST['emergency_contact_name'] ?? '');
        $e_phone = trim($_POST['emergency_contact_phone'] ?? '');

        if ($child_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Child ID selected.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO child_health_profiles 
            (child_id, blood_group, allergies, chronic_conditions, regular_medication, emergency_contact_name, emergency_contact_phone) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            blood_group = VALUES(blood_group), 
            allergies = VALUES(allergies), 
            chronic_conditions = VALUES(chronic_conditions), 
            regular_medication = VALUES(regular_medication), 
            emergency_contact_name = VALUES(emergency_contact_name), 
            emergency_contact_phone = VALUES(emergency_contact_phone)");

        if ($stmt->execute([$child_id, $blood, $allergies, $conditions, $meds, $e_name, $e_phone])) {
            echo json_encode(['status' => 'success', 'message' => 'Health profile baseline updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error while updating health profile.']);
        }
        exit;
    }

    // 2. Add New Health Checkup Log
    if ($action === 'add_health_log') {
        $child_id = intval($_POST['child_id'] ?? 0);
        $type = $_POST['record_type'] ?? 'Checkup';
        $date = $_POST['record_date'] ?? date('Y-m-d');
        $weight = !empty($_POST['weight_kg']) ? floatval($_POST['weight_kg']) : null;
        $height = !empty($_POST['height_cm']) ? floatval($_POST['height_cm']) : null;
        $temp = !empty($_POST['temperature_c']) ? floatval($_POST['temperature_c']) : null;
        $diagnosis = trim($_POST['diagnosis_summary'] ?? '');
        $meds = trim($_POST['prescribed_meds'] ?? '');
        $doctor = trim($_POST['attending_doctor'] ?? '');
        $next_appt = !empty($_POST['next_appointment_date']) ? $_POST['next_appointment_date'] : null;
        $notes = trim($_POST['notes'] ?? '');

        if ($child_id <= 0 || empty($date) || empty($diagnosis)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in required fields (Date, Diagnosis/Purpose).']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO health_logs 
            (child_id, record_type, record_date, weight_kg, height_cm, temperature_c, diagnosis_summary, prescribed_meds, attending_doctor, next_appointment_date, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if ($stmt->execute([$child_id, $type, $date, $weight, $height, $temp, $diagnosis, $meds, $doctor, $next_appt, $notes])) {
            echo json_encode(['status' => 'success', 'message' => 'New health checkup record saved to timeline!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to log health event.']);
        }
        exit;
    }

    // 3. Edit / Update Existing Health Log
    if ($action === 'edit_health_log') {
        $log_id = intval($_POST['log_id'] ?? 0);
        $type = $_POST['record_type'] ?? 'Checkup';
        $date = $_POST['record_date'] ?? date('Y-m-d');
        $weight = !empty($_POST['weight_kg']) ? floatval($_POST['weight_kg']) : null;
        $height = !empty($_POST['height_cm']) ? floatval($_POST['height_cm']) : null;
        $temp = !empty($_POST['temperature_c']) ? floatval($_POST['temperature_c']) : null;
        $diagnosis = trim($_POST['diagnosis_summary'] ?? '');
        $meds = trim($_POST['prescribed_meds'] ?? '');
        $doctor = trim($_POST['attending_doctor'] ?? '');
        $next_appt = !empty($_POST['next_appointment_date']) ? $_POST['next_appointment_date'] : null;
        $notes = trim($_POST['notes'] ?? '');

        if ($log_id <= 0 || empty($date) || empty($diagnosis)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in required fields for editing.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE health_logs SET 
            record_type = ?, record_date = ?, weight_kg = ?, height_cm = ?, temperature_c = ?, 
            diagnosis_summary = ?, prescribed_meds = ?, attending_doctor = ?, next_appointment_date = ?, notes = ? 
            WHERE id = ?");

        if ($stmt->execute([$type, $date, $weight, $height, $temp, $diagnosis, $meds, $doctor, $next_appt, $notes, $log_id])) {
            echo json_encode(['status' => 'success', 'message' => 'Clinic visit record updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update clinic visit record.']);
        }
        exit;
    }

    // 4. Upload Health Document (PDF, Images, Reports)
    if ($action === 'upload_health_doc') {
        $child_id = intval($_POST['child_id'] ?? 0);
        $doc_title = trim($_POST['document_title'] ?? '');
        $doc_category = $_POST['document_category'] ?? 'Lab Report';

        if ($child_id <= 0 || empty($doc_title) || empty($_FILES['health_file']['name'])) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in document title and choose a file.']);
            exit;
        }

        $file = $_FILES['health_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'txt'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['status' => 'error', 'message' => 'Format not supported. Allowed: PDF, JPG, PNG, WEBP, DOC, TXT.']);
            exit;
        }

        $uploadDir = 'uploads/health_docs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = 'health_' . $child_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $targetPath = $uploadDir . $newFileName;

        $fileSize = round($file['size'] / 1024, 1) . ' KB';
        if ($file['size'] >= 1048576) {
            $fileSize = round($file['size'] / (1024 * 1024), 2) . ' MB';
        }

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $stmt = $pdo->prepare("INSERT INTO health_documents (child_id, document_title, document_category, file_path, file_size) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$child_id, $doc_title, $doc_category, $targetPath, $fileSize]);

            echo json_encode(['status' => 'success', 'message' => 'Health document uploaded successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded medical document on server.']);
        }
        exit;
    }
}

// ------------------- AJAX API GET HANDLERS -------------------
if (isset($_GET['fetch_health_details']) && isset($_GET['child_id'])) {
    header('Content-Type: application/json');
    $cId = intval($_GET['child_id']);

    // Fetch baseline profile
    $stmtProfile = $pdo->prepare("SELECT * FROM child_health_profiles WHERE child_id = ?");
    $stmtProfile->execute([$cId]);
    $profile = $stmtProfile->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $profile = [
            'blood_group' => 'Not set',
            'allergies' => 'None logged',
            'chronic_conditions' => 'None logged',
            'regular_medication' => 'None logged',
            'emergency_contact_name' => 'Not provided',
            'emergency_contact_phone' => 'N/A'
        ];
    }

    // Fetch health checkup logs
    $stmtLogs = $pdo->prepare("SELECT * FROM health_logs WHERE child_id = ? ORDER BY record_date DESC, id DESC");
    $stmtLogs->execute([$cId]);
    $logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

    // Fetch uploaded medical documents
    $stmtDocs = $pdo->prepare("SELECT * FROM health_documents WHERE child_id = ? ORDER BY uploaded_at DESC");
    $stmtDocs->execute([$cId]);
    $docsRaw = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

    $docs = [];
    foreach ($docsRaw as $doc) {
        $docs[] = [
            'id' => $doc['id'],
            'title' => $doc['document_title'],
            'category' => $doc['document_category'],
            'path' => $doc['file_path'],
            'size' => $doc['file_size'],
            'date' => date('d M Y', strtotime($doc['uploaded_at']))
        ];
    }

    echo json_encode([
        'profile' => $profile,
        'logs' => $logs,
        'docs' => $docs
    ]);
    exit;
}

// ------------------- PAGINATION & CHILD DATA FETCHING -------------------
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$totalCount = $pdo->query("SELECT COUNT(*) FROM children")->fetchColumn();
$totalPages = ceil($totalCount / $limit);

// Fetch paginated children list
$query = "SELECT c.id, c.first_name, c.second_name, c.surname, c.passport_photo, c.gender, c.dob,
                 hp.blood_group, hp.allergies,
                 (SELECT MAX(record_date) FROM health_logs hl WHERE hl.child_id = c.id) AS last_checkup,
                 (SELECT COUNT(*) FROM health_documents hd WHERE hd.child_id = c.id) AS doc_count
          FROM children c
          LEFT JOIN child_health_profiles hp ON c.id = hp.child_id
          ORDER BY c.first_name ASC 
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalLogsCount = $pdo->query("SELECT COUNT(*) FROM health_logs")->fetchColumn();
$totalDocsCount = $pdo->query("SELECT COUNT(*) FROM health_documents")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health & Medical Records - Grace Mwatate</title>
    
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
            --tab-bg: #e2e8f0;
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
            --tab-bg: #1e293b;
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
                padding-left: 16rem !important; /* Pushes content 256px right, clearing fixed sidebar */
            }
        }

        /* Clearance for top fixed navbar */
        main, 
        .main-workspace, 
        .content-area,
        div.flex-1 {
            padding-top: 5rem !important;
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

        .themed-input::placeholder { color: var(--text-secondary); }

        .themed-btn-secondary {
            background-color: var(--btn-secondary-bg);
            color: var(--btn-secondary-text);
        }

        .themed-btn-secondary:hover { background-color: var(--btn-secondary-hover); }

        .themed-text-muted { color: var(--text-secondary); }

        .workspace-scroll::-webkit-scrollbar { width: 6px; }
        .workspace-scroll::-webkit-scrollbar-track { background: transparent; }
        .workspace-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.4); border-radius: 4px; }

        .health-card { transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); }
        .health-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -6px rgba(225, 29, 72, 0.18);
        }

        .top-summary-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            width: 100%;
        }
        .top-summary-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.1);
        }

        .top-card-1 { border-left: 5px solid #e11d48 !important; }
        .top-card-2 { border-left: 5px solid #10b981 !important; }
        .top-card-3 { border-left: 5px solid #6366f1 !important; }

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

        .top-card-1 .pulse-glow-bg { background: rgba(225, 29, 72, 0.4); }
        .top-card-2 .pulse-glow-bg { background: rgba(16, 185, 129, 0.4); animation-delay: 1.3s; }
        .top-card-3 .pulse-glow-bg { background: rgba(99, 102, 241, 0.4); animation-delay: 2.6s; }

        @keyframes radarPulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.4); }
            70% { transform: scale(1); box-shadow: 0 0 0 12px rgba(225, 29, 72, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); }
        }

        .icon-radar-pulse-1 { animation: radarPulse 2s infinite; }

        .tab-btn.active {
            background-color: #e11d48 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(225, 29, 72, 0.3);
        }

        @keyframes hospital-pulse {
            0% { transform: scale(1); }
            14% { transform: scale(1.15); }
            28% { transform: scale(1); }
            42% { transform: scale(1.15); }
            70% { transform: scale(1); }
        }
        .pulse-heart { animation: hospital-pulse 2s infinite ease-in-out; }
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

            <!-- SCROLLABLE CONTAINER WITH NAVBAR MARGIN -->
            <main class="flex-1 overflow-y-auto workspace-scroll p-4 sm:p-6 lg:p-8 main-workspace">
                <div class="max-w-[1700px] mx-auto space-y-6">

                    <!-- DIRECTORY VIEW: CHILDREN HEALTH DIRECTORY -->
                    <div id="healthDirectoryView" class="space-y-6">
                        
                        <!-- SUMMARY STAT CARDS WITH ACTIVE MOVING PULSE BACKGROUND -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                            
                            <!-- CARD 1 -->
                            <div class="top-summary-card top-card-1 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                                <div class="pulse-glow-bg"></div>
                                <div class="relative z-10">
                                    <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Monitored Children</p>
                                    <h3 class="text-3xl font-black mt-1 text-rose-600 dark:text-rose-400"><?= $totalCount ?></h3>
                                    <span class="text-[11px] font-bold text-rose-500 flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-heart-pulse pulse-heart"></i> Active health profiles
                                    </span>
                                </div>
                                <div class="relative z-10 w-12 h-12 bg-rose-50 dark:bg-rose-950/80 rounded-2xl flex items-center justify-center text-rose-600 dark:text-rose-400 text-2xl font-bold icon-radar-pulse-1">
                                    <i class="fa-solid fa-notes-medical"></i>
                                </div>
                            </div>

                            <!-- CARD 2 -->
                            <div class="top-summary-card top-card-2 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                                <div class="pulse-glow-bg"></div>
                                <div class="relative z-10">
                                    <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Total Checkup Logs</p>
                                    <h3 class="text-3xl font-black mt-1 text-emerald-600 dark:text-emerald-400"><?= $totalLogsCount ?></h3>
                                    <span class="text-[11px] font-bold text-emerald-500 flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-stethoscope"></i> Visits & Billing logged
                                    </span>
                                </div>
                                <div class="relative z-10 w-12 h-12 bg-emerald-50 dark:bg-emerald-950/80 rounded-2xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-2xl font-bold">
                                    <i class="fa-solid fa-user-nurse"></i>
                                </div>
                            </div>

                            <!-- CARD 3 -->
                            <div class="top-summary-card top-card-3 themed-card p-5 rounded-2xl border shadow-sm flex items-center justify-between relative">
                                <div class="pulse-glow-bg"></div>
                                <div class="relative z-10">
                                    <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Medical Documents</p>
                                    <h3 class="text-3xl font-black mt-1 text-indigo-600 dark:text-indigo-400"><?= $totalDocsCount ?></h3>
                                    <span class="text-[11px] font-bold text-indigo-500 flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-file-medical"></i> Lab reports & Invoices
                                    </span>
                                </div>
                                <div class="relative z-10 w-12 h-12 bg-indigo-50 dark:bg-indigo-950/80 rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 text-2xl font-bold">
                                    <i class="fa-solid fa-folder-open"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Header & Master Search Bar -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 themed-card p-6 rounded-2xl border shadow-sm">
                            <div>
                                <h1 class="text-2xl font-black tracking-tight flex items-center gap-3">
                                    <i class="fa-solid fa-hospital text-rose-600 dark:text-rose-400"></i>
                                    <span>Hospital Health & Clinic Billing Records</span>
                                </h1>
                                <p class="text-xs themed-text-muted mt-1 font-medium">Track clinical history, checkup logs, prescriptions, medical bills, and upload lab reports.</p>
                            </div>

                            <!-- Search Bar -->
                            <div class="relative w-full md:w-80">
                                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 themed-text-muted text-sm"></i>
                                <input type="text" 
                                       id="mainHealthSearch" 
                                       onkeyup="filterHealthCards()" 
                                       placeholder="Search child by name..." 
                                       autocomplete="off"
                                       class="w-full themed-input border rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500 shadow-sm transition">
                            </div>
                        </div>

                        <!-- Empty State Alert -->
                        <div id="noHealthAlert" class="hidden py-16 text-center themed-card rounded-2xl border shadow-sm">
                            <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4 themed-text-muted text-2xl">
                                <i class="fa-solid fa-user-slash"></i>
                            </div>
                            <h3 class="text-sm font-bold">No Records Found</h3>
                            <p class="text-xs themed-text-muted mt-1">There are no children matching your medical record search on this page.</p>
                        </div>

                        <!-- Children Cards Grid -->
                        <div id="healthCardsGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
                            <?php foreach ($children as $child): 
                                $fullName = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']);
                                $photoPath = resolveFilePath($child['passport_photo'], 'photos');
                                $photoUrl = $photoPath ? $photoPath : 'uploads/photos/default_avatar.png';
                                $bloodGroup = !empty($child['blood_group']) ? $child['blood_group'] : 'Not set';
                                $lastCheckup = !empty($child['last_checkup']) ? date('d M Y', strtotime($child['last_checkup'])) : 'No visits';
                            ?>
                                <div class="health-card themed-card rounded-2xl p-5 border shadow-sm hover:border-rose-500 cursor-pointer flex flex-col justify-between"
                                     data-name="<?= strtolower($fullName) ?>"
                                     onclick="openChildHealthProfile(<?= $child['id'] ?>, '<?= addslashes($fullName) ?>', '<?= addslashes($photoUrl) ?>')">
                                    
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-black bg-rose-50 dark:bg-rose-950/80 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/50">
                                            <i class="fa-solid fa-droplet mr-1"></i> Blood: <?= htmlspecialchars($bloodGroup) ?>
                                        </span>
                                        
                                        <div class="w-12 h-12 rounded-full border-2 border-rose-500 p-0.5 overflow-hidden flex-shrink-0 bg-slate-100 dark:bg-slate-700">
                                            <img src="<?= htmlspecialchars($photoUrl) ?>" 
                                                 alt="Photo" 
                                                 class="w-full h-full rounded-full object-cover"
                                                 onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fullName) ?>&background=f43f5e&color=fff';">
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="font-bold text-sm line-clamp-1 mb-0.5">
                                            <?= htmlspecialchars($fullName) ?>
                                        </h3>
                                        <p class="text-[11px] themed-text-muted font-mono">ID: #<?= sprintf('%04d', $child['id']) ?></p>
                                    </div>

                                    <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700/60 flex items-center justify-between text-xs">
                                        <span class="themed-text-muted text-[10px]">
                                            <i class="fa-solid fa-file-medical mr-1 text-indigo-500"></i><?= $child['doc_count'] ?> Documents
                                        </span>
                                        <span class="text-rose-600 dark:text-rose-400 font-bold text-[11px]">Open File <i class="fa-solid fa-chevron-right ml-0.5"></i></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- PAGINATION CONTROLS -->
                        <?php if ($totalPages > 1): ?>
                            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 themed-card p-4 rounded-2xl border shadow-sm mt-6">
                                <div class="text-xs font-semibold themed-text-muted">
                                    Showing <span class="font-bold text-rose-600 dark:text-rose-400"><?= $offset + 1 ?></span> to 
                                    <span class="font-bold text-rose-600 dark:text-rose-400"><?= min($offset + $limit, $totalCount) ?></span> of 
                                    <span class="font-bold text-rose-600 dark:text-rose-400"><?= $totalCount ?></span> records
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?= $page - 1 ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold themed-btn-secondary transition">
                                            <i class="fa-solid fa-chevron-left mr-1"></i> Prev
                                        </a>
                                    <?php else: ?>
                                        <span class="px-3.5 py-1.5 rounded-lg text-xs font-bold opacity-40 cursor-not-allowed border themed-card">
                                            <i class="fa-solid fa-chevron-left mr-1"></i> Prev
                                        </span>
                                    <?php endif; ?>

                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <a href="?page=<?= $i ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $i === $page ? 'bg-rose-600 text-white shadow-md' : 'themed-btn-secondary' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($page < $totalPages): ?>
                                        <a href="?page=<?= $page + 1 ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold themed-btn-secondary transition">
                                            Next <i class="fa-solid fa-chevron-right ml-1"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="px-3.5 py-1.5 rounded-lg text-xs font-bold opacity-40 cursor-not-allowed border themed-card">
                                            Next <i class="fa-solid fa-chevron-right ml-1"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div> <!-- END DIRECTORY VIEW -->

                    <!-- DETAILED INDIVIDUAL MEDICAL RECORD WORKSPACE VIEW -->
                    <div id="healthDetailView" class="hidden space-y-6">
                        
                        <!-- Top Navigation & Action Header -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 themed-card p-5 rounded-2xl border shadow-sm">
                            <div class="flex items-center gap-4">
                                <button onclick="closeHealthDetailView()" class="w-10 h-10 rounded-xl themed-btn-secondary flex items-center justify-center text-sm font-bold transition">
                                    <i class="fa-solid fa-arrow-left"></i>
                                </button>
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-full border-2 border-rose-500 overflow-hidden bg-slate-100 dark:bg-slate-700">
                                        <img id="detailChildPhoto" src="" alt="Child Photo" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <h2 id="detailChildName" class="text-lg font-black tracking-tight"></h2>
                                        <p class="text-xs themed-text-muted font-medium">Child Medical Dossier & Timeline History</p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button onclick="openAddLogModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-2">
                                    <i class="fa-solid fa-plus"></i> Log Checkup / Visit
                                </button>
                                <button onclick="openUploadDocModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-2">
                                    <i class="fa-solid fa-upload"></i> Upload Report
                                </button>
                            </div>
                        </div>

                        <!-- Tab Options -->
                        <div class="flex items-center gap-2 p-1.5 themed-card rounded-2xl border shadow-sm w-fit">
                            <button onclick="switchTab('baselineTab')" id="btn-baselineTab" class="tab-btn active px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-2">
                                <i class="fa-solid fa-notes-medical"></i> Health Profile Baseline
                            </button>
                            <button onclick="switchTab('logsTab')" id="btn-logsTab" class="tab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-2">
                                <i class="fa-solid fa-stethoscope"></i> Checkup Logs & Timeline
                            </button>
                            <button onclick="switchTab('docsTab')" id="btn-docsTab" class="tab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-2">
                                <i class="fa-solid fa-folder-open"></i> Medical Documents
                            </button>
                        </div>

                        <!-- TAB CONTENT 1: BASELINE HEALTH PROFILE -->
                        <div id="baselineTab" class="tab-content">
                            <form id="healthProfileForm" onsubmit="saveHealthProfile(event)" class="themed-card p-6 rounded-2xl border shadow-sm space-y-6">
                                <input type="hidden" id="profileChildId" name="child_id">
                                <input type="hidden" name="action" value="save_health_profile">

                                <h3 class="text-sm font-bold flex items-center gap-2 border-b pb-3 border-slate-200 dark:border-slate-700">
                                    <i class="fa-solid fa-heart-pulse text-rose-500"></i> Medical History & Baseline Information
                                </h3>

                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold mb-1.5">Blood Group</label>
                                        <select id="profileBloodGroup" name="blood_group" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                                            <option value="Unknown">Unknown</option>
                                            <option value="A+">A+</option>
                                            <option value="A-">A-</option>
                                            <option value="B+">B+</option>
                                            <option value="B-">B-</option>
                                            <option value="AB+">AB+</option>
                                            <option value="AB-">AB-</option>
                                            <option value="O+">O+</option>
                                            <option value="O-">O-</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold mb-1.5">Emergency Contact Name</label>
                                        <input type="text" id="profileEmergencyName" name="emergency_contact_name" placeholder="e.g. Dr. Jane Doe" class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold mb-1.5">Emergency Contact Phone</label>
                                        <input type="text" id="profileEmergencyPhone" name="emergency_contact_phone" placeholder="e.g. +254 700 000000" class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold mb-1.5">Known Allergies</label>
                                        <textarea id="profileAllergies" name="allergies" rows="3" placeholder="List food or medical allergies..." class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold mb-1.5">Chronic Conditions / Asthma</label>
                                        <textarea id="profileConditions" name="chronic_conditions" rows="3" placeholder="List long-term medical conditions..." class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold mb-1.5">Regular / Routine Medication</label>
                                        <textarea id="profileMedication" name="regular_medication" rows="3" placeholder="List daily or recurring prescriptions..." class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                                        <i class="fa-solid fa-floppy-disk mr-1"></i> Save Profile Baseline
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- TAB CONTENT 2: CHECKUP LOGS TIMELINE -->
                        <div id="logsTab" class="tab-content hidden space-y-4">
                            <div id="logsContainer" class="space-y-4">
                                <!-- Dynamic checkup log cards injected here via JS -->
                            </div>
                        </div>

                        <!-- TAB CONTENT 3: MEDICAL DOCUMENTS -->
                        <div id="docsTab" class="tab-content hidden">
                            <div class="themed-card p-6 rounded-2xl border shadow-sm space-y-4">
                                <div class="flex items-center justify-between border-b pb-3 border-slate-200 dark:border-slate-700">
                                    <h3 class="text-sm font-bold flex items-center gap-2">
                                        <i class="fa-solid fa-folder-open text-indigo-500"></i> Medical Records & Laboratory Attachments
                                    </h3>
                                    <button onclick="openUploadDocModal()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition">
                                        <i class="fa-solid fa-plus mr-1"></i> Upload File
                                    </button>
                                </div>

                                <div id="docsContainer" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                    <!-- Dynamic uploaded document cards injected here via JS -->
                                </div>
                            </div>
                        </div>

                    </div> <!-- END DETAILED VIEW -->

                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: ADD / EDIT CHECKUP LOG -->
    <div id="logModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="themed-card w-full max-w-xl rounded-2xl border shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between bg-rose-50/50 dark:bg-rose-950/30">
                <h3 id="logModalTitle" class="text-sm font-black text-rose-600 dark:text-rose-400 flex items-center gap-2">
                    <i class="fa-solid fa-notes-medical"></i> Log Clinical Checkup / Medical Visit
                </h3>
                <button onclick="closeLogModal()" class="w-8 h-8 rounded-lg themed-btn-secondary flex items-center justify-center text-xs font-bold">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="healthLogForm" onsubmit="saveHealthLog(event)" class="p-6 overflow-y-auto space-y-4 workspace-scroll">
                <input type="hidden" id="logChildId" name="child_id">
                <input type="hidden" id="logId" name="log_id">
                <input type="hidden" id="logAction" name="action" value="add_health_log">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Record Type</label>
                        <select id="logRecordType" name="record_type" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                            <option value="Checkup">Routine Checkup</option>
                            <option value="Hospital Visit">Hospital Visit</option>
                            <option value="Vaccination">Vaccination</option>
                            <option value="Emergency">Emergency Room</option>
                            <option value="Dental">Dental Checkup</option>
                            <option value="Eye Clinic">Eye Clinic</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Date of Visit *</label>
                        <input type="date" id="logRecordDate" name="record_date" required class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Weight (kg)</label>
                        <input type="number" step="0.1" id="logWeight" name="weight_kg" placeholder="e.g. 18.5" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Height (cm)</label>
                        <input type="number" step="0.1" id="logHeight" name="height_cm" placeholder="e.g. 110" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Temp (°C)</label>
                        <input type="number" step="0.1" id="logTemp" name="temperature_c" placeholder="e.g. 36.6" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Diagnosis / Purpose of Visit *</label>
                    <input type="text" id="logDiagnosis" name="diagnosis_summary" required placeholder="e.g. Mild fever, routine pediatric review" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Prescribed Medication & Dosage</label>
                    <textarea id="logMeds" name="prescribed_meds" rows="2" placeholder="e.g. Paracetamol Syrup 5ml every 8 hours" class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Attending Doctor / Hospital</label>
                        <input type="text" id="logDoctor" name="attending_doctor" placeholder="e.g. Dr. Smith / Taita Taveta Hospital" class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Next Follow-up Appointment</label>
                        <input type="date" id="logNextAppt" name="next_appointment_date" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Additional Notes</label>
                    <textarea id="logNotes" name="notes" rows="2" placeholder="Observations, hospital bill details..." class="w-full themed-input border rounded-xl p-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" onclick="closeLogModal()" class="px-4 py-2 themed-btn-secondary rounded-xl text-xs font-bold transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition">Save Health Log</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: UPLOAD HEALTH DOCUMENT -->
    <div id="docModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="themed-card w-full max-w-md rounded-2xl border shadow-2xl overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between bg-indigo-50/50 dark:bg-indigo-950/30">
                <h3 class="text-sm font-black text-indigo-600 dark:text-indigo-400 flex items-center gap-2">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Upload Medical Document
                </h3>
                <button onclick="closeUploadDocModal()" class="w-8 h-8 rounded-lg themed-btn-secondary flex items-center justify-center text-xs font-bold">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="uploadDocForm" onsubmit="saveDocument(event)" class="p-6 space-y-4">
                <input type="hidden" id="docChildId" name="child_id">
                <input type="hidden" name="action" value="upload_health_doc">

                <div>
                    <label class="block text-xs font-bold mb-1">Document Title *</label>
                    <input type="text" name="document_title" required placeholder="e.g. Lab Blood Test Results" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Document Category</label>
                    <select name="document_category" class="w-full themed-input border rounded-xl p-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="Lab Report">Lab Report</option>
                        <option value="Hospital Invoice / Bill">Hospital Invoice / Bill</option>
                        <option value="Prescription Sheet">Prescription Sheet</option>
                        <option value="Vaccination Card">Vaccination Card</option>
                        <option value="Doctor Clearance">Doctor Clearance</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Select File (PDF, Image, Doc) *</label>
                    <input type="file" name="health_file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.txt" class="w-full themed-input border rounded-xl p-2 text-xs font-bold file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-600 hover:file:bg-indigo-100">
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" onclick="closeUploadDocModal()" class="px-4 py-2 themed-btn-secondary rounded-xl text-xs font-bold transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition">Upload File</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JAVASCRIPT CONTROLLERS -->
    <script>
        let currentActiveChildId = null;

        // Filter cards in Directory View
        function filterHealthCards() {
            const query = document.getElementById('mainHealthSearch').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.health-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                if (name.includes(query)) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            const alertBox = document.getElementById('noHealthAlert');
            if (visibleCount === 0) {
                alertBox.classList.remove('hidden');
            } else {
                alertBox.classList.add('hidden');
            }
        }

        // Open Individual Child Medical Workspace
        function openChildHealthProfile(childId, childName, photoUrl) {
            currentActiveChildId = childId;
            document.getElementById('detailChildName').textContent = childName;
            document.getElementById('detailChildPhoto').src = photoUrl;
            document.getElementById('profileChildId').value = childId;
            document.getElementById('logChildId').value = childId;
            document.getElementById('docChildId').value = childId;

            document.getElementById('healthDirectoryView').classList.add('hidden');
            document.getElementById('healthDetailView').classList.remove('hidden');

            fetchHealthDetails(childId);
        }

        // Close Workspace & Return to Directory View
        function closeHealthDetailView() {
            document.getElementById('healthDetailView').classList.add('hidden');
            document.getElementById('healthDirectoryView').classList.remove('hidden');
            currentActiveChildId = null;
        }

        // Tab Switching Logic
        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

            document.getElementById(tabId).classList.remove('hidden');
            document.getElementById('btn-' + tabId).classList.add('active');
        }

        // Fetch Health Data from Database via AJAX
        function fetchHealthDetails(childId) {
            fetch(`health_records.php?fetch_health_details=1&child_id=${childId}`)
                .then(res => res.json())
                .then(data => {
                    // Populate Baseline Profile
                    if (data.profile) {
                        document.getElementById('profileBloodGroup').value = data.profile.blood_group || 'Unknown';
                        document.getElementById('profileEmergencyName').value = data.profile.emergency_contact_name || '';
                        document.getElementById('profileEmergencyPhone').value = data.profile.emergency_contact_phone || '';
                        document.getElementById('profileAllergies').value = data.profile.allergies || '';
                        document.getElementById('profileConditions').value = data.profile.chronic_conditions || '';
                        document.getElementById('profileMedication').value = data.profile.regular_medication || '';
                    }

                    // Populate Checkup Logs
                    renderLogs(data.logs || []);

                    // Populate Documents
                    renderDocs(data.docs || []);
                })
                .catch(err => {
                    console.error('Error fetching health details:', err);
                });
        }

        // Render Checkup Logs Timeline
        function renderLogs(logs) {
            const container = document.getElementById('logsContainer');
            if (logs.length === 0) {
                container.innerHTML = `
                    <div class="p-8 text-center themed-card rounded-2xl border">
                        <i class="fa-solid fa-notes-medical text-3xl themed-text-muted mb-2"></i>
                        <p class="text-xs font-bold">No health or visit logs found for this child.</p>
                        <button onclick="openAddLogModal()" class="mt-3 px-4 py-2 bg-rose-600 text-white rounded-xl text-xs font-bold">
                            + Log First Visit
                        </button>
                    </div>`;
                return;
            }

            let html = '';
            logs.forEach(log => {
                html += `
                    <div class="themed-card p-5 rounded-2xl border shadow-sm space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 bg-rose-50 dark:bg-rose-950/80 text-rose-600 dark:text-rose-400 font-black text-[10px] rounded-lg border border-rose-200 dark:border-rose-800">
                                    ${log.record_type}
                                </span>
                                <span class="text-xs font-bold"><i class="fa-regular fa-calendar mr-1"></i> ${log.record_date}</span>
                            </div>
                            <button onclick="openEditLogModal(${JSON.stringify(log).replace(/"/g, '&quot;')})" class="text-xs font-bold text-rose-600 hover:underline">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </button>
                        </div>

                        <div>
                            <h4 class="font-bold text-sm text-rose-600 dark:text-rose-400">${log.diagnosis_summary}</h4>
                            ${log.attending_doctor ? `<p class="text-xs themed-text-muted mt-0.5"><i class="fa-solid fa-user-doctor mr-1"></i> Doctor/Clinic: ${log.attending_doctor}</p>` : ''}
                        </div>

                        <div class="grid grid-cols-3 gap-2 py-2 px-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl text-xs font-semibold">
                            <div><span class="themed-text-muted">Weight:</span> ${log.weight_kg ? log.weight_kg + ' kg' : 'N/A'}</div>
                            <div><span class="themed-text-muted">Height:</span> ${log.height_cm ? log.height_cm + ' cm' : 'N/A'}</div>
                            <div><span class="themed-text-muted">Temp:</span> ${log.temperature_c ? log.temperature_c + ' °C' : 'N/A'}</div>
                        </div>

                        ${log.prescribed_meds ? `<div class="text-xs"><span class="font-bold text-rose-500">Prescription:</span> ${log.prescribed_meds}</div>` : ''}
                        ${log.next_appointment_date ? `<div class="text-xs text-emerald-600 font-bold"><i class="fa-regular fa-clock mr-1"></i> Next Appointment: ${log.next_appointment_date}</div>` : ''}
                        ${log.notes ? `<p class="text-xs themed-text-muted italic border-t pt-2 border-slate-200 dark:border-slate-700">${log.notes}</p>` : ''}
                    </div>`;
            });
            container.innerHTML = html;
        }

        // Render Uploaded Documents
        function renderDocs(docs) {
            const container = document.getElementById('docsContainer');
            if (docs.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full p-8 text-center themed-card rounded-2xl border">
                        <i class="fa-solid fa-folder-open text-3xl themed-text-muted mb-2"></i>
                        <p class="text-xs font-bold">No medical documents uploaded yet.</p>
                    </div>`;
                return;
            }

            let html = '';
            docs.forEach(doc => {
                html += `
                    <div class="themed-card p-4 rounded-xl border shadow-sm flex flex-col justify-between">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg flex-shrink-0">
                                <i class="fa-solid fa-file-pdf"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-xs truncate" title="${doc.title}">${doc.title}</h4>
                                <p class="text-[10px] themed-text-muted">${doc.category} • ${doc.size}</p>
                                <p class="text-[10px] themed-text-muted font-mono mt-0.5">${doc.date}</p>
                            </div>
                        </div>
                        <a href="${doc.path}" target="_blank" class="mt-3 w-full py-1.5 bg-indigo-50 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400 text-center rounded-lg text-xs font-bold hover:bg-indigo-100 transition block">
                            View / Download <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                        </a>
                    </div>`;
            });
            container.innerHTML = html;
        }

        // Save Health Profile Baseline
        function saveHealthProfile(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('healthProfileForm'));

            fetch('health_records.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire('Updated!', data.message, 'success');
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }

        // Log Modal Handlers
        function openAddLogModal() {
            document.getElementById('logModalTitle').innerHTML = '<i class="fa-solid fa-notes-medical"></i> Log Clinical Checkup / Medical Visit';
            document.getElementById('logAction').value = 'add_health_log';
            document.getElementById('logId').value = '';
            document.getElementById('healthLogForm').reset();
            document.getElementById('logChildId').value = currentActiveChildId;
            document.getElementById('logRecordDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('logModal').classList.remove('hidden');
        }

        function openEditLogModal(log) {
            document.getElementById('logModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Edit Clinical Checkup Log';
            document.getElementById('logAction').value = 'edit_health_log';
            document.getElementById('logId').value = log.id;
            document.getElementById('logChildId').value = log.child_id;
            document.getElementById('logRecordType').value = log.record_type;
            document.getElementById('logRecordDate').value = log.record_date;
            document.getElementById('logWeight').value = log.weight_kg || '';
            document.getElementById('logHeight').value = log.height_cm || '';
            document.getElementById('logTemp').value = log.temperature_c || '';
            document.getElementById('logDiagnosis').value = log.diagnosis_summary || '';
            document.getElementById('logMeds').value = log.prescribed_meds || '';
            document.getElementById('logDoctor').value = log.attending_doctor || '';
            document.getElementById('logNextAppt').value = log.next_appointment_date || '';
            document.getElementById('logNotes').value = log.notes || '';
            document.getElementById('logModal').classList.remove('hidden');
        }

        function closeLogModal() {
            document.getElementById('logModal').classList.add('hidden');
        }

        function saveHealthLog(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('healthLogForm'));

            fetch('health_records.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    closeLogModal();
                    Swal.fire('Saved!', data.message, 'success');
                    fetchHealthDetails(currentActiveChildId);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }

        // Upload Document Handlers
        function openUploadDocModal() {
            document.getElementById('uploadDocForm').reset();
            document.getElementById('docChildId').value = currentActiveChildId;
            document.getElementById('docModal').classList.remove('hidden');
        }

        function closeUploadDocModal() {
            document.getElementById('docModal').classList.add('hidden');
        }

        function saveDocument(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('uploadDocForm'));

            fetch('health_records.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    closeUploadDocModal();
                    Swal.fire('Uploaded!', data.message, 'success');
                    fetchHealthDetails(currentActiveChildId);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }
    </script>
</body>
</html>