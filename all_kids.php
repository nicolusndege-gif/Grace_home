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

// Fetch summary metrics
try {
    $totalKids = $pdo->query("SELECT COUNT(*) FROM children")->fetchColumn();
    $totalBoys = $pdo->query("SELECT COUNT(*) FROM children WHERE gender = 'Male'")->fetchColumn();
    $totalGirls = $pdo->query("SELECT COUNT(*) FROM children WHERE gender = 'Female'")->fetchColumn();
    $totalEnrolled = $pdo->query("SELECT COUNT(*) FROM children WHERE education_level IS NOT NULL AND education_level != '' AND education_level != 'Not Enrolled'")->fetchColumn();

    // Fetch all children records
    $stmt = $pdo->query("SELECT *, TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age FROM children ORDER BY id DESC");
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children Directory - Grace Mwatate Children's Home</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Excel Export Library (SheetJS) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    
    <!-- html2pdf Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        :root {
            --primary: #0000bd;
            --primary-dark: #00008b;
            --primary-light: #eef2ff;
            --secondary: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg-main: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --sidebar-width: 260px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-dark);
            min-height: 100vh;
        }

        #app-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        #main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
            min-width: 0;
            position: relative;
        }

        .page-body {
            padding: 24px 32px 40px 32px;
            margin-top: 80px;
            width: 100%;
        }

        /* Top Header */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            position: relative;
            z-index: 1;
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            line-height: 1.2;
        }

        .header-title p {
            font-size: 13.5px;
            color: var(--text-muted);
            margin-top: 6px;
            font-weight: 500;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .btn-primary { background-color: var(--primary); color: #fff; }
        .btn-primary:hover { background-color: var(--primary-dark); }
        .btn-success { background-color: #059669; color: #fff; }
        .btn-success:hover { background-color: #047857; }
        .btn-excel { background-color: #107c41; color: #fff; }
        .btn-excel:hover { background-color: #0b5c30; }

        /* Dashboard Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 24px;
            width: 100%;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }

        .card-blue { border-top: 4px solid #2563eb; }
        .card-indigo { border-top: 4px solid #4f46e5; }
        .card-pink { border-top: 4px solid #ec4899; }
        .card-emerald { border-top: 4px solid #10b981; }

        .stat-info .title {
            font-size: 11px;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .stat-info .value {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-dark);
            margin-top: 4px;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            transition: transform 0.3s;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .icon-blue { background: #dbeafe; color: #2563eb; }
        .icon-indigo { background: #e0e7ff; color: #4f46e5; }
        .icon-pink { background: #fce7f3; color: #ec4899; }
        .icon-emerald { background: #d1fae5; color: #10b981; }

        /* Filter Controls */
        .filter-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 18px 20px;
            border: 1px solid var(--border-color);
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            flex: 1;
        }

        .filter-control {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .filter-control label {
            font-size: 10.5px;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .filter-control select, .filter-control input {
            padding: 9px 14px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            font-size: 13px;
            font-weight: 600;
            outline: none;
            background-color: #fff;
            min-width: 200px;
        }

        .filter-control select:focus, .filter-control input:focus {
            border-color: var(--primary);
        }

        .top-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        /* Main Data Table */
        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04);
            width: 100%;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .data-table th {
            background-color: #f8fafc;
            padding: 14px 16px;
            font-weight: 800;
            color: var(--text-dark);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }

        .data-table td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tbody tr:hover {
            background-color: #f1f5f9;
        }

        .child-photo-thumb {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-male { background-color: #dbeafe; color: #1e40af; }
        .badge-female { background-color: #fce7f3; color: #9d174d; }
        .badge-edu { background-color: #f3e8ff; color: #6b21a8; }

        .btn-view-popup {
            padding: 6px 12px;
            background-color: var(--primary-light);
            color: var(--primary);
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-view-popup:hover {
            background-color: var(--primary);
            color: #ffffff;
        }

        /* Pagination Styling */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: #ffffff;
            border-top: 1px solid var(--border-color);
        }

        .pagination-info {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .pagination-controls {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .page-btn {
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            background: #ffffff;
            color: var(--text-dark);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .page-btn:hover:not(:disabled) {
            background: var(--primary-light);
            color: var(--primary);
            border-color: var(--primary);
        }

        .page-btn.active {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
        }

        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Quick Profile Modal Overlay */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: none;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 16px;
            width: 90%;
            max-width: 650px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);
            overflow: hidden;
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            border-top: 6px solid var(--primary);
        }

        .modal-overlay.active .modal-card {
            transform: scale(1);
        }

        .modal-header {
            padding: 16px 20px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 16px;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-close-btn {
            background: transparent;
            border: none;
            font-size: 18px;
            color: var(--text-muted);
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close-btn:hover {
            background: #e2e8f0;
            color: var(--danger);
        }

        .modal-body {
            padding: 20px;
            max-height: 75vh;
            overflow-y: auto;
        }

        .modal-profile-header {
            display: flex;
            gap: 16px;
            align-items: center;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 16px;
        }

        .modal-profile-header img {
            width: 85px;
            height: 95px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .modal-profile-meta h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .modal-details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            font-size: 12.5px;
        }

        .modal-detail-item {
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .modal-detail-item strong {
            display: block;
            font-size: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .modal-detail-item span {
            font-weight: 700;
            color: var(--text-dark);
        }

        .modal-footer {
            padding: 14px 20px;
            background: #f8fafc;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* PDF Export Printable Layout with logo.png */
        #pdfExportContainer {
            display: none;
            width: 794px;
            background: #ffffff;
            padding: 35px 40px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #0f172a;
        }

        .pdf-header-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid #0000bd;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .pdf-branding {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .pdf-branding img {
            height: 65px;
            width: auto;
            object-fit: contain;
        }

        .pdf-branding-info h2 {
            font-size: 18px;
            font-weight: 800;
            color: #0000bd;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .pdf-branding-info p {
            font-size: 11px;
            color: #64748b;
            margin: 3px 0 0 0;
            font-weight: 600;
        }

        .pdf-meta-box {
            text-align: right;
            font-size: 10px;
            color: #475569;
            line-height: 1.5;
        }

        .pdf-meta-box strong {
            color: #0000bd;
        }

        .pdf-report-title {
            text-align: center;
            background: #f1f5f9;
            padding: 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 18px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid #e2e8f0;
        }

        .pdf-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }

        .pdf-table th {
            background-color: #0000bd;
            color: #ffffff;
            padding: 8px 10px;
            text-align: left;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.5px;
        }

        .pdf-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .pdf-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .pdf-footer-note {
            margin-top: 25px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #94a3b8;
            font-weight: 600;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 992px) {
            #main-content {
                margin-left: 0;
                width: 100%;
            }
            .stats-grid {
                grid-template-columns: repeat(1, 1fr);
            }
        }
    </style>
</head>
<body>

    <div id="app-layout">
        <!-- Include Standalone Sidebar -->
        <?php include_once __DIR__ . '/usersidebar.php'; ?>

        <div id="main-content">
            <!-- Include Standalone Navbar -->
            <?php include_once __DIR__ . '/usernavbar.php'; ?>

            <div class="page-body">
                <!-- Top Header Bar -->
                <div class="top-header">
                    <div class="header-title">
                        <h1><i class="fa-solid fa-children"></i> Children Directory</h1>
                        <p>Complete record of all registered children in Grace Mwatate Children's Home</p>
                    </div>
                    <a href="add_child.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Add Child</a>
                </div>

                <!-- Live Animated Metric Cards -->
                <div class="stats-grid">
                    <div class="stat-card card-blue">
                        <div class="stat-info">
                            <div class="title">Total Children</div>
                            <div class="value"><?= number_format($totalKids) ?></div>
                        </div>
                        <div class="stat-icon icon-blue">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>

                    <div class="stat-card card-indigo">
                        <div class="stat-info">
                            <div class="title">Total Boys</div>
                            <div class="value"><?= number_format($totalBoys) ?></div>
                        </div>
                        <div class="stat-icon icon-indigo">
                            <i class="fa-solid fa-mars"></i>
                        </div>
                    </div>

                    <div class="stat-card card-pink">
                        <div class="stat-info">
                            <div class="title">Total Girls</div>
                            <div class="value"><?= number_format($totalGirls) ?></div>
                        </div>
                        <div class="stat-icon icon-pink">
                            <i class="fa-solid fa-venus"></i>
                        </div>
                    </div>

                    <div class="stat-card card-emerald">
                        <div class="stat-info">
                            <div class="title">Students Enrolled</div>
                            <div class="value"><?= number_format($totalEnrolled) ?></div>
                        </div>
                        <div class="stat-icon icon-emerald">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Filter Controls Bar -->
                <div class="filter-card">
                    <div class="filter-group">
                        <div class="filter-control">
                            <label>Filter Gender</label>
                            <select id="genderFilter" onchange="onFilterChange()">
                                <option value="all">All Genders</option>
                                <option value="Male">Boys Only</option>
                                <option value="Female">Girls Only</option>
                            </select>
                        </div>

                        <div class="filter-control">
                            <label>Education Level</label>
                            <select id="educationFilter" onchange="onFilterChange()">
                                <option value="all">All Levels</option>
                                <option value="Early Childhood">Early Childhood</option>
                                <option value="Primary">Primary School</option>
                                <option value="Secondary">Secondary / High School</option>
                                <option value="Tertiary">Tertiary / University</option>
                                <option value="Not Enrolled">Not Enrolled</option>
                            </select>
                        </div>

                        <div class="filter-control">
                            <label>Search Record</label>
                            <input type="text" id="searchInput" onkeyup="onFilterChange()" placeholder="Search name or ID...">
                        </div>
                    </div>

                    <div class="top-actions">
                        <button onclick="exportToExcel()" class="btn btn-excel">
                            <i class="fa-solid fa-file-excel"></i> Excel
                        </button>
                        <button onclick="exportToPDF()" class="btn btn-success">
                            <i class="fa-solid fa-file-pdf"></i> PDF
                        </button>
                        <button onclick="printList()" class="btn btn-primary">
                            <i class="fa-solid fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <!-- Main Data Table -->
                <div class="table-card">
                    <table class="data-table" id="childrenTable">
                        <thead>
                            <tr>
                                <th>S/No</th>
                                <th>Photo</th>
                                <th>Reg ID</th>
                                <th>Full Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Education Level</th>
                                <th>Grade / Form</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="childrenTableBody">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>

                    <!-- Pagination Navigation Bar -->
                    <div class="pagination-container">
                        <div class="pagination-info" id="paginationInfo">Showing 0 to 0 of 0 entries</div>
                        <div class="pagination-controls" id="paginationControls">
                            <!-- Pagination controls -->
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Quick View Modal Popup -->
    <div class="modal-overlay" id="profileModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="fa-solid fa-id-card"></i> Child Quick Profile</h3>
                <button class="modal-close-btn" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="modal-profile-header">
                    <img id="mPhoto" src="" alt="Passport Photo">
                    <div class="modal-profile-meta">
                        <h2 id="mName">Child Name</h2>
                        <span class="badge" id="mGenderBadge">Gender</span>
                    </div>
                </div>

                <div class="modal-details-grid">
                    <div class="modal-detail-item"><strong>Registration ID</strong><span id="mRegId">-</span></div>
                    <div class="modal-detail-item"><strong>Date Joined</strong><span id="mDateJoined">-</span></div>
                    <div class="modal-detail-item"><strong>Date of Birth (Age)</strong><span id="mDobAge">-</span></div>
                    <div class="modal-detail-item"><strong>Religion</strong><span id="mReligion">-</span></div>
                    <div class="modal-detail-item"><strong>County / Origin</strong><span id="mCounty">-</span></div>
                    <div class="modal-detail-item"><strong>Education Level</strong><span id="mEducation">-</span></div>
                    <div class="modal-detail-item"><strong>School Name</strong><span id="mSchool">-</span></div>
                    <div class="modal-detail-item"><strong>Grade / Form</strong><span id="mGrade">-</span></div>
                    <div class="modal-detail-item"><strong>Disability Status</strong><span id="mDisability">-</span></div>
                    <div class="modal-detail-item" style="grid-column: span 2;"><strong>Reason for Admission</strong><span id="mReason">-</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
                <a id="mFullProfileLink" href="#" target="_blank" class="btn btn-primary">
                    <i class="fa-solid fa-print"></i> Open Full Printable PDF
                </a>
            </div>
        </div>
    </div>

    <!-- Professional PDF Export Container -->
    <div id="pdfExportContainer">
        <div class="pdf-header-wrapper">
            <div class="pdf-branding">
                <img src="logo.png" alt="Grace Mwatate Logo" onerror="this.style.display='none'">
                <div class="pdf-branding-info">
                    <h2>Grace Mwatate Children's Home</h2>
                    <p>Providing Love, Care & Education For Every Child</p>
                </div>
            </div>
            <div class="pdf-meta-box">
                <div><strong>Phone:</strong> +254 710 153 812</div>
                <div><strong>Email:</strong> info@gracemwatate.org</div>
                <div><strong>Location:</strong> Taita Taveta, Kenya</div>
                <div><strong>Generated:</strong> <?= date('Y-m-d H:i') ?></div>
            </div>
        </div>

        <div class="pdf-report-title">
            Official Children Records Registry
        </div>

        <table class="pdf-table">
            <thead>
                <tr>
                    <th>S/No</th>
                    <th>Reg ID</th>
                    <th>Full Name</th>
                    <th>Gender</th>
                    <th>Age</th>
                    <th>Date Joined</th>
                    <th>Education Level</th>
                    <th>Grade/Form</th>
                </tr>
            </thead>
            <tbody id="pdfTableBody"></tbody>
        </table>

        <div class="pdf-footer-note">
            <span>Grace Mwatate Children's Home System Report</span>
            <span>Confidential Document</span>
        </div>
    </div>

    <script>
        // Master dataset passed from PHP
        const rawChildrenData = <?= json_encode($children) ?>;
        
        let filteredData = [...rawChildrenData];
        let currentPage = 1;
        const rowsPerPage = 10;

        function renderTable() {
            const tbody = document.getElementById('childrenTableBody');
            tbody.innerHTML = '';

            const totalEntries = filteredData.length;
            const totalPages = Math.ceil(totalEntries / rowsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * rowsPerPage;
            const endIndex = Math.min(startIndex + rowsPerPage, totalEntries);
            const pageData = filteredData.slice(startIndex, endIndex);

            if (pageData.length === 0) {
                tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; padding:25px; color:#64748b;">No matching child records found.</td></tr>`;
            } else {
                pageData.forEach((child, index) => {
                    const serialNo = startIndex + index + 1;
                    const fullName = (child.first_name + ' ' + (child.second_name || '') + ' ' + child.surname).replace(/\s+/g, ' ').trim();
                    const photo = child.passport_photo ? `uploads/photos/${child.passport_photo}` : 'https://via.placeholder.com/150?text=Child';
                    const regId = '#CHILD-' + String(child.id).padStart(4, '0');
                    const genderBadge = child.gender === 'Male' ? 'badge-male' : 'badge-female';

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><strong>${serialNo}</strong></td>
                        <td><img src="${photo}" class="child-photo-thumb" onerror="this.src='https://via.placeholder.com/150?text=Child'"></td>
                        <td><strong>${regId}</strong></td>
                        <td><strong>${fullName}</strong></td>
                        <td><span class="badge ${genderBadge}">${child.gender}</span></td>
                        <td>${child.age !== null ? child.age + ' yrs' : 'N/A'}</td>
                        <td><span class="badge badge-edu">${child.education_level || 'Not Enrolled'}</span></td>
                        <td>${child.current_grade || 'N/A'}</td>
                        <td>
                            <button class="btn-view-popup" onclick="openModal(${child.id})">
                                <i class="fa-solid fa-eye"></i> View Profile
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            const infoText = totalEntries === 0 
                ? 'Showing 0 to 0 of 0 entries' 
                : `Showing ${startIndex + 1} to ${endIndex} of ${totalEntries} entries`;
            document.getElementById('paginationInfo').innerText = infoText;

            renderPaginationControls(totalPages);
        }

        function renderPaginationControls(totalPages) {
            const controls = document.getElementById('paginationControls');
            controls.innerHTML = '';

            const prevBtn = document.createElement('button');
            prevBtn.className = 'page-btn';
            prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
            prevBtn.disabled = currentPage === 1;
            prevBtn.onclick = () => { currentPage--; renderTable(); };
            controls.appendChild(prevBtn);

            for (let i = 1; i <= totalPages; i++) {
                const pageBtn = document.createElement('button');
                pageBtn.className = `page-btn ${i === currentPage ? 'active' : ''}`;
                pageBtn.innerText = i;
                pageBtn.onclick = () => { currentPage = i; renderTable(); };
                controls.appendChild(pageBtn);
            }

            const nextBtn = document.createElement('button');
            nextBtn.className = 'page-btn';
            nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
            nextBtn.disabled = currentPage === totalPages || totalPages === 0;
            nextBtn.onclick = () => { currentPage++; renderTable(); };
            controls.appendChild(nextBtn);
        }

        function onFilterChange() {
            const genderVal = document.getElementById('genderFilter').value.toLowerCase();
            const eduVal = document.getElementById('educationFilter').value.toLowerCase();
            const searchVal = document.getElementById('searchInput').value.toLowerCase();

            filteredData = rawChildrenData.filter(child => {
                const fullName = (child.first_name + ' ' + (child.second_name || '') + ' ' + child.surname).toLowerCase();
                const regId = ('#child-' + String(child.id).padStart(4, '0')).toLowerCase();
                const gender = (child.gender || '').toLowerCase();
                const edu = (child.education_level || 'not enrolled').toLowerCase();

                const matchGender = (genderVal === 'all' || gender === genderVal);
                const matchEdu = (eduVal === 'all' || edu.includes(eduVal));
                const matchSearch = (fullName.includes(searchVal) || regId.includes(searchVal));

                return matchGender && matchEdu && matchSearch;
            });

            currentPage = 1;
            renderTable();
        }

        function openModal(id) {
            const child = rawChildrenData.find(c => parseInt(c.id) === parseInt(id));
            if (!child) return;

            const fullName = (child.first_name + ' ' + (child.second_name || '') + ' ' + child.surname).replace(/\s+/g, ' ').trim();
            const photo = child.passport_photo ? `uploads/photos/${child.passport_photo}` : 'https://via.placeholder.com/150?text=Child';

            document.getElementById('mPhoto').src = photo;
            document.getElementById('mName').innerText = fullName;
            document.getElementById('mGenderBadge').innerText = child.gender;
            document.getElementById('mGenderBadge').className = `badge ${child.gender === 'Male' ? 'badge-male' : 'badge-female'}`;
            document.getElementById('mRegId').innerText = '#CHILD-' + String(child.id).padStart(4, '0');
            document.getElementById('mDateJoined').innerText = child.date_joined || 'N/A';
            document.getElementById('mDobAge').innerText = `${child.dob} (${child.age || 'N/A'} yrs)`;
            document.getElementById('mReligion').innerText = child.religion || 'N/A';
            document.getElementById('mCounty').innerText = child.county || 'N/A';
            document.getElementById('mEducation').innerText = child.education_level || 'Not Enrolled';
            document.getElementById('mSchool').innerText = child.school_name || 'N/A';
            document.getElementById('mGrade').innerText = child.current_grade || 'N/A';
            document.getElementById('mDisability').innerText = child.has_disability === 'Yes' ? `Yes (${child.disability_details || 'N/A'})` : 'No';
            document.getElementById('mReason').innerText = child.reason_for_admission || 'None specified';

            document.getElementById('mFullProfileLink').href = `printkids_profile.php?id=${child.id}`;

            const modal = document.getElementById('profileModal');
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('active'), 10);
        }

        function closeModal() {
            const modal = document.getElementById('profileModal');
            modal.classList.remove('active');
            setTimeout(() => modal.style.display = 'none', 300);
        }

        /* Navigates directly to printlist.php with current dynamic search & filter options */
        function printList() {
            const genderVal = document.getElementById('genderFilter').value;
            const eduVal = document.getElementById('educationFilter').value;
            const searchVal = encodeURIComponent(document.getElementById('searchInput').value.trim());

            const printUrl = `printlist.php?gender=${genderVal}&education=${eduVal}&search=${searchVal}`;
            window.open(printUrl, '_blank');
        }

        /* Formatted Professional Excel Output */
        function exportToExcel() {
            const exportData = [
                ['GRACE MWATATE CHILDREN\'S HOME'],
                ['OFFICIAL CHILDREN DIRECTORY REPORT'],
                [`Generated on: ${new Date().toLocaleString()}`],
                [], // Empty spacing line
                ['S/No', 'Reg ID', 'Full Name', 'Gender', 'Age', 'Date Joined', 'Education Level', 'Grade/Form', 'County']
            ];

            filteredData.forEach((child, index) => {
                const fullName = (child.first_name + ' ' + (child.second_name || '') + ' ' + child.surname).replace(/\s+/g, ' ').trim();
                exportData.push([
                    index + 1,
                    '#CHILD-' + String(child.id).padStart(4, '0'),
                    fullName,
                    child.gender,
                    child.age || 'N/A',
                    child.date_joined || 'N/A',
                    child.education_level || 'Not Enrolled',
                    child.current_grade || 'N/A',
                    child.county || 'N/A'
                ]);
            });

            const worksheet = XLSX.utils.aoa_to_sheet(exportData);
            
            // Auto-width column adjustment
            const cols = [{ wch: 6 }, { wch: 15 }, { wch: 28 }, { wch: 10 }, { wch: 8 }, { wch: 14 }, { wch: 22 }, { wch: 15 }, { wch: 18 }];
            worksheet['!cols'] = cols;

            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, "Children_Directory");
            XLSX.writeFile(workbook, `Grace_Mwatate_Children_Directory_${new Date().toISOString().slice(0,10)}.xlsx`);
        }

        /* Formatted Professional PDF Output with Header Logo */
        function exportToPDF() {
            const pdfContainer = document.getElementById('pdfExportContainer');
            const pdfTableBody = document.getElementById('pdfTableBody');
            pdfTableBody.innerHTML = '';

            filteredData.forEach((child, index) => {
                const fullName = (child.first_name + ' ' + (child.second_name || '') + ' ' + child.surname).replace(/\s+/g, ' ').trim();
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${index + 1}</td>
                    <td><strong>#CHILD-${String(child.id).padStart(4, '0')}</strong></td>
                    <td><strong>${fullName}</strong></td>
                    <td>${child.gender}</td>
                    <td>${child.age || 'N/A'}</td>
                    <td>${child.date_joined || 'N/A'}</td>
                    <td>${child.education_level || 'Not Enrolled'}</td>
                    <td>${child.current_grade || 'N/A'}</td>
                `;
                pdfTableBody.appendChild(tr);
            });

            pdfContainer.style.display = 'block';

            const opt = {
                margin:       [10, 10, 10, 10],
                filename:     `Grace_Mwatate_Directory_${new Date().toISOString().slice(0,10)}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(pdfContainer).save().then(() => {
                pdfContainer.style.display = 'none';
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderTable();
        });
    </script>
</body>
</html>