<?php
// Start session safely before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ---------------------------------------------------------------------
// 1. Database Connection Configuration
// ---------------------------------------------------------------------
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
    die("
        <div style='font-family: Arial, sans-serif; padding: 30px; max-width: 600px; margin: 50px auto; border: 1px solid #feb2b2; background-color: #fff5f5; border-radius: 8px;'>
            <h2 style='color: #c53030; margin-top: 0;'>Database Connection Error</h2>
            <p style='color: #4a5568;'>Could not connect to database <strong>" . htmlspecialchars($db_name) . "</strong>.</p>
            <p style='color: #742a2a; font-family: monospace; background: #fed7d7; padding: 10px; border-radius: 4px; font-size: 13px;'>" . htmlspecialchars($e->getMessage()) . "</p>
        </div>
    ");
}

// ---------------------------------------------------------------------
// 2. POST Request Handlers
// ---------------------------------------------------------------------
$flash_message = null;
$flash_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. Add New Store Dynamically
    if (isset($_POST['action']) && $_POST['action'] === 'add_store') {
        $store_name = trim($_POST['store_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $store_code = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $store_name));

        if (!empty($store_name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO stores (store_code, store_name, description) VALUES (?, ?, ?)");
                $stmt->execute([$store_code, $store_name, $description]);
                $new_store_id = $pdo->lastInsertId();
                header("Location: store_graphs.php?store_id=" . $new_store_id . "&msg=store_added");
                exit;
            } catch (PDOException $e) {
                $flash_message = "A store with this name or code already exists!";
                $flash_type = "error";
            }
        } else {
            $flash_message = "Store name cannot be empty.";
            $flash_type = "error";
        }
    }

    // B. Add New Item to Current Store
    if (isset($_POST['action']) && $_POST['action'] === 'add_item') {
        $store_id = intval($_POST['store_id']);
        $item_name = trim($_POST['item_name']);
        $category = trim($_POST['category']);
        $unit = trim($_POST['unit']);
        $initial_stock = floatval($_POST['initial_stock']);
        $min_threshold = floatval($_POST['min_threshold']);

        if ($store_id > 0 && !empty($item_name)) {
            $pdo->beginTransaction();
            try {
                // Insert Item
                $stmt = $pdo->prepare("INSERT INTO store_items (store_id, item_name, category, unit, current_stock, min_threshold) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$store_id, $item_name, $category, $unit, $initial_stock, $min_threshold]);
                $item_id = $pdo->lastInsertId();

                // Log Initial Stock Transaction if > 0
                if ($initial_stock > 0) {
                    $log_stmt = $pdo->prepare("INSERT INTO store_transactions (store_id, item_id, transaction_type, quantity, balance_after, requested_by_or_issued_to, reason_or_notes) VALUES (?, ?, 'IN', ?, ?, 'System Initial', 'Initial stock entry')");
                    $log_stmt->execute([$store_id, $item_id, $initial_stock, $initial_stock]);
                }

                $pdo->commit();
                header("Location: store_graphs.php?store_id=" . $store_id . "&msg=item_added");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $flash_message = "Error adding item: " . $e->getMessage();
                $flash_type = "error";
            }
        }
    }

    // C. Record Stock Transaction (IN / OUT Movement)
    if (isset($_POST['action']) && $_POST['action'] === 'record_transaction') {
        $store_id = intval($_POST['store_id']);
        $item_id = intval($_POST['item_id']);
        $type = $_POST['transaction_type']; // 'IN' or 'OUT'
        $qty = floatval($_POST['quantity']);
        $person = trim($_POST['requested_by_or_issued_to'] ?? '');
        $notes = trim($_POST['reason_or_notes'] ?? '');

        if ($item_id > 0 && $qty > 0) {
            $pdo->beginTransaction();
            try {
                // Get Current Stock
                $stmt = $pdo->prepare("SELECT current_stock, item_name FROM store_items WHERE id = ? FOR UPDATE");
                $stmt->execute([$item_id]);
                $item = $stmt->fetch();

                if ($item) {
                    $current_stock = floatval($item['current_stock']);
                    
                    if ($type === 'OUT' && $qty > $current_stock) {
                        throw new Exception("Cannot withdraw " . $qty . ". Only " . $current_stock . " units remaining in stock.");
                    }

                    $new_balance = ($type === 'IN') ? ($current_stock + $qty) : ($current_stock - $qty);

                    // Update Stock Balance
                    $update_stmt = $pdo->prepare("UPDATE store_items SET current_stock = ? WHERE id = ?");
                    $update_stmt->execute([$new_balance, $item_id]);

                    // Insert Audit Log
                    $log_stmt = $pdo->prepare("INSERT INTO store_transactions (store_id, item_id, transaction_type, quantity, balance_after, requested_by_or_issued_to, reason_or_notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $log_stmt->execute([$store_id, $item_id, $type, $qty, $new_balance, $person, $notes]);

                    $pdo->commit();
                    header("Location: store_graphs.php?store_id=" . $store_id . "&msg=transaction_saved");
                    exit;
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $flash_message = $e->getMessage();
                $flash_type = "error";
            }
        }
    }
}

// ---------------------------------------------------------------------
// 3. Fetch Stores & Active Store Selection
// ---------------------------------------------------------------------
$stores = $pdo->query("SELECT * FROM stores ORDER BY id ASC")->fetchAll();

if (empty($stores)) {
    // Auto insert default stores if empty
    $pdo->exec("INSERT INTO stores (store_code, store_name, description) VALUES 
        ('food_store', 'Food Store', 'Primary food & dry rations inventory'),
        ('general_store', 'General Items Store', 'Small utilities, stationery, cleaning & misc items')
    ");
    $stores = $pdo->query("SELECT * FROM stores ORDER BY id ASC")->fetchAll();
}

$active_store_id = isset($_GET['store_id']) ? intval($_GET['store_id']) : $stores[0]['id'];
$active_store = null;
foreach ($stores as $s) {
    if ($s['id'] == $active_store_id) {
        $active_store = $s;
        break;
    }
}
if (!$active_store) {
    $active_store = $stores[0];
    $active_store_id = $active_store['id'];
}

// ---------------------------------------------------------------------
// 4. Fetch Active Store Data for UI & Analytics
// ---------------------------------------------------------------------
$items_stmt = $pdo->prepare("SELECT * FROM store_items WHERE store_id = ? ORDER BY item_name ASC");
$items_stmt->execute([$active_store_id]);
$items = $items_stmt->fetchAll();

$logs_stmt = $pdo->prepare("
    SELECT t.*, i.item_name, i.unit, i.category 
    FROM store_transactions t
    JOIN store_items i ON t.item_id = i.id
    WHERE t.store_id = ?
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 50
");
$logs_stmt->execute([$active_store_id]);
$transactions = $logs_stmt->fetchAll();

$total_items_count = count($items);
$low_stock_count = 0;
foreach ($items as $it) {
    if ($it['current_stock'] <= $it['min_threshold']) {
        $low_stock_count++;
    }
}

// Data for Bar Chart
$chart_item_names = [];
$chart_item_stocks = [];
$chart_item_thresholds = [];
foreach ($items as $it) {
    $chart_item_names[] = $it['item_name'] . ' (' . $it['unit'] . ')';
    $chart_item_stocks[] = (float)$it['current_stock'];
    $chart_item_thresholds[] = (float)$it['min_threshold'];
}

// Data for Doughnut Chart
$cat_out_stmt = $pdo->prepare("
    SELECT i.category, SUM(t.quantity) as total_out
    FROM store_transactions t
    JOIN store_items i ON t.item_id = i.id
    WHERE t.store_id = ? AND t.transaction_type = 'OUT'
    GROUP BY i.category
");
$cat_out_stmt->execute([$active_store_id]);
$category_dispatches = $cat_out_stmt->fetchAll();

$chart_cat_names = [];
$chart_cat_totals = [];
foreach ($category_dispatches as $cd) {
    $chart_cat_names[] = $cd['category'];
    $chart_cat_totals[] = (float)$cd['total_out'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Management & Analytics - Grace Mwatate Children's Home</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <!-- FontAwesome CDN (Matches Navbar Icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-color: #0000bd;
            --accent-color: #2b6cb0;
            --success-color: #2f855a;
            --danger-color: #c53030;
            --warning-color: #dd6b20;
            --border-color: #e2e8f0;
            --text-color: #2d3748;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            
            --user-sidebar-width: 260px;
            --user-sidebar-collapsed-width: 70px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            color: var(--text-color);
            background-color: #f1f5f9;
            min-height: 100vh;
        }

        /* -----------------------------------------------------------------
           MAIN CONTENT AREA: BALANCED WITH USERNAVBAR & USERSIDEBAR
           ----------------------------------------------------------------- */
        .main-content {
            margin-left: var(--user-sidebar-width);
            margin-top: 64px; /* Matches navbar height exactly */
            padding: 24px 30px 40px 30px;
            min-height: calc(100vh - 64px);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Sidebar collapsed adjustment */
        body.sidebar-collapsed .main-content {
            margin-left: var(--user-sidebar-collapsed-width);
        }

        @media (max-width: 992px) {
            .main-content, body.sidebar-collapsed .main-content {
                margin-left: 0;
                padding: 16px;
            }
        }

        /* -----------------------------------------------------------------
           PAGE SUB-HEADER
           ----------------------------------------------------------------- */
        .page-header {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 16px 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-title-box h2 {
            font-size: 18px;
            color: var(--primary-color);
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-title-box p {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Buttons Styling */
        .btn {
            padding: 9px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-primary { background-color: var(--primary-color); color: #ffffff; }
        .btn-primary:hover { background-color: #00008e; }
        .btn-success { background-color: var(--success-color); color: #ffffff; }
        .btn-success:hover { background-color: #276749; }
        .btn-warning { background-color: var(--warning-color); color: #ffffff; }
        .btn-warning:hover { background-color: #c05621; }

        /* -----------------------------------------------------------------
           DYNAMIC STORE TABS
           ----------------------------------------------------------------- */
        .store-tabs-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 20px;
            gap: 10px;
            overflow-x: auto;
        }

        .store-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
        }

        .tab-btn {
            padding: 11px 20px;
            background: #e2e8f0;
            border: 1px solid var(--border-color);
            border-bottom: none;
            border-radius: 10px 10px 0 0;
            font-weight: 700;
            font-size: 13px;
            color: #4a5568;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .tab-btn:hover { background: #cbd5e0; }

        .tab-btn.active {
            background: var(--card-bg);
            color: var(--primary-color);
            border-top: 3px solid var(--primary-color);
            margin-bottom: -2px;
        }

        /* -----------------------------------------------------------------
           KPI CARDS GRID
           ----------------------------------------------------------------- */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: var(--card-bg);
            padding: 18px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            border-left: 4px solid var(--primary-color);
        }

        .kpi-card.warning { border-left-color: var(--warning-color); }

        .kpi-title {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.5px;
        }

        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-color);
            margin-top: 6px;
        }

        /* -----------------------------------------------------------------
           ANALYTICS GRAPHS SECTION
           ----------------------------------------------------------------- */
        .analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 1100px) {
            .analytics-grid { grid-template-columns: 1fr; }
        }

        .chart-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .chart-card h3 {
            font-size: 14px;
            color: var(--primary-color);
            margin-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container {
            position: relative;
            min-height: 280px;
            width: 100%;
        }

        /* -----------------------------------------------------------------
           DATA TABLES & FORMS
           ----------------------------------------------------------------- */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 1100px) {
            .content-grid { grid-template-columns: 1fr; }
        }

        .section-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .section-card h3 {
            font-size: 14px;
            color: var(--primary-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
        }

        .form-group { margin-bottom: 14px; }

        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 13px;
            outline: none;
            background-color: #ffffff;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 0, 189, 0.15);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .data-table th, .data-table td {
            border: 1px solid var(--border-color);
            padding: 10px 12px;
            text-align: left;
        }

        .data-table th {
            background-color: var(--primary-color);
            color: #ffffff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }

        .data-table tbody tr:nth-child(even) { background-color: var(--bg-light); }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-in { background-color: #c6f6d5; color: #22543d; }
        .badge-out { background-color: #fed7d7; color: #742a2a; }
        .badge-alert { background-color: #feebc8; color: #7b341e; }

        /* -----------------------------------------------------------------
           MODAL STYLING
           ----------------------------------------------------------------- */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            padding: 24px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: #64748b;
            line-height: 1;
        }
    </style>
</head>
<body>

<?php 
// 1. INCLUDE STANDALONE SIDEBAR
if (file_exists('usersidebar.php')) {
    include 'usersidebar.php'; 
}

// 2. INCLUDE STANDALONE NAVBAR
if (file_exists('usernavbar.php')) {
    include 'usernavbar.php'; 
}
?>

<!-- MAIN CONTENT AREA WITH EXACT MARGIN OFFSETS -->
<div class="main-content">

    <!-- PAGE SUB-HEADER WITH ACTION BUTTONS -->
    <div class="page-header">
        <div class="header-title-box">
            <h2><i class="fa-solid fa-chart-line"></i> Store Inventory & Analytics</h2>
            <p>Active Management Hub for Stores Records and Visual Analytics</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-warning" onclick="openModal('addStoreModal')">
                <i class="fa-solid fa-folder-plus"></i> Add New Store
            </button>
            <button class="btn btn-success" onclick="openModal('addItemModal')">
                <i class="fa-solid fa-box-archive"></i> Add New Item
            </button>
            <a href="printstore.php?store_id=<?php echo $active_store_id; ?>" class="btn btn-primary" target="_blank">
                <i class="fa-solid fa-print"></i> Print Records
            </a>
        </div>
    </div>

    <!-- DYNAMIC STORE TABS -->
    <div class="store-tabs-wrapper">
        <div class="store-tabs">
            <?php foreach ($stores as $s): ?>
                <a href="store_graphs.php?store_id=<?php echo $s['id']; ?>" 
                   class="tab-btn <?php echo $s['id'] == $active_store_id ? 'active' : ''; ?>">
                   <i class="fa-solid fa-warehouse"></i>
                   <?php echo htmlspecialchars($s['store_name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- KPI STATS CARDS -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-title">Active Store</div>
            <div class="kpi-value" style="font-size: 18px; color: var(--primary-color);">
                <?php echo htmlspecialchars($active_store['store_name']); ?>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Total Items in Store</div>
            <div class="kpi-value"><?php echo $total_items_count; ?></div>
        </div>
        <div class="kpi-card <?php echo $low_stock_count > 0 ? 'warning' : ''; ?>">
            <div class="kpi-title">Low Stock Alerts</div>
            <div class="kpi-value" style="<?php echo $low_stock_count > 0 ? 'color: var(--warning-color);' : ''; ?>">
                <?php echo $low_stock_count; ?>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Total Transactions Logged</div>
            <div class="kpi-value"><?php echo count($transactions); ?></div>
        </div>
    </div>

    <!-- GRAPHICAL ANALYTICS SECTION -->
    <div class="analytics-grid">
        <!-- Chart 1: Stock Levels vs Min Threshold -->
        <div class="chart-card">
            <h3><i class="fa-solid fa-chart-simple"></i> Current Stock Balances vs. Alert Thresholds</h3>
            <div class="chart-container">
                <canvas id="stockBalanceChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Dispatches by Category -->
        <div class="chart-card">
            <h3><i class="fa-solid fa-chart-pie"></i> Dispatches (OUT) by Category</h3>
            <div class="chart-container">
                <canvas id="dispatchCategoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- CONTENT GRID: TRANSACTION FORM + INVENTORY OVERVIEW TABLE -->
    <div class="content-grid">
        
        <!-- Record Movement Form (IN / OUT) -->
        <div class="section-card">
            <h3><i class="fa-solid fa-pen-to-square"></i> Record Stock Intake / Dispatch</h3>
            <form action="store_graphs.php" method="POST" id="transForm">
                <input type="hidden" name="action" value="record_transaction">
                <input type="hidden" name="store_id" value="<?php echo $active_store_id; ?>">

                <div class="form-group">
                    <label>Select Item</label>
                    <select name="item_id" class="form-control" required>
                        <option value="">-- Choose Item from Inventory --</option>
                        <?php foreach ($items as $it): ?>
                            <option value="<?php echo $it['id']; ?>">
                                <?php echo htmlspecialchars($it['item_name']); ?> (Balance: <?php echo $it['current_stock'] . ' ' . $it['unit']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Action Type</label>
                        <select name="transaction_type" class="form-control" required>
                            <option value="OUT">OUT (Dispatch / Removed)</option>
                            <option value="IN">IN (Stock Intake / Received)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" step="0.01" name="quantity" class="form-control" placeholder="0.00" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Issued To / Received From</label>
                    <input type="text" name="requested_by_or_issued_to" class="form-control" placeholder="Person / Department / Donor Name">
                </div>

                <div class="form-group">
                    <label>Remarks / Purpose</label>
                    <textarea name="reason_or_notes" class="form-control" rows="2" placeholder="e.g., Kitchen supply, Maintenance..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Submit Record</button>
            </form>
        </div>

        <!-- Current Inventory Balances Table -->
        <div class="section-card">
            <h3><i class="fa-solid fa-boxes-stacked"></i> Store Balances Overview</h3>
            <div style="max-height: 380px; overflow-y: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Min Alert</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($it['item_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($it['category']); ?></td>
                                    <td><strong><?php echo $it['current_stock'] . ' ' . htmlspecialchars($it['unit']); ?></strong></td>
                                    <td><?php echo $it['min_threshold'] . ' ' . htmlspecialchars($it['unit']); ?></td>
                                    <td>
                                        <?php if ($it['current_stock'] <= $it['min_threshold']): ?>
                                            <span class="badge badge-alert">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge badge-in">Optimal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #a0aec0;">No items added to this store yet. Click "+ Add New Item" above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- RECENT TRANSACTIONS LOG -->
    <div class="section-card" style="margin-bottom: 30px;">
        <h3><i class="fa-solid fa-list-check"></i> Recent Stock Transaction Log</h3>
        <div style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>New Balance</th>
                        <th>Recipient / Source</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($transactions)): ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($t['created_at'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($t['item_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($t['category']); ?></td>
                                <td>
                                    <span class="badge <?php echo $t['transaction_type'] === 'IN' ? 'badge-in' : 'badge-out'; ?>">
                                        <?php echo $t['transaction_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo $t['quantity'] . ' ' . htmlspecialchars($t['unit']); ?></td>
                                <td><strong><?php echo $t['balance_after'] . ' ' . htmlspecialchars($t['unit']); ?></strong></td>
                                <td><?php echo htmlspecialchars($t['requested_by_or_issued_to'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($t['reason_or_notes'] ?: '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #a0aec0;">No transactions recorded for this store yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ---------------------------------------------------------------------
     MODAL 1: ADD NEW STORE
     --------------------------------------------------------------------- -->
<div class="modal-overlay" id="addStoreModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="color: var(--primary-color); display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-warehouse"></i> Add New Store Location
            </h3>
            <button class="close-modal" onclick="closeModal('addStoreModal')">&times;</button>
        </div>
        <form action="store_graphs.php" method="POST">
            <input type="hidden" name="action" value="add_store">
            <div class="form-group">
                <label>Store Name</label>
                <input type="text" name="store_name" class="form-control" placeholder="e.g., Medical Store, Uniform Store" required>
            </div>
            <div class="form-group">
                <label>Description / Notes</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Description of items kept in this store..."></textarea>
            </div>
            <button type="submit" class="btn btn-warning" style="width: 100%; justify-content: center;">Create Store</button>
        </form>
    </div>
</div>

<!-- ---------------------------------------------------------------------
     MODAL 2: ADD NEW ITEM
     --------------------------------------------------------------------- -->
<div class="modal-overlay" id="addItemModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="color: var(--primary-color); display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-box"></i> Add Item to <?php echo htmlspecialchars($active_store['store_name']); ?>
            </h3>
            <button class="close-modal" onclick="closeModal('addItemModal')">&times;</button>
        </div>
        <form action="store_graphs.php" method="POST">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="store_id" value="<?php echo $active_store_id; ?>">

            <div class="form-group">
                <label>Item Name</label>
                <input type="text" name="item_name" class="form-control" placeholder="e.g., Maize Flour, Soap" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control" placeholder="e.g., Food, Cleaning" required>
                </div>
                <div class="form-group">
                    <label>Unit of Measure</label>
                    <input type="text" name="unit" class="form-control" placeholder="e.g., Kg, Litres, Pcs" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Initial Stock Balance</label>
                    <input type="number" step="0.01" name="initial_stock" class="form-control" value="0.00" required>
                </div>
                <div class="form-group">
                    <label>Min Alert Threshold</label>
                    <input type="number" step="0.01" name="min_threshold" class="form-control" value="5.00" required>
                </div>
            </div>

            <button type="submit" class="btn btn-success" style="width: 100%; justify-content: center;">Save Item to Inventory</button>
        </form>
    </div>
</div>

<!-- ---------------------------------------------------------------------
     JAVASCRIPT FOR CHARTS, MODALS & SWEETALERT2
     --------------------------------------------------------------------- -->
<script>
    // Modal Control Functions
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    // SweetAlert2 Feedback Popups
    <?php if (isset($_GET['msg'])): ?>
        let msg = "<?php echo $_GET['msg']; ?>";
        if (msg === 'store_added') {
            Swal.fire({
                icon: 'success',
                title: 'New Store Created!',
                text: 'The new store record has been successfully added.',
                confirmButtonColor: '#0000bd'
            });
        } else if (msg === 'item_added') {
            Swal.fire({
                icon: 'success',
                title: 'Item Added!',
                text: 'The item has been added to the store inventory.',
                confirmButtonColor: '#0000bd'
            });
        } else if (msg === 'transaction_saved') {
            Swal.fire({
                icon: 'success',
                title: 'Record Saved!',
                text: 'The inventory transaction log has been recorded.',
                confirmButtonColor: '#0000bd'
            });
        }
    <?php endif; ?>

    <?php if ($flash_message): ?>
        Swal.fire({
            icon: '<?php echo $flash_type; ?>',
            title: 'Notice',
            text: '<?php echo htmlspecialchars($flash_message); ?>',
            confirmButtonColor: '#0000bd'
        });
    <?php endif; ?>

    // -----------------------------------------------------------------
    // CHART JS 1: BAR CHART
    // -----------------------------------------------------------------
    const stockCtx = document.getElementById('stockBalanceChart').getContext('2d');
    new Chart(stockCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_item_names); ?>,
            datasets: [
                {
                    label: 'Current Balance',
                    data: <?php echo json_encode($chart_item_stocks); ?>,
                    backgroundColor: '#0000bd',
                    borderRadius: 4
                },
                {
                    label: 'Minimum Alert Threshold',
                    data: <?php echo json_encode($chart_item_thresholds); ?>,
                    backgroundColor: '#c53030',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // -----------------------------------------------------------------
    // CHART JS 2: DOUGHNUT CHART
    // -----------------------------------------------------------------
    const dispatchCtx = document.getElementById('dispatchCategoryChart').getContext('2d');
    new Chart(dispatchCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo !empty($chart_cat_names) ? json_encode($chart_cat_names) : json_encode(['No Dispatches Recorded']); ?>,
            datasets: [{
                data: <?php echo !empty($chart_cat_totals) ? json_encode($chart_cat_totals) : json_encode([1]); ?>,
                backgroundColor: [
                    '#0000bd', '#2f855a', '#dd6b20', '#805ad5', '#319795', '#d69e2e'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
</script>

</body>
</html>