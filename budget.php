<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Setup
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "grace_home";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Auto-Create Missing child_budgets Table
$conn->query("CREATE TABLE IF NOT EXISTS child_budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NULL,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    allocated_amount DECIMAL(12,2) DEFAULT 0.00,
    period_month INT NOT NULL,
    period_year INT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Form Submissions Handling with PRG Pattern
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Add General Budget
    if (isset($_POST['action']) && $_POST['action'] === 'add_budget') {
        $title = $conn->real_escape_string($_POST['title']);
        $category = $conn->real_escape_string($_POST['category']);
        $amount = floatval($_POST['allocated_amount']);
        $month = intval($_POST['period_month']);
        $year = intval($_POST['period_year']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $stmt = $conn->prepare("INSERT INTO budgets (title, category, allocated_amount, period_month, period_year, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdiis", $title, $category, $amount, $month, $year, $notes);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'success', title: 'Budget Created!', text: 'New budget allocation saved successfully.', timer: 2000, showConfirmButton: false });";
        } else {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to create budget record.' });";
        }
        $stmt->close();
        header("Location: budget.php");
        exit();
    }

    // Edit General Budget
    if (isset($_POST['action']) && $_POST['action'] === 'edit_budget') {
        $id = intval($_POST['budget_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $category = $conn->real_escape_string($_POST['category']);
        $amount = floatval($_POST['allocated_amount']);
        $status = $conn->real_escape_string($_POST['status']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $stmt = $conn->prepare("UPDATE budgets SET title=?, category=?, allocated_amount=?, status=?, notes=? WHERE id=?");
        $stmt->bind_param("ssdssi", $title, $category, $amount, $status, $notes, $id);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'success', title: 'Budget Updated!', text: 'Budget details updated successfully.', timer: 2000, showConfirmButton: false });";
        } else {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to update budget.' });";
        }
        $stmt->close();
        header("Location: budget.php");
        exit();
    }

    // Add Expense Entry
    if (isset($_POST['action']) && $_POST['action'] === 'add_expense') {
        $budget_id = !empty($_POST['budget_id']) ? intval($_POST['budget_id']) : NULL;
        $title = $conn->real_escape_string($_POST['title']);
        $category = $conn->real_escape_string($_POST['category']);
        $amount = floatval($_POST['amount']);
        $expense_date = $_POST['expense_date'];
        $payment_method = $conn->real_escape_string($_POST['payment_method']);
        $receipt_ref = $conn->real_escape_string($_POST['receipt_ref']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $stmt = $conn->prepare("INSERT INTO expenses (budget_id, title, category, amount, expense_date, payment_method, receipt_ref, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdssss", $budget_id, $title, $category, $amount, $expense_date, $payment_method, $receipt_ref, $notes);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'success', title: 'Expense Logged!', text: 'Expense record saved successfully.', timer: 2000, showConfirmButton: false });";
        } else {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to log expense.' });";
        }
        $stmt->close();
        header("Location: budget.php");
        exit();
    }

    // Edit Expense Entry
    if (isset($_POST['action']) && $_POST['action'] === 'edit_expense') {
        $id = intval($_POST['expense_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $category = $conn->real_escape_string($_POST['category']);
        $amount = floatval($_POST['amount']);
        $expense_date = $_POST['expense_date'];
        $payment_method = $conn->real_escape_string($_POST['payment_method']);
        $receipt_ref = $conn->real_escape_string($_POST['receipt_ref']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $stmt = $conn->prepare("UPDATE expenses SET title=?, category=?, amount=?, expense_date=?, payment_method=?, receipt_ref=?, notes=? WHERE id=?");
        $stmt->bind_param("ssdssssi", $title, $category, $amount, $expense_date, $payment_method, $receipt_ref, $notes, $id);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'success', title: 'Expense Updated!', text: 'Expense entry updated successfully.', timer: 2000, showConfirmButton: false });";
        } else {
            $_SESSION['flash_msg'] = "Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to update expense.' });";
        }
        $stmt->close();
        header("Location: budget.php");
        exit();
    }

    // Add Child Specific Budget
    if (isset($_POST['action']) && $_POST['action'] === 'add_child_budget') {
        $title = $conn->real_escape_string($_POST['title']);
        $category = $conn->real_escape_string($_POST['category']);
        $amount = floatval($_POST['allocated_amount']);
        $month = intval($_POST['period_month']);
        $year = intval($_POST['period_year']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $child_ids = isset($_POST['child_ids']) ? $_POST['child_ids'] : [];

        if (empty($child_ids)) {
            $stmt = $conn->prepare("INSERT INTO child_budgets (child_id, title, category, allocated_amount, period_month, period_year, notes) VALUES (NULL, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdiis", $title, $category, $amount, $month, $year, $notes);
            $stmt->execute();
            $stmt->close();

            $b_stmt = $conn->prepare("INSERT INTO budgets (title, category, allocated_amount, period_month, period_year, status, notes) VALUES (?, ?, ?, ?, ?, 'Active', ?)");
            $b_title = "Kids Allocation: " . $title;
            $b_stmt->bind_param("ssdiis", $b_title, $category, $amount, $month, $year, $notes);
            $b_stmt->execute();
            $b_stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO child_budgets (child_id, title, category, allocated_amount, period_month, period_year, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $total_allocation = 0;
            $selected_names = [];

            foreach ($child_ids as $cid) {
                $c_id = intval($cid);
                $stmt->bind_param("issdiis", $c_id, $title, $category, $amount, $month, $year, $notes);
                $stmt->execute();
                $total_allocation += $amount;

                $c_res = $conn->query("SELECT first_name, surname FROM children WHERE id = $c_id");
                if ($c_res && $c_row = $c_res->fetch_assoc()) {
                    $selected_names[] = $c_row['first_name'] . ' ' . $c_row['surname'];
                }
            }
            $stmt->close();

            $b_stmt = $conn->prepare("INSERT INTO budgets (title, category, allocated_amount, period_month, period_year, status, notes) VALUES (?, ?, ?, ?, ?, 'Active', ?)");
            $b_title = $title . " (" . count($child_ids) . " Children)";
            $combined_notes = "Allocated KES " . number_format($amount, 2) . " each for: " . implode(", ", $selected_names) . ". " . $notes;
            $b_stmt->bind_param("ssdiis", $b_title, $category, $total_allocation, $month, $year, $combined_notes);
            $b_stmt->execute();
            $b_stmt->close();
        }

        $_SESSION['flash_msg'] = "Swal.fire({ icon: 'success', title: 'Child Budget Saved!', text: 'Allocations logged to child records and total budget successfully.', timer: 2000, showConfirmButton: false });";
        header("Location: budget.php");
        exit();
    }
}

// Flash Message Handling
$alert_script = "";
if (isset($_SESSION['flash_msg'])) {
    $alert_script = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}

// Fetch Financial Totals
$total_budget = $conn->query("SELECT SUM(allocated_amount) AS total FROM budgets")->fetch_assoc()['total'] ?? 0;
$total_expenses = $conn->query("SELECT SUM(amount) AS total FROM expenses")->fetch_assoc()['total'] ?? 0;
$remaining_balance = $total_budget - $total_expenses;

// Fetch Children Directory List
$children_res = $conn->query("SELECT id, first_name, second_name, surname, passport_photo, school_name, current_grade FROM children ORDER BY first_name ASC");
$children_list = [];
if ($children_res) {
    while ($child = $children_res->fetch_assoc()) {
        $children_list[] = $child;
    }
}

// Expense & Budget Monthly Trends (Dynamic DB Aggregation)
$monthly_expenses = array_fill(1, 12, 0);
$exp_trend_res = $conn->query("SELECT MONTH(expense_date) as exp_month, SUM(amount) as total FROM expenses WHERE YEAR(expense_date) = YEAR(CURRENT_DATE()) GROUP BY MONTH(expense_date)");
if ($exp_trend_res) {
    while($row = $exp_trend_res->fetch_assoc()) {
        $monthly_expenses[(int)$row['exp_month']] = (float)$row['total'];
    }
}

$monthly_budgets = array_fill(1, 12, 0);
$bud_trend_res = $conn->query("SELECT period_month, SUM(allocated_amount) as total FROM budgets WHERE period_year = YEAR(CURRENT_DATE()) GROUP BY period_month");
if ($bud_trend_res) {
    while($row = $bud_trend_res->fetch_assoc()) {
        $monthly_budgets[(int)$row['period_month']] = (float)$row['total'];
    }
}

// Datasets for Tables
$budgets_res = $conn->query("SELECT * FROM budgets ORDER BY id DESC");
$expenses_res = $conn->query("SELECT e.*, b.title as budget_title FROM expenses e LEFT JOIN budgets b ON e.budget_id = b.id ORDER BY e.expense_date DESC");
$child_budgets_res = $conn->query("SELECT cb.*, c.first_name, c.second_name, c.surname, c.passport_photo, c.school_name, c.current_grade 
                                  FROM child_budgets cb 
                                  LEFT JOIN children c ON cb.child_id = c.id 
                                  ORDER BY cb.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget & Expense Directory - Grace Mwatate Children's Home</title>
    
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --sidebar-width: 260px;
            --topbar-height: 65px;
            --bg-light: #f8fafc;
        }

        body {
            background-color: var(--bg-light);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            color: #334155;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topbar-height);
            padding: 2rem;
            min-height: calc(100vh - var(--topbar-height));
            transition: margin-left 0.3s ease;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
        }

        .stat-card.budget::before { background-color: #2563eb; }
        .stat-card.spent::before { background-color: #dc2626; }
        .stat-card.balance::before { background-color: #059669; }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
        }

        .chart-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
        }

        .table-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #64748b;
            padding: 0.85rem 1.25rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .nav-tabs .nav-link:hover {
            color: #0f766e;
            background-color: #f1f5f9;
        }

        .nav-tabs .nav-link.active {
            background-color: #ccfbf1;
            color: #0f766e;
            font-weight: 700;
        }

        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        .modal-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 1.25rem 1.5rem;
        }

        .modal-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1rem 1.5rem;
        }

        .child-select-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 8px;
            transition: all 0.2s;
        }

        .child-select-card:hover {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
        }

        .table > :not(caption) > * > * {
            padding: 0.9rem 1rem;
        }

        .sno-badge {
            display: inline-block;
            min-width: 28px;
            padding: 3px 6px;
            background-color: #f1f5f9;
            color: #475569;
            border-radius: 6px;
            text-align: center;
            font-weight: 600;
            font-size: 0.8rem;
        }

        @media (max-width: 991.98px) {
            .main-content {
                margin-left: 0;
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>

    <?php include_once "usersidebar.php"; ?>
    <?php include_once "usernavbar.php"; ?>

    <main class="main-content">
        <!-- Top Title & Action Controls -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark m-0">Financial & Expense Directory</h3>
                <p class="text-muted small m-0">Track budgets, monitor monthly expenditures, and allocate child funding.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <!-- PRINT DIRECTORY OPENS IN NEW TAB -->
                <a href="printbudget.php" target="_blank" rel="noopener noreferrer" class="btn btn-dark btn-sm rounded-3 px-3 shadow-sm d-inline-flex align-items-center">
                    <i class="fa-solid fa-arrow-up-right-from-square me-2"></i> Print Directory
                </a>
                <button class="btn btn-primary btn-sm rounded-3 px-3 shadow-sm" style="background-color: #8b5cf6; border: none;" data-bs-toggle="modal" data-bs-target="#addChildBudgetModal">
                    <i class="fa-solid fa-child me-1"></i> Budget for Kid
                </button>
                <button class="btn btn-primary btn-sm rounded-3 px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
                    <i class="fa-solid fa-plus me-1"></i> New General Budget
                </button>
                <button class="btn btn-success btn-sm rounded-3 px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                    <i class="fa-solid fa-receipt me-1"></i> Log Expense
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards (Working JavaScript Dynamic Counters) -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="stat-card budget d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase text-muted fw-semibold small">Total Budget Allocation</div>
                        <div class="fs-3 fw-bold text-primary mt-1">
                            KES <span class="counter-value" data-target="<?= $total_budget; ?>">0.00</span>
                        </div>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-wallet"></i></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card spent d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase text-muted fw-semibold small">Total Expenses Spent</div>
                        <div class="fs-3 fw-bold text-danger mt-1">
                            KES <span class="counter-value" data-target="<?= $total_expenses; ?>">0.00</span>
                        </div>
                    </div>
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-money-bill-trend-up"></i></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card balance d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase text-muted fw-semibold small">Remaining Net Balance</div>
                        <div class="fs-3 fw-bold <?= $remaining_balance < 0 ? 'text-danger' : 'text-success'; ?> mt-1">
                            KES <span class="counter-value" data-target="<?= $remaining_balance; ?>">0.00</span>
                        </div>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-scale-balanced"></i></div>
                </div>
            </div>
        </div>

        <!-- Animated Charts Section -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-6">
                <div class="chart-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold text-dark m-0">Monthly Budget Allocation Trend</h6>
                            <small class="text-muted">Live DB allocation stats for <?= date('Y'); ?></small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="fa-solid fa-chart-line me-1"></i> Allocation</span>
                    </div>
                    <div style="position: relative; height:220px;">
                        <canvas id="incomeChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="chart-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold text-dark m-0">Monthly Expense Spending Trend</h6>
                            <small class="text-muted">Live DB spending stats for <?= date('Y'); ?></small>
                        </div>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fa-solid fa-chart-line me-1"></i> Spending</span>
                    </div>
                    <div style="position: relative; height:220px;">
                        <canvas id="expenseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabbed Directory Tables Section -->
        <div class="table-card p-3">
            <ul class="nav nav-tabs border-bottom mb-3" id="directoryTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="child-tab" data-bs-toggle="tab" data-bs-target="#child-panel" type="button" role="tab"><i class="fa-solid fa-child me-2"></i>Children Specific Budgets</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="general-tab" data-bs-toggle="tab" data-bs-target="#general-panel" type="button" role="tab"><i class="fa-solid fa-list-check me-2"></i>General Budgets</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="expense-tab" data-bs-target="#expense-panel" data-bs-toggle="tab" type="button" role="tab"><i class="fa-solid fa-receipt me-2"></i>Expense Tracker</button>
                </li>
            </ul>

            <div class="tab-content" id="directoryTabsContent">
                
                <!-- Tab 1: Children Specific Budgets -->
                <div class="tab-pane fade show active" id="child-panel" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr class="text-uppercase text-muted small">
                                    <th style="width: 60px;">S.No</th>
                                    <th>Child Profile</th>
                                    <th>Title / Item</th>
                                    <th>Category</th>
                                    <th>Period</th>
                                    <th>Allocated</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($child_budgets_res && $child_budgets_res->num_rows > 0): ?>
                                    <?php $sno = 1; while ($cb = $child_budgets_res->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="sno-badge"><?= $sno++; ?></span></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (!empty($cb['passport_photo']) && file_exists('uploads/' . $cb['passport_photo'])): ?>
                                                        <img src="uploads/<?= htmlspecialchars($cb['passport_photo']); ?>" class="rounded-circle border" width="36" height="36" style="object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                                            <i class="fa-solid fa-user"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="fw-bold small text-dark"><?= !empty($cb['first_name']) ? htmlspecialchars($cb['first_name'] . ' ' . $cb['surname']) : 'General Group'; ?></div>
                                                        <small class="text-muted" style="font-size:0.7rem;"><?= htmlspecialchars($cb['school_name'] ?? 'N/A'); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars($cb['title']); ?></td>
                                            <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><?= htmlspecialchars($cb['category']); ?></span></td>
                                            <td><?= date("F", mktime(0, 0, 0, $cb['period_month'], 10)) . ' ' . $cb['period_year']; ?></td>
                                            <td class="fw-bold text-dark">KES <?= number_format($cb['allocated_amount'], 2); ?></td>
                                            <td class="small text-muted"><?= htmlspecialchars($cb['notes'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No child specific budget records found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 2: General Budgets -->
                <div class="tab-pane fade" id="general-panel" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr class="text-uppercase text-muted small">
                                    <th style="width: 60px;">S.No</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Period</th>
                                    <th>Allocated Amount</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($budgets_res && $budgets_res->num_rows > 0): ?>
                                    <?php $sno = 1; while ($b = $budgets_res->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="sno-badge"><?= $sno++; ?></span></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($b['title']); ?></td>
                                            <td><span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1"><?= htmlspecialchars($b['category']); ?></span></td>
                                            <td><?= date("F", mktime(0, 0, 0, $b['period_month'], 10)) . ' ' . $b['period_year']; ?></td>
                                            <td class="fw-bold text-dark">KES <?= number_format($b['allocated_amount'], 2); ?></td>
                                            <td><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><?= htmlspecialchars($b['status']); ?></span></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-primary rounded-2" data-bs-toggle="modal" data-bs-target="#editBudgetModal<?= $b['id']; ?>"><i class="fa-solid fa-pen-to-square me-1"></i> Edit</button>
                                            </td>
                                        </tr>

                                        <!-- Edit General Budget Modal -->
                                        <div class="modal fade" id="editBudgetModal<?= $b['id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="edit_budget">
                                                        <input type="hidden" name="budget_id" value="<?= $b['id']; ?>">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Budget Record</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Title</label>
                                                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($b['title']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Category</label>
                                                                <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($b['category']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Allocated Amount (KES)</label>
                                                                <input type="number" step="0.01" name="allocated_amount" class="form-control" value="<?= $b['allocated_amount']; ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Status</label>
                                                                <select name="status" class="form-select">
                                                                    <option value="Draft" <?= $b['status'] == 'Draft' ? 'selected' : ''; ?>>Draft</option>
                                                                    <option value="Approved" <?= $b['status'] == 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                                                    <option value="Active" <?= $b['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                                    <option value="Closed" <?= $b['status'] == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Notes</label>
                                                                <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($b['notes'] ?? ''); ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary px-4">Update Allocation</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No general budgets allocated.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Expense Tracker -->
                <div class="tab-pane fade" id="expense-panel" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr class="text-uppercase text-muted small">
                                    <th style="width: 60px;">S.No</th>
                                    <th>Expense Title</th>
                                    <th>Category</th>
                                    <th>Date</th>
                                    <th>Payment Method</th>
                                    <th>Amount Spent</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($expenses_res && $expenses_res->num_rows > 0): ?>
                                    <?php $sno = 1; while ($e = $expenses_res->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="sno-badge"><?= $sno++; ?></span></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($e['title']); ?></td>
                                            <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><?= htmlspecialchars($e['category']); ?></span></td>
                                            <td><?= date("d M, Y", strtotime($e['expense_date'])); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($e['payment_method']); ?></span></td>
                                            <td class="fw-bold text-danger">KES <?= number_format($e['amount'], 2); ?></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-primary rounded-2" data-bs-toggle="modal" data-bs-target="#editExpenseModal<?= $e['id']; ?>"><i class="fa-solid fa-pen-to-square me-1"></i> Edit</button>
                                            </td>
                                        </tr>

                                        <!-- Edit Expense Modal -->
                                        <div class="modal fade" id="editExpenseModal<?= $e['id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="edit_expense">
                                                        <input type="hidden" name="expense_id" value="<?= $e['id']; ?>">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Expense Record</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Title</label>
                                                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($e['title']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Category</label>
                                                                <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($e['category']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Amount Spent (KES)</label>
                                                                <input type="number" step="0.01" name="amount" class="form-control" value="<?= $e['amount']; ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Date</label>
                                                                <input type="date" name="expense_date" class="form-control" value="<?= $e['expense_date']; ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Payment Method</label>
                                                                <select name="payment_method" class="form-select">
                                                                    <option value="Cash" <?= $e['payment_method'] == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                                                    <option value="M-Pesa" <?= $e['payment_method'] == 'M-Pesa' ? 'selected' : ''; ?>>M-Pesa</option>
                                                                    <option value="Bank Transfer" <?= $e['payment_method'] == 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                                                    <option value="Cheque" <?= $e['payment_method'] == 'Cheque' ? 'selected' : ''; ?>>Cheque</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Receipt / Reference Ref</label>
                                                                <input type="text" name="receipt_ref" class="form-control" value="<?= htmlspecialchars($e['receipt_ref'] ?? ''); ?>">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Notes</label>
                                                                <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($e['notes'] ?? ''); ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary px-4">Update Expense</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No logged expenses found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal: Add General Budget -->
    <div class="modal fade" id="addBudgetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_budget">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-plus text-primary me-2"></i>New General Budget</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Budget Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Monthly Kitchen Supplies" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g. Food, Utilities, Healthcare" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Allocated Amount (KES)</label>
                            <input type="number" step="0.01" name="allocated_amount" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Month</label>
                                <select name="period_month" class="form-select">
                                    <?php for($m=1;$m<=12;$m++): ?>
                                        <option value="<?= $m; ?>" <?= $m == date('n') ? 'selected' : ''; ?>><?= date('F', mktime(0,0,0,$m,10)); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Year</label>
                                <select name="period_year" class="form-select">
                                    <option value="2026" selected>2026</option>
                                    <option value="2027">2027</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional details..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Save Allocation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Add Expense -->
    <div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_expense">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-receipt text-success me-2"></i>Log New Expense</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Expense Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Bought Vegetables & Rice" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g. Food, Utilities" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Amount Spent (KES)</label>
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="Cash">Cash</option>
                                <option value="M-Pesa">M-Pesa</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Receipt Ref Number</label>
                            <input type="text" name="receipt_ref" class="form-control" placeholder="Optional Receipt or Transaction ID">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional expense details..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4">Log Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Budget For Kid -->
    <div class="modal fade" id="addChildBudgetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_child_budget">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-child me-2" style="color:#8b5cf6;"></i>Allocate Budget for Specific Child</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Allocation Title</label>
                                    <input type="text" name="title" class="form-control" placeholder="e.g. School Fees, Uniform, Medical" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Category</label>
                                    <input type="text" name="category" class="form-control" placeholder="e.g. Education, Apparel" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Amount Per Child (KES)</label>
                                    <input type="number" step="0.01" name="allocated_amount" class="form-control" placeholder="0.00" required>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Month</label>
                                        <select name="period_month" class="form-select">
                                            <?php for($m=1;$m<=12;$m++): ?>
                                                <option value="<?= $m; ?>" <?= $m == date('n') ? 'selected' : ''; ?>><?= date('F', mktime(0,0,0,$m,10)); ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Year</label>
                                        <select name="period_year" class="form-select">
                                            <option value="2026" selected>2026</option>
                                            <option value="2027">2027</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Additional details..."></textarea>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                                    <span>Select Beneficiary Children</span>
                                    <small class="text-muted">Uncheck all for general group</small>
                                </label>
                                <input type="text" id="searchChildInput" class="form-control form-control-sm mb-2" placeholder="Filter kids by name...">
                                <div style="max-height: 280px; overflow-y: auto;" class="border rounded-3 p-2 bg-light">
                                    <?php if (!empty($children_list)): ?>
                                        <?php foreach ($children_list as $child_item): ?>
                                            <div class="child-select-card bg-white d-flex align-items-center gap-2">
                                                <input class="form-check-input flex-shrink-0" type="checkbox" name="child_ids[]" value="<?= $child_item['id']; ?>" id="child_check_<?= $child_item['id']; ?>">
                                                <label class="form-check-label flex-grow-1 cursor-pointer" for="child_check_<?= $child_item['id']; ?>">
                                                    <div class="fw-bold small text-dark child-name-label"><?= htmlspecialchars($child_item['first_name'] . ' ' . $child_item['surname']); ?></div>
                                                    <div class="text-muted" style="font-size: 0.7rem;"><?= htmlspecialchars($child_item['school_name'] ?? 'N/A'); ?> • <?= htmlspecialchars($child_item['current_grade'] ?? 'N/A'); ?></div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-muted small py-3 text-center">No active child profiles found.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4" style="background-color: #8b5cf6; border: none;">Save Child Budget</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Trigger Session Alerts
        <?= $alert_script; ?>

        // Smooth Counter Animation for Stat Cards
        function animateValue(obj, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const currentVal = progress * (end - start) + start;
                obj.innerText = currentVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        document.addEventListener("DOMContentLoaded", () => {
            const counters = document.querySelectorAll('.counter-value');
            counters.forEach(counter => {
                const target = parseFloat(counter.getAttribute('data-target')) || 0;
                animateValue(counter, 0, target, 1200);
            });
        });

        // Chart Datasets dynamically queried from PHP DB
        const monthsArr = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const budgetData = <?= json_encode(array_values($monthly_budgets)); ?>;
        const expenseData = <?= json_encode(array_values($monthly_expenses)); ?>;

        // Custom Gradient Setup & Animated Income Chart
        const ctxIncome = document.getElementById('incomeChart').getContext('2d');
        const gradientIncome = ctxIncome.createLinearGradient(0, 0, 0, 200);
        gradientIncome.addColorStop(0, 'rgba(37, 99, 235, 0.35)');
        gradientIncome.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

        new Chart(ctxIncome, {
            type: 'line',
            data: {
                labels: monthsArr,
                datasets: [{
                    label: 'Allocated (KES)',
                    data: budgetData,
                    borderColor: '#2563eb',
                    borderWidth: 3,
                    backgroundColor: gradientIncome,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1800,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 12,
                        titleFont: { size: 13, weight: 'bold' },
                        bodyFont: { size: 12 },
                        callbacks: {
                            label: function(context) {
                                return ' Allocated: KES ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { color: '#f1f5f9' },
                        ticks: { font: { size: 11 } }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });

        // Custom Gradient Setup & Animated Expense Chart
        const ctxExpense = document.getElementById('expenseChart').getContext('2d');
        const gradientExpense = ctxExpense.createLinearGradient(0, 0, 0, 200);
        gradientExpense.addColorStop(0, 'rgba(220, 38, 38, 0.35)');
        gradientExpense.addColorStop(1, 'rgba(220, 38, 38, 0.0)');

        new Chart(ctxExpense, {
            type: 'line',
            data: {
                labels: monthsArr,
                datasets: [{
                    label: 'Spent (KES)',
                    data: expenseData,
                    borderColor: '#dc2626',
                    borderWidth: 3,
                    backgroundColor: gradientExpense,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#dc2626',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1800,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 12,
                        titleFont: { size: 13, weight: 'bold' },
                        bodyFont: { size: 12 },
                        callbacks: {
                            label: function(context) {
                                return ' Spent: KES ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { color: '#f1f5f9' },
                        ticks: { font: { size: 11 } }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });

        // Child Search/Filter inside Modal
        document.getElementById('searchChildInput')?.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.child-select-card');
            cards.forEach(card => {
                const name = card.querySelector('.child-name-label').textContent.toLowerCase();
                card.style.display = name.includes(term) ? 'flex' : 'none';
            });
        });
    </script>
</body>
</html>