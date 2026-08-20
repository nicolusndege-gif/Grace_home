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

// Retrieve filter parameters from GET request
$genderFilter = isset($_GET['gender']) ? trim($_GET['gender']) : 'all';
$educationFilter = isset($_GET['education']) ? trim($_GET['education']) : 'all';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build dynamic SQL query based on filters
$whereClauses = [];
$params = [];

if (!empty($genderFilter) && $genderFilter !== 'all') {
    $whereClauses[] = "gender = :gender";
    $params[':gender'] = $genderFilter;
}

if (!empty($educationFilter) && $educationFilter !== 'all') {
    if ($educationFilter === 'Not Enrolled') {
        $whereClauses[] = "(education_level IS NULL OR education_level = '' OR education_level = 'Not Enrolled')";
    } else {
        $whereClauses[] = "education_level LIKE :education";
        $params[':education'] = '%' . $educationFilter . '%';
    }
}

if (!empty($searchQuery)) {
    $whereClauses[] = "(first_name LIKE :search OR second_name LIKE :search OR surname LIKE :search OR id LIKE :search_id)";
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search_id'] = '%' . ltrim($searchQuery, '#child-CHILD') . '%';
}

$whereSql = '';
if (count($whereClauses) > 0) {
    $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);
}

try {
    $sql = "SELECT *, TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age FROM children {$whereSql} ORDER BY id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Summary counts for filtered list
    $totalCount = count($children);
    $maleCount = 0;
    $femaleCount = 0;
    foreach ($children as $c) {
        if (strtolower($c['gender'] ?? '') === 'male') $maleCount++;
        if (strtolower($c['gender'] ?? '') === 'female') $femaleCount++;
    }
} catch (PDOException $e) {
    die("Database Error: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children List Print & Export - Grace Mwatate Children's Home</title>


<!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">

    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Libraries for PDF Generation and Excel Export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <style id="page-style">
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }

        :root {
            --primary-color: #0000bd;
            --primary-dark: #00008b;
            --primary-light: #eef2ff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --bg-light: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #525659;
            color: var(--text-dark);
            font-size: 11pt;
            line-height: 1.4;
        }

        /* Fixed Top Toolbar (Non-printable) */
        .toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .toolbar-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            color: var(--primary-color);
            font-size: 16px;
        }

        .toolbar-title i {
            font-size: 20px;
        }

        .toolbar-controls {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .control-group {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
        }

        .control-group select {
            padding: 7px 12px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-dark);
            background: #f8fafc;
            cursor: pointer;
            outline: none;
        }

        .control-group select:focus {
            border-color: var(--primary-color);
            background: #fff;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-primary { background: var(--primary-color); color: #ffffff; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-success { background: #059669; color: #ffffff; }
        .btn-success:hover { background: #047857; }
        .btn-excel { background: #107c41; color: #ffffff; }
        .btn-excel:hover { background: #0b5c30; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .btn-secondary:hover { background: #cbd5e1; }

        /* Document Sheet Container */
        .document-wrapper {
            margin-top: 85px;
            margin-bottom: 40px;
            display: flex;
            justify-content: center;
        }

        .sheet {
            background: #ffffff;
            width: 210mm;
            min-height: 297mm;
            padding: 15mm 15mm;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            margin: 0 auto;
            position: relative;
            box-sizing: border-box;
            transition: all 0.2s ease-in-out;
        }

        /* Paper Size Dynamic Classes */
        .sheet.size-a4.portrait { width: 210mm; min-height: 297mm; }
        .sheet.size-a4.landscape { width: 297mm; min-height: 210mm; }
        .sheet.size-letter.portrait { width: 216mm; min-height: 279mm; }
        .sheet.size-letter.landscape { width: 279mm; min-height: 216mm; }
        .sheet.size-legal.portrait { width: 216mm; min-height: 356mm; }
        .sheet.size-legal.landscape { width: 356mm; min-height: 216mm; }

        /* Professional Header Section */
        .header-container {
            border-bottom: 3px double var(--primary-color);
            padding-bottom: 14px;
            margin-bottom: 16px;
        }

        .header-main {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-brand img {
            height: 72px;
            width: auto;
            object-fit: contain;
        }

        .brand-details h1 {
            font-size: 20pt;
            font-weight: 800;
            color: var(--primary-color);
            letter-spacing: -0.3px;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .brand-details .motto {
            font-size: 9.5pt;
            color: #475569;
            font-weight: 600;
            margin-top: 2px;
            font-style: italic;
        }

        .brand-details .address {
            font-size: 8.5pt;
            color: var(--text-muted);
            margin-top: 3px;
            font-weight: 500;
        }

        .header-meta {
            text-align: right;
            font-size: 8.5pt;
            color: #334155;
            line-height: 1.4;
            border-left: 2px solid #e2e8f0;
            padding-left: 14px;
        }

        .header-meta strong {
            color: var(--primary-color);
        }

        /* Title & Filter Information Banner */
        .document-title-bar {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .document-title-bar h2 {
            font-size: 11pt;
            font-weight: 800;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-badges {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .filter-chip {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: 700;
            color: #475569;
        }

        .filter-chip strong {
            color: var(--primary-color);
        }

        /* Data Summary Counters */
        .summary-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 14px;
        }

        .summary-box {
            flex: 1;
            background: #fafafa;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 6px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .summary-box .label {
            font-size: 8pt;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .summary-box .value {
            font-size: 12pt;
            font-weight: 800;
            color: var(--primary-color);
        }

        /* Data Table Styling */
        .print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-bottom: 20px;
        }

        .print-table th {
            background-color: var(--primary-color);
            color: #ffffff;
            padding: 8px 10px;
            text-align: left;
            font-weight: 800;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid var(--primary-color);
        }

        .print-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .print-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .badge-gender {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-male { background: #dbeafe; color: #1e40af; }
        .badge-female { background: #fce7f3; color: #9d174d; }

        /* Compact Layout Tweaks */
        .sheet.layout-compact .print-table th {
            padding: 5px 6px;
            font-size: 8pt;
        }

        .sheet.layout-compact .print-table td {
            padding: 4px 6px;
            font-size: 8.5pt;
        }

        /* Printable Footer Signatures */
        .footer-signatures {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-top: 15px;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 30%;
            text-align: center;
        }

        .sig-line {
            border-bottom: 1px solid var(--text-dark);
            margin-bottom: 6px;
            height: 30px;
        }

        .sig-title {
            font-size: 8.5pt;
            font-weight: 700;
            color: var(--text-dark);
        }

        .sig-sub {
            font-size: 7.5pt;
            color: var(--text-muted);
        }

        /* Footer Metadata Page Counter */
        .footer-note {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* PRINT STYLES */
        @media print {
            .toolbar { display: none !important; }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .document-wrapper {
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
            }
            .sheet {
                width: 100% !important;
                min-height: auto !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .print-table th {
                background-color: var(--primary-color) !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-table tr:nth-child(even) td {
                background-color: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .badge-male {
                background: #dbeafe !important;
                color: #1e40af !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .badge-female {
                background: #fce7f3 !important;
                color: #9d174d !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- Non-Printable Top Control Bar -->
    <div class="toolbar">
        <div class="toolbar-title">
            <i class="fa-solid fa-print"></i>
            <span>Print & Export Center</span>
        </div>

        <div class="toolbar-controls">
            <div class="control-group">
                <label for="paperSize"><i class="fa-regular fa-file-lines"></i> Paper Size:</label>
                <select id="paperSize" onchange="updatePageSetup()">
                    <option value="a4">A4 Standard</option>
                    <option value="letter">US Letter</option>
                    <option value="legal">Legal Size</option>
                </select>
            </div>

            <div class="control-group">
                <label for="orientation"><i class="fa-solid fa-rotate"></i> Orientation:</label>
                <select id="orientation" onchange="updatePageSetup()">
                    <option value="portrait">Portrait</option>
                    <option value="landscape">Landscape</option>
                </select>
            </div>

            <div class="control-group">
                <label for="layoutDensity"><i class="fa-solid fa-table-cells"></i> Density:</label>
                <select id="layoutDensity" onchange="updatePageSetup()">
                    <option value="standard">Standard Spacing</option>
                    <option value="compact">Compact / High Density</option>
                </select>
            </div>
        </div>

        <div class="toolbar-actions">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fa-solid fa-print"></i> Print Document
            </button>
            <button onclick="downloadPDF()" class="btn btn-success">
                <i class="fa-solid fa-file-pdf"></i> Download PDF
            </button>
            <button onclick="downloadExcel()" class="btn btn-excel">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </button>
            <button onclick="window.close()" class="btn btn-secondary">
                <i class="fa-solid fa-xmark"></i> Close
            </button>
        </div>
    </div>

    <!-- Main Document Page -->
    <div class="document-wrapper">
        <div class="sheet size-a4 portrait" id="printableSheet">
            
            <!-- Letterhead / Header -->
            <div class="header-container">
                <div class="header-main">
                    <div class="header-brand">
                        <img src="logo.png" alt="Grace Mwatate Logo" onerror="this.onerror=null; this.src='https://via.placeholder.com/80?text=Logo';">
                        <div class="brand-details">
                            <h1>Grace Mwatate Children's Home</h1>
                            <div class="motto">"Providing Love, Care, Dignity & Education for Every Child"</div>
                            <div class="address">P.O. Box 12-80305, Mwatate, Taita Taveta County, Kenya</div>
                        </div>
                    </div>
                    <div class="header-meta">
                        <div><strong>Phone:</strong> +254 710 153 812</div>
                        <div><strong>Email:</strong> info@gracemwatate.org</div>
                        <div><strong>Web:</strong> gracemwatate.org</div>
                        <div><strong>Date:</strong> <?= date('d M, Y - H:i') ?></div>
                    </div>
                </div>
            </div>

            <!-- Report Header Bar -->
            <div class="document-title-bar">
                <h2><i class="fa-solid fa-list-check"></i> Official Children Registry Listing</h2>
                <div class="filter-badges">
                    <span class="filter-chip">Gender: <strong><?= htmlspecialchars(ucfirst($genderFilter)) ?></strong></span>
                    <span class="filter-chip">Education: <strong><?= htmlspecialchars(ucfirst($educationFilter)) ?></strong></span>
                    <?php if (!empty($searchQuery)): ?>
                        <span class="filter-chip">Query: <strong>"<?= htmlspecialchars($searchQuery) ?>"</strong></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Metrics Summary -->
            <div class="summary-bar">
                <div class="summary-box">
                    <span class="label">Total Listed</span>
                    <span class="value"><?= number_format($totalCount) ?></span>
                </div>
                <div class="summary-box">
                    <span class="label">Boys / Male</span>
                    <span class="value" style="color: #2563eb;"><?= number_format($maleCount) ?></span>
                </div>
                <div class="summary-box">
                    <span class="label">Girls / Female</span>
                    <span class="value" style="color: #ec4899;"><?= number_format($femaleCount) ?></span>
                </div>
                <div class="summary-box">
                    <span class="label">Status</span>
                    <span class="value" style="color: #10b981; font-size: 10pt;">Active Records</span>
                </div>
            </div>

            <!-- Table Data Listing -->
            <table class="print-table" id="childrenPrintTable">
                <thead>
                    <tr>
                        <th style="width: 5%; text-align: center;">S/N</th>
                        <th style="width: 12%;">Reg ID</th>
                        <th style="width: 25%;">Full Name</th>
                        <th style="width: 10%;">Gender</th>
                        <th style="width: 8%;">Age</th>
                        <th style="width: 14%;">Date Joined</th>
                        <th style="width: 16%;">Education Level</th>
                        <th style="width: 10%;">Grade / Form</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($children) > 0): ?>
                        <?php foreach ($children as $index => $child): ?>
                            <?php 
                                $fullName = trim(($child['first_name'] ?? '') . ' ' . ($child['second_name'] ?? '') . ' ' . ($child['surname'] ?? ''));
                                $regId = '#CHILD-' . str_pad($child['id'], 4, '0', STR_PAD_LEFT);
                                $genderClass = strtolower($child['gender'] ?? '') === 'male' ? 'badge-male' : 'badge-female';
                            ?>
                            <tr>
                                <td style="text-align: center; font-weight: 700;"><?= $index + 1 ?></td>
                                <td style="font-weight: 800; color: var(--primary-color);"><?= htmlspecialchars($regId) ?></td>
                                <td style="font-weight: 700;"><?= htmlspecialchars($fullName) ?></td>
                                <td><span class="badge-gender <?= $genderClass ?>"><?= htmlspecialchars($child['gender'] ?? 'N/A') ?></span></td>
                                <td><?= $child['age'] !== null ? $child['age'] . ' yrs' : 'N/A' ?></td>
                                <td><?= htmlspecialchars($child['date_joined'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($child['education_level'] ?: 'Not Enrolled') ?></td>
                                <td><?= htmlspecialchars($child['current_grade'] ?: 'N/A') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 20px; color: var(--text-muted);">
                                No records found matching the specified filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Signatures Block for Verification -->
            <div class="footer-signatures">
                <div class="sig-box">
                    <div class="sig-line"></div>
                    <div class="sig-title">Prepared By (Social Worker)</div>
                    <div class="sig-sub">Sign & Date</div>
                </div>
                <div class="sig-box">
                    <div class="sig-line"></div>
                    <div class="sig-title">Verified By (Manager)</div>
                    <div class="sig-sub">Sign & Date</div>
                </div>
                <div class="sig-box">
                    <div class="sig-line"></div>
                    <div class="sig-title">Official Stamp</div>
                    <div class="sig-sub">Grace Mwatate Children's Home</div>
                </div>
            </div>

            <!-- Page Footer Information -->
            <div class="footer-note">
                <span>Grace Mwatate Children's Home Information System</span>
                <span>Confidential Official Record</span>
                <span>Generated by User ID: <?= htmlspecialchars($_SESSION['account_id'] ?? $_SESSION['user_id'] ?? 'Admin') ?></span>
            </div>

        </div>
    </div>

    <script>
        function updatePageSetup() {
            const paper = document.getElementById('paperSize').value;
            const orientation = document.getElementById('orientation').value;
            const density = document.getElementById('layoutDensity').value;

            const sheet = document.getElementById('printableSheet');
            const styleTag = document.getElementById('page-style');

            // Reset classes
            sheet.className = 'sheet';
            sheet.classList.add(`size-${paper}`, orientation);
            
            if (density === 'compact') {
                sheet.classList.add('layout-compact');
            }

            // Update CSS @page rule for dynamic browser printing
            let pageSizeCss = 'A4';
            if (paper === 'letter') pageSizeCss = 'letter';
            if (paper === 'legal') pageSizeCss = 'legal';

            styleTag.innerHTML = `
                @page {
                    size: ${pageSizeCss} ${orientation};
                    margin: 10mm 12mm;
                }
            ` + styleTag.innerHTML.substring(styleTag.innerHTML.indexOf('}') + 1);
        }

        // Export to PDF using html2pdf
        function downloadPDF() {
            const element = document.getElementById('printableSheet');
            const paper = document.getElementById('paperSize').value;
            const orientation = document.getElementById('orientation').value;

            const opt = {
                margin:       [8, 8, 8, 8],
                filename:     `Grace_Mwatate_Children_List_${new Date().toISOString().slice(0,10)}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: paper, orientation: orientation }
            };

            html2pdf().set(opt).from(element).save();
        }

        // Export to Excel using SheetJS
        function downloadExcel() {
            const childrenData = <?= json_encode($children) ?>;
            
            const excelRows = [
                ['GRACE MWATATE CHILDREN\'S HOME'],
                ['OFFICIAL CHILDREN REGISTRY LISTING'],
                ['Generated Date:', new Date().toLocaleString()],
                ['Filter Gender:', '<?= htmlspecialchars($genderFilter) ?>', 'Filter Education:', '<?= htmlspecialchars($educationFilter) ?>'],
                [], // Empty spacing row
                ['S/N', 'Registration ID', 'Full Name', 'Gender', 'Age', 'Date Joined', 'Education Level', 'Grade / Form', 'County']
            ];

            childrenData.forEach((child, index) => {
                const fullName = ((child.first_name || '') + ' ' + (child.second_name || '') + ' ' + (child.surname || '')).replace(/\s+/g, ' ').trim();
                const regId = '#CHILD-' + String(child.id).padStart(4, '0');
                excelRows.push([
                    index + 1,
                    regId,
                    fullName,
                    child.gender || 'N/A',
                    child.age !== null ? child.age + ' yrs' : 'N/A',
                    child.date_joined || 'N/A',
                    child.education_level || 'Not Enrolled',
                    child.current_grade || 'N/A',
                    child.county || 'N/A'
                ]);
            });

            const worksheet = XLSX.utils.aoa_to_sheet(excelRows);
            worksheet['!cols'] = [
                { wch: 6 }, { wch: 16 }, { wch: 28 }, { wch: 10 }, { wch: 8 }, { wch: 14 }, { wch: 22 }, { wch: 14 }, { wch: 18 }
            ];

            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, "Children_List");
            XLSX.writeFile(workbook, `Grace_Mwatate_Children_List_${new Date().toISOString().slice(0,10)}.xlsx`);
        }
    </script>
</body>
</html>