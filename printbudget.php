<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "grace_home";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read Filter & Print Config Parameters
$category_filter = $_GET['category'] ?? 'ALL';
$child_filter = isset($_GET['child_id']) && $_GET['child_id'] !== 'ALL' ? (int)$_GET['child_id'] : 'ALL';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Checkbox State Handling on Submission
$is_submitted = isset($_GET['filter_submitted']);
$inc_child = $is_submitted ? (isset($_GET['inc_child']) ? 1 : 0) : (isset($_GET['inc_child']) ? (int)$_GET['inc_child'] : 1);
$inc_general = $is_submitted ? (isset($_GET['inc_general']) ? 1 : 0) : (isset($_GET['inc_general']) ? (int)$_GET['inc_general'] : 1);
$inc_expenses = $is_submitted ? (isset($_GET['inc_expenses']) ? 1 : 0) : (isset($_GET['inc_expenses']) ? (int)$_GET['inc_expenses'] : 1);

$paper_size = $_GET['paper_size'] ?? 'A4';
$orientation = $_GET['orientation'] ?? 'portrait';

// Fetch Children List for Filter
$children_list = [];
$children_res = $conn->query("SELECT id, first_name, second_name, surname FROM children ORDER BY first_name ASC");
if ($children_res) {
    while ($row = $children_res->fetch_assoc()) {
        $children_list[] = $row;
    }
}

// Fetch Categories with Explicit Collation Fix
$categories = [];
$cat_res = $conn->query("SELECT DISTINCT category FROM (
    SELECT category COLLATE utf8mb4_unicode_ci AS category FROM budgets
    UNION SELECT category COLLATE utf8mb4_unicode_ci AS category FROM expenses
    UNION SELECT category COLLATE utf8mb4_unicode_ci AS category FROM child_budgets
) AS combined_cats ORDER BY category ASC");

if ($cat_res) {
    while ($row = $cat_res->fetch_assoc()) {
        if (!empty($row['category'])) {
            $categories[] = $row['category'];
        }
    }
}

// Build Dynamic SQL Query Conditions
$where_budget = [];
$where_expense = [];
$where_child = [];

if ($category_filter !== 'ALL' && !empty($category_filter)) {
    $safe_cat = $conn->real_escape_string($category_filter);
    $where_budget[] = "category = '$safe_cat'";
    $where_expense[] = "category = '$safe_cat'";
    $where_child[] = "cb.category = '$safe_cat'";
}

if ($child_filter !== 'ALL') {
    $where_child[] = "cb.child_id = " . (int)$child_filter;
}

if (!empty($start_date) && !empty($end_date)) {
    $safe_start = $conn->real_escape_string($start_date);
    $safe_end = $conn->real_escape_string($end_date);
    $where_expense[] = "expense_date BETWEEN '$safe_start' AND '$safe_end'";
}

$sql_budget_where = !empty($where_budget) ? " WHERE " . implode(" AND ", $where_budget) : "";
$sql_expense_where = !empty($where_expense) ? " WHERE " . implode(" AND ", $where_expense) : "";
$sql_child_where = !empty($where_child) ? " WHERE " . implode(" AND ", $where_child) : "";

// Fetch Aggregated Totals
$total_general_budget = $inc_general ? ($conn->query("SELECT SUM(allocated_amount) AS total FROM budgets $sql_budget_where")->fetch_assoc()['total'] ?? 0) : 0;
$total_child_budget = $inc_child ? ($conn->query("SELECT SUM(cb.allocated_amount) AS total FROM child_budgets cb $sql_child_where")->fetch_assoc()['total'] ?? 0) : 0;
$total_budget = $total_general_budget + $total_child_budget;

$total_expenses = $inc_expenses ? ($conn->query("SELECT SUM(amount) AS total FROM expenses $sql_expense_where")->fetch_assoc()['total'] ?? 0) : 0;
$remaining_balance = $total_budget - $total_expenses;

// Fetch Filtered Datasets
$budgets_res = $inc_general ? $conn->query("SELECT * FROM budgets $sql_budget_where ORDER BY id DESC") : false;
$expenses_res = $inc_expenses ? $conn->query("SELECT * FROM expenses $sql_expense_where ORDER BY expense_date DESC") : false;
$child_budgets_res = $inc_child ? $conn->query("SELECT cb.*, c.first_name, c.second_name, c.surname, c.school_name 
                                  FROM child_budgets cb 
                                  LEFT JOIN children c ON cb.child_id = c.id 
                                  $sql_child_where
                                  ORDER BY cb.id DESC") : false;

// Selected Child Info Header Title
$selected_child_name = "";
if ($child_filter !== 'ALL') {
    $c_info = $conn->query("SELECT first_name, second_name, surname FROM children WHERE id = " . (int)$child_filter)->fetch_assoc();
    if ($c_info) {
        $selected_child_name = trim($c_info['first_name'] . ' ' . $c_info['second_name'] . ' ' . $c_info['surname']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Financial Statement - Grace Mwatate Children's Home</title>
    <link rel="icon" type="image/png" href="logo.png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #e2e8f0;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            color: #1e293b;
        }

        .document-page {
            background: #ffffff;
            margin: 24px auto 48px auto;
            padding: 18mm 22mm;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            border-radius: 8px;
            animation: fadeIn 0.4s ease-in-out;
            transition: all 0.3s ease;
        }

        .page-a4.page-portrait { width: 210mm; min-height: 297mm; }
        .page-a4.page-landscape { width: 297mm; min-height: 210mm; }
        .page-letter.page-portrait { width: 216mm; min-height: 279mm; }
        .page-letter.page-landscape { width: 279mm; min-height: 216mm; }

        .doc-header {
            border-bottom: 2px solid #0284c7;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .institution-logo {
            max-height: 70px;
            width: auto;
        }

        .summary-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 18px;
        }

        .table-custom {
            width: 100%;
            margin-bottom: 28px;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .table-custom th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 12px;
            border-bottom: 2px solid #cbd5e1;
        }

        .table-custom td {
            font-size: 0.85rem;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .table-custom tr:last-child td {
            border-bottom: none;
        }

        /* Distinct Styled Total Rows */
        .total-row-primary {
            background-color: #eff6ff !important;
            border-top: 2px solid #3b82f6 !important;
            color: #1e40af;
        }

        .total-row-info {
            background-color: #f0fdf4 !important;
            border-top: 2px solid #22c55e !important;
            color: #15803d;
        }

        .total-row-danger {
            background-color: #fef2f2 !important;
            border-top: 2px solid #ef4444 !important;
            color: #b91c1c;
        }

        .section-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0369a1;
            border-bottom: 2px solid #bae6fd;
            padding-bottom: 6px;
            margin-bottom: 14px;
            margin-top: 24px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .no-print-bar {
            background: #ffffff;
            color: #0f172a;
            padding: 14px 24px;
            position: sticky;
            top: 0;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            border-bottom: 1px solid #cbd5e1;
        }

        .filter-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
        }

        #spinnerOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(3px);
            z-index: 10000;
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }

        #spinnerOverlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @page {
            size: <?= strtolower($paper_size); ?> <?= $orientation; ?>;
            margin: 10mm;
        }

        @media print {
            .no-print-bar { display: none !important; }
            body { background-color: #ffffff; margin: 0; }
            .document-page {
                margin: 0 !important;
                box-shadow: none !important;
                width: 100% !important;
                min-height: auto !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body>

    <div id="spinnerOverlay">
        <div class="text-center">
            <div class="spinner-border text-primary mb-2" style="width: 2.5rem; height: 2.5rem;" role="status"></div>
            <div class="fw-bold text-dark fs-6">Updating Report...</div>
        </div>
    </div>

    <div class="no-print-bar">
        <form method="GET" id="filterForm" target="_self" class="row g-2 align-items-center">
            <input type="hidden" name="filter_submitted" value="1">

            <div class="col-lg-2 col-md-3 col-12 d-flex align-items-center gap-2">
                <?php if (file_exists('logo.png')): ?>
                    <img src="logo.png" alt="Logo" style="height: 32px; width: auto;">
                <?php endif; ?>
                <span class="fw-bold fs-6 text-dark text-truncate"><i class="fa-solid fa-sliders text-primary me-1"></i> Print Settings</span>
            </div>

            <!-- Child / Individual Filter -->
            <div class="col-lg-2 col-md-3 col-6">
                <select name="child_id" class="form-select form-select-sm bg-white border-secondary-subtle fw-semibold" onchange="submitFilter()">
                    <option value="ALL" <?= $child_filter === 'ALL' ? 'selected' : ''; ?>>All Children</option>
                    <?php foreach ($children_list as $child): ?>
                        <?php $c_fullname = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']); ?>
                        <option value="<?= $child['id']; ?>" <?= $child_filter == $child['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($c_fullname); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <select name="category" class="form-select form-select-sm bg-white border-secondary-subtle fw-semibold" onchange="submitFilter()">
                    <option value="ALL" <?= $category_filter === 'ALL' ? 'selected' : ''; ?>>All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat); ?>" <?= $category_filter === $cat ? 'selected' : ''; ?>><?= htmlspecialchars($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-1 col-md-2 col-6">
                <input type="date" name="start_date" class="form-select form-select-sm bg-white border-secondary-subtle" value="<?= htmlspecialchars($start_date); ?>" onchange="submitFilter()">
            </div>

            <div class="col-lg-1 col-md-2 col-6">
                <input type="date" name="end_date" class="form-select form-select-sm bg-white border-secondary-subtle" value="<?= htmlspecialchars($end_date); ?>" onchange="submitFilter()">
            </div>

            <div class="col-lg-2 col-md-4 col-6 d-flex gap-1">
                <select name="paper_size" class="form-select form-select-sm bg-white border-secondary-subtle fw-semibold" onchange="submitFilter()">
                    <option value="A4" <?= $paper_size === 'A4' ? 'selected' : ''; ?>>A4 Paper</option>
                    <option value="Letter" <?= $paper_size === 'Letter' ? 'selected' : ''; ?>>US Letter</option>
                </select>
                <select name="orientation" class="form-select form-select-sm bg-white border-secondary-subtle fw-semibold" onchange="submitFilter()">
                    <option value="portrait" <?= $orientation === 'portrait' ? 'selected' : ''; ?>>Portrait</option>
                    <option value="landscape" <?= $orientation === 'landscape' ? 'selected' : ''; ?>>Landscape</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-4 col-12 text-end d-flex gap-2 justify-content-end">
                <button type="button" onclick="triggerPrint()" class="btn btn-primary btn-sm fw-bold shadow-sm"><i class="fa-solid fa-print me-1"></i> Print / PDF</button>
                <a href="budget.php" class="btn btn-outline-secondary btn-sm fw-semibold"><i class="fa-solid fa-arrow-left me-1"></i> Dashboard</a>
            </div>

            <div class="col-12 pt-2 border-top border-light-subtle d-flex flex-wrap gap-4 text-dark small align-items-center">
                <span class="filter-label"><i class="fa-solid fa-check-double me-1 text-primary"></i>Include Sections:</span>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input" type="checkbox" id="inc_child" name="inc_child" value="1" <?= $inc_child ? 'checked' : ''; ?> onchange="submitFilter()">
                    <label class="form-check-label fw-semibold" for="inc_child">1. Child Allocations</label>
                </div>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input" type="checkbox" id="inc_general" name="inc_general" value="1" <?= $inc_general ? 'checked' : ''; ?> onchange="submitFilter()">
                    <label class="form-check-label fw-semibold" for="inc_general">2. General Budgets</label>
                </div>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input" type="checkbox" id="inc_expenses" name="inc_expenses" value="1" <?= $inc_expenses ? 'checked' : ''; ?> onchange="submitFilter()">
                    <label class="form-check-label fw-semibold" for="inc_expenses">3. Itemized Expenses</label>
                </div>
            </div>
        </form>
    </div>

    <div class="document-page page-<?= strtolower($paper_size); ?> page-<?= $orientation; ?>">
        
        <div class="doc-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <?php if (file_exists('logo.png')): ?>
                    <img src="logo.png" alt="Logo" class="institution-logo">
                <?php endif; ?>
                <div>
                    <h3 class="fw-bold text-uppercase m-0 text-primary" style="letter-spacing: 0.5px;">Grace Mwatate Children's Home</h3>
                    <div class="small text-muted">P.O. Box 1024 - Mwatate, Kenya | Official Financial Summary</div>
                    <div class="small text-muted">Contact: info@gracemwatate.org</div>
                </div>
            </div>
            <div class="text-end">
                <div class="badge bg-primary text-white px-3 py-2 text-uppercase mb-1 shadow-sm">
                    <?= !empty($selected_child_name) ? 'Individual Statement' : 'Financial Statement'; ?>
                </div>
                <div class="small fw-bold text-dark">Date: <?= date('d M, Y'); ?></div>
                <div class="small text-muted">Ref: GMC-FIN-<?= date('Ym'); ?></div>
            </div>
        </div>

        <?php if (!empty($selected_child_name)): ?>
            <div class="alert alert-primary py-2 px-3 mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <i class="fa-solid fa-user-graduate me-2"></i><strong>Child Profile Filter:</strong> <?= htmlspecialchars($selected_child_name); ?>
                </div>
                <span class="badge bg-white text-primary fw-bold">Individual Report</span>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="summary-box">
                    <div class="small text-muted text-uppercase fw-bold">Total Allocated</div>
                    <div class="fs-5 fw-bold text-primary">KES <?= number_format($total_budget, 2); ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="summary-box">
                    <div class="small text-muted text-uppercase fw-bold">Total Expenses</div>
                    <div class="fs-5 fw-bold text-danger">KES <?= number_format($total_expenses, 2); ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="summary-box">
                    <div class="small text-muted text-uppercase fw-bold">Net Balance</div>
                    <div class="fs-5 fw-bold <?= $remaining_balance < 0 ? 'text-danger' : 'text-success'; ?>">
                        KES <?= number_format($remaining_balance, 2); ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($inc_child): ?>
        <div class="section-title">1. Children Specific Allocations</div>
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Beneficiary / Child</th>
                    <th>School / Location</th>
                    <th>Title / Purpose</th>
                    <th>Category</th>
                    <th class="text-end">Amount (KES)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $count = 1;
                if ($child_budgets_res && $child_budgets_res->num_rows > 0): 
                    while ($cb = $child_budgets_res->fetch_assoc()): 
                        $childName = !empty($cb['first_name']) ? htmlspecialchars(trim($cb['first_name'] . ' ' . $cb['second_name'] . ' ' . $cb['surname'])) : 'General Group Allocation';
                ?>
                    <tr>
                        <td class="text-center"><?= $count++; ?></td>
                        <td class="fw-bold text-dark"><?= $childName; ?></td>
                        <td><?= htmlspecialchars($cb['school_name'] ?? 'N/A'); ?></td>
                        <td><?= htmlspecialchars($cb['title']); ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($cb['category']); ?></span></td>
                        <td class="fw-bold text-end"><?= number_format($cb['allocated_amount'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
                    <tr class="total-row-primary fw-bold">
                        <td colspan="5" class="text-end text-uppercase">Total Child Allocations:</td>
                        <td class="text-end">KES <?= number_format($total_child_budget, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No child allocations match the criteria.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php if ($inc_general): ?>
        <div class="section-title">2. General Budget Summary</div>
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Allocation Title</th>
                    <th>Category</th>
                    <th>Period</th>
                    <th>Status</th>
                    <th class="text-end">Allocated (KES)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $count = 1;
                if ($budgets_res && $budgets_res->num_rows > 0): 
                    while ($b = $budgets_res->fetch_assoc()): 
                ?>
                    <tr>
                        <td class="text-center"><?= $count++; ?></td>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($b['title']); ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($b['category']); ?></span></td>
                        <td><?= date("F", mktime(0, 0, 0, $b['period_month'], 10)) . ' ' . $b['period_year']; ?></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?= htmlspecialchars($b['status']); ?></span></td>
                        <td class="fw-bold text-end"><?= number_format($b['allocated_amount'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
                    <tr class="total-row-info fw-bold">
                        <td colspan="5" class="text-end text-uppercase">Total General Budget:</td>
                        <td class="text-end">KES <?= number_format($total_general_budget, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No general budgets match the criteria.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php if ($inc_expenses): ?>
        <div class="section-title">3. Itemized Expenditure Breakdown</div>
        <table class="table-custom">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Expense Item</th>
                    <th>Category</th>
                    <th>Pay Method</th>
                    <th>Ref No.</th>
                    <th class="text-end">Spent (KES)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($expenses_res && $expenses_res->num_rows > 0): 
                    while ($e = $expenses_res->fetch_assoc()): 
                ?>
                    <tr>
                        <td><?= date("d/m/Y", strtotime($e['expense_date'])); ?></td>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($e['title']); ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($e['category']); ?></span></td>
                        <td><?= htmlspecialchars($e['payment_method']); ?></td>
                        <td><code><?= htmlspecialchars($e['receipt_ref'] ?? '-'); ?></code></td>
                        <td class="fw-bold text-end text-danger"><?= number_format($e['amount'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
                    <tr class="total-row-danger fw-bold">
                        <td colspan="5" class="text-end text-uppercase">Total Expenditures:</td>
                        <td class="text-end">KES <?= number_format($total_expenses, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No expenses match the criteria.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="row pt-5 mt-4">
            <div class="col-6">
                <div class="border-top border-secondary-subtle pt-2">
                    <div class="fw-bold text-dark">Prepared By:</div>
                    <div class="text-muted small">Accountant / Home Administrator</div>
                    <div class="text-muted small mt-2">Signature: ______________________</div>
                </div>
            </div>
            <div class="col-6 text-end">
                <div class="border-top border-secondary-subtle pt-2">
                    <div class="fw-bold text-dark">Approved By:</div>
                    <div class="text-muted small">Director / Trustee</div>
                    <div class="text-muted small mt-2">Signature: ______________________</div>
                </div>
            </div>
        </div>

    </div>

    <script>
        function showSpinner() {
            const overlay = document.getElementById('spinnerOverlay');
            overlay.classList.add('active');
        }

        function submitFilter() {
            showSpinner();
            document.getElementById('filterForm').submit();
        }

        function triggerPrint() {
            window.print();
        }
    </script>
</body>
</html>