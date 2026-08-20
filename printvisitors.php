<?php
// =====================================================================
// printvisitors.php - Complete Visitor Records Print & Export Generator
// =====================================================================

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
// 2. Fetch All Visitors with Associated Guests and Items
// ---------------------------------------------------------------------
$sql = "
    SELECT 
        v.id,
        v.visitor_name,
        v.phone_number,
        v.email,
        v.id_number,
        v.visit_date,
        v.visit_day,
        v.visit_reason,
        v.brought_items,
        v.remarks,
        v.updated_at,
        v.updated_by,
        v.created_at,
        GROUP_CONCAT(
            DISTINCT CONCAT(
                g.guest_name, 
                IF(g.guest_phone IS NOT NULL AND g.guest_phone != '', CONCAT(' (Phone: ', g.guest_phone, ')'), ''),
                IF(g.relationship_or_note IS NOT NULL AND g.relationship_or_note != '', CONCAT(' [', g.relationship_or_note, ']'), '')
            ) SEPARATOR '||'
        ) AS guests_str,
        GROUP_CONCAT(
            DISTINCT CONCAT(
                i.item_name, ' - ', i.quantity, ' ', IFNULL(i.unit, 'Pcs'), ' (Cat: ', i.item_category, ')'
            ) SEPARATOR '||'
        ) AS items_str
    FROM visitors v
    LEFT JOIN visitor_guests g ON v.id = g.visitor_id
    LEFT JOIN visitor_items i ON v.id = i.visitor_id
    GROUP BY v.id
    ORDER BY v.visit_date DESC, v.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$visitors = $stmt->fetchAll();

// Unique Visit Reasons for dynamic dropdown filter
$reasons_stmt = $pdo->query("SELECT DISTINCT visit_reason FROM visitors WHERE visit_reason IS NOT NULL AND visit_reason != ''");
$all_reasons = $reasons_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Visitor Records - Grace Mwatate Children's Home</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <style>
        :root {
            --primary-color: #1a365d;
            --accent-color: #2b6cb0;
            --border-color: #cbd5e0;
            --text-color: #2d3748;
            --bg-light: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            color: var(--text-color);
            background-color: #e2e8f0;
            padding: 20px;
        }

        /* -----------------------------------------------------------------
           CONTROL PANEL TOOLBAR (SCREEN ONLY)
           ----------------------------------------------------------------- */
        .no-print-bar {
            width: 100%;
            max-width: 1300px;
            margin: 0 auto 20px auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .toolbar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .toolbar-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary-color);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 9px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-primary { background-color: var(--primary-color); color: #ffffff; }
        .btn-primary:hover { background-color: var(--accent-color); }
        .btn-success { background-color: #2f855a; color: #ffffff; }
        .btn-success:hover { background-color: #276749; }
        .btn-secondary { background-color: #cbd5e0; color: var(--text-color); }
        .btn-secondary:hover { background-color: #a0aec0; }

        .control-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .control-box label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .control-box select, .control-box input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 13px;
            outline: none;
            background-color: #ffffff;
        }

        /* Checkbox Section for Column Visibility */
        .column-toggle-section {
            background-color: var(--bg-light);
            padding: 15px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }

        .column-toggle-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .column-toggle-section h4 {
            font-size: 13px;
            color: var(--primary-color);
            text-transform: uppercase;
        }

        .toggle-all-btns button {
            background: none;
            border: none;
            color: var(--accent-color);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            margin-left: 10px;
        }

        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 10px 15px;
        }

        .checkbox-label {
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }

        .checkbox-label input[type="checkbox"] {
            accent-color: var(--primary-color);
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        /* -----------------------------------------------------------------
           PAPER SHEET CONTAINER
           ----------------------------------------------------------------- */
        .paper-container {
            background: #ffffff;
            margin: 0 auto;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border-radius: 4px;
            transition: all 0.2s ease-in-out;
            overflow-x: auto;
        }

        .size-A4.portrait   { width: 210mm; min-height: 297mm; }
        .size-A4.landscape  { width: 297mm; min-height: 210mm; }
        .size-Letter.portrait  { width: 216mm; min-height: 279mm; }
        .size-Letter.landscape { width: 279mm; min-height: 216mm; }
        .size-Legal.portrait   { width: 216mm; min-height: 356mm; }
        .size-Legal.landscape  { width: 356mm; min-height: 216mm; }

        /* Document Header with Logo */
        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 12px;
            margin-bottom: 20px;
            gap: 15px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-logo {
            height: 65px;
            width: auto;
            object-fit: contain;
        }

        .header-info h1 {
            font-size: 22px;
            color: var(--primary-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.2;
        }

        .header-info p {
            font-size: 12px;
            color: #4a5568;
            margin-top: 2px;
        }

        /* Table Design */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }

        .data-table th, .data-table td {
            border: 1px solid var(--border-color);
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        .data-table th {
            background-color: var(--primary-color);
            color: #ffffff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }

        .data-table tbody tr:nth-child(even) { background-color: #f8fafc; }

        .sub-detail-list {
            list-style-type: disc;
            margin-left: 15px;
            color: #4a5568;
            font-size: 10.5px;
        }

        .badge-item {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 9px;
            text-transform: uppercase;
        }
        .badge-yes { background-color: #c6f6d5; color: #22543d; }
        .badge-no  { background-color: #edf2f7; color: #4a5568; }

        /* Dynamic Column Hidden Rule */
        .col-hidden { display: none !important; }

        .report-footer {
            margin-top: 30px;
            border-top: 1px solid var(--border-color);
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #718096;
        }

        /* -----------------------------------------------------------------
           PRINT MEDIA OVERRIDES
           ----------------------------------------------------------------- */
        @media print {
            body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
            .no-print-bar { display: none !important; }
            .paper-container { 
                box-shadow: none !important; 
                border: none !important; 
                padding: 0 !important; 
                width: 100% !important; 
                max-width: 100% !important; 
                min-height: auto !important; 
            }
            .data-table th { 
                background-color: var(--primary-color) !important; 
                color: #ffffff !important; 
                -webkit-print-color-adjust: exact; 
                print-color-adjust: exact; 
            }
            .badge-item { 
                -webkit-print-color-adjust: exact; 
                print-color-adjust: exact; 
            }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

    <!-- CONTROL PANEL TOOLBAR (EXCLUDED FROM PRINT) -->
    <div class="no-print-bar">
        <div class="toolbar-header">
            <div class="toolbar-title">Print & Document Filter Settings</div>
            <div class="action-buttons">
                <a href="visitor_records.php" class="btn btn-secondary">&larr; Back to Records</a>
                <button class="btn btn-success" onclick="openPrintInNewTab()">&#128065; Print Preview (New Tab)</button>
                <button class="btn btn-primary" onclick="window.print();">&#128438; Print / Export PDF</button>
            </div>
        </div>

        <!-- Filter Controls -->
        <div class="control-grid">
            <div class="control-box">
                <label>Paper Size</label>
                <select id="paperSizeSelect" onchange="updatePageLayout()">
                    <option value="A4">A4</option>
                    <option value="Letter">Letter</option>
                    <option value="Legal">Legal</option>
                </select>
            </div>
            <div class="control-box">
                <label>Orientation</label>
                <select id="orientationSelect" onchange="updatePageLayout()">
                    <option value="landscape" selected>Landscape</option>
                    <option value="portrait">Portrait</option>
                </select>
            </div>
            <div class="control-box">
                <label>Live Search Filter</label>
                <input type="text" id="liveSearchInput" placeholder="Name, phone, ID, email..." oninput="applyLiveFilter()">
            </div>
            <div class="control-box">
                <label>Reason Filter</label>
                <select id="liveReasonFilter" onchange="applyLiveFilter()">
                    <option value="">All Reasons</option>
                    <?php foreach ($all_reasons as $reason): ?>
                        <option value="<?php echo htmlspecialchars($reason); ?>"><?php echo htmlspecialchars($reason); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="control-box">
                <label>Brought Items Filter</label>
                <select id="liveItemsFilter" onchange="applyLiveFilter()">
                    <option value="">All</option>
                    <option value="Yes">Yes (Items Brought)</option>
                    <option value="No">No Items</option>
                </select>
            </div>
            <div class="control-box">
                <label>Date From</label>
                <input type="date" id="liveDateFrom" onchange="applyLiveFilter()">
            </div>
            <div class="control-box">
                <label>Date To</label>
                <input type="date" id="liveDateTo" onchange="applyLiveFilter()">
            </div>
        </div>

        <!-- Column Selection Checkboxes -->
        <div class="column-toggle-section">
            <div class="column-toggle-section-header">
                <h4>Check Database Columns to Include in Document:</h4>
                <div class="toggle-all-btns">
                    <button type="button" onclick="setAllColumns(true)">Select All</button>
                    <button type="button" onclick="setAllColumns(false)">Deselect All</button>
                </div>
            </div>
            <div class="checkbox-grid">
                <label class="checkbox-label"><input type="checkbox" data-col="col-num" checked onchange="toggleColumn('col-num')"> # Row Number</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-id" checked onchange="toggleColumn('col-id')"> System ID</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-name" checked onchange="toggleColumn('col-name')"> Visitor Name</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-phone" checked onchange="toggleColumn('col-phone')"> Phone Number</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-email" checked onchange="toggleColumn('col-email')"> Email Address</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-idnum" checked onchange="toggleColumn('col-idnum')"> ID / Passport</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-date" checked onchange="toggleColumn('col-date')"> Visit Date & Day</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-reason" checked onchange="toggleColumn('col-reason')"> Visit Reason</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-guests" checked onchange="toggleColumn('col-guests')"> Accompanied Guests</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-items" checked onchange="toggleColumn('col-items')"> Brought Items</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-remarks" checked onchange="toggleColumn('col-remarks')"> Remarks</label>
                <label class="checkbox-label"><input type="checkbox" data-col="col-audit" onchange="toggleColumn('col-audit')"> Audit Log (By / Time)</label>
            </div>
        </div>
    </div>

    <!-- PRINTABLE PAPER SHEET -->
    <div id="paperSheet" class="paper-container size-A4 landscape">
        
        <!-- Header with Logo & Updated Name -->
        <header class="report-header">
            <div class="header-left">
                <img src="logo.png" alt="Grace Mwatate Children's Home Logo" class="header-logo" onerror="this.style.display='none';">
                <div class="header-info">
                    <h1>Grace Mwatate Children's Home</h1>
                    <p>Official Visitor Activity & Records Log</p>
                </div>
            </div>
            <div style="text-align: right; font-size: 11px; color: #718096;">
                <p><strong>Generated On:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                <p>Tel: 0710153812 / 0722299838</p>
            </div>
        </header>

        <!-- Data Table -->
        <table class="data-table" id="printableTable">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th class="col-id">ID</th>
                    <th class="col-name">Visitor Name</th>
                    <th class="col-phone">Phone</th>
                    <th class="col-email">Email</th>
                    <th class="col-idnum">ID / Passport</th>
                    <th class="col-date">Visit Date</th>
                    <th class="col-reason">Reason</th>
                    <th class="col-guests">Accompanied Guests</th>
                    <th class="col-items">Brought Items</th>
                    <th class="col-remarks">Remarks</th>
                    <th class="col-audit col-hidden">Audit Info</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (count($visitors) > 0): ?>
                    <?php foreach ($visitors as $index => $row): 
                        $guests_arr = !empty($row['guests_str']) ? explode('||', $row['guests_str']) : [];
                        $items_arr  = !empty($row['items_str'])  ? explode('||', $row['items_str'])  : [];
                    ?>
                        <tr class="data-row" 
                            data-search="<?php echo strtolower(htmlspecialchars($row['visitor_name'] . ' ' . $row['phone_number'] . ' ' . $row['id_number'] . ' ' . $row['email'])); ?>"
                            data-reason="<?php echo htmlspecialchars($row['visit_reason']); ?>"
                            data-items="<?php echo htmlspecialchars($row['brought_items']); ?>"
                            data-date="<?php echo htmlspecialchars($row['visit_date']); ?>">
                            
                            <td class="col-num row-index-cell"><?php echo $index + 1; ?></td>
                            <td class="col-id">#<?php echo htmlspecialchars($row['id']); ?></td>
                            <td class="col-name"><strong><?php echo htmlspecialchars($row['visitor_name']); ?></strong></td>
                            <td class="col-phone"><?php echo htmlspecialchars($row['phone_number']); ?></td>
                            <td class="col-email"><?php echo htmlspecialchars($row['email'] ?: '-'); ?></td>
                            <td class="col-idnum"><?php echo htmlspecialchars($row['id_number'] ?: 'N/A'); ?></td>
                            <td class="col-date">
                                <strong><?php echo htmlspecialchars($row['visit_date']); ?></strong>
                                <div style="color: #718096; font-size: 10px;"><?php echo htmlspecialchars($row['visit_day']); ?></div>
                            </td>
                            <td class="col-reason"><?php echo htmlspecialchars($row['visit_reason']); ?></td>
                            
                            <!-- Guest Details -->
                            <td class="col-guests">
                                <?php if (!empty($guests_arr)): ?>
                                    <ul class="sub-detail-list">
                                        <?php foreach ($guests_arr as $guest): ?>
                                            <li><?php echo htmlspecialchars($guest); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <span style="color:#a0aec0;">None</span>
                                <?php endif; ?>
                            </td>

                            <!-- Item Details -->
                            <td class="col-items">
                                <span class="badge-item <?php echo $row['brought_items'] === 'Yes' ? 'badge-yes' : 'badge-no'; ?>">
                                    <?php echo htmlspecialchars($row['brought_items']); ?>
                                </span>
                                <?php if ($row['brought_items'] === 'Yes' && !empty($items_arr)): ?>
                                    <ul class="sub-detail-list" style="margin-top: 4px;">
                                        <?php foreach ($items_arr as $item): ?>
                                            <li><?php echo htmlspecialchars($item); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>

                            <td class="col-remarks"><?php echo htmlspecialchars($row['remarks'] ?: '-'); ?></td>
                            
                            <!-- Audit Info -->
                            <td class="col-audit col-hidden">
                                <div><strong>By:</strong> <?php echo htmlspecialchars($row['updated_by'] ?: 'System'); ?></div>
                                <div style="font-size: 9px; color: #718096;">
                                    <strong>Updated:</strong> <?php echo htmlspecialchars($row['updated_at'] ?: $row['created_at']); ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr id="noRecordsRow">
                        <td colspan="12" style="text-align: center; padding: 20px; color: #a0aec0;">No visitor records available in the database.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Footer -->
        <footer class="report-footer">
            <div>Total Records Shown: <strong id="recordCount"><?php echo count($visitors); ?></strong></div>
            <div>Grace Mwatate Children's Home Database System</div>
        </footer>
    </div>

    <!-- INTERACTIVE JAVASCRIPT CONTROLS -->
    <script>
        // Update Paper Size & Orientation Dynamic Style
        function updatePageLayout() {
            const paper = document.getElementById('paperSheet');
            const paperSize = document.getElementById('paperSizeSelect').value;
            const orientation = document.getElementById('orientationSelect').value;

            paper.className = `paper-container size-${paperSize} ${orientation}`;

            let styleTag = document.getElementById('dynamic-page-css');
            if (!styleTag) {
                styleTag = document.createElement('style');
                styleTag.id = 'dynamic-page-css';
                document.head.appendChild(styleTag);
            }
            styleTag.innerHTML = `@page { size: ${paperSize} ${orientation}; margin: 10mm; }`;
        }

        // Toggle Specific Column Visibility
        function toggleColumn(className) {
            const elements = document.querySelectorAll(`.${className}`);
            elements.forEach(el => {
                el.classList.toggle('col-hidden');
            });
        }

        // Mass Select/Deselect Columns
        function setAllColumns(selectState) {
            const checkboxes = document.querySelectorAll('.checkbox-grid input[type="checkbox"]');
            checkboxes.forEach(cb => {
                cb.checked = selectState;
                const colClass = cb.getAttribute('data-col');
                const elements = document.querySelectorAll(`.${colClass}`);
                elements.forEach(el => {
                    if (selectState) {
                        el.classList.remove('col-hidden');
                    } else {
                        el.classList.add('col-hidden');
                    }
                });
            });
        }

        // Live Row Search and Dynamic Filtering
        function applyLiveFilter() {
            const searchVal = document.getElementById('liveSearchInput').value.toLowerCase().trim();
            const reasonVal = document.getElementById('liveReasonFilter').value;
            const itemsVal  = document.getElementById('liveItemsFilter').value;
            const dateFrom  = document.getElementById('liveDateFrom').value;
            const dateTo    = document.getElementById('liveDateTo').value;

            const rows = document.querySelectorAll('.data-row');
            let visibleIndex = 0;

            rows.forEach(row => {
                const rowSearch = row.getAttribute('data-search');
                const rowReason = row.getAttribute('data-reason');
                const rowItems  = row.getAttribute('data-items');
                const rowDate   = row.getAttribute('data-date');

                let matchSearch = !searchVal || rowSearch.includes(searchVal);
                let matchReason = !reasonVal || rowReason === reasonVal;
                let matchItems  = !itemsVal  || rowItems === itemsVal;
                let matchDate   = true;

                if (dateFrom && rowDate < dateFrom) matchDate = false;
                if (dateTo && rowDate > dateTo) matchDate = false;

                if (matchSearch && matchReason && matchItems && matchDate) {
                    row.style.display = '';
                    visibleIndex++;
                    const indexCell = row.querySelector('.row-index-cell');
                    if (indexCell) indexCell.innerText = visibleIndex;
                } else {
                    row.style.display = 'none';
                }
            });

            document.getElementById('recordCount').innerText = visibleIndex;
        }

        // Open Printable View Directly in a New Tab
        function openPrintInNewTab() {
            const paperContent = document.getElementById('paperSheet').outerHTML;
            const dynamicCss = document.getElementById('dynamic-page-css') ? document.getElementById('dynamic-page-css').innerHTML : '';
            const allStyles = Array.from(document.querySelectorAll('style')).map(s => s.innerHTML).join('\n');

            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <title>Print Document - Grace Mwatate Children's Home</title>
                    <style>
                        ${allStyles}
                        body { background: #ffffff !important; padding: 0 !important; }
                        .paper-container { box-shadow: none !important; border: none !important; width: 100% !important; }
                        @media print {
                            @page { ${dynamicCss} }
                        }
                    </style>
                </head>
                <body>
                    ${paperContent}
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            setTimeout(() => {
                                window.print();
                            }, 500);
                        });
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }

        // Initialize Layout on Page Load
        window.addEventListener('DOMContentLoaded', updatePageLayout);
    </script>
</body>
</html>