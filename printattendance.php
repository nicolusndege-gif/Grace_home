<?php
// Include database connection (PDO)
require_once 'db.php';

// Get Month, Year, and Gender Filter parameters from URL query string
$selectedMonth  = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m'));
$selectedYear   = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));
$genderFilter   = isset($_GET['gender']) ? strtolower($_GET['gender']) : 'all'; // all, female, male

// Number of days in the requested month
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);

// Format Month Name and Date Range
$monthNameUpper = strtoupper(date('F', mktime(0, 0, 0, $selectedMonth, 1)));
$startDateFormatted = "01/" . sprintf("%02d", $selectedMonth) . "/{$selectedYear}";
$endDateFormatted   = "{$daysInMonth}/" . sprintf("%02d", $selectedMonth) . "/{$selectedYear}";

// Fetch Children from Database based on gender filter
$girls = [];
$boys  = [];

if ($genderFilter === 'all' || $genderFilter === 'female') {
    $girlsStmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', surname) AS full_name FROM children WHERE gender = 'Female' ORDER BY first_name ASC");
    $girls = $girlsStmt->fetchAll();
}

if ($genderFilter === 'all' || $genderFilter === 'male') {
    $boysStmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', surname) AS full_name FROM children WHERE gender = 'Male' ORDER BY first_name ASC");
    $boys = $boysStmt->fetchAll();
}

// Fetch Attendance Data for the Selected Month/Year
$attendanceMap = [];
$attStmt = $pdo->prepare("SELECT child_id, DAY(date) as day_num, status, remarks FROM attendance WHERE MONTH(date) = ? AND YEAR(date) = ?");
$attStmt->execute([$selectedMonth, $selectedYear]);
while ($row = $attStmt->fetch()) {
    $attendanceMap[$row['child_id']][$row['day_num']] = $row['status'];
    if (!empty($row['remarks'])) {
        $attendanceMap[$row['child_id']]['remarks'] = $row['remarks'];
    }
}

// Fetch Section Notes / Observations
$notesMap = ['Female' => '', 'Male' => ''];
$notesStmt = $pdo->prepare("SELECT gender, notes FROM attendance_notes WHERE month = ? AND year = ?");
$notesStmt->execute([$selectedMonth, $selectedYear]);
while ($nRow = $notesStmt->fetch()) {
    $notesMap[$nRow['gender']] = $nRow['notes'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Register Printout - <?= $monthNameUpper ?> <?= $selectedYear ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Base Screen & Typography Styles */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f1f5f9;
            color: #0f172a;
            padding: 20px;
        }

        .print-container {
            max-width: 1400px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        /* Screen Control Bar (Hidden during print) */
        .no-print-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            justify-content: space-between;
            align-items: center;
            background: #1e293b;
            color: #ffffff;
            padding: 16px 24px;
            border-radius: 10px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .controls-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .control-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .control-item label {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 0.5px;
        }

        .control-item select {
            background: #334155;
            color: #ffffff;
            border: 1px solid #475569;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            outline: none;
            cursor: pointer;
        }

        .control-item select:focus {
            border-color: #6366f1;
        }

        .btn-print {
            background: #4f46e5;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .btn-print:hover {
            background: #4338ca;
            transform: translateY(-1px);
        }

        /* Document Header */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 16px;
            border-bottom: 3px solid #0f172a;
            margin-bottom: 20px;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .org-logo {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 6px;
        }

        .logo-fallback {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #e0e7ff;
            border: 2px solid #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #4f46e5;
        }

        .org-title {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #0f172a;
        }

        .org-subtitle {
            font-size: 13px;
            color: #475569;
            font-weight: 600;
            margin-top: 2px;
        }

        .meta-info {
            text-align: right;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            line-height: 1.6;
        }

        .meta-badge {
            display: inline-block;
            background: #e2e8f0;
            color: #0f172a;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 800;
        }

        /* Section Styling */
        .section-title {
            font-size: 13px;
            font-weight: 900;
            text-transform: uppercase;
            margin-top: 22px;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Roster Tables */
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 16px;
        }

        .attendance-table th, 
        .attendance-table td {
            border: 1px solid #0f172a;
            padding: 4px 2px;
            text-align: center;
            vertical-align: middle;
        }

        .attendance-table th {
            background-color: #f8fafc;
            font-weight: 800;
            color: #0f172a;
        }

        .th-name, .td-name {
            text-align: left !important;
            padding-left: 8px !important;
            font-weight: 700;
            white-space: nowrap;
        }

        .col-no { width: 30px; }
        .col-name { width: 180px; }
        .col-day { width: 22px; font-family: monospace; }
        .col-remarks { width: 220px; text-align: left !important; padding-left: 6px !important; }

        /* Colorful Attendance Badges */
        .mark-x {
            display: inline-block;
            width: 18px;
            height: 18px;
            line-height: 18px;
            background-color: #d1fae5;
            color: #065f46;
            font-weight: 900;
            border-radius: 3px;
            border: 1px solid #10b981;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .mark-o {
            display: inline-block;
            width: 18px;
            height: 18px;
            line-height: 18px;
            background-color: #ffe4e6;
            color: #9f1239;
            font-weight: 900;
            border-radius: 3px;
            border: 1px solid #f43f5e;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .mark-empty {
            color: #cbd5e1;
            font-weight: bold;
        }

        /* Observations / Notes Block */
        .notes-box {
            border: 1px solid #0f172a;
            padding: 10px 14px;
            font-size: 10.5px;
            margin-bottom: 24px;
            background-color: #fafafa;
            border-radius: 4px;
        }

        .notes-header {
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 4px;
            color: #1e293b;
        }

        /* Print Settings Dynamic Injection */
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }

            .no-print-bar {
                display: none !important;
            }

            .print-container {
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
            }

            .attendance-table th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    <!-- Dynamic CSS rule for Layout and Paper Size -->
    <style id="pagePrintStyle">
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
    </style>
</head>
<body>

    <div class="print-container">
        <!-- Interactive Control Bar (Screen Only) -->
        <div class="no-print-bar">
            <div class="controls-group">
                <!-- Gender View Filter -->
                <div class="control-item">
                    <label>Roster Filter</label>
                    <select onchange="updateURLParam('gender', this.value)">
                        <option value="all" <?= $genderFilter === 'all' ? 'selected' : '' ?>>All Kids (Girls & Boys)</option>
                        <option value="female" <?= $genderFilter === 'female' ? 'selected' : '' ?>>Girls Roster Only</option>
                        <option value="male" <?= $genderFilter === 'male' ? 'selected' : '' ?>>Boys Roster Only</option>
                    </select>
                </div>

                <!-- Paper Size Selector -->
                <div class="control-item">
                    <label>Paper Size</label>
                    <select id="paperSizeSelect" onchange="applyPrintLayout()">
                        <option value="A4" selected>A4</option>
                        <option value="A3">A3 (Extended Width)</option>
                        <option value="letter">Letter</option>
                        <option value="legal">Legal</option>
                    </select>
                </div>

                <!-- Page Orientation Selector -->
                <div class="control-item">
                    <label>Orientation</label>
                    <select id="orientationSelect" onchange="applyPrintLayout()">
                        <option value="landscape" selected>Landscape (Recommended)</option>
                        <option value="portrait">Portrait</option>
                    </select>
                </div>
            </div>

            <button onclick="window.print()" class="btn-print">
                <i class="fa-solid fa-print"></i> Print Register
            </button>
        </div>

        <!-- Document Header -->
        <header class="doc-header">
            <div class="brand-section">
                <img src="logo.png" alt="Grace Mwatate Logo" class="org-logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="logo-fallback" style="display: none;">
                    <i class="fa-solid fa-child-reaching"></i>
                </div>
                <div>
                    <h1 class="org-title">Grace Mwatate</h1>
                    <p class="org-subtitle">Monthly Children Attendance Register Spreadsheet</p>
                </div>
            </div>
            <div class="meta-info">
                <div>PERIOD TIMEFRAME: <span class="meta-badge"><?= $monthNameUpper ?> <?= $selectedYear ?></span></div>
                <div style="margin-top: 3px;">Date Range: <strong><?= $startDateFormatted ?></strong> to <strong><?= $endDateFormatted ?></strong> (<?= $daysInMonth ?> Days)</div>
                <div>Generated On: <strong><?= date('d/m/Y H:i') ?></strong></div>
            </div>
        </header>

        <!-- GIRLS ROSTER SECTION -->
        <?php if ($genderFilter === 'all' || $genderFilter === 'female'): ?>
            <h2 class="section-title">
                <i class="fa-solid fa-child-dress" style="color: #ec4899;"></i>
                <span>GIRLS ROSTER SUMMARY TRACKING SHEET</span>
            </h2>
            <?php renderPrintTable($girls, $daysInMonth, $selectedMonth, $selectedYear, $attendanceMap); ?>
            <?php if (!empty($notesMap['Female'])): ?>
                <div class="notes-box">
                    <div class="notes-header">Girls Section Observations & Notes:</div>
                    <div><?= nl2br(htmlspecialchars($notesMap['Female'])) ?></div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- BOYS ROSTER SECTION -->
        <?php if ($genderFilter === 'all' || $genderFilter === 'male'): ?>
            <h2 class="section-title">
                <i class="fa-solid fa-child" style="color: #6366f1;"></i>
                <span>BOYS ROSTER SUMMARY TRACKING SHEET</span>
            </h2>
            <?php renderPrintTable($boys, $daysInMonth, $selectedMonth, $selectedYear, $attendanceMap); ?>
            <?php if (!empty($notesMap['Male'])): ?>
                <div class="notes-box">
                    <div class="notes-header">Boys Section Observations & Notes:</div>
                    <div><?= nl2br(htmlspecialchars($notesMap['Male'])) ?></div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>

<?php
// PHP Helper Function to Render Printable Tables
function renderPrintTable($childrenList, $daysInMonth, $month, $year, $attendanceMap) {
    ?>
    <table class="attendance-table">
        <thead>
            <tr>
                <th class="col-no">NO</th>
                <th class="col-name th-name">NAME OF CHILD</th>
                
                <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                    $dayName = substr(date('D', strtotime("$year-$month-$d")), 0, 1);
                    $isWeekend = in_array(date('N', strtotime("$year-$month-$d")), [6, 7]);
                ?>
                    <th class="col-day" style="<?= $isWeekend ? 'background-color: #e2e8f0;' : '' ?>">
                        <div style="font-size: 10px; font-weight: 900; <?= $isWeekend ? 'color: #4f46e5;' : '' ?>"><?= $dayName ?></div>
                        <div style="font-size: 9px; font-weight: normal; color: #64748b;"><?= $d ?></div>
                    </th>
                <?php endfor; ?>
                
                <th class="col-remarks">STATUS EXCEPTIONS / REMARKS</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($childrenList)): ?>
                <tr>
                    <td colspan="<?= $daysInMonth + 3 ?>" style="padding: 12px; font-style: italic; color: #64748b;">
                        No child records registered in this group.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($childrenList as $index => $child): ?>
                    <tr>
                        <td class="col-no"><?= $index + 1 ?></td>
                        <td class="td-name"><?= htmlspecialchars($child['full_name']) ?></td>
                        
                        <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                            $status = $attendanceMap[$child['id']][$d] ?? '';
                            
                            $formattedStatus = '<span class="mark-empty">•</span>';
                            if ($status === 'X') {
                                $formattedStatus = '<span class="mark-x">X</span>';
                            } elseif ($status === 'O') {
                                $formattedStatus = '<span class="mark-o">O</span>';
                            }
                        ?>
                            <td class="col-day"><?= $formattedStatus ?></td>
                        <?php endfor; ?>

                        <td class="col-remarks">
                            <?= htmlspecialchars($attendanceMap[$child['id']]['remarks'] ?? '') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}
?>

<script>
// Dynamic URL parameter update for Gender filter
function updateURLParam(key, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, value);
    window.location.href = url.toString();
}

// Dynamic Print Layout Controller (Paper size & orientation)
function applyPrintLayout() {
    const paperSize = document.getElementById('paperSizeSelect').value;
    const orientation = document.getElementById('orientationSelect').value;
    const styleTag = document.getElementById('pagePrintStyle');

    styleTag.innerHTML = `@page { size: ${paperSize} ${orientation}; margin: 8mm; }`;
}

// Launch print automatically on view
window.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        window.print();
    }, 600);
});
</script>

</body>
</html>