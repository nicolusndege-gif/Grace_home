<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Centralized database connection ($pdo)
require_once 'db.php';

// Authentication Check
$is_logged_in = !empty($_SESSION);

// Selected Filters
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m'));

// --- REAL DATABASE QUERIES (PDO) ---

// 1. Expenses & Budget Aggregation
$financial_data = ['total_expenses' => 0, 'expense_count' => 0, 'total_budget' => 0];
try {
    $expense_sql = "SELECT 
        COALESCE(SUM(amount), 0) AS total_expenses,
        COUNT(id) AS expense_count
        FROM expenses 
        WHERE YEAR(expense_date) = ?";
    $stmt = $pdo->prepare($expense_sql);
    $stmt->execute([$selected_year]);
    $exp_res = $stmt->fetch();
    if ($exp_res) { 
        $financial_data['total_expenses'] = $exp_res['total_expenses'];
        $financial_data['expense_count'] = $exp_res['expense_count'];
    }

    $budget_sql = "SELECT COALESCE(SUM(allocated_amount), 0) AS total_budget 
                  FROM budgets 
                  WHERE period_year = ?";
    $b_stmt = $pdo->prepare($budget_sql);
    $b_stmt->execute([$selected_year]);
    $b_res = $b_stmt->fetch();
    if ($b_res) {
        $financial_data['total_budget'] = $b_res['total_budget'];
    }
} catch (PDOException $e) {}

// 2. Staff Overview
$staff_data = ['total_staff' => 0, 'active_staff' => 0, 'male' => 0, 'female' => 0];
try {
    $staff_sql = "SELECT 
        COUNT(id) AS total_staff,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_staff,
        SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) AS male,
        SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) AS female
        FROM staff_members";
    $stmt = $pdo->query($staff_sql);
    $res = $stmt->fetch();
    if ($res) { 
        $staff_data = $res; 
    }
} catch (PDOException $e) {}

// 3. Store Inventory & Transactions Overview
$store_data = ['total_items' => 0, 'total_in' => 0, 'total_out' => 0];
try {
    $store_sql = "SELECT 
        (SELECT COUNT(id) FROM store_items) AS total_items,
        (SELECT COALESCE(SUM(quantity), 0) FROM store_transactions WHERE transaction_type = 'IN' AND YEAR(created_at) = ?) AS total_in,
        (SELECT COALESCE(SUM(quantity), 0) FROM store_transactions WHERE transaction_type = 'OUT' AND YEAR(created_at) = ?) AS total_out";
    $stmt = $pdo->prepare($store_sql);
    $stmt->execute([$selected_year, $selected_year]);
    $res = $stmt->fetch();
    if ($res) { 
        $store_data = $res; 
    }
} catch (PDOException $e) {}

// 4. Visitors & Guest Counts
$visitor_data = ['total_visitors' => 0, 'total_guests' => 0];
try {
    $visitor_sql = "SELECT 
        (SELECT COUNT(id) FROM visitors WHERE YEAR(visit_date) = ?) AS total_visitors,
        (SELECT COUNT(vg.id) FROM visitor_guests vg JOIN visitors v ON vg.visitor_id = v.id WHERE YEAR(v.visit_date) = ?) AS total_guests";
    $stmt = $pdo->prepare($visitor_sql);
    $stmt->execute([$selected_year, $selected_year]);
    $res = $stmt->fetch();
    if ($res) { 
        $visitor_data = $res; 
    }
} catch (PDOException $e) {}

// 5. Recent Expenses Table
$recent_expenses = [];
try {
    $exp_stmt = $pdo->prepare("SELECT title, category, amount, payment_method, expense_date 
                               FROM expenses 
                               WHERE YEAR(expense_date) = ? 
                               ORDER BY expense_date DESC LIMIT 5");
    $exp_stmt->execute([$selected_year]);
    $recent_expenses = $exp_stmt->fetchAll();
} catch (PDOException $e) {}

// 6. Recent Visitors Table
$recent_visitors = [];
try {
    $vis_stmt = $pdo->prepare("SELECT visitor_name, phone_number, visit_date, visit_reason, brought_items 
                               FROM visitors 
                               WHERE YEAR(visit_date) = ? 
                               ORDER BY visit_date DESC LIMIT 5");
    $vis_stmt->execute([$selected_year]);
    $recent_visitors = $vis_stmt->fetchAll();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grace Home - System Reports</title>

    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="icon" href="logo.png" type="image/png">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; color: black !important; }
            main { margin-left: 0 !important; margin-top: 0 !important; padding: 0 !important; width: 100% !important; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen font-sans antialiased">

    <!-- Navbar Container -->
    <header class="no-print w-full relative z-30">
        <?php include_once 'navbar.php'; ?>
    </header>

    <!-- Page Body Container -->
    <div class="flex min-h-screen relative">
        
        <!-- Fixed Sidebar Area -->
        <aside class="no-print">
            <?php include_once 'adminsidebar.php'; ?>
        </aside>

        <!-- Main Content Area with Explicit Top Margin Offsets for Fixed Navbar Overlap -->
        <main class="flex-1 w-full p-4 sm:p-6 lg:p-8 space-y-6 md:ml-64 mt-16 sm:mt-20 transition-all duration-200">
            
            <!-- Page Title & Filter Header Card -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4 w-full">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">System Reports & Analytics</h1>
                    <p class="text-sm text-gray-500 mt-1">Real-time stats: Expenses, Budgets, Staffing, Stores, and Visitors.</p>
                </div>
                
                <div class="flex flex-wrap items-center gap-3 no-print">
                    <form method="GET" class="flex items-center gap-2">
                        <select name="month" class="bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:ring-2 focus:ring-blue-500 outline-none">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m == $selected_month ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>

                        <select name="year" class="bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:ring-2 focus:ring-blue-500 outline-none">
                            <?php for($y=date('Y'); $y>=2020; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == $selected_year ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>

                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm">
                            Filter
                        </button>
                    </form>

                    <button onclick="window.print()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm">
                        Print Report
                    </button>
                </div>
            </div>

            <!-- KPI Metric Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 w-full">
                <!-- Total Expenses Card -->
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Expenses (<?= $selected_year ?>)</span>
                        <div class="text-2xl font-bold mt-2 text-red-600">
                            $<?= number_format($financial_data['total_expenses'], 2) ?>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 flex justify-between text-xs text-gray-500">
                        <span>Budget: $<?= number_format($financial_data['total_budget'], 2) ?></span>
                        <span><?= number_format($financial_data['expense_count']) ?> Logs</span>
                    </div>
                </div>

                <!-- Staff Card -->
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Staff Members</span>
                        <div class="text-2xl font-bold mt-2 text-blue-600">
                            <?= number_format($staff_data['total_staff']) ?>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                        Active: <?= $staff_data['active_staff'] ?> (M: <?= $staff_data['male'] ?>, F: <?= $staff_data['female'] ?>)
                    </div>
                </div>

                <!-- Store Movements Card -->
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Store Movements</span>
                        <div class="text-2xl font-bold mt-2 text-emerald-600">
                            +<?= number_format($store_data['total_in'], 0) ?> / -<?= number_format($store_data['total_out'], 0) ?>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                        Registered Items: <?= $store_data['total_items'] ?>
                    </div>
                </div>

                <!-- Visitors Card -->
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Visitors</span>
                        <div class="text-2xl font-bold mt-2 text-indigo-600">
                            <?= number_format($visitor_data['total_visitors']) ?>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                        Accompanying Guests: <?= $visitor_data['total_guests'] ?>
                    </div>
                </div>
            </div>

            <!-- Visual Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 w-full">
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-800 mb-4">Staff Gender Ratio</h3>
                    <div class="relative h-64 w-full">
                        <canvas id="staffChart"></canvas>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-800 mb-4">Inventory Movements (IN vs OUT)</h3>
                    <div class="relative h-64 w-full">
                        <canvas id="storeChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Expenses Table -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden w-full">
                <div class="p-5 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-base font-semibold text-gray-800">Recent Expenses (<?= $selected_year ?>)</h3>
                </div>
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-100 text-gray-700 uppercase text-xs font-semibold">
                            <tr>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Title</th>
                                <th class="px-6 py-3">Category</th>
                                <th class="px-6 py-3">Payment Method</th>
                                <th class="px-6 py-3 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (!empty($recent_expenses)): ?>
                                <?php foreach ($recent_expenses as $exp): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($exp['expense_date']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($exp['title']) ?></td>
                                        <td class="px-6 py-4"><span class="bg-gray-100 text-gray-800 text-xs px-2.5 py-1 rounded-full border border-gray-200"><?= htmlspecialchars($exp['category']) ?></span></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($exp['payment_method'] ?? 'Cash') ?></td>
                                        <td class="px-6 py-4 font-semibold text-red-600 text-right">$<?= number_format($exp['amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-400">No expense records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Visitors Table -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden w-full mb-8">
                <div class="p-5 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-base font-semibold text-gray-800">Recent Visitors (<?= $selected_year ?>)</h3>
                </div>
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-100 text-gray-700 uppercase text-xs font-semibold">
                            <tr>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Visitor Name</th>
                                <th class="px-6 py-3">Phone</th>
                                <th class="px-6 py-3">Reason</th>
                                <th class="px-6 py-3">Brought Items</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (!empty($recent_visitors)): ?>
                                <?php foreach ($recent_visitors as $vis): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($vis['visit_date']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($vis['visitor_name']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($vis['phone_number']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($vis['visit_reason']) ?></td>
                                        <td class="px-6 py-4">
                                            <span class="px-2.5 py-1 rounded text-xs font-semibold <?= $vis['brought_items'] === 'Yes' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-gray-100 text-gray-600 border border-gray-200' ?>">
                                                <?= htmlspecialchars($vis['brought_items']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-400">No visitor records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Chart Configuration JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Staff Gender Ratio Chart
            const ctxStaff = document.getElementById('staffChart').getContext('2d');
            new Chart(ctxStaff, {
                type: 'doughnut',
                data: {
                    labels: ['Male Staff', 'Female Staff'],
                    datasets: [{
                        data: [<?= $staff_data['male'] ?>, <?= $staff_data['female'] ?>],
                        backgroundColor: ['#3b82f6', '#ec4899']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });

            // Store Inventory Chart
            const ctxStore = document.getElementById('storeChart').getContext('2d');
            new Chart(ctxStore, {
                type: 'bar',
                data: {
                    labels: ['Items Stocked IN', 'Items Issued OUT'],
                    datasets: [{
                        label: 'Quantity',
                        data: [<?= $store_data['total_in'] ?>, <?= $store_data['total_out'] ?>],
                        backgroundColor: ['#10b981', '#f59e0b']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        });
    </script>
</body>
</html>