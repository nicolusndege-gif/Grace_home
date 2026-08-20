<?php
// Start session safely before output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

// ---------------------------------------------------------------------
// 2. Fetch Filter Inputs
// ---------------------------------------------------------------------
$stores = $pdo->query("SELECT * FROM stores ORDER BY id ASC")->fetchAll();

$store_id = isset($_GET['store_id']) ? intval($_GET['store_id']) : ($stores[0]['id'] ?? 1);
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : 'ALL';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$stock_status = isset($_GET['stock_status']) ? trim($_GET['stock_status']) : 'ALL'; // ALL, LOW, OPTIMAL

// Fetch Selected Store Details
$store_stmt = $pdo->prepare("SELECT * FROM stores WHERE id = ?");
$store_stmt->execute([$store_id]);
$current_store = $store_stmt->fetch();

if (!$current_store && !empty($stores)) {
    $current_store = $stores[0];
    $store_id = $current_store['id'];
}

// Fetch Categories for Filter Dropdown
$cat_stmt = $pdo->prepare("SELECT DISTINCT category FROM store_items WHERE store_id = ? ORDER BY category ASC");
$cat_stmt->execute([$store_id]);
$categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// ---------------------------------------------------------------------
// 3. Build Dynamic Queries Based on Filters
// ---------------------------------------------------------------------
// A. Store Items Query
$item_query = "SELECT * FROM store_items WHERE store_id = ?";
$item_params = [$store_id];

if ($category_filter !== 'ALL' && !empty($category_filter)) {
    $item_query .= " AND category = ?";
    $item_params[] = $category_filter;
}

if ($stock_status === 'LOW') {
    $item_query .= " AND current_stock <= min_threshold";
} elseif ($stock_status === 'OPTIMAL') {
    $item_query .= " AND current_stock > min_threshold";
}

$item_query .= " ORDER BY item_name ASC";
$items_stmt = $pdo->prepare($item_query);
$items_stmt->execute($item_params);
$items = $items_stmt->fetchAll();

// B. Store Transactions Log Query
$trans_query = "
    SELECT t.*, i.item_name, i.unit, i.category 
    FROM store_transactions t
    JOIN store_items i ON t.item_id = i.id
    WHERE t.store_id = ?
";
$trans_params = [$store_id];

if ($category_filter !== 'ALL' && !empty($category_filter)) {
    $trans_query .= " AND i.category = ?";
    $trans_params[] = $category_filter;
}

if (!empty($date_from)) {
    $trans_query .= " AND DATE(t.created_at) >= ?";
    $trans_params[] = $date_from;
}

if (!empty($date_to)) {
    $trans_query .= " AND DATE(t.created_at) <= ?";
    $trans_params[] = $date_to;
}

$trans_query .= " ORDER BY t.created_at DESC, t.id DESC";
$trans_stmt = $pdo->prepare($trans_query);
$trans_stmt->execute($trans_params);
$transactions = $trans_stmt->fetchAll();

// Summary Analytics
$total_items = count($items);
$low_stock_count = 0;
foreach ($items as $it) {
    if ($it['current_stock'] <= $it['min_threshold']) {
        $low_stock_count++;
    }
}
$sessionUserName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'System Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Report - <?php echo htmlspecialchars($current_store['store_name'] ?? 'Inventory'); ?></title>
    
    <!-- FontAwesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-color: #0000bd;
            --border-color: #cbd5e1;
            --text-dark: #0f172a;
            --bg-gray: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
            background-color: #e2e8f0;
            padding: 20px;
        }

        /* -----------------------------------------------------------------
           INTERACTIVE CONTROL PANEL (HIDDEN IN PRINT)
           ----------------------------------------------------------------- */
        .control-panel {
            background: #ffffff;
            border-radius: 12px;
            padding: 20px;
            margin: 0 auto 24px auto;
            max-width: 1050px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .panel-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 12px;
            outline: none;
            background: #ffffff;
        }

        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            background: var(--bg-gray);
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            margin-bottom: 16px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            color: #334155;
        }

        .btn-action {
            padding: 9px 18px;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-filter { background: #3b82f6; color: #ffffff; }
        .btn-filter:hover { background: #2563eb; }
        .btn-print { background: var(--primary-color); color: #ffffff; }
        .btn-print:hover { background: #00008e; }
        .btn-reset { background: #64748b; color: #ffffff; }

        /* -----------------------------------------------------------------
           PRINT REPORT SHEET CONTAINER
           ----------------------------------------------------------------- */
        .report-sheet {
            background: #ffffff;
            width: 100%;
            max-width: 1050px;
            margin: 0 auto;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            min-height: 1000px;
        }

        /* -----------------------------------------------------------------
           HEADER BRANDING WITH LOGO
           ----------------------------------------------------------------- */
        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px double var(--primary-color);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .brand-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .brand-logo {
            width: 85px;
            height: auto;
            object-fit: contain;
        }

        .brand-details h1 {
            font-size: 20px;
            font-weight: 900;
            color: var(--primary-color);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .brand-details p {
            font-size: 11px;
            color: #475569;
            margin-top: 2px;
            line-height: 1.4;
        }

        .report-meta {
            text-align: right;
            font-size: 11px;
            color: #334155;
            line-height: 1.5;
        }

        .report-meta strong {
            color: var(--primary-color);
        }

        /* Report Title Tag */
        .report-title-bar {
            background: var(--bg-gray);
            border: 1px solid var(--border-color);
            padding: 10px 16px;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .report-title-bar h2 {
            font-size: 15px;
            color: var(--primary-color);
            font-weight: 800;
            text-transform: uppercase;
        }

        /* SUMMARY CARDS IN REPORT */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }

        .summary-box {
            border: 1px solid var(--border-color);
            padding: 10px 14px;
            border-radius: 6px;
            background: var(--bg-gray);
        }

        .summary-box .lbl {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
        }

        .summary-box .val {
            font-size: 18px;
            font-weight: 800;
            color: var(--text-dark);
            margin-top: 4px;
        }

        /* REPORT DATA TABLES */
        .section-title {
            font-size: 13px;
            font-weight: 800;
            color: var(--primary-color);
            text-transform: uppercase;
            margin-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 25px;
        }

        .report-table th, .report-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            text-align: left;
        }

        .report-table th {
            background-color: var(--primary-color);
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
        }

        .report-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .status-badge {
            font-weight: 700;
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .badge-optimal { background: #dcfce7; color: #166534; }
        .badge-low { background: #fee2e2; color: #991b1b; }
        .badge-in { background: #dbeafe; color: #1e40af; }
        .badge-out { background: #ffedd5; color: #9a3412; }

        /* SIGNATURE FOOTER BLOCK */
        .signature-block {
            margin-top: 40px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            page-break-inside: avoid;
        }

        .sig-line-box {
            border-top: 1px solid #000000;
            padding-top: 6px;
            text-align: center;
        }

        .sig-line-box p {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
        }

        .sig-line-box span {
            font-size: 9px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }

        /* -----------------------------------------------------------------
           PURE PRINT STYLES (@media print)
           ----------------------------------------------------------------- */
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                color: #000000 !important;
            }

            .control-panel {
                display: none !important;
            }

            .report-sheet {
                box-shadow: none !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .report-table th {
                background-color: #000000 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .status-badge {
                border: 1px solid #000000;
                color: #000000 !important;
                background: transparent !important;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<!-- ---------------------------------------------------------------------
     INTERACTIVE FILTERS & PRINT CONTROL PANEL
     --------------------------------------------------------------------- -->
<div class="control-panel no-print">
    <div class="panel-header">
        <div class="panel-title">
            <i class="fa-solid fa-sliders"></i> Store Report Print & Filter Options
        </div>
        <button class="btn-action btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Document
        </button>
    </div>

    <form action="printstore.php" method="GET" id="filterForm">
        <!-- FILTER INPUTS -->
        <div class="filter-grid">
            <div class="form-group">
                <label>Select Store</label>
                <select name="store_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($stores as $s): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo $s['id'] == $store_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['store_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Item Category</label>
                <select name="category" class="form-control" onchange="this.form.submit()">
                    <option value="ALL">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Stock Status</label>
                <select name="stock_status" class="form-control" onchange="this.form.submit()">
                    <option value="ALL" <?php echo $stock_status === 'ALL' ? 'selected' : ''; ?>>All Balances</option>
                    <option value="LOW" <?php echo $stock_status === 'LOW' ? 'selected' : ''; ?>>Low Stock Only</option>
                    <option value="OPTIMAL" <?php echo $stock_status === 'OPTIMAL' ? 'selected' : ''; ?>>Optimal Stock</option>
                </select>
            </div>

            <div class="form-group">
                <label>Trans. Date From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>

            <div class="form-group">
                <label>Trans. Date To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
        </div>

        <!-- SECTION TOGGLE CHECKBOXES -->
        <div class="checkbox-group">
            <span style="font-size: 11px; font-weight: 800; color: var(--primary-color); width: 100%;">
                <i class="fa-solid fa-eye"></i> SELECT SECTIONS TO INCLUDE IN PRINT:
            </span>
            <label class="checkbox-label">
                <input type="checkbox" id="chkHeader" checked onchange="toggleSection('sectionHeader', this.checked)">
                Header Branding
            </label>
            <label class="checkbox-label">
                <input type="checkbox" id="chkSummary" checked onchange="toggleSection('sectionSummary', this.checked)">
                Summary KPI Cards
            </label>
            <label class="checkbox-label">
                <input type="checkbox" id="chkItems" checked onchange="toggleSection('sectionItems', this.checked)">
                Inventory Balances Table
            </label>
            <label class="checkbox-label">
                <input type="checkbox" id="chkTransactions" checked onchange="toggleSection('sectionTransactions', this.checked)">
                Transaction History Log
            </label>
            <label class="checkbox-label">
                <input type="checkbox" id="chkSignatures" checked onchange="toggleSection('sectionSignatures', this.checked)">
                Signatures Approval Block
            </label>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn-action btn-filter">
                <i class="fa-solid fa-filter"></i> Apply Filters
            </button>
            <a href="printstore.php?store_id=<?php echo $store_id; ?>" class="btn-action btn-reset">
                <i class="fa-solid fa-rotate-left"></i> Reset Filters
            </a>
        </div>
    </form>
</div>

<!-- ---------------------------------------------------------------------
     OFFICIAL PRINT REPORT SHEET
     --------------------------------------------------------------------- -->
<div class="report-sheet">

    <!-- 1. BRANDING HEADER WITH UPDATED CONTACT & PO BOX -->
    <div class="report-header" id="sectionHeader">
        <div class="brand-left">
            <img src="logo.png" alt="Grace Home Logo" class="brand-logo" onerror="this.style.display='none'">
            <div class="brand-details">
                <h1>Grace Mwatate Children's Home</h1>
                <p>P.O. Box 196, Mwatate, Kenya</p>
                <p>Tel: 0710153812 / 0722299838 | Email: gracemwatatechildrenhome@gmail.com</p>
            </div>
        </div>
        <div class="report-meta">
            <p><strong>Report Reference:</strong> STR-RPT-<?php echo date('Ymd'); ?></p>
            <p><strong>Generated Date:</strong> <?php echo date('d M, Y - h:i A'); ?></p>
            <p><strong>Generated By:</strong> <?php echo htmlspecialchars($sessionUserName); ?></p>
        </div>
    </div>

    <!-- 2. REPORT TITLE BAR -->
    <div class="report-title-bar">
        <h2>
            <i class="fa-solid fa-warehouse"></i> 
            <?php echo htmlspecialchars($current_store['store_name'] ?? 'Store Report'); ?> Audit Statement
        </h2>
        <span style="font-size: 11px; font-weight: 700; color: #475569;">
            Category Filter: <strong><?php echo htmlspecialchars($category_filter); ?></strong>
        </span>
    </div>

    <!-- 3. KPI SUMMARY BOXES -->
    <div class="summary-grid" id="sectionSummary">
        <div class="summary-box">
            <div class="lbl">Active Location</div>
            <div class="val" style="font-size: 14px; color: var(--primary-color);">
                <?php echo htmlspecialchars($current_store['store_name'] ?? 'Store'); ?>
            </div>
        </div>
        <div class="summary-box">
            <div class="lbl">Filtered Items</div>
            <div class="val"><?php echo $total_items; ?></div>
        </div>
        <div class="summary-box">
            <div class="lbl">Low Stock Alerts</div>
            <div class="val" style="color: <?php echo $low_stock_count > 0 ? '#c53030' : '#166534'; ?>;">
                <?php echo $low_stock_count; ?>
            </div>
        </div>
        <div class="summary-box">
            <div class="lbl">Logged Transactions</div>
            <div class="val"><?php echo count($transactions); ?></div>
        </div>
    </div>

    <!-- 4. CURRENT INVENTORY TABLE -->
    <div id="sectionItems">
        <div class="section-title">
            <i class="fa-solid fa-boxes-stacked"></i> Current Inventory Balances
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 35%;">Item Name</th>
                    <th style="width: 20%;">Category</th>
                    <th style="width: 15%;">Current Balance</th>
                    <th style="width: 13%;">Min Threshold</th>
                    <th style="width: 12%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items)): ?>
                    <?php $i = 1; foreach ($items as $it): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><strong><?php echo htmlspecialchars($it['item_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($it['category']); ?></td>
                            <td><strong><?php echo $it['current_stock'] . ' ' . htmlspecialchars($it['unit']); ?></strong></td>
                            <td><?php echo $it['min_threshold'] . ' ' . htmlspecialchars($it['unit']); ?></td>
                            <td>
                                <?php if ($it['current_stock'] <= $it['min_threshold']): ?>
                                    <span class="status-badge badge-low">Low Stock</span>
                                <?php else: ?>
                                    <span class="status-badge badge-optimal">Optimal</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b;">No stock items found for the selected filter parameters.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 5. TRANSACTION HISTORY LOG TABLE -->
    <div id="sectionTransactions">
        <div class="section-title">
            <i class="fa-solid fa-list-check"></i> Audit Movement History
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 14%;">Date & Time</th>
                    <th style="width: 24%;">Item Name</th>
                    <th style="width: 8%;">Type</th>
                    <th style="width: 10%;">Qty</th>
                    <th style="width: 12%;">New Balance</th>
                    <th style="width: 18%;">Issued To / Source</th>
                    <th style="width: 14%;">Recorded By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transactions)): ?>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($t['created_at'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($t['item_name']); ?></strong></td>
                            <td>
                                <span class="status-badge <?php echo $t['transaction_type'] === 'IN' ? 'badge-in' : 'badge-out'; ?>">
                                    <?php echo $t['transaction_type']; ?>
                                </span>
                            </td>
                            <td><?php echo $t['quantity'] . ' ' . htmlspecialchars($t['unit']); ?></td>
                            <td><strong><?php echo $t['balance_after'] . ' ' . htmlspecialchars($t['unit']); ?></strong></td>
                            <td><?php echo htmlspecialchars($t['requested_by_or_issued_to'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($t['recorded_by'] ?: 'Admin'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #64748b;">No transactions recorded for the given date range or store.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 6. SIGNATURE APPROVAL BLOCK -->
    <div class="signature-block" id="sectionSignatures">
        <div class="sig-line-box">
            <p>Store Keeper Signature</p>
            <span>Date: ____ / ____ / ________</span>
        </div>
        <div class="sig-line-box">
            <p>Internal Auditor</p>
            <span>Date: ____ / ____ / ________</span>
        </div>
        <div class="sig-line-box">
            <p>Director / Administrator</p>
            <span>Date: ____ / ____ / ________</span>
        </div>
    </div>

</div>

<!-- TOGGLE SECTIONS SCRIPT -->
<script>
    function toggleSection(elementId, isVisible) {
        const el = document.getElementById(elementId);
        if (el) {
            el.style.display = isVisible ? '' : 'none';
        }
    }
</script>

</body>
</html>