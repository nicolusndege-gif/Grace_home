<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Authentication Check
if (!isset($_SESSION['account_id']) && !isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/db.php';

// Handle AJAX Request for Live Search Auto-Prediction
if (isset($_GET['ajax_search']) && !empty($_GET['query'])) {
    header('Content-Type: application/json');
    $searchTerm = '%' . trim($_GET['query']) . '%';
    $results = [];

    try {
        if (isset($pdo)) {
            // Search Children
            $stmtChild = $pdo->prepare("SELECT id, CONCAT(first_name, ' ', surname) as name, 'Child Record' as type FROM children WHERE first_name LIKE ? OR surname LIKE ? LIMIT 4");
            $stmtChild->execute([$searchTerm, $searchTerm]);
            $children = $stmtChild->fetchAll(PDO::FETCH_ASSOC);

            // Search Expenses / Budgets
            $stmtExp = $pdo->prepare("SELECT id, title as name, 'Expense/Budget' as type FROM expenses WHERE title LIKE ? OR category LIKE ? LIMIT 4");
            $stmtExp->execute([$searchTerm, $searchTerm]);
            $expenses = $stmtExp->fetchAll(PDO::FETCH_ASSOC);

            $results = array_merge($children, $expenses);
        }
    } catch (Exception $e) {
        // Fallback quiet
    }

    echo json_encode($results);
    exit;
}

// User First Name Retrieval
$userId = $_SESSION['user_id'] ?? $_SESSION['account_id'] ?? $_SESSION['id'] ?? null;
$adminFirstName = $_SESSION['first_name'] ?? 'Administrator';

// KPI Metrics Initializations
$totalKids = 0;
$totalStaff = 0;
$totalExpenses = 0.0;
$totalBudgets = 0.0;
$totalHealthLogs = 0;

// Chart Data Initializations
$financialDates = [];
$financialBudgets = [];
$financialExpenses = [];

$expenseCategoryLabels = [];
$expenseCategoryValues = [];

$demographicsData = ['Male' => 0, 'Female' => 0, 'Other' => 0];

$admissionsDates = [];
$admissionsCounts = [];

$attendanceDates = [];
$attendanceCounts = [];

$educationData = [];
$countyData = [];
$recentChildren = [];
$recentActivities = [];

try {
    if (isset($pdo)) {
        // Fetch Admin First Name from DB if logged in
        if ($userId) {
            $stmtUser = $pdo->prepare("SELECT first_name FROM users WHERE id = ? LIMIT 1");
            $stmtUser->execute([$userId]);
            $uRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if ($uRow && !empty($uRow['first_name'])) {
                $adminFirstName = $uRow['first_name'];
            }
        }

        // 1. KPI Cards Metrics
        $totalKids = (int)($pdo->query("SELECT COUNT(*) FROM children")->fetchColumn() ?: 0);
        $totalStaff = (int)($pdo->query("SELECT COUNT(*) FROM users WHERE status = 'approved'")->fetchColumn() ?: 0);
        $totalExpenses = (float)($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn() ?: 0);
        $totalBudgets = (float)($pdo->query("SELECT COALESCE(SUM(allocated_amount), 0) FROM budgets")->fetchColumn() ?: 0);
        $totalHealthLogs = (int)($pdo->query("SELECT COUNT(*) FROM health_logs")->fetchColumn() ?: 0);

        // 2. Financial Overview (Past 7 Days Expenses vs Allocated Budget)
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $displayDate = date('M d', strtotime("-$i days"));
            $financialDates[] = $displayDate;

            // Fetch Daily Allocated Budget
            $stmtBud = $pdo->prepare("SELECT COALESCE(SUM(allocated_amount), 0) FROM budgets WHERE DATE(created_at) = ?");
            $stmtBud->execute([$date]);
            $financialBudgets[] = (float)$stmtBud->fetchColumn();

            // Fetch Daily Expenses
            $stmtExp = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE DATE(expense_date) = ? OR DATE(created_at) = ?");
            $stmtExp->execute([$date, $date]);
            $financialExpenses[] = (float)$stmtExp->fetchColumn();
        }

        // 3. Expenses by Category
        $stmtExpCat = $pdo->query("SELECT category, SUM(amount) as total FROM expenses GROUP BY category ORDER BY total DESC LIMIT 5");
        if ($stmtExpCat) {
            while ($row = $stmtExpCat->fetch(PDO::FETCH_ASSOC)) {
                $expenseCategoryLabels[] = $row['category'] ?: 'General';
                $expenseCategoryValues[] = (float)$row['total'];
            }
        }

        // 4. Child Demographics (Gender)
        $stmtGender = $pdo->query("SELECT gender, COUNT(*) as count FROM children GROUP BY gender");
        if ($stmtGender) {
            while ($row = $stmtGender->fetch(PDO::FETCH_ASSOC)) {
                $g = ucfirst(strtolower($row['gender']));
                if (isset($demographicsData[$g])) {
                    $demographicsData[$g] = (int)$row['count'];
                }
            }
        }

        // 5. Admissions Growth (Past 7 Days)
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $admissionsDates[] = date('M d', strtotime("-$i days"));

            $stmtAdm = $pdo->prepare("SELECT COUNT(*) FROM children WHERE DATE(date_joined) = ? OR DATE(created_at) = ?");
            $stmtAdm->execute([$date, $date]);
            $admissionsCounts[] = (int)$stmtAdm->fetchColumn();
        }

        // 6. Health Logs Trend (Past 7 Days)
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $attendanceDates[] = date('M d', strtotime("-$i days"));

            $stmtHealth = $pdo->prepare("SELECT COUNT(*) FROM health_logs WHERE DATE(record_date) = ? OR DATE(created_at) = ?");
            $stmtHealth->execute([$date, $date]);
            $attendanceCounts[] = (int)$stmtHealth->fetchColumn();
        }

        // 7. Education Level Breakdown
        $stmtEdu = $pdo->query("SELECT education_level, COUNT(*) as count FROM children WHERE education_level IS NOT NULL GROUP BY education_level");
        if ($stmtEdu) {
            while ($row = $stmtEdu->fetch(PDO::FETCH_ASSOC)) {
                $educationData[$row['education_level']] = (int)$row['count'];
            }
        }

        // 8. Children Origin by County
        $stmtCounty = $pdo->query("SELECT county, COUNT(*) as count FROM children WHERE county IS NOT NULL AND county != '' GROUP BY county ORDER BY count DESC LIMIT 5");
        if ($stmtCounty) {
            while ($row = $stmtCounty->fetch(PDO::FETCH_ASSOC)) {
                $pct = $totalKids > 0 ? round(($row['count'] / $totalKids) * 100) : 0;
                $countyData[$row['county']] = $pct;
            }
        }

        // 9. Recent Registered Children
        $stmtKids = $pdo->query("SELECT * FROM children ORDER BY id DESC LIMIT 5");
        $recentChildren = $stmtKids ? $stmtKids->fetchAll(PDO::FETCH_ASSOC) : [];

        // 10. Recent Activity Feed
        $stmtAct = $pdo->query("
            (SELECT 'child' as type, CONCAT('New admission: ', first_name, ' ', surname) as title, created_at FROM children)
            UNION
            (SELECT 'budget' as type, CONCAT('Budget allocated: ', title) as title, created_at FROM budgets)
            UNION
            (SELECT 'expense' as type, CONCAT('Expense logged: ', title) as title, created_at FROM expenses)
            ORDER BY created_at DESC LIMIT 4
        ");
        $recentActivities = $stmtAct ? $stmtAct->fetchAll(PDO::FETCH_ASSOC) : [];

    }
} catch (Exception $e) {
    // Database exception handling
}

// Fallback displays
if (empty($expenseCategoryLabels)) {
    $expenseCategoryLabels = ['Utilities', 'Food & Supplies', 'Healthcare', 'Education', 'Maintenance'];
    $expenseCategoryValues = [12000, 45000, 15000, 30000, 8000];
}
if (empty($educationData)) {
    $educationData = ['Primary' => 12, 'Secondary' => 8, 'ECD / Pre-Primary' => 6];
}
if (empty($countyData)) {
    $countyData = ['Taita Taveta' => 50, 'Mombasa' => 25, 'Kilifi' => 15, 'Nairobi' => 10];
}

$budgetUtilizationPct = $totalBudgets > 0 ? min(100, round(($totalExpenses / $totalBudgets) * 100)) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - Grace Mwatate Children's Home</title>

    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- Google Inter Font & Font Awesome 6 -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --bg-main: #f8fafc;
            --card-bg: #ffffff;
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --purple: #8b5cf6;
            --radius: 14px;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.03);
            --shadow-hover: 0 10px 20px -3px rgba(37, 99, 235, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
        }

        .page-wrapper {
            margin-left: var(--user-sidebar-width, 260px);
            padding: 24px;
            margin-top: 60px;
            min-height: calc(100vh - 60px);
            transition: all 0.3s ease;
        }

        /* Header Bar */
        .top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .welcome-title h1 {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-main);
        }

        .welcome-title p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }

        /* Auto-predict Search Engine */
        .search-box {
            position: relative;
        }

        .search-box input {
            background: #fff;
            border: 1px solid var(--border-color);
            padding: 10px 14px 10px 38px;
            border-radius: 20px;
            font-size: 13px;
            outline: none;
            width: 240px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            width: 280px;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 13px;
        }

        .search-results-dropdown {
            position: absolute;
            top: 45px;
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            z-index: 100;
            display: none;
            overflow: hidden;
        }

        .search-result-item {
            padding: 10px 14px;
            font-size: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }

        .search-result-item:hover {
            background: var(--primary-light);
        }

        .search-result-item span.type {
            font-size: 10px;
            background: #e2e8f0;
            padding: 2px 6px;
            border-radius: 4px;
            color: var(--text-muted);
        }

        /* Hover Cards & Margin Scaffolding */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }

        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: #cbd5e1;
        }

        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: transform 0.3s ease;
        }

        .kpi-card:hover .kpi-icon {
            transform: scale(1.1);
        }

        .kpi-title {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 8px;
        }

        .kpi-badge {
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .kpi-sparkline {
            width: 80px;
            height: 40px;
            position: absolute;
            right: 14px;
            bottom: 14px;
        }

        /* Layout Grid System with Proper Margins */
        .grid-row-3 {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }

        .grid-row-4 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }

        .analytics-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 0px;
        }

        .analytics-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .card-head h3 {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-main);
        }

        .chart-wrapper {
            position: relative;
            flex: 1;
            width: 100%;
            min-height: 200px;
        }

        /* Donut Flex Legend */
        .donut-flex-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            height: 100%;
        }

        .donut-canvas-box {
            position: relative;
            width: 130px;
            height: 130px;
        }

        .donut-center-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .donut-center-text span {
            display: block;
            font-size: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .donut-center-text strong {
            font-size: 13px;
            font-weight: 800;
            color: var(--text-main);
        }

        .custom-legend {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }

        .legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11px;
        }

        .legend-label {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
        }

        .legend-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .legend-val {
            font-weight: 700;
            color: var(--text-main);
        }

        /* Regional Progress Bars */
        .region-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 8px;
        }

        .region-item-head {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .progress-bg {
            height: 6px;
            background: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        /* Activity Feed */
        .activity-timeline {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 12px;
        }

        .activity-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
        }

        .activity-details p {
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 2px;
        }

        .activity-details span {
            color: var(--text-muted);
            font-size: 11px;
        }

        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .data-table th {
            text-align: left;
            color: var(--text-muted);
            font-weight: 600;
            padding: 8px 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 10px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        .data-table tr:last-child td { border-bottom: none; }

        .product-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .product-cell img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--border-color);
        }

        /* Radial Gauge */
        .gauge-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .gauge-canvas-wrapper {
            position: relative;
            width: 140px;
            height: 140px;
            margin-bottom: 8px;
        }

        .gauge-center-val {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .gauge-center-val h2 {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-main);
            line-height: 1;
        }

        .gauge-center-val span {
            font-size: 10px;
            color: var(--text-muted);
            font-weight: 600;
        }

        @media (max-width: 1200px) {
            .grid-row-3, .grid-row-4 { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .page-wrapper { margin-left: 0; padding: 16px; }
            .grid-row-3, .grid-row-4 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- Dynamic Layout Navigation -->
    <?php if (file_exists(__DIR__ . '/usersidebar.php')) include __DIR__ . '/usersidebar.php'; ?>
    <?php if (file_exists(__DIR__ . '/usernavbar.php')) include __DIR__ . '/usernavbar.php'; ?>

    <main class="page-wrapper">

        <!-- Top Greeting Header -->
        <div class="top-header">
            <div class="welcome-title">
                <h1>Welcome back, <?= htmlspecialchars($adminFirstName) ?>! 👋</h1>
                <p>Here is what is happening with your budgets, expenses, and care management today.</p>
            </div>
            <div class="header-actions">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" placeholder="Search children or expenses..." autocomplete="off">
                    <div id="searchResults" class="search-results-dropdown"></div>
                </div>
            </div>
        </div>

        <!-- 1. KPI Animated Summary Cards with Sparklines -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div>
                    <div class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-children"></i>
                    </div>
                    <div class="kpi-title" style="margin-top: 10px;">Total Children</div>
                    <div class="kpi-value"><?= number_format($totalKids) ?></div>
                    <div class="kpi-badge" style="color: var(--success);">
                        <i class="fa-solid fa-circle" style="font-size: 8px;"></i> Active Records
                    </div>
                </div>
                <div class="kpi-sparkline"><canvas id="spark1"></canvas></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-icon" style="background: #ecfdf5; color: #10b981;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <div class="kpi-title" style="margin-top: 10px;">Allocated Budget</div>
                    <div class="kpi-value">KSh <?= number_format($totalBudgets) ?></div>
                    <div class="kpi-badge" style="color: var(--success);">
                        <i class="fa-solid fa-arrow-up"></i> Total Allocated
                    </div>
                </div>
                <div class="kpi-sparkline"><canvas id="spark2"></canvas></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-icon" style="background: #fef2f2; color: #ef4444;">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div class="kpi-title" style="margin-top: 10px;">Total Expenses</div>
                    <div class="kpi-value">KSh <?= number_format($totalExpenses) ?></div>
                    <div class="kpi-badge" style="color: var(--danger);">
                        <i class="fa-solid fa-arrow-down"></i> Recorded Costs
                    </div>
                </div>
                <div class="kpi-sparkline"><canvas id="spark3"></canvas></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-icon" style="background: #f3e8ff; color: #a855f7;">
                        <i class="fa-solid fa-notes-medical"></i>
                    </div>
                    <div class="kpi-title" style="margin-top: 10px;">Health Records</div>
                    <div class="kpi-value"><?= number_format($totalHealthLogs) ?></div>
                    <div class="kpi-badge" style="color: var(--purple);">
                        <i class="fa-solid fa-shield-halved"></i> Health Logs
                    </div>
                </div>
                <div class="kpi-sparkline"><canvas id="spark4"></canvas></div>
            </div>
        </div>

        <!-- 2. Row 1: Line Chart & Donut Charts -->
        <div class="grid-row-3">
            <div class="analytics-card">
                <div class="card-head">
                    <h3>Financial Overview (Budgets vs. Expenses)</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="financialOverviewChart"></canvas>
                </div>
            </div>

            <div class="analytics-card">
                <div class="card-head">
                    <h3>Expenses by Category</h3>
                </div>
                <div class="donut-flex-container">
                    <div class="donut-canvas-box">
                        <canvas id="expensesDonutChart"></canvas>
                        <div class="donut-center-text">
                            <span>Total</span>
                            <strong>KSh <?= $totalExpenses > 1000000 ? round($totalExpenses/1000000, 1).'M' : number_format($totalExpenses) ?></strong>
                        </div>
                    </div>
                    <ul class="custom-legend">
                        <?php 
                        $colors = ['#2563eb', '#10b981', '#f59e0b', '#a855f7', '#cbd5e1'];
                        foreach ($expenseCategoryLabels as $idx => $label): 
                            $val = $expenseCategoryValues[$idx] ?? 0;
                            $cColor = $colors[$idx % count($colors)];
                        ?>
                        <li class="legend-item">
                            <span class="legend-label"><span class="legend-dot" style="background: <?= $cColor ?>;"></span> <?= htmlspecialchars($label) ?></span>
                            <span class="legend-val">KSh <?= number_format($val) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="analytics-card">
                <div class="card-head">
                    <h3>Child Demographics</h3>
                </div>
                <div class="donut-flex-container">
                    <div class="donut-canvas-box">
                        <canvas id="demographicsDonutChart"></canvas>
                        <div class="donut-center-text">
                            <span>Total</span>
                            <strong><?= $totalKids ?></strong>
                        </div>
                    </div>
                    <ul class="custom-legend">
                        <li class="legend-item">
                            <span class="legend-label"><span class="legend-dot" style="background: #2563eb;"></span> Male</span>
                            <span class="legend-val"><?= $demographicsData['Male'] ?></span>
                        </li>
                        <li class="legend-item">
                            <span class="legend-label"><span class="legend-dot" style="background: #ec4899;"></span> Female</span>
                            <span class="legend-val"><?= $demographicsData['Female'] ?></span>
                        </li>
                        <li class="legend-item">
                            <span class="legend-label"><span class="legend-dot" style="background: #a855f7;"></span> Other</span>
                            <span class="legend-val"><?= $demographicsData['Other'] ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 3. Row 2: Bar & Line Charts -->
        <div class="grid-row-3">
            <div class="analytics-card">
                <div class="card-head">
                    <h3>New Admissions Growth</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="userGrowthChart"></canvas>
                </div>
            </div>

            <div class="analytics-card">
                <div class="card-head">
                    <h3>Health Logs Trend</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>

            <div class="analytics-card">
                <div class="card-head">
                    <h3>Education Breakdown</h3>
                </div>
                <div class="donut-flex-container">
                    <div class="donut-canvas-box">
                        <canvas id="educationPieChart"></canvas>
                    </div>
                    <ul class="custom-legend">
                        <?php 
                        $eduColors = ['#2563eb', '#10b981', '#f59e0b', '#a855f7', '#0ea5e9'];
                        $idx = 0;
                        foreach ($educationData as $eduName => $eVal): 
                            $eColor = $eduColors[$idx % count($eduColors)];
                            $idx++;
                        ?>
                        <li class="legend-item">
                            <span class="legend-label"><span class="legend-dot" style="background: <?= $eColor ?>;"></span> <?= htmlspecialchars($eduName) ?></span>
                            <span class="legend-val"><?= $eVal ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Row 3: Tables, Maps, Feeds & Budget Utilization -->
        <div class="grid-row-4">
            <!-- Recent Registered Table -->
            <div class="analytics-card">
                <div class="card-head">
                    <h3>Recent Admissions</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Child Name</th>
                            <th>Grade</th>
                            <th>Admitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentChildren)): ?>
                            <tr><td colspan="3" style="text-align:center; color: var(--text-muted);">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentChildren as $child): 
                                $fullName = trim(($child['first_name'] ?? '') . ' ' . ($child['surname'] ?? ''));
                                $photoName = $child['passport_photo'] ?? '';
                                
                                // Precise Photo Path Resolution for uploads/photos/
                                if (!empty($photoName) && $photoName !== 'default_avatar.png') {
                                    if (strpos($photoName, 'uploads/photos/') === 0) {
                                        $avatar = $photoName;
                                    } elseif (strpos($photoName, 'uploads/') === 0) {
                                        $avatar = $photoName;
                                    } else {
                                        $avatar = 'uploads/photos/' . $photoName;
                                    }
                                    
                                    // Check if physical file exists on disk, fallback if missing
                                    if (!file_exists(__DIR__ . '/' . $avatar)) {
                                        $avatar = "https://ui-avatars.com/api/?name=" . urlencode($fullName) . "&background=2563eb&color=fff";
                                    }
                                } else {
                                    $avatar = "https://ui-avatars.com/api/?name=" . urlencode($fullName) . "&background=2563eb&color=fff";
                                }
                            ?>
                                <tr>
                                    <td class="product-cell">
                                        <img src="<?= htmlspecialchars($avatar) ?>" alt="Avatar" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($fullName) ?>&background=2563eb&color=fff';">
                                        <span><?= htmlspecialchars($fullName ?: 'Child #' . $child['id']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($child['current_grade'] ?? 'N/A') ?></td>
                                    <td style="color: #10b981; font-weight: 700;">
                                        <?= !empty($child['date_joined']) ? date('M d', strtotime($child['date_joined'])) : date('M d', strtotime($child['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Regional Origin Distribution -->
            <div class="analytics-card">
                <div class="card-head">
                    <h3>Children Origin by County</h3>
                </div>
                <div class="region-list">
                    <?php foreach ($countyData as $cName => $cPct): ?>
                    <div>
                        <div class="region-item-head">
                            <span><?= htmlspecialchars($cName) ?></span>
                            <span><?= $cPct ?>%</span>
                        </div>
                        <div class="progress-bg"><div class="progress-fill" style="width: <?= $cPct ?>%;"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recent Activity Timeline -->
            <div class="analytics-card">
                <div class="card-head">
                    <h3>Recent Activity</h3>
                </div>
                <div class="activity-timeline">
                    <?php if (empty($recentActivities)): ?>
                        <p style="font-size: 12px; color: var(--text-muted);">No activity available.</p>
                    <?php else: ?>
                        <?php foreach ($recentActivities as $act): 
                            $iconClass = "fa-user-plus";
                            $iconBg = "var(--primary-light)";
                            $iconColor = "var(--primary)";
                            if ($act['type'] === 'budget') {
                                $iconClass = "fa-wallet";
                                $iconBg = "#ecfdf5";
                                $iconColor = "#10b981";
                            } elseif ($act['type'] === 'expense') {
                                $iconClass = "fa-receipt";
                                $iconBg = "#fef2f2";
                                $iconColor = "#ef4444";
                            }
                        ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background: <?= $iconBg ?>; color: <?= $iconColor ?>;"><i class="fa-solid <?= $iconClass ?>"></i></div>
                            <div class="activity-details">
                                <p><?= htmlspecialchars($act['title']) ?></p>
                                <span><?= date('M d, H:i', strtotime($act['created_at'])) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Budget Utilization Gauge -->
            <div class="analytics-card gauge-container">
                <div class="card-head" style="width: 100%;">
                    <h3>Budget Utilization</h3>
                </div>
                <div class="gauge-canvas-wrapper">
                    <canvas id="goalGaugeChart"></canvas>
                    <div class="gauge-center-val">
                        <h2><?= $budgetUtilizationPct ?>%</h2>
                        <span>Spent</span>
                    </div>
                </div>
                <p style="font-size: 11px; color: var(--text-muted); font-weight: 600;">Total Budget: KSh <?= number_format($totalBudgets) ?></p>
                <p style="font-size: 12px; color: var(--danger); font-weight: 800; margin-top: 4px;">KSh <?= number_format($totalExpenses) ?> Spent</p>
            </div>
        </div>

    </main>

    <!-- JavaScript Engine -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            
            // 1. Live Predictive Search JS
            const searchInput = document.getElementById('searchInput');
            const searchResults = document.getElementById('searchResults');

            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 2) {
                    searchResults.style.display = 'none';
                    return;
                }

                fetch(`dashboard.php?ajax_search=1&query=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        searchResults.innerHTML = '';
                        if (data.length > 0) {
                            data.forEach(item => {
                                const div = document.createElement('div');
                                div.className = 'search-result-item';
                                div.innerHTML = `<span>${item.name}</span><span class="type">${item.type}</span>`;
                                searchResults.appendChild(div);
                            });
                            searchResults.style.display = 'block';
                        } else {
                            searchResults.innerHTML = '<div class="search-result-item"><span>No matching records found</span></div>';
                            searchResults.style.display = 'block';
                        }
                    });
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // 2. Chart Configurations
            const sparklineOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false } },
                elements: { point: { radius: 0 }, line: { borderWidth: 2 } }
            };

            new Chart(document.getElementById('spark1'), {
                type: 'line',
                data: { labels: [1,2,3,4,5,6], datasets: [{ data: [10, 15, 8, 12, 18, <?= $totalKids ?>], borderColor: '#2563eb', tension: 0.4 }] },
                options: sparklineOptions
            });

            new Chart(document.getElementById('spark2'), {
                type: 'line',
                data: { labels: [1,2,3,4,5,6], datasets: [{ data: [5000, 12000, 19000, 14000, 25000, <?= $totalBudgets ?>], borderColor: '#10b981', tension: 0.4 }] },
                options: sparklineOptions
            });

            new Chart(document.getElementById('spark3'), {
                type: 'line',
                data: { labels: [1,2,3,4,5,6], datasets: [{ data: [2000, 4000, 3000, 6000, 5000, <?= $totalExpenses ?>], borderColor: '#ef4444', tension: 0.4 }] },
                options: sparklineOptions
            });

            new Chart(document.getElementById('spark4'), {
                type: 'line',
                data: { labels: [1,2,3,4,5,6], datasets: [{ data: [2, 5, 8, 12, 10, <?= $totalHealthLogs ?>], borderColor: '#a855f7', tension: 0.4 }] },
                options: sparklineOptions
            });

            // Financial Overview Line Chart
            new Chart(document.getElementById('financialOverviewChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($financialDates) ?>,
                    datasets: [
                        {
                            label: 'Budgets Allocated (KSh)',
                            data: <?= json_encode($financialBudgets) ?>,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.05)',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Expenses (KSh)',
                            data: <?= json_encode($financialExpenses) ?>,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.05)',
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', labels: { boxWidth: 10, font: { size: 11 } } } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { borderDash: [4, 4] } }
                    }
                }
            });

            // Expenses Donut
            new Chart(document.getElementById('expensesDonutChart'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($expenseCategoryLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($expenseCategoryValues) ?>,
                        backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#a855f7', '#cbd5e1'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: { legend: { display: false } }
                }
            });

            // Demographics Donut
            new Chart(document.getElementById('demographicsDonutChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Male', 'Female', 'Other'],
                    datasets: [{
                        data: [<?= $demographicsData['Male'] ?>, <?= $demographicsData['Female'] ?>, <?= $demographicsData['Other'] ?>],
                        backgroundColor: ['#2563eb', '#ec4899', '#a855f7'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: { legend: { display: false } }
                }
            });

            // Admissions Bar Growth
            new Chart(document.getElementById('userGrowthChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode($admissionsDates) ?>,
                    datasets: [{
                        label: 'Admissions',
                        data: <?= json_encode($admissionsCounts) ?>,
                        backgroundColor: '#2563eb',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { borderDash: [4, 4] }, ticks: { stepSize: 1 } }
                    }
                }
            });

            // Health Trend Line
            new Chart(document.getElementById('attendanceChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($attendanceDates) ?>,
                    datasets: [{
                        label: 'Health Logs',
                        data: <?= json_encode($attendanceCounts) ?>,
                        borderColor: '#a855f7',
                        backgroundColor: 'rgba(168, 85, 247, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { borderDash: [4, 4] } }
                    }
                }
            });

            // Education Pie
            new Chart(document.getElementById('educationPieChart'), {
                type: 'pie',
                data: {
                    labels: <?= json_encode(array_keys($educationData)) ?>,
                    datasets: [{
                        data: <?= json_encode(array_values($educationData)) ?>,
                        backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#a855f7', '#0ea5e9'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });

            // Budget Gauge Chart
            new Chart(document.getElementById('goalGaugeChart'), {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [<?= $budgetUtilizationPct ?>, <?= max(0, 100 - $budgetUtilizationPct) ?>],
                        backgroundColor: ['#ef4444', '#f1f5f9'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    rotation: -90,
                    circumference: 180,
                    cutout: '80%',
                    plugins: { legend: { display: false }, tooltip: { enabled: false } }
                }
            });

        });
    </script>
</body>
</html>