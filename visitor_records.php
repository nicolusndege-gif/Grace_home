<?php
// visitor_records.php
session_start();

// Database Configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'grace_home';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// -------------------------------------------------------------------------
// RESOLVE LOGGED-IN USER'S FIRST NAME FOR AUDITING
// -------------------------------------------------------------------------
$current_editor = 'Staff';

if (!empty($_SESSION['first_name'])) {
    $current_editor = $_SESSION['first_name'];
} elseif (!empty($_SESSION['user_first_name'])) {
    $current_editor = $_SESSION['user_first_name'];
} elseif (!empty($_SESSION['user_id'])) {
    // Fetch directly from users table if user_id session key is present
    try {
        $uStmt = $pdo->prepare("SELECT first_name FROM users WHERE id = ? LIMIT 1");
        $uStmt->execute([$_SESSION['user_id']]);
        $uRow = $uStmt->fetch();
        if ($uRow && !empty($uRow['first_name'])) {
            $current_editor = $uRow['first_name'];
        }
    } catch (Exception $e) {}
} elseif (!empty($_SESSION['email'])) {
    // Fallback: Fetch by session email if stored
    try {
        $uStmt = $pdo->prepare("SELECT first_name FROM users WHERE email = ? LIMIT 1");
        $uStmt->execute([$_SESSION['email']]);
        $uRow = $uStmt->fetch();
        if ($uRow && !empty($uRow['first_name'])) {
            $current_editor = $uRow['first_name'];
        }
    } catch (Exception $e) {}
}

// -------------------------------------------------------------------------
// 1. BACKEND AJAX HANDLERS
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // SAVE NEW VISITOR
    if ($_POST['action'] === 'save_visitor') {
        try {
            $pdo->beginTransaction();

            $visitor_name  = trim($_POST['visitor_name'] ?? '');
            $phone_number  = trim($_POST['phone_number'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $id_number     = trim($_POST['id_number'] ?? '');
            $visit_date    = $_POST['visit_date'] ?? date('Y-m-d');
            $visit_day     = $_POST['visit_day'] ?? date('l');
            $visit_reason  = $_POST['visit_reason'] ?? 'General Tour';
            $brought_items = $_POST['brought_items'] ?? 'No';
            $raw_remarks   = trim($_POST['remarks'] ?? '');

            $child_note = '';
            if ($visit_reason === 'Child Visit' && !empty($_POST['visited_child_name'])) {
                $child_note = "Visited Child: " . trim($_POST['visited_child_name']);
            }

            $remarks = !empty($child_note) ? (!empty($raw_remarks) ? $child_note . " | " . $raw_remarks : $child_note) : $raw_remarks;

            $stmt = $pdo->prepare("
                INSERT INTO visitors (visitor_name, phone_number, email, id_number, visit_date, visit_day, visit_reason, brought_items, remarks) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$visitor_name, $phone_number, $email, $id_number, $visit_date, $visit_day, $visit_reason, $brought_items, $remarks]);
            $visitor_id = $pdo->lastInsertId();

            if (!empty($_POST['guests']) && is_array($_POST['guests'])) {
                $guestStmt = $pdo->prepare("INSERT INTO visitor_guests (visitor_id, guest_name, relationship_or_note, guest_phone) VALUES (?, ?, ?, ?)");
                foreach ($_POST['guests'] as $guest) {
                    $gName  = trim($guest['name'] ?? '');
                    $gNote  = trim($guest['note'] ?? '');
                    $gPhone = trim($guest['phone'] ?? '');
                    if (!empty($gName)) {
                        $guestStmt->execute([$visitor_id, $gName, $gNote, $gPhone]);
                    }
                }
            }

            if ($brought_items === 'Yes' && !empty($_POST['items']) && is_array($_POST['items'])) {
                $itemStmt = $pdo->prepare("INSERT INTO visitor_items (visitor_id, item_category, item_name, quantity, unit) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['items'] as $item) {
                    $cat  = trim($item['category'] ?? 'Other');
                    $name = trim($item['name'] ?? '');
                    $qty  = floatval($item['quantity'] ?? 1);
                    $unit = trim($item['unit'] ?? 'Pcs');

                    if (!empty($name)) {
                        $itemStmt->execute([$visitor_id, $cat, $name, $qty, $unit]);
                    }
                }
            }

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Visitor record saved successfully!']);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to save record: ' . $e->getMessage()]);
            exit;
        }
    }

    // UPDATE EXISTING VISITOR
    if ($_POST['action'] === 'update_visitor') {
        try {
            $pdo->beginTransaction();

            $visitor_id    = intval($_POST['visitor_id'] ?? 0);
            $visitor_name  = trim($_POST['visitor_name'] ?? '');
            $phone_number  = trim($_POST['phone_number'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $id_number     = trim($_POST['id_number'] ?? '');
            $visit_date    = $_POST['visit_date'] ?? date('Y-m-d');
            $visit_day     = $_POST['visit_day'] ?? date('l');
            $visit_reason  = $_POST['visit_reason'] ?? 'General Tour';
            $brought_items = $_POST['brought_items'] ?? 'No';
            $raw_remarks   = trim($_POST['remarks'] ?? '');

            $child_note = '';
            if ($visit_reason === 'Child Visit' && !empty($_POST['visited_child_name'])) {
                $child_note = "Visited Child: " . trim($_POST['visited_child_name']);
            }

            $remarks = !empty($child_note) ? (!empty($raw_remarks) ? $child_note . " | " . $raw_remarks : $child_note) : $raw_remarks;

            $stmt = $pdo->prepare("
                UPDATE visitors 
                SET visitor_name = ?, phone_number = ?, email = ?, id_number = ?, visit_date = ?, visit_day = ?, visit_reason = ?, brought_items = ?, remarks = ?, updated_at = NOW(), updated_by = ? 
                WHERE id = ?
            ");
            $stmt->execute([$visitor_name, $phone_number, $email, $id_number, $visit_date, $visit_day, $visit_reason, $brought_items, $remarks, $current_editor, $visitor_id]);

            // Replace Guests
            $pdo->prepare("DELETE FROM visitor_guests WHERE visitor_id = ?")->execute([$visitor_id]);
            if (!empty($_POST['guests']) && is_array($_POST['guests'])) {
                $guestStmt = $pdo->prepare("INSERT INTO visitor_guests (visitor_id, guest_name, relationship_or_note, guest_phone) VALUES (?, ?, ?, ?)");
                foreach ($_POST['guests'] as $guest) {
                    $gName  = trim($guest['name'] ?? '');
                    $gNote  = trim($guest['note'] ?? '');
                    $gPhone = trim($guest['phone'] ?? '');
                    if (!empty($gName)) {
                        $guestStmt->execute([$visitor_id, $gName, $gNote, $gPhone]);
                    }
                }
            }

            // Replace Items
            $pdo->prepare("DELETE FROM visitor_items WHERE visitor_id = ?")->execute([$visitor_id]);
            if ($brought_items === 'Yes' && !empty($_POST['items']) && is_array($_POST['items'])) {
                $itemStmt = $pdo->prepare("INSERT INTO visitor_items (visitor_id, item_category, item_name, quantity, unit) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['items'] as $item) {
                    $cat  = trim($item['category'] ?? 'Other');
                    $name = trim($item['name'] ?? '');
                    $qty  = floatval($item['quantity'] ?? 1);
                    $unit = trim($item['unit'] ?? 'Pcs');

                    if (!empty($name)) {
                        $itemStmt->execute([$visitor_id, $cat, $name, $qty, $unit]);
                    }
                }
            }

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Visitor record updated successfully!']);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to update record: ' . $e->getMessage()]);
            exit;
        }
    }
}

// -------------------------------------------------------------------------
// 2. DATA RETRIEVAL (FETCH CHILDREN WITH FIRST_NAME, SECOND_NAME, SURNAME)
// -------------------------------------------------------------------------
$childrenList = [];
try {
    $cStmt = $pdo->query("SELECT id, TRIM(CONCAT_WS(' ', first_name, second_name, surname)) AS full_name FROM children ORDER BY first_name ASC");
    $childrenList = $cStmt->fetchAll();
} catch (Exception $e) { $childrenList = []; }

// Fetch All Visitors
$visitorsData = [];
try {
    $sql = "
        SELECT 
            v.*,
            GROUP_CONCAT(DISTINCT CONCAT(g.guest_name, IF(g.guest_phone != '', CONCAT(' [', g.guest_phone, ']'), ''), IF(g.relationship_or_note != '', CONCAT(' (', g.relationship_or_note, ')'), '')) SEPARATOR ', ') AS guest_details,
            GROUP_CONCAT(DISTINCT CONCAT(i.item_name, ' (', i.quantity, ' ', i.unit, ')') SEPARATOR ', ') AS item_details
        FROM visitors v
        LEFT JOIN visitor_guests g ON v.id = g.visitor_id
        LEFT JOIN visitor_items i ON v.id = i.visitor_id
        GROUP BY v.id
        ORDER BY COALESCE(v.updated_at, v.created_at) DESC, v.id DESC
    ";
    $vStmt = $pdo->query($sql);
    $visitorsData = $vStmt->fetchAll();
} catch (Exception $e) { $visitorsData = []; }

foreach ($visitorsData as &$vis) {
    $gStmt = $pdo->prepare("SELECT * FROM visitor_guests WHERE visitor_id = ?");
    $gStmt->execute([$vis['id']]);
    $vis['guests_array'] = $gStmt->fetchAll();

    $iStmt = $pdo->prepare("SELECT * FROM visitor_items WHERE visitor_id = ?");
    $iStmt->execute([$vis['id']]);
    $vis['items_array'] = $iStmt->fetchAll();
}

$itemsList = [];
try {
    $iSql = "
        SELECT i.*, v.visit_date, v.visitor_name, v.phone_number 
        FROM visitor_items i
        JOIN visitors v ON i.visitor_id = v.id
        ORDER BY v.visit_date DESC, i.id DESC
    ";
    $itemsList = $pdo->query($iSql)->fetchAll();
} catch (Exception $e) { $itemsList = []; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Records Management - Grace Home</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --app-bg: #f4f6fa;
            --card-bg: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --shadow-color: rgba(0, 0, 0, 0.04);
            --primary-color: #0000bd;
            --primary-hover: #00008b;
        }

        [data-theme="dark"] {
            --app-bg: #0f172a;
            --card-bg: #1e293b;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --border-color: #334155;
            --shadow-color: rgba(0, 0, 0, 0.2);
        }

        body {
            margin: 0; padding: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background-color: var(--app-bg);
            color: var(--text-primary);
        }

        .app-main-content {
            margin-left: var(--user-sidebar-width, 260px);
            padding: 24px 30px;
            min-height: 100vh;
            background-color: var(--app-bg);
            color: var(--text-primary);
            transition: margin-left 0.3s ease;
            box-sizing: border-box;
        }

        .page-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 24px; flex-wrap: wrap; gap: 16px;
        }

        .header-title {
            margin: 0; font-size: 24px; font-weight: 800; color: var(--text-primary);
            display: flex; align-items: center; gap: 12px;
        }
        .header-title i { color: var(--primary-color); }

        .tab-container {
            display: flex; gap: 10px; border-bottom: 2px solid var(--border-color);
            margin-bottom: 24px; overflow-x: auto;
        }

        .tab-btn {
            padding: 12px 20px; font-size: 14px; font-weight: 700; background: transparent;
            border: none; border-bottom: 3px solid transparent; color: var(--text-secondary);
            cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s ease;
            white-space: nowrap;
        }
        .tab-btn:hover { color: var(--primary-color); }
        .tab-btn.active { color: var(--primary-color); border-bottom-color: var(--primary-color); }

        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.3s ease; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-box {
            background: var(--card-bg); border-radius: 16px; padding: 24px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 20px var(--shadow-color);
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 16px; font-weight: 700; margin-top: 0; margin-bottom: 18px;
            display: flex; align-items: center; gap: 10px; color: var(--text-primary);
            border-bottom: 1px dashed var(--border-color); padding-bottom: 10px;
        }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-label { font-size: 13px; font-weight: 700; color: var(--text-primary); }

        .form-control {
            width: 100%; padding: 11px 14px; border-radius: 10px; border: 1px solid var(--border-color);
            background: var(--app-bg); color: var(--text-primary); font-size: 14px; outline: none;
            transition: border-color 0.2s; box-sizing: border-box;
        }
        .form-control:focus { border-color: var(--primary-color); }

        .search-filter-box {
            margin-bottom: 6px;
            position: relative;
        }
        .search-filter-box input {
            padding-left: 32px;
            background-color: var(--card-bg);
            border: 1px solid var(--primary-color);
        }
        .search-filter-box i {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            font-size: 13px;
        }

        .checkbox-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;
            background: rgba(0, 0, 0, 0.02); padding: 16px; border-radius: 12px; border: 1px solid var(--border-color);
        }

        .checkbox-item {
            display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 600;
            cursor: pointer; user-select: none; color: var(--text-primary);
        }

        .checkbox-item input[type="checkbox"] {
            width: 18px; height: 18px; accent-color: var(--primary-color); cursor: pointer;
        }

        .dynamic-row, .items-dynamic-row {
            display: grid; gap: 10px; align-items: center; margin-bottom: 10px;
            background: rgba(0, 0, 0, 0.02); padding: 10px; border-radius: 10px;
        }
        .dynamic-row { grid-template-columns: 1fr 1fr 1fr 40px; }
        .items-dynamic-row { grid-template-columns: 1.5fr 2fr 1fr 1fr 40px; }

        .btn-icon-danger {
            width: 38px; height: 38px; background: rgba(239, 68, 68, 0.1); color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 8px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; transition: all 0.2s;
        }
        .btn-icon-danger:hover { background: #ef4444; color: #fff; }

        .btn-secondary-outline {
            background: transparent; border: 1px dashed var(--primary-color); color: var(--primary-color);
            padding: 10px 16px; border-radius: 10px; font-weight: 700; font-size: 13px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;
        }
        .btn-secondary-outline:hover { background: rgba(0, 0, 189, 0.08); }

        .btn-primary-submit {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
            color: #ffffff; border: none; padding: 12px 24px; border-radius: 12px;
            font-weight: 700; font-size: 14px; cursor: pointer; display: inline-flex;
            align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(0, 0, 189, 0.3);
            transition: all 0.2s ease; text-decoration: none;
        }

        .table-responsive { width: 100%; overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
        .data-table th { background: rgba(0, 0, 0, 0.03); padding: 14px 16px; font-weight: 700; color: var(--text-secondary); border-bottom: 2px solid var(--border-color); white-space: nowrap; }
        .data-table td { padding: 14px 16px; border-bottom: 1px solid var(--border-color); vertical-align: middle; color: var(--text-primary); }

        .clickable-row { cursor: pointer; transition: background 0.2s; }
        .clickable-row:hover { background: rgba(0, 0, 189, 0.04) !important; }

        .badge { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-block; }
        .badge-success { background: rgba(34, 197, 94, 0.15); color: #16a34a; }
        .badge-info { background: rgba(59, 130, 246, 0.15); color: #2563eb; }
        .badge-warning { background: rgba(245, 158, 11, 0.15); color: #d97706; }
        .badge-secondary { background: rgba(100, 116, 139, 0.15); color: #64748b; }

        .btn-edit-sm {
            padding: 6px 12px; background: rgba(0, 0, 189, 0.1); color: var(--primary-color);
            border: 1px solid rgba(0, 0, 189, 0.3); border-radius: 8px; cursor: pointer;
            font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 5px;
        }
        .btn-edit-sm:hover { background: var(--primary-color); color: #fff; }

        .swal-custom-popup { font-family: system-ui, sans-serif !important; border-radius: 16px !important; text-align: left !important; }
        .visitor-pop-card { text-align: left; font-size: 14px; color: #334155; }
        .visitor-pop-card .pop-section { margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
        .visitor-pop-card h4 { margin: 0 0 8px 0; color: #0000bd; font-size: 15px; display: flex; align-items: center; gap: 8px; }
        .visitor-pop-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 13px; }
        .visitor-pop-grid p { margin: 0; }
        .audit-box { background: #f8fafc; padding: 10px; border-radius: 8px; font-size: 12px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>

    <?php if (file_exists('usernavbar.php')) include_once 'usernavbar.php'; ?>
    <?php if (file_exists('usersidebar.php')) include_once 'usersidebar.php'; ?>

    <main class="app-main-content">
        
        <div class="page-header">
            <h1 class="header-title">
                <i class="fa-solid fa-clipboard-user"></i> Visitor Records Management
            </h1>
        </div>

        <div class="tab-container">
            <button class="tab-btn active" onclick="switchTab('new-record-tab', this)">
                <i class="fa-solid fa-user-plus"></i> Record New Visit
            </button>
            <button class="tab-btn" onclick="switchTab('all-visitors-tab', this)">
                <i class="fa-solid fa-list-check"></i> All Visitors Log (<?= count($visitorsData) ?>)
            </button>
            <button class="tab-btn" onclick="switchTab('items-log-tab', this)">
                <i class="fa-solid fa-boxes-packing"></i> Donated Items Log (<?= count($itemsList) ?>)
            </button>
            <button class="tab-btn" onclick="switchTab('print-documents-tab', this)">
                <i class="fa-solid fa-print"></i> Generate &amp; Print Document
            </button>
        </div>

        <!-- TAB 1: RECORD NEW VISIT FORM -->
        <div id="new-record-tab" class="tab-content active">
            <form id="visitorForm">
                <input type="hidden" name="action" value="save_visitor">

                <div class="card-box">
                    <h3 class="card-title"><i class="fa-solid fa-id-card"></i> 1. Primary Visitor Details</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="visitor_name" class="form-control" placeholder="e.g. Nicolus Ndege" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone_number" class="form-control" placeholder="e.g. +254 712 345 678" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address (Optional)</label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. john@example.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">National ID / Passport No.</label>
                            <input type="text" name="id_number" class="form-control" placeholder="e.g. 12345678">
                        </div>
                    </div>
                </div>

                <div class="card-box">
                    <h3 class="card-title"><i class="fa-solid fa-calendar-day"></i> 2. Visit Date &amp; Reason</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Date of Visit *</label>
                            <input type="date" id="visit_date" name="visit_date" class="form-control" value="<?= date('Y-m-d') ?>" onchange="updateDayField()" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Day of Visit (Autofilled)</label>
                            <input type="text" id="visit_day" name="visit_day" class="form-control" value="<?= date('l') ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Reason for Visit *</label>
                            <select name="visit_reason" id="visit_reason" class="form-control" onchange="checkReasonTrigger()" required>
                                <option value="Donation/Item Delivery">Donation / Item Delivery</option>
                                <option value="Child Visit">Child Visit</option>
                                <option value="Official Business">Official Business</option>
                                <option value="General Tour">General Tour</option>
                                <option value="Volunteering">Volunteering</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- CHILD VISIT DROPDOWN WITH LIVE SEARCH FILTER -->
                        <div class="form-group" id="visitedChildContainer" style="display: none;">
                            <label class="form-label">Select Child Being Visited *</label>
                            <div class="search-filter-box">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" id="childSearchFilter" class="form-control" placeholder="Type child's name to filter dropdown..." onkeyup="filterChildrenOptions(this.value, 'visited_child_name')">
                            </div>
                            <select name="visited_child_name" id="visited_child_name" class="form-control">
                                <option value="">-- Choose Child --</option>
                                <?php foreach ($childrenList as $child): ?>
                                    <option value="<?= htmlspecialchars($child['full_name']) ?>"><?= htmlspecialchars($child['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Did the Visitor Bring Items/Donations? *</label>
                            <select name="brought_items" id="brought_items" class="form-control" onchange="toggleItemsCard()">
                                <option value="Yes">Yes</option>
                                <option value="No" selected>No</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Additional Remarks / Comments</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Any additional notes..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="card-box">
                    <h3 class="card-title"><i class="fa-solid fa-users"></i> 3. Accompanying Persons / Guests</h3>
                    <div id="guestsContainer"></div>
                    <button type="button" class="btn-secondary-outline" onclick="addGuestRow()">
                        <i class="fa-solid fa-plus"></i> Add Accompanying Person
                    </button>
                </div>

                <div class="card-box" id="itemsBroughtCard" style="display: none;">
                    <h3 class="card-title"><i class="fa-solid fa-box-open"></i> 4. Items &amp; Donations Brought</h3>
                    <div id="itemsContainer"></div>
                    <button type="button" class="btn-secondary-outline" onclick="addItemRow()">
                        <i class="fa-solid fa-plus"></i> Add Item Brought
                    </button>
                </div>

                <div style="text-align: right; margin-top: 20px;">
                    <button type="submit" id="saveVisitorBtn" class="btn-primary-submit">
                        <i class="fa-solid fa-floppy-disk"></i> Save Visitor Record
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: ALL VISITORS LOG -->
        <div id="all-visitors-tab" class="tab-content">
            <div class="card-box">
                <h3 class="card-title"><i class="fa-solid fa-list"></i> Recorded Visitors Log</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>S/No.</th>
                                <th>Date &amp; Day</th>
                                <th>Visitor Name</th>
                                <th>Contact</th>
                                <th>Reason</th>
                                <th>Guests &amp; Phone Numbers</th>
                                <th>Items</th>
                                <th>Last Edited</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($visitorsData)): ?>
                                <tr><td colspan="9" style="text-align: center;">No visitor records found.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($visitorsData as $v): ?>
                                    <tr class="clickable-row" onclick="viewVisitorDetails(<?= $v['id'] ?>)">
                                        <td><strong><?= $sno++ ?></strong></td>
                                        <td><strong><?= htmlspecialchars($v['visit_date']) ?></strong><br><small style="color: var(--text-secondary);"><?= htmlspecialchars($v['visit_day']) ?></small></td>
                                        <td>
                                            <strong><?= htmlspecialchars($v['visitor_name']) ?></strong>
                                            <?php if(!empty($v['updated_at'])): ?>
                                                <span class="badge badge-warning" style="font-size: 9px; margin-left: 4px;">Edited</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($v['phone_number']) ?></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($v['visit_reason']) ?></span></td>
                                        <td><?= !empty($v['guest_details']) ? htmlspecialchars($v['guest_details']) : '<span class="badge badge-secondary">None</span>' ?></td>
                                        <td><?= ($v['brought_items'] === 'Yes') ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>' ?></td>
                                        <td>
                                            <?php if (!empty($v['updated_at'])): ?>
                                                <small style="display:block; font-weight: 700;"><?= date('d M Y, H:i', strtotime($v['updated_at'])) ?></small>
                                                <small style="color: var(--text-secondary);">By <?= htmlspecialchars($v['updated_by'] ?? 'Staff') ?></small>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td onclick="event.stopPropagation()">
                                            <button type="button" class="btn-edit-sm" onclick="openEditVisitorModal(<?= $v['id'] ?>)">
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: DONATED ITEMS LOG -->
        <div id="items-log-tab" class="tab-content">
            <div class="card-box">
                <h3 class="card-title"><i class="fa-solid fa-gift"></i> Items &amp; Donations Log</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>S/No.</th>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Item Description</th>
                                <th>Quantity</th>
                                <th>Brought By</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($itemsList)): ?>
                                <tr><td colspan="7" style="text-align: center;">No donations logged yet.</td></tr>
                            <?php else: ?>
                                <?php $itemSno = 1; foreach ($itemsList as $item): ?>
                                    <tr>
                                        <td><strong><?= $itemSno++ ?></strong></td>
                                        <td><?= htmlspecialchars($item['visit_date']) ?></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($item['item_category']) ?></span></td>
                                        <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                                        <td><strong><?= htmlspecialchars($item['quantity']) ?></strong> <?= htmlspecialchars($item['unit']) ?></td>
                                        <td><?= htmlspecialchars($item['visitor_name']) ?></td>
                                        <td><?= htmlspecialchars($item['phone_number']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: PRINT DOCUMENT GENERATOR WITH COLUMN SELECTION -->
        <div id="print-documents-tab" class="tab-content">
            <div class="card-box">
                <h3 class="card-title"><i class="fa-solid fa-sliders"></i> Custom Document Filters &amp; Columns Selection</h3>
                
                <div class="form-grid" style="margin-bottom: 20px;">
                    <div class="form-group">
                        <label class="form-label">Date Filter Preset</label>
                        <select id="filterPreset" class="form-control" onchange="applyDatePreset(this.value)">
                            <option value="all">All Dates</option>
                            <option value="today">Today</option>
                            <option value="this_month">This Month</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" id="filterStartDate" class="form-control" onchange="generateDocumentPreview()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" id="filterEndDate" class="form-control" onchange="generateDocumentPreview()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Filter by Reason</label>
                        <select id="filterReason" class="form-control" onchange="generateDocumentPreview()">
                            <option value="">All Reasons</option>
                            <option value="Donation/Item Delivery">Donation / Item Delivery</option>
                            <option value="Child Visit">Child Visit</option>
                            <option value="Official Business">Official Business</option>
                            <option value="General Tour">General Tour</option>
                            <option value="Volunteering">Volunteering</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Search Visitor Name/Phone</label>
                        <input type="text" id="filterSearch" class="form-control" placeholder="Search name or phone..." onkeyup="generateDocumentPreview()">
                    </div>
                </div>

                <div class="form-group full-width" style="margin-bottom: 15px;">
                    <label class="form-label" style="margin-bottom: 8px;">Select Columns to Include in Printed Document:</label>
                    <div class="checkbox-grid">
                        <label class="checkbox-item"><input type="checkbox" id="col_sno" checked onchange="generateDocumentPreview()"> S/No.</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_date" checked onchange="generateDocumentPreview()"> Date &amp; Day</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_name" checked onchange="generateDocumentPreview()"> Visitor Name</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_id" checked onchange="generateDocumentPreview()"> ID/Passport No.</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_contact" checked onchange="generateDocumentPreview()"> Contact Phone</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_reason" checked onchange="generateDocumentPreview()"> Reason</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_guests" checked onchange="generateDocumentPreview()"> Guests</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_items" checked onchange="generateDocumentPreview()"> Donated Items</label>
                        <label class="checkbox-item"><input type="checkbox" id="col_remarks" checked onchange="generateDocumentPreview()"> Remarks</label>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn-secondary-outline" onclick="generateDocumentPreview()">
                        <i class="fa-solid fa-arrows-rotate"></i> Refresh Preview
                    </button>
                    <button type="button" class="btn-primary-submit" onclick="goToPrintPage()">
                        <i class="fa-solid fa-print"></i> Print Document
                    </button>
                </div>
            </div>

            <div class="card-box">
                <h3 class="card-title"><i class="fa-solid fa-file-invoice"></i> Live Printable Document Preview</h3>
                <div id="printDocumentPreviewArea"></div>
            </div>
        </div>

    </main>

    <script>
        const allVisitorsData = <?= json_encode($visitorsData) ?>;
        const childrenListJS = <?= json_encode($childrenList) ?>;
        let guestIndex = 100;
        let itemIndex = 100;

        function updateDayField() {
            const dateInput = document.getElementById('visit_date').value;
            if (dateInput) {
                const dateObj = new Date(dateInput);
                const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                document.getElementById('visit_day').value = days[dateObj.getUTCDay()];
            }
        }

        function switchTab(tabId, btnElement) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            btnElement.classList.add('active');

            if(tabId === 'print-documents-tab') {
                generateDocumentPreview();
            }
        }

        // AUTO-FILTER CHILDREN DROPDOWN OPTIONS AS USER TYPES
        function filterChildrenOptions(searchTerm, selectId) {
            const selectEl = document.getElementById(selectId);
            if (!selectEl) return;

            const term = searchTerm.toLowerCase().trim();
            const options = selectEl.options;

            for (let i = 0; i < options.length; i++) {
                if (options[i].value === "") continue; // keep header option
                const name = options[i].text.toLowerCase();
                if (name.includes(term)) {
                    options[i].style.display = "";
                } else {
                    options[i].style.display = "none";
                }
            }

            // Auto-select first matching visible option if search term is provided
            if (term !== "") {
                for (let i = 0; i < options.length; i++) {
                    if (options[i].value !== "" && options[i].style.display !== "none") {
                        selectEl.selectedIndex = i;
                        break;
                    }
                }
            }
        }

        function addGuestRow(containerId = 'guestsContainer', gName = '', gPhone = '', gNote = '') {
            const container = document.getElementById(containerId);
            const row = document.createElement('div');
            row.className = 'dynamic-row';
            row.id = `guest_row_${guestIndex}`;
            row.innerHTML = `
                <input type="text" name="guests[${guestIndex}][name]" class="form-control" value="${gName}" placeholder="Guest Full Name" required>
                <input type="tel" name="guests[${guestIndex}][phone]" class="form-control" value="${gPhone}" placeholder="Guest Phone Number">
                <input type="text" name="guests[${guestIndex}][note]" class="form-control" value="${gNote}" placeholder="Role / Relationship">
                <button type="button" class="btn-icon-danger" onclick="removeRow('guest_row_${guestIndex}')"><i class="fa-solid fa-xmark"></i></button>
            `;
            container.appendChild(row);
            guestIndex++;
        }

        function addItemRow(containerId = 'itemsContainer', cat = 'Foodstuff', name = '', qty = '1', unit = 'Pcs') {
            const container = document.getElementById(containerId);
            const row = document.createElement('div');
            row.className = 'items-dynamic-row';
            row.id = `item_row_${itemIndex}`;
            row.innerHTML = `
                <select name="items[${itemIndex}][category]" class="form-control">
                    <option value="Foodstuff" ${cat === 'Foodstuff' ? 'selected' : ''}>Foodstuff</option>
                    <option value="Clothing & Shoes" ${cat === 'Clothing & Shoes' ? 'selected' : ''}>Clothing & Shoes</option>
                    <option value="School Supplies" ${cat === 'School Supplies' ? 'selected' : ''}>School Supplies</option>
                    <option value="Hygiene & Cleaning" ${cat === 'Hygiene & Cleaning' ? 'selected' : ''}>Hygiene & Cleaning</option>
                    <option value="Financial / Cash" ${cat === 'Financial / Cash' ? 'selected' : ''}>Financial / Cash</option>
                    <option value="Other" ${cat === 'Other' ? 'selected' : ''}>Other</option>
                </select>
                <input type="text" name="items[${itemIndex}][name]" class="form-control" value="${name}" placeholder="Item Name" required>
                <input type="number" step="0.01" name="items[${itemIndex}][quantity]" class="form-control" value="${qty}" placeholder="Qty" required>
                <input type="text" name="items[${itemIndex}][unit]" class="form-control" value="${unit}" placeholder="Unit">
                <button type="button" class="btn-icon-danger" onclick="removeRow('item_row_${itemIndex}')"><i class="fa-solid fa-xmark"></i></button>
            `;
            container.appendChild(row);
            itemIndex++;
        }

        function removeRow(id) {
            const el = document.getElementById(id);
            if(el) el.remove();
        }

        function checkReasonTrigger() {
            const reason = document.getElementById('visit_reason').value;
            const childContainer = document.getElementById('visitedChildContainer');
            const childSelect = document.getElementById('visited_child_name');

            if (reason === 'Donation/Item Delivery') document.getElementById('brought_items').value = 'Yes';

            if (reason === 'Child Visit') {
                childContainer.style.display = 'flex';
                childSelect.setAttribute('required', 'required');
            } else {
                childContainer.style.display = 'none';
                childSelect.removeAttribute('required');
                childSelect.value = '';
            }
            toggleItemsCard();
        }

        function toggleItemsCard() {
            const card = document.getElementById('itemsBroughtCard');
            if (document.getElementById('brought_items').value === 'Yes') {
                card.style.display = 'block';
                if (document.getElementById('itemsContainer').children.length === 0) addItemRow();
            } else {
                card.style.display = 'none';
            }
        }

        // --- POPUP CARD MODAL ---
        function viewVisitorDetails(visitorId) {
            const visitor = allVisitorsData.find(v => parseInt(v.id) === parseInt(visitorId));
            if (!visitor) return;

            let guestsHtml = '<em>No accompanying guests recorded.</em>';
            if (visitor.guests_array && visitor.guests_array.length > 0) {
                guestsHtml = '<ul style="padding-left: 18px; margin: 5px 0;">' + 
                    visitor.guests_array.map(g => `<li><strong>${g.guest_name}</strong> ${g.guest_phone ? '['+g.guest_phone+']' : ''} ${g.relationship_or_note ? '<i>('+g.relationship_or_note+')</i>' : ''}</li>`).join('') +
                    '</ul>';
            }

            let itemsHtml = '<em>No items or donations recorded.</em>';
            if (visitor.items_array && visitor.items_array.length > 0) {
                itemsHtml = '<ul style="padding-left: 18px; margin: 5px 0;">' + 
                    visitor.items_array.map(i => `<li><strong>${i.item_name}</strong> - ${i.quantity} ${i.unit} <span class="badge badge-info">${i.item_category}</span></li>`).join('') +
                    '</ul>';
            }

            let auditHtml = visitor.updated_at 
                ? `<div class="audit-box"><i class="fa-solid fa-clock-rotate-left"></i> <strong>Last Edited:</strong> ${visitor.updated_at} by <strong>${visitor.updated_by || 'Staff'}</strong></div>`
                : `<div class="audit-box"><i class="fa-solid fa-circle-info"></i> <strong>Created:</strong> ${visitor.created_at || 'Original Entry'}</div>`;

            Swal.fire({
                title: `<i class="fa-solid fa-address-card" style="color:#0000bd;"></i> ${visitor.visitor_name}`,
                html: `
                    <div class="visitor-pop-card">
                        <div class="pop-section">
                            <h4><i class="fa-solid fa-user"></i> Primary Information</h4>
                            <div class="visitor-pop-grid">
                                <p><strong>Phone:</strong> ${visitor.phone_number}</p>
                                <p><strong>Email:</strong> ${visitor.email || 'N/A'}</p>
                                <p><strong>ID/Passport:</strong> ${visitor.id_number || 'N/A'}</p>
                                <p><strong>Visit Date:</strong> ${visitor.visit_date} (${visitor.visit_day})</p>
                                <p><strong>Reason:</strong> ${visitor.visit_reason}</p>
                            </div>
                        </div>

                        <div class="pop-section">
                            <h4><i class="fa-solid fa-users"></i> Accompanying Guests</h4>
                            ${guestsHtml}
                        </div>

                        <div class="pop-section">
                            <h4><i class="fa-solid fa-box-open"></i> Donated / Brought Items</h4>
                            ${itemsHtml}
                        </div>

                        <div class="pop-section" style="border:none;">
                            <h4><i class="fa-solid fa-note-sticky"></i> Remarks</h4>
                            <p style="margin:0;">${visitor.remarks || 'No additional notes.'}</p>
                        </div>

                        ${auditHtml}
                    </div>
                `,
                width: '600px',
                customClass: { popup: 'swal-custom-popup' },
                showCloseButton: true,
                confirmButtonColor: '#0000bd',
                confirmButtonText: 'Close'
            });
        }

        // --- EDIT VISITOR MODAL ---
        function openEditVisitorModal(visitorId) {
            const visitor = allVisitorsData.find(v => parseInt(v.id) === parseInt(visitorId));
            if (!visitor) return;

            Swal.fire({
                title: `Edit Visitor: ${visitor.visitor_name}`,
                html: `
                    <form id="editVisitorForm" style="text-align:left; font-size:13px; max-height:70vh; overflow-y:auto; padding-right:5px;">
                        <input type="hidden" name="action" value="update_visitor">
                        <input type="hidden" name="visitor_id" value="${visitor.id}">

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="visitor_name" class="form-control" value="${visitor.visitor_name}" required>
                        </div>

                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:12px;">
                            <div>
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone_number" class="form-control" value="${visitor.phone_number}" required>
                            </div>
                            <div>
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="${visitor.email || ''}">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:12px;">
                            <div>
                                <label class="form-label">ID Number</label>
                                <input type="text" name="id_number" class="form-control" value="${visitor.id_number || ''}">
                            </div>
                            <div>
                                <label class="form-label">Visit Date *</label>
                                <input type="date" name="visit_date" class="form-control" value="${visitor.visit_date}" required>
                            </div>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Reason *</label>
                            <select name="visit_reason" class="form-control" required>
                                <option value="Donation/Item Delivery" ${visitor.visit_reason === 'Donation/Item Delivery' ? 'selected' : ''}>Donation / Item Delivery</option>
                                <option value="Child Visit" ${visitor.visit_reason === 'Child Visit' ? 'selected' : ''}>Child Visit</option>
                                <option value="Official Business" ${visitor.visit_reason === 'Official Business' ? 'selected' : ''}>Official Business</option>
                                <option value="General Tour" ${visitor.visit_reason === 'General Tour' ? 'selected' : ''}>General Tour</option>
                                <option value="Volunteering" ${visitor.visit_reason === 'Volunteering' ? 'selected' : ''}>Volunteering</option>
                                <option value="Other" ${visitor.visit_reason === 'Other' ? 'selected' : ''}>Other</option>
                            </select>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Did Brought Items?</label>
                            <select name="brought_items" id="edit_brought_items" class="form-control">
                                <option value="Yes" ${visitor.brought_items === 'Yes' ? 'selected' : ''}>Yes</option>
                                <option value="No" ${visitor.brought_items === 'No' ? 'selected' : ''}>No</option>
                            </select>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Accompanying Guests</label>
                            <div id="editGuestsContainer"></div>
                            <button type="button" class="btn-secondary-outline" style="margin-top:5px;" onclick="addGuestRow('editGuestsContainer')">+ Add Guest</button>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Items Brought</label>
                            <div id="editItemsContainer"></div>
                            <button type="button" class="btn-secondary-outline" style="margin-top:5px;" onclick="addItemRow('editItemsContainer')">+ Add Item</button>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2">${visitor.remarks || ''}</textarea>
                        </div>
                    </form>
                `,
                width: '650px',
                showCancelButton: true,
                confirmButtonText: 'Save Changes',
                confirmButtonColor: '#0000bd',
                didOpen: () => {
                    if (visitor.guests_array) {
                        visitor.guests_array.forEach(g => {
                            addGuestRow('editGuestsContainer', g.guest_name, g.guest_phone, g.relationship_or_note);
                        });
                    }
                    if (visitor.items_array) {
                        visitor.items_array.forEach(i => {
                            addItemRow('editItemsContainer', i.item_category, i.item_name, i.quantity, i.unit);
                        });
                    }
                },
                preConfirm: () => {
                    const editForm = document.getElementById('editVisitorForm');
                    const formData = new FormData(editForm);

                    return fetch('visitor_records.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status !== 'success') {
                            throw new Error(data.message || 'Failed to update record');
                        }
                        return data;
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Request failed: ${error}`);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: 'Visitor record updated successfully.',
                        confirmButtonColor: '#0000bd'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            });
        }

        // --- NEW VISITOR FORM SUBMISSION ---
        document.addEventListener('DOMContentLoaded', function() {
            const visitorForm = document.getElementById('visitorForm');
            if (visitorForm) {
                visitorForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    Swal.fire({
                        title: 'Saving Visitor Log...',
                        text: 'Please wait while we store the record.',
                        icon: 'info',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    const formData = new FormData(this);

                    fetch('visitor_records.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: data.message,
                                confirmButtonColor: '#0000bd'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Saving Failed',
                                text: data.message || 'An error occurred.',
                                confirmButtonColor: '#ef4444'
                            });
                        }
                    })
                    .catch(err => {
                        Swal.fire({
                            icon: 'error',
                            title: 'System Error',
                            text: 'Failed to complete request: ' + err,
                            confirmButtonColor: '#ef4444'
                        });
                    });
                });
            }
        });

        function applyDatePreset(val) {
            const startInput = document.getElementById('filterStartDate');
            const endInput = document.getElementById('filterEndDate');
            const today = new Date().toISOString().split('T')[0];

            if (val === 'today') {
                startInput.value = today;
                endInput.value = today;
            } else if (val === 'this_month') {
                const date = new Date();
                startInput.value = new Date(date.getFullYear(), date.getMonth(), 1).toISOString().split('T')[0];
                endInput.value = today;
            } else {
                startInput.value = '';
                endInput.value = '';
            }
            generateDocumentPreview();
        }

        // --- PRINT PREVIEW BUILDER ---
        function generateDocumentPreview() {
            const startDate = document.getElementById('filterStartDate').value;
            const endDate = document.getElementById('filterEndDate').value;
            const reasonFilter = document.getElementById('filterReason').value;
            const searchFilter = document.getElementById('filterSearch').value.toLowerCase();

            const filtered = allVisitorsData.filter(item => {
                if (startDate && item.visit_date < startDate) return false;
                if (endDate && item.visit_date > endDate) return false;
                if (reasonFilter && item.visit_reason !== reasonFilter) return false;
                if (searchFilter && !item.visitor_name.toLowerCase().includes(searchFilter) && !item.phone_number.includes(searchFilter)) return false;
                return true;
            });

            const showSno = document.getElementById('col_sno').checked;
            const showDate = document.getElementById('col_date').checked;
            const showName = document.getElementById('col_name').checked;
            const showId = document.getElementById('col_id').checked;
            const showContact = document.getElementById('col_contact').checked;
            const showReason = document.getElementById('col_reason').checked;
            const showGuests = document.getElementById('col_guests').checked;
            const showItems = document.getElementById('col_items').checked;
            const showRemarks = document.getElementById('col_remarks').checked;

            let html = `
                <div style="text-align: center; border-bottom: 2px solid #0000bd; padding-bottom: 14px; margin-bottom: 20px;">
                    <h2 style="margin: 0; color: #0000bd; font-size: 22px;">GRACE HOME</h2>
                    <h4 style="margin: 4px 0 0 0; color: #475569; font-size: 14px;">OFFICIAL VISITORS REPORT</h4>
                    <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748b;">Generated On: ${new Date().toLocaleString()}</p>
                </div>
                <table class="data-table" style="border: 1px solid #cbd5e1;">
                    <thead>
                        <tr style="background: #f1f5f9;">
                            ${showSno ? '<th>S/No.</th>' : ''}
                            ${showDate ? '<th>Date & Day</th>' : ''}
                            ${showName ? '<th>Visitor Name</th>' : ''}
                            ${showId ? '<th>ID Number</th>' : ''}
                            ${showContact ? '<th>Contact Phone</th>' : ''}
                            ${showReason ? '<th>Reason</th>' : ''}
                            ${showGuests ? '<th>Accompanying Persons</th>' : ''}
                            ${showItems ? '<th>Donated Items</th>' : ''}
                            ${showRemarks ? '<th>Remarks</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
            `;

            if (filtered.length === 0) {
                html += `<tr><td colspan="9" style="text-align:center; padding: 20px;">No matching records found.</td></tr>`;
            } else {
                filtered.forEach((row, idx) => {
                    html += `
                        <tr>
                            ${showSno ? `<td><strong>${idx + 1}</strong></td>` : ''}
                            ${showDate ? `<td><strong>${row.visit_date}</strong><br><small>${row.visit_day}</small></td>` : ''}
                            ${showName ? `<td><strong>${row.visitor_name}</strong></td>` : ''}
                            ${showId ? `<td>${row.id_number || 'N/A'}</td>` : ''}
                            ${showContact ? `<td>${row.phone_number}</td>` : ''}
                            ${showReason ? `<td>${row.visit_reason}</td>` : ''}
                            ${showGuests ? `<td>${row.guest_details || 'None'}</td>` : ''}
                            ${showItems ? `<td>${row.item_details || 'None'}</td>` : ''}
                            ${showRemarks ? `<td>${row.remarks || '-'}</td>` : ''}
                        </tr>
                    `;
                });
            }

            html += `</tbody></table>`;
            document.getElementById('printDocumentPreviewArea').innerHTML = html;
        }

        function goToPrintPage() {
            const start = document.getElementById('filterStartDate').value;
            const end = document.getElementById('filterEndDate').value;
            const reason = document.getElementById('filterReason').value;
            const search = document.getElementById('filterSearch').value;

            const cols = {
                sno: document.getElementById('col_sno').checked ? 1 : 0,
                date: document.getElementById('col_date').checked ? 1 : 0,
                name: document.getElementById('col_name').checked ? 1 : 0,
                id: document.getElementById('col_id').checked ? 1 : 0,
                contact: document.getElementById('col_contact').checked ? 1 : 0,
                reason: document.getElementById('col_reason').checked ? 1 : 0,
                guests: document.getElementById('col_guests').checked ? 1 : 0,
                items: document.getElementById('col_items').checked ? 1 : 0,
                remarks: document.getElementById('col_remarks').checked ? 1 : 0
            };

            const queryParams = new URLSearchParams({
                start_date: start,
                end_date: end,
                reason: reason,
                search: search,
                ...cols
            });

            window.location.href = 'printvisitors.php?' + queryParams.toString();
        }
    </script>
</body>
</html>