<?php
// Include database connection (PDO)
require_once 'db.php';

// Get Month and Year from Query or Default to Current
$selectedMonth = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m'));
$selectedYear  = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));

// Days in selected month
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);

// Fetch Children from Database grouped by gender
$girlsStmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', surname) AS full_name FROM children WHERE gender = 'Female' ORDER BY first_name ASC");
$girls = $girlsStmt->fetchAll();

$boysStmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', surname) AS full_name FROM children WHERE gender = 'Male' ORDER BY first_name ASC");
$boys = $boysStmt->fetchAll();

// Fetch existing attendance records for the month
$attendanceMap = [];
$attStmt = $pdo->prepare("SELECT child_id, DAY(date) as day_num, status, remarks FROM attendance WHERE MONTH(date) = ? AND YEAR(date) = ?");
$attStmt->execute([$selectedMonth, $selectedYear]);
while ($row = $attStmt->fetch()) {
    $attendanceMap[$row['child_id']][$row['day_num']] = $row['status'];
    if (!empty($row['remarks'])) {
        $attendanceMap[$row['child_id']]['remarks'] = $row['remarks'];
    }
}

// Fetch Section Notes
$notesMap = ['Female' => '', 'Male' => ''];
$notesStmt = $pdo->prepare("SELECT gender, notes FROM attendance_notes WHERE month = ? AND year = ?");
$notesStmt->execute([$selectedMonth, $selectedYear]);
while ($nRow = $notesStmt->fetch()) {
    $notesMap[$nRow['gender']] = $nRow['notes'];
}

$monthName = date('F', mktime(0, 0, 0, $selectedMonth, 1));
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Register - Grace Mwatate</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="shortcut icon" type="image/png" href="logo.png">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <!-- Dark/Light Mode Theme Auto Init -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .custom-scrollbar::-webkit-scrollbar { height: 6px; width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(156, 163, 175, 0.4); border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-100 dark:bg-slate-900 text-slate-800 dark:text-slate-100 min-h-screen flex overflow-x-hidden transition-colors duration-200">

    <!-- Sidebar Inclusion -->
    <div class="fixed inset-y-0 left-0 z-30">
        <?php include_once 'usersidebar.php'; ?>
    </div>

    <!-- Main Viewport Container (lg:ml-64 pushes page content past sidebar) -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen lg:ml-64 relative">
        
        <!-- Fixed Navbar Inclusion -->
        <div class="fixed top-0 right-0 left-0 lg:left-64 z-20">
            <?php include_once 'usernavbar.php'; ?>
        </div>

        <!-- Main Page Scrollable Area -->
        <main class="flex-1 pt-20 pb-12 px-4 sm:px-6 lg:px-8 max-w-[1800px] w-full mx-auto">
            
            <!-- Page Header & Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700/70 shadow-sm mt-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-user text-indigo-600 dark:text-indigo-400"></i>
                        Attendance Tracking
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Monthly Register Spreadsheet & Observations</p>
                </div>

                <form id="filterForm" method="GET" class="flex flex-wrap items-center gap-2.5">
                    <!-- Month Select -->
                    <select name="month" onchange="this.form.submit()" class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-indigo-500 shadow-sm transition">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m == $selectedMonth ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>

                    <!-- Year Select -->
                    <select name="year" onchange="this.form.submit()" class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-indigo-500 shadow-sm transition">
                        <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= $y == $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>

                    <!-- Print Button -->
                    <a href="printattendance.php?month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" 
                       target="_blank" 
                       class="flex items-center gap-2 bg-white dark:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600 px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-600 shadow-sm transition">
                        <i class="fa-solid fa-print text-indigo-500"></i> Print
                    </a>

                    <!-- Save Modifications Button -->
                    <button type="button" id="saveBtn" onclick="saveAttendance()" class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-xs font-semibold shadow-md shadow-indigo-500/20 transition">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Save Modifications
                    </button>
                </form>
            </div>

            <form id="attendanceForm">
                <input type="hidden" name="month" value="<?= $selectedMonth ?>">
                <input type="hidden" name="year" value="<?= $selectedYear ?>">

                <!-- GIRLS ROSTER SECTION -->
                <?php renderRosterSection('GIRLS ROSTER SUMMARY', 'Female', $girls, $daysInMonth, $selectedMonth, $selectedYear, $attendanceMap, $notesMap['Female'], 'pink'); ?>

                <!-- BOYS ROSTER SECTION -->
                <?php renderRosterSection('BOYS ROSTER SUMMARY', 'Male', $boys, $daysInMonth, $selectedMonth, $selectedYear, $attendanceMap, $notesMap['Male'], 'indigo'); ?>
            </form>

        </main>
    </div>

<?php
// PHP Helper Function to Render Each Roster Section
function renderRosterSection($title, $genderKey, $childrenList, $daysInMonth, $month, $year, $attendanceMap, $notes, $accentColor) {
    $headerDot = $accentColor === 'pink' ? 'bg-pink-500' : 'bg-indigo-600';
    $monthNameUpper = strtoupper(date('F', mktime(0, 0, 0, $month, 1)));

    // Pre-format notes with bullet points if missing
    if (!empty($notes) && strpos($notes, '•') === false) {
        $lines = array_filter(array_map('trim', explode("\n", $notes)));
        $notes = '• ' . implode("\n• ", $lines);
    }
    ?>
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700/70 shadow-sm overflow-hidden mb-8 transition-colors duration-200 w-full">
        
        <!-- Section Header -->
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/70 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/80">
            <div class="flex items-center gap-3">
                <span class="w-3 h-3 rounded-full <?= $headerDot ?>"></span>
                <h2 class="font-bold text-slate-800 dark:text-slate-100 text-xs sm:text-sm tracking-wider uppercase">
                    <?= $title ?> - <?= $monthNameUpper ?> <?= $year ?>
                </h2>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                Total: <?= count($childrenList) ?> Children
            </span>
        </div>

        <!-- Responsive Table Container -->
        <div class="overflow-x-auto custom-scrollbar w-full">
            <table class="w-full text-xs text-left border-collapse min-w-[1200px]">
                <thead>
                    <tr class="bg-slate-100/80 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 uppercase font-bold">
                        <th class="p-3 text-center w-12 border-r border-slate-200 dark:border-slate-700">NO</th>
                        <th class="p-3 min-w-[180px] max-w-[220px] border-r border-slate-200 dark:border-slate-700">NAME OF CHILD</th>
                        
                        <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                            $dayName = substr(date('D', strtotime("$year-$month-$d")), 0, 1);
                            $isWeekend = in_array(date('N', strtotime("$year-$month-$d")), [6, 7]);
                            $weekendBg = $isWeekend ? 'bg-slate-200/50 dark:bg-slate-800/70' : '';
                        ?>
                            <th class="p-1 text-center w-8 border-r border-slate-200 dark:border-slate-700 font-mono <?= $weekendBg ?>">
                                <div class="text-[11px] <?= $isWeekend ? 'text-indigo-600 dark:text-indigo-400 font-extrabold' : 'text-slate-500 dark:text-slate-400' ?>"><?= $dayName ?></div>
                                <div class="text-[10px] text-slate-400 dark:text-slate-500 font-normal"><?= $d ?></div>
                            </th>
                        <?php endfor; ?>
                        
                        <th class="p-3 min-w-[260px] text-center uppercase">MONTHLY REMARKS / STATUS EXCEPTIONS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700/80">
                    <?php if (empty($childrenList)): ?>
                        <tr>
                            <td colspan="<?= $daysInMonth + 3 ?>" class="p-6 text-center text-slate-400 dark:text-slate-500 font-medium">
                                No <?= strtolower($genderKey) ?> child records registered in system.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($childrenList as $index => $child): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition">
                                <td class="p-3 text-center font-bold text-slate-500 dark:text-slate-400 border-r border-slate-200 dark:border-slate-700/70"><?= $index + 1 ?></td>
                                <td class="p-3 font-semibold text-slate-800 dark:text-slate-100 border-r border-slate-200 dark:border-slate-700/70 whitespace-nowrap">
                                    <?= htmlspecialchars($child['full_name']) ?>
                                </td>
                                
                                <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                                    $val = $attendanceMap[$child['id']][$d] ?? '';
                                    
                                    $cellStyle = "bg-slate-50 dark:bg-slate-900/40 border-dashed border border-slate-300 dark:border-slate-600/70 hover:border-indigo-400 text-slate-400";
                                    if ($val === 'X') {
                                        $cellStyle = "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300 font-black border border-emerald-400 dark:border-emerald-700 shadow-sm";
                                    } elseif ($val === 'O') {
                                        $cellStyle = "bg-rose-100 text-rose-800 dark:bg-rose-950/80 dark:text-rose-300 font-black border border-rose-400 dark:border-rose-700 shadow-sm";
                                    }
                                ?>
                                    <td class="p-1 text-center border-r border-slate-200 dark:border-slate-700/70">
                                        <button type="button" 
                                                onclick="toggleCell(this)" 
                                                data-child-id="<?= $child['id'] ?>" 
                                                data-day="<?= $d ?>" 
                                                data-val="<?= $val ?>"
                                                class="w-7 h-7 rounded text-xs transition flex items-center justify-center mx-auto uppercase <?= $cellStyle ?>">
                                            <?= $val ?>
                                        </button>
                                        <input type="hidden" name="attendance[<?= $child['id'] ?>][<?= $d ?>]" value="<?= $val ?>" class="cell-input">
                                    </td>
                                <?php endfor; ?>

                                <!-- Remarks Input Field -->
                                <td class="p-2 border-l border-slate-200 dark:border-slate-700/70 bg-slate-50/30 dark:bg-slate-900/20">
                                    <input type="text" 
                                           name="remarks[<?= $child['id'] ?>]" 
                                           value="<?= htmlspecialchars($attendanceMap[$child['id']]['remarks'] ?? '') ?>" 
                                           placeholder="e.g. In School / Medical Leave" 
                                           class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Section Notes Field -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-700/70 bg-slate-50/50 dark:bg-slate-900/30">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2 flex items-center gap-2">
                <i class="fa-solid fa-list-ul text-indigo-500"></i>
                <span><?= ucfirst($genderKey) ?> Section Notes & Observations (Bullet Points)</span>
            </label>
            <textarea name="notes[<?= $genderKey ?>]" 
                      rows="3" 
                      onkeydown="handleBulletPoints(event, this)"
                      onfocus="ensureInitialBullet(this)"
                      placeholder="• Write observation summaries for the <?= strtolower($genderKey) ?>s..." 
                      class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg p-3 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none leading-relaxed shadow-sm"><?= htmlspecialchars($notes) ?></textarea>
        </div>
    </div>
    <?php
}
?>

<!-- Client Scripts -->
<script>
// Theme Toggle Listener
document.addEventListener("DOMContentLoaded", () => {
    const bindThemeToggles = () => {
        const themeElements = document.querySelectorAll('[id*="theme"], [class*="theme"], input[type="checkbox"]');
        themeElements.forEach(el => {
            el.addEventListener('change', toggleTheme);
            el.addEventListener('click', toggleTheme);
        });
    };

    function toggleTheme() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('color-theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('color-theme', 'dark');
        }
    }

    bindThemeToggles();
});

// Attendance cell status switcher
function toggleCell(btn) {
    const currentVal = btn.getAttribute('data-val');
    const input = btn.nextElementSibling;
    
    let newVal = '';
    let newClass = 'bg-slate-50 dark:bg-slate-900/40 border-dashed border border-slate-300 dark:border-slate-600/70 hover:border-indigo-400 text-slate-400';

    if (currentVal === '') {
        newVal = 'X';
        newClass = 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300 font-black border border-emerald-400 dark:border-emerald-700 shadow-sm';
    } else if (currentVal === 'X') {
        newVal = 'O';
        newClass = 'bg-rose-100 text-rose-800 dark:bg-rose-950/80 dark:text-rose-300 font-black border border-rose-400 dark:border-rose-700 shadow-sm';
    } else {
        newVal = '';
    }

    btn.setAttribute('data-val', newVal);
    btn.textContent = newVal;
    btn.className = `w-7 h-7 rounded text-xs transition flex items-center justify-center mx-auto uppercase ${newClass}`;
    input.value = newVal;
}

// Automatic bullet point handler
function ensureInitialBullet(textarea) {
    if (textarea.value.trim() === '') {
        textarea.value = '• ';
    }
}

function handleBulletPoints(event, textarea) {
    if (event.key === 'Enter') {
        event.preventDefault();
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const bulletText = '\n• ';
        
        textarea.value = textarea.value.substring(0, start) + bulletText + textarea.value.substring(end);
        textarea.selectionStart = textarea.selectionEnd = start + bulletText.length;
    }
}

// Save Modifications using SweetAlert2
function saveAttendance() {
    const form = document.getElementById('attendanceForm');
    const formData = new FormData(form);

    Swal.fire({
        title: 'Saving Modifications...',
        text: 'Updating attendance register and observations.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('save_attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Saved Successfully',
                text: 'Attendance record updated!',
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Save Failed',
                text: data.message || 'An error occurred while saving.'
            });
        }
    })
    .catch(() => {
        Swal.fire({
            icon: 'error',
            title: 'Server Error',
            text: 'Could not communicate with the server.'
        });
    });
}
</script>

</body>
</html>