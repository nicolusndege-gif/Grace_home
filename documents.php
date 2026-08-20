<?php
// Include database connection (PDO)
require_once 'db.php';

// Helper function to resolve absolute/relative file paths safely
function resolveFilePath($fileName, $subDir) {
    if (empty($fileName)) return false;
    if (file_exists($fileName)) return $fileName;
    $prefixedPath = 'uploads/' . $subDir . '/' . ltrim($fileName, '/');
    if (file_exists($prefixedPath)) return $prefixedPath;
    return $prefixedPath;
}

// Handle Upload via POST AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_doc') {
    header('Content-Type: application/json');
    
    $child_id  = intval($_POST['child_id'] ?? 0);
    $doc_title = trim($_POST['document_title'] ?? '');
    $doc_type  = $_POST['document_type'] ?? 'Other';

    if ($child_id <= 0 || empty($doc_title) || empty($_FILES['document_file']['name'])) {
        echo json_encode(['status' => 'error', 'message' => 'Please provide a document title and select a valid file.']);
        exit;
    }

    $file = $_FILES['document_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'txt', 'xls', 'xlsx'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Unsupported format. Allowed: PDF, Images, Word, Excel, Text.']);
        exit;
    }

    $uploadDir = 'uploads/documents/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newFileName = 'doc_' . $child_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;
    
    $fileSize = round($file['size'] / 1024, 1) . ' KB';
    if ($file['size'] >= 1048576) {
        $fileSize = round($file['size'] / (1024 * 1024), 2) . ' MB';
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `child_documents` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `child_id` INT(11) NOT NULL,
          `document_title` VARCHAR(255) NOT NULL,
          `document_type` VARCHAR(100) NOT NULL DEFAULT 'Other',
          `file_path` VARCHAR(255) NOT NULL,
          `file_size` VARCHAR(50) DEFAULT NULL,
          `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $stmt = $pdo->prepare("INSERT INTO child_documents (child_id, document_title, document_type, file_path, file_size) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$child_id, $doc_title, $doc_type, $targetPath, $fileSize]);
        
        echo json_encode(['status' => 'success', 'message' => 'Document saved to filing cabinet!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded file on server directory.']);
    }
    exit;
}

// Fetch all documents for a single record
if (isset($_GET['fetch_docs']) && isset($_GET['child_id'])) {
    header('Content-Type: application/json');
    $cId = intval($_GET['child_id']);
    
    $stmtChild = $pdo->prepare("SELECT first_name, surname, additional_document FROM children WHERE id = ?");
    $stmtChild->execute([$cId]);
    $childData = $stmtChild->fetch(PDO::FETCH_ASSOC);

    $docs = [];
    
    if (!empty($childData['additional_document'])) {
        $rawDoc = $childData['additional_document'];
        $resolvedPath = resolveFilePath($rawDoc, 'documents');
        
        $docs[] = [
            'id' => 'reg_doc',
            'title' => 'Registration File',
            'type' => 'Registration Document',
            'path' => $resolvedPath ? $resolvedPath : 'uploads/documents/' . $rawDoc,
            'size' => ($resolvedPath && file_exists($resolvedPath)) ? round(filesize($resolvedPath) / 1024, 1) . ' KB' : 'Stored File',
            'date' => 'Initial File',
            'is_initial' => true
        ];
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM child_documents WHERE child_id = ? ORDER BY uploaded_at DESC");
        $stmt->execute([$cId]);
        $extra = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($extra as $row) {
            $docs[] = [
                'id' => $row['id'],
                'title' => $row['document_title'],
                'type' => $row['document_type'],
                'path' => $row['file_path'],
                'size' => $row['file_size'],
                'date' => date('d M Y', strtotime($row['uploaded_at'])),
                'is_initial' => false
            ];
        }
    } catch (Exception $e) {
        // Table created dynamically on upload if missing
    }

    echo json_encode($docs);
    exit;
}

// --- PAGINATION & STATS DATA FETCHING ---
$limit = 10; 
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Fetch total records count for pagination
$totalRecordsQuery = $pdo->query("SELECT COUNT(*) FROM children");
$totalCount = $totalRecordsQuery->fetchColumn();
$totalPages = ceil($totalCount / $limit);

// Fetch paginated records
$query = "SELECT c.id, c.first_name, c.second_name, c.surname, c.passport_photo, c.gender, c.additional_document 
          FROM children c 
          ORDER BY c.first_name ASC 
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gender counts for stat cards & tab badges
$allChildren = $pdo->query("SELECT gender FROM children")->fetchAll(PDO::FETCH_ASSOC);
$boysCount = 0;
$girlsCount = 0;
foreach ($allChildren as $c) {
    $g = strtolower($c['gender']);
    if ($g === 'male' || $g === 'boy') $boysCount++;
    if ($g === 'female' || $g === 'girl') $girlsCount++;
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Filing Cabinet - Grace Mwatate</title>
<!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        }
    </script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Light Theme Default Variables */
        :root {
            --app-bg: #f8fafc;
            --card-bg: #ffffff;
            --input-bg: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --tab-bg: #e2e8f0;
            --btn-secondary-bg: #f1f5f9;
            --btn-secondary-text: #334155;
            --btn-secondary-hover: #e2e8f0;
        }

        /* Dark Theme Variables */
        html.dark, [data-theme="dark"] {
            --app-bg: #0b0f19;
            --card-bg: #151c2c;
            --input-bg: #1e293b;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --border-color: #1e293b;
            --tab-bg: #1e293b;
            --btn-secondary-bg: #334155;
            --btn-secondary-text: #f8fafc;
            --btn-secondary-hover: #475569;
        }

        body {
            background-color: var(--app-bg);
            color: var(--text-primary);
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .themed-card {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .themed-input {
            background-color: var(--input-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .themed-input::placeholder {
            color: var(--text-secondary);
        }

        .themed-tab-container {
            background-color: var(--tab-bg);
            border-color: var(--border-color);
        }

        .themed-btn-secondary {
            background-color: var(--btn-secondary-bg);
            color: var(--btn-secondary-text);
        }

        .themed-btn-secondary:hover {
            background-color: var(--btn-secondary-hover);
        }

        .themed-text-muted {
            color: var(--text-secondary);
        }

        .workspace-scroll::-webkit-scrollbar { width: 6px; }
        .workspace-scroll::-webkit-scrollbar-track { background: transparent; }
        .workspace-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.4); border-radius: 4px; }
        
        .folder-card {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .folder-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -6px rgba(79, 70, 229, 0.18);
        }
        .folder-card:hover .folder-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .tab-btn.active {
            background-color: #4f46e5 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }
    </style>
</head>
<body class="h-screen flex overflow-hidden">

    <!-- Sidebar Inclusion -->
    <div class="flex-shrink-0 z-30">
        <?php include_once 'usersidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden relative pl-0 lg:pl-64">
        
        <!-- Navbar Inclusion -->
        <div class="z-20 relative">
            <?php include_once 'usernavbar.php'; ?>
        </div>

        <!-- Scrollable Workspace Container -->
        <main id="workspaceContainer" class="flex-1 workspace-scroll overflow-y-auto p-4 sm:p-6 lg:p-8 pt-36 sm:pt-36 lg:pt-36 max-w-[1700px] w-full mx-auto flex flex-col justify-between">
            
            <!-- MAIN VIEW: FOLDERS DIRECTORY -->
            <div id="foldersDirectoryView" class="space-y-6">
                
                <!-- TOP 3 INTERACTIVE SUMMARY STAT CARDS -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <!-- Total Folders Card -->
                    <div onclick="switchTab('all')" class="cursor-pointer themed-card p-5 rounded-2xl border shadow-sm hover:border-indigo-500 hover:-translate-y-1 hover:shadow-lg active:scale-95 transition-all duration-200 flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Total Folders</p>
                            <h3 class="text-3xl font-black mt-1 group-hover:text-indigo-600 transition-colors"><?= $totalCount ?></h3>
                            <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1 mt-1">
                                <i class="fa-solid fa-folder"></i> All registered records
                            </span>
                        </div>
                        <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-950/50 rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 text-2xl font-bold group-hover:bg-indigo-600 group-hover:text-white transition-all">
                            <i class="fa-solid fa-folder-tree"></i>
                        </div>
                    </div>

                    <!-- Male Folders Card -->
                    <div onclick="switchTab('boys')" class="cursor-pointer themed-card p-5 rounded-2xl border shadow-sm hover:border-blue-500 hover:-translate-y-1 hover:shadow-lg active:scale-95 transition-all duration-200 flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Male Records</p>
                            <h3 class="text-3xl font-black mt-1 group-hover:text-blue-500 transition-colors"><?= $boysCount ?></h3>
                            <span class="text-[11px] font-bold text-blue-500 flex items-center gap-1 mt-1">
                                <i class="fa-solid fa-mars"></i> Male registered
                            </span>
                        </div>
                        <div class="w-12 h-12 bg-blue-50 dark:bg-blue-950/50 rounded-2xl flex items-center justify-center text-blue-500 text-2xl font-bold group-hover:bg-blue-500 group-hover:text-white transition-all">
                            <i class="fa-solid fa-child"></i>
                        </div>
                    </div>

                    <!-- Female Folders Card -->
                    <div onclick="switchTab('girls')" class="cursor-pointer themed-card p-5 rounded-2xl border shadow-sm hover:border-pink-500 hover:-translate-y-1 hover:shadow-lg active:scale-95 transition-all duration-200 flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-extrabold themed-text-muted uppercase tracking-wider">Female Records</p>
                            <h3 class="text-3xl font-black mt-1 group-hover:text-pink-500 transition-colors"><?= $girlsCount ?></h3>
                            <span class="text-[11px] font-bold text-pink-500 flex items-center gap-1 mt-1">
                                <i class="fa-solid fa-venus"></i> Female registered
                            </span>
                        </div>
                        <div class="w-12 h-12 bg-pink-50 dark:bg-pink-950/50 rounded-2xl flex items-center justify-center text-pink-500 text-2xl font-bold group-hover:bg-pink-500 group-hover:text-white transition-all">
                            <i class="fa-solid fa-child-dress"></i>
                        </div>
                    </div>
                </div>

                <!-- Page Banner & Master Search Bar -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 themed-card p-6 rounded-2xl border shadow-sm">
                    <div>
                        <h1 class="text-2xl font-black tracking-tight flex items-center gap-3">
                            <i class="fa-solid fa-folder-open text-indigo-600 dark:text-indigo-400"></i>
                            <span>Digital Filing Cabinet</span>
                        </h1>
                        <p class="text-xs themed-text-muted mt-1 font-medium">Manage, search, upload, and view documents for every record in the registry.</p>
                    </div>

                    <!-- Search Bar -->
                    <div class="relative w-full md:w-80">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 themed-text-muted text-sm"></i>
                        <input type="text" 
                               id="mainFolderSearch" 
                               onkeyup="filterFolderCards()" 
                               placeholder="Search folder by name..." 
                               autocomplete="off"
                               class="w-full themed-input border rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm transition">
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div class="flex items-center gap-2 themed-tab-container p-1.5 rounded-xl w-fit border">
                    <button onclick="switchTab('all')" id="tab-all" class="tab-btn active px-4 py-2 rounded-lg text-xs font-bold transition">
                        <i class="fa-solid fa-users mr-1.5"></i> All Records (<?= $totalCount ?>)
                    </button>
                    <button onclick="switchTab('boys')" id="tab-boys" class="tab-btn px-4 py-2 rounded-lg text-xs font-bold themed-text-muted transition">
                        <i class="fa-solid fa-child mr-1.5 text-blue-500"></i> Male (<?= $boysCount ?>)
                    </button>
                    <button onclick="switchTab('girls')" id="tab-girls" class="tab-btn px-4 py-2 rounded-lg text-xs font-bold themed-text-muted transition">
                        <i class="fa-solid fa-child-dress mr-1.5 text-pink-500"></i> Female (<?= $girlsCount ?>)
                    </button>
                </div>

                <!-- Empty State Alert -->
                <div id="noFoldersAlert" class="hidden py-16 text-center themed-card rounded-2xl border shadow-sm">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4 themed-text-muted text-2xl">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h3 class="text-sm font-bold">No Folders Found</h3>
                    <p class="text-xs themed-text-muted mt-1" id="noFoldersMessage">There are no records matching your current filter or search criteria on this page.</p>
                </div>

                <!-- Folders Grid -->
                <div id="foldersGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
                    <?php foreach ($children as $child): 
                        $fullName = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']);
                        $gender = strtolower($child['gender']);
                        
                        $photoPath = resolveFilePath($child['passport_photo'], 'photos');
                        $photoUrl = $photoPath ? $photoPath : 'uploads/photos/default_avatar.png';
                    ?>
                        <div class="folder-card themed-card rounded-2xl p-5 border shadow-sm hover:border-indigo-500 cursor-pointer flex flex-col justify-between"
                             data-name="<?= strtolower($fullName) ?>"
                             data-gender="<?= $gender ?>"
                             onclick="openChildFolderPage(<?= $child['id'] ?>, '<?= addslashes($fullName) ?>', '<?= addslashes($photoUrl) ?>')">
                            
                            <div class="flex items-center justify-between mb-4">
                                <i class="fa-solid fa-folder-closed folder-icon text-4xl text-amber-500 transition-transform duration-300"></i>
                                
                                <div class="w-11 h-11 rounded-full border-2 border-indigo-500 p-0.5 overflow-hidden flex-shrink-0 bg-slate-100 dark:bg-slate-700">
                                    <img src="<?= htmlspecialchars($photoUrl) ?>" 
                                         alt="Photo" 
                                         class="w-full h-full rounded-full object-cover"
                                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fullName) ?>&background=6366f1&color=fff';">
                                </div>
                            </div>

                            <div>
                                <h3 class="font-bold text-sm line-clamp-1 mb-0.5">
                                    <?= htmlspecialchars($fullName) ?>
                                </h3>
                                <p class="text-[11px] themed-text-muted font-mono">ID: #<?= sprintf('%04d', $child['id']) ?></p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700/60 flex items-center justify-between text-xs font-semibold">
                                <span class="themed-text-muted text-[11px] capitalize"><i class="fa-solid fa-venus-mars mr-1"></i><?= $gender ?></span>
                                <span class="text-indigo-600 dark:text-indigo-400 font-bold text-[11px]">Open Folder <i class="fa-solid fa-chevron-right ml-1"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION CONTROLS -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 themed-card p-4 rounded-2xl border shadow-sm mt-6">
                        <div class="text-xs font-semibold themed-text-muted">
                            Showing <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= $offset + 1 ?></span> to 
                            <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= min($offset + $limit, $totalCount) ?></span> of 
                            <span class="font-bold text-indigo-600 dark:text-indigo-400"><?= $totalCount ?></span> records
                        </div>

                        <div class="flex items-center gap-1.5">
                            <!-- Previous Button -->
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1 ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold themed-btn-secondary transition">
                                    <i class="fa-solid fa-chevron-left mr-1"></i> Prev
                                </a>
                            <?php else: ?>
                                <span class="px-3.5 py-1.5 rounded-lg text-xs font-bold opacity-40 cursor-not-allowed border themed-card">
                                    <i class="fa-solid fa-chevron-left mr-1"></i> Prev
                                </span>
                            <?php endif; ?>

                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="?page=<?= $i ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $i === $page ? 'bg-indigo-600 text-white shadow-md' : 'themed-btn-secondary' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <!-- Next Button -->
                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?= $page + 1 ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-bold themed-btn-secondary transition">
                                    Next <i class="fa-solid fa-chevron-right ml-1"></i>
                                </a>
                            <?php else: ?>
                                <span class="px-3.5 py-1.5 rounded-lg text-xs font-bold opacity-40 cursor-not-allowed border themed-card">
                                    Next <i class="fa-solid fa-chevron-right ml-1"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- LOADING SPINNER COVER -->
            <div id="loadingSpinner" class="hidden flex-col items-center justify-center py-20">
                <div class="w-12 h-12 border-4 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
                <p class="mt-4 text-xs font-bold themed-text-muted">Opening filing cabinet...</p>
            </div>

            <!-- INSIDE FOLDER VIEW -->
            <div id="insideFolderView" class="hidden space-y-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 themed-card p-5 rounded-2xl border shadow-sm">
                    <div class="flex items-center gap-4">
                        <button onclick="goBackToDirectory()" class="themed-btn-secondary px-4 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 transition border border-slate-200 dark:border-slate-700">
                            <i class="fa-solid fa-arrow-left"></i> Go Back
                        </button>
                        
                        <div class="flex items-center gap-3 border-l border-slate-200 dark:border-slate-700 pl-4">
                            <img id="activeKidPhoto" src="" class="w-10 h-10 rounded-full object-cover border-2 border-indigo-500">
                            <div>
                                <h2 id="activeKidName" class="font-black text-base">Folder Details</h2>
                                <p class="text-[11px] themed-text-muted font-medium">Official Digital Records Folder</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative w-full md:w-64">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 themed-text-muted text-xs"></i>
                            <input type="text" id="innerDocSearch" onkeyup="filterInnerDocs()" placeholder="Search in this folder..." class="w-full themed-input border rounded-xl pl-9 pr-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <button onclick="openUploadModal()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-md shadow-emerald-500/20 flex items-center gap-2 transition flex-shrink-0">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Upload File
                        </button>
                    </div>
                </div>

                <div id="innerDocsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
            </div>

        </main>
    </div>

    <!-- Upload Document Modal -->
    <div id="uploadModal" class="fixed inset-0 z-50 hidden bg-slate-900/70 backdrop-blur-md flex items-center justify-center p-4">
        <div class="themed-card w-full max-w-md rounded-2xl shadow-2xl border overflow-hidden transform transition-all scale-100">
            
            <div class="px-6 py-4 bg-indigo-600 dark:bg-indigo-700 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-file-circle-plus text-yellow-300"></i> Upload New Document
                </h3>
                <button onclick="closeUploadModal()" class="text-white/80 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="uploadDocForm" onsubmit="handleUploadSubmit(event)" class="p-6 space-y-4">
                <input type="hidden" name="action" value="upload_doc">
                <input type="hidden" name="child_id" id="uploadChildId">

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider themed-text-muted mb-1.5">Document Title</label>
                    <input type="text" name="document_title" required placeholder="e.g. Birth Certificate, Report..." class="w-full themed-input border rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider themed-text-muted mb-1.5">Document Type</label>
                    <select name="document_type" required class="w-full themed-input border rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition">
                        <option value="Birth Certificate">Birth Certificate</option>
                        <option value="Court Order">Court Order</option>
                        <option value="School Report">School Report</option>
                        <option value="Medical Record">Medical Record</option>
                        <option value="Other">Other Document</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider themed-text-muted mb-1.5">Select Document File</label>
                    <div class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-4 text-center bg-slate-50/50 dark:bg-slate-900/50 hover:border-indigo-500 transition">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-indigo-500 mb-1"></i>
                        <input type="file" name="document_file" required class="w-full text-xs themed-text-muted cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-700/60 flex gap-3">
                    <button type="button" onclick="closeUploadModal()" class="w-1/2 themed-btn-secondary font-bold py-2.5 rounded-xl text-xs transition border border-slate-200 dark:border-slate-700">Cancel</button>
                    <button type="submit" class="w-1/2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-xl text-xs shadow-md shadow-indigo-500/20 transition">Confirm & Upload</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Client Scripts -->
    <script>
        let currentChildId = null;
        let activeTab = 'all';

        function filterFolderCards() {
            const query = document.getElementById('mainFolderSearch').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.folder-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                const gender = card.getAttribute('data-gender');
                
                const matchesSearch = name.includes(query);
                const matchesTab = (activeTab === 'all') || 
                                   (activeTab === 'boys' && (gender === 'male' || gender === 'boy')) || 
                                   (activeTab === 'girls' && (gender === 'female' || gender === 'girl'));

                if (matchesSearch && matchesTab) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            const emptyAlert = document.getElementById('noFoldersAlert');
            const emptyMsg = document.getElementById('noFoldersMessage');

            if (visibleCount === 0) {
                emptyAlert.classList.remove('hidden');
                if (activeTab === 'boys') {
                    emptyMsg.textContent = "No male records found matching your search on this page.";
                } else if (activeTab === 'girls') {
                    emptyMsg.textContent = "No female records found matching your search on this page.";
                } else {
                    emptyMsg.textContent = "No folder found matching your search term on this page.";
                }
            } else {
                emptyAlert.classList.add('hidden');
            }
        }

        function switchTab(tab) {
            activeTab = tab;
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById(`tab-${tab}`).classList.add('active');
            filterFolderCards();
        }

        function openChildFolderPage(childId, childName, photoUrl) {
            currentChildId = childId;
            document.getElementById('uploadChildId').value = childId;
            document.getElementById('activeKidName').textContent = childName + "'s Folder";
            document.getElementById('activeKidPhoto').src = photoUrl;

            document.getElementById('foldersDirectoryView').classList.add('hidden');
            document.getElementById('loadingSpinner').classList.remove('hidden');
            document.getElementById('loadingSpinner').classList.add('flex');

            fetch(`documents.php?fetch_docs=1&child_id=${childId}`)
                .then(res => res.json())
                .then(docs => {
                    setTimeout(() => {
                        document.getElementById('loadingSpinner').classList.remove('flex');
                        document.getElementById('loadingSpinner').classList.add('hidden');
                        document.getElementById('insideFolderView').classList.remove('hidden');
                        renderInnerDocs(docs);
                    }, 250);
                });
        }

        function renderInnerDocs(docs) {
            const grid = document.getElementById('innerDocsGrid');
            grid.innerHTML = '';

            if (docs.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full py-16 text-center themed-card rounded-2xl border shadow-sm">
                        <i class="fa-solid fa-folder-open text-4xl themed-text-muted mb-3"></i>
                        <p class="text-xs font-bold">No documents found in this folder yet.</p>
                    </div>`;
                return;
            }

            docs.forEach(doc => {
                const ext = doc.path.split('.').pop().toLowerCase();
                let iconClass = 'fa-file-lines';
                let iconBg = 'bg-emerald-500';

                if (['pdf'].includes(ext)) { iconClass = 'fa-file-pdf'; iconBg = 'bg-rose-500'; }
                else if (['jpg','jpeg','png','webp','gif'].includes(ext)) { iconClass = 'fa-file-image'; iconBg = 'bg-blue-500'; }
                else if (['doc','docx'].includes(ext)) { iconClass = 'fa-file-word'; iconBg = 'bg-indigo-500'; }

                const card = document.createElement('div');
                card.className = 'inner-doc-item themed-card p-4 rounded-2xl border shadow-sm flex flex-col justify-between gap-3 hover:border-indigo-500 transition-all';
                card.setAttribute('data-title', doc.title.toLowerCase());

                card.innerHTML = `
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl ${iconBg} text-white flex items-center justify-center text-lg font-bold flex-shrink-0 shadow-md">
                            <i class="fa-solid ${iconClass}"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="font-bold text-xs truncate">${doc.title}</h4>
                            <p class="text-[11px] themed-text-muted mt-0.5">${doc.type}</p>
                            <p class="text-[10px] themed-text-muted font-mono mt-1">${doc.size} • ${doc.date}</p>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-700/60 flex items-center justify-end gap-2">
                        <a href="${doc.path}" target="_blank" class="px-3 py-1.5 rounded-lg themed-btn-secondary hover:text-indigo-600 text-xs font-bold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-eye"></i> View
                        </a>
                        <a href="${doc.path}" download class="px-3 py-1.5 rounded-lg themed-btn-secondary hover:text-emerald-600 text-xs font-bold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-download"></i> Download
                        </a>
                        <button onclick="printFile('${doc.path}')" class="p-1.5 rounded-lg themed-btn-secondary hover:text-purple-600 text-xs transition">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function filterInnerDocs() {
            const query = document.getElementById('innerDocSearch').value.toLowerCase().trim();
            const items = document.querySelectorAll('.inner-doc-item');

            items.forEach(item => {
                const title = item.getAttribute('data-title');
                if (title.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function goBackToDirectory() {
            document.getElementById('insideFolderView').classList.add('hidden');
            document.getElementById('foldersDirectoryView').classList.remove('hidden');
            currentChildId = null;
        }

        function openUploadModal() {
            document.getElementById('uploadModal').classList.remove('hidden');
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.add('hidden');
            document.getElementById('uploadDocForm').reset();
        }

        function handleUploadSubmit(e) {
            e.preventDefault();
            const formData = new FormData(e.target);

            fetch('documents.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    closeUploadModal();
                    if (currentChildId) {
                        openChildFolderPage(
                            currentChildId, 
                            document.getElementById('activeKidName').textContent.replace("'s Folder", ''), 
                            document.getElementById('activeKidPhoto').src
                        );
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Upload Failed',
                        text: data.message
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An unexpected error occurred while uploading.'
                });
            });
        }

        function printFile(filePath) {
            const win = window.open(filePath, '_blank');
            if (win) {
                win.focus();
                win.print();
            }
        }
    </script>
</body>
</html>