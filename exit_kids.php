<?php
session_start();
require_once 'db.php';

// --- BACKEND PROCESSING ---

// 1. Process Exit / Discharge Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'discharge_child') {
    header('Content-Type: application/json');
    
    $child_id        = intval($_POST['child_id'] ?? 0);
    $exit_date       = trim($_POST['exit_date'] ?? '');
    $exit_reason     = trim($_POST['exit_reason'] ?? '');
    $exit_status     = trim($_POST['exit_status'] ?? 'Discharged');
    $destination     = trim($_POST['destination'] ?? '');
    $guardian_contact= trim($_POST['guardian_contact'] ?? '');
    $remarks         = trim($_POST['remarks'] ?? '');

    if (empty($child_id) || empty($exit_date) || empty($exit_reason)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ?");
        $stmt->execute([$child_id]);
        $child = $stmt->fetch();

        if (!$child) {
            throw new Exception("Child record not found.");
        }

        $archive_sql = "INSERT INTO exited_children (
            original_child_id, first_name, second_name, surname, passport_photo, dob, 
            gender, date_joined, education_level, school_name, current_grade, religion, 
            county, town_area, reason_for_admission, has_disability, disability_details, 
            additional_document, created_at, exit_date, exit_reason, exit_status, 
            destination, guardian_contact, remarks
        ) VALUES (
            :original_child_id, :first_name, :second_name, :surname, :passport_photo, :dob, 
            :gender, :date_joined, :education_level, :school_name, :current_grade, :religion, 
            :county, :town_area, :reason_for_admission, :has_disability, :disability_details, 
            :additional_document, :created_at, :exit_date, :exit_reason, :exit_status, 
            :destination, :guardian_contact, :remarks
        )";

        $stmt_arch = $pdo->prepare($archive_sql);
        $stmt_arch->execute([
            ':original_child_id'   => $child['id'],
            ':first_name'          => $child['first_name'],
            ':second_name'         => $child['second_name'],
            ':surname'             => $child['surname'],
            ':passport_photo'      => $child['passport_photo'],
            ':dob'                 => $child['dob'],
            ':gender'              => $child['gender'],
            ':date_joined'         => $child['date_joined'],
            ':education_level'     => $child['education_level'],
            ':school_name'         => $child['school_name'],
            ':current_grade'       => $child['current_grade'],
            ':religion'            => $child['religion'],
            ':county'              => $child['county'],
            ':town_area'           => $child['town_area'],
            ':reason_for_admission'=> $child['reason_for_admission'],
            ':has_disability'      => $child['has_disability'],
            ':disability_details'  => $child['disability_details'],
            ':additional_document' => $child['additional_document'],
            ':created_at'          => $child['created_at'],
            ':exit_date'           => $exit_date,
            ':exit_reason'         => $exit_reason,
            ':exit_status'         => $exit_status,
            ':destination'         => $destination,
            ':guardian_contact'    => $guardian_contact,
            ':remarks'             => $remarks
        ]);

        $del_stmt = $pdo->prepare("DELETE FROM children WHERE id = ?");
        $del_stmt->execute([$child_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Child has been successfully discharged and archived.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. Process Full Edit of Discharged Details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_exit_full') {
    header('Content-Type: application/json');

    $exit_id         = intval($_POST['exit_id'] ?? 0);
    $exit_status     = trim($_POST['exit_status'] ?? '');
    $exit_date       = trim($_POST['exit_date'] ?? '');
    $exit_reason     = trim($_POST['exit_reason'] ?? '');
    $destination     = trim($_POST['destination'] ?? '');
    $guardian_contact= trim($_POST['guardian_contact'] ?? '');
    $remarks         = trim($_POST['remarks'] ?? '');

    if (empty($exit_id) || empty($exit_status) || empty($exit_date) || empty($exit_reason)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE exited_children SET 
            exit_status = ?, exit_date = ?, exit_reason = ?, destination = ?, guardian_contact = ?, remarks = ? 
            WHERE id = ?");
        $stmt->execute([$exit_status, $exit_date, $exit_reason, $destination, $guardian_contact, $remarks, $exit_id]);

        echo json_encode(['status' => 'success', 'message' => 'Discharged child details updated successfully.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update record: ' . $e->getMessage()]);
    }
    exit;
}

// 3. Search Autocomplete API Endpoint
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'search_kids') {
    header('Content-Type: application/json');
    $term = trim($_GET['term'] ?? '');
    
    if (strlen($term) < 1) {
        echo json_encode([]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, original_child_id, first_name, second_name, surname, passport_photo, dob, gender, date_joined, education_level, school_name, current_grade, religion, county, town_area, reason_for_admission, exit_date, exit_status, exit_reason, destination, guardian_contact, remarks FROM exited_children WHERE first_name LIKE ? OR second_name LIKE ? OR surname LIKE ? LIMIT 10");
    $searchTerm = "%$term%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($results);
    exit;
}

// Fetch Active Children
$active_kids_stmt = $pdo->query("SELECT id, first_name, second_name, surname, passport_photo FROM children ORDER BY first_name ASC");
$active_kids = $active_kids_stmt->fetchAll();

// Fetch Discharged Children
$exited_kids_stmt = $pdo->query("SELECT * FROM exited_children ORDER BY exit_date DESC");
$exited_kids = $exited_kids_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discharge & Exit Management | Grace Home</title>
    
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="apple-touch-icon" href="logo.png">

    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-hover: #1e3a8a;
            --body-bg: #f8fafc;
            --sidebar-width: 250px;
            --navbar-height: 70px;
            --text-main: #0f172a;
            --text-muted: #475569;
        }

        body {
            background-color: var(--body-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text-main);
            margin: 0;
            padding: 0;
        }

        .main-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--navbar-height);
            width: calc(100% - var(--sidebar-width));
            padding: 30px;
            transition: all 0.3s ease;
        }

        .card-custom {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            background: #ffffff;
            margin-bottom: 25px;
        }

        /* Top Autocomplete Search Engine */
        .top-search-container {
            position: relative;
            max-width: 550px;
        }

        .top-search-input {
            height: 48px;
            border-radius: 25px;
            padding-left: 45px;
            border: 2px solid #cbd5e1;
            font-weight: 600;
        }

        .top-search-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .autocomplete-dropdown {
            position: absolute;
            top: 52px;
            left: 0;
            right: 0;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border: 1px solid #e2e8f0;
            z-index: 1050;
            max-height: 320px;
            overflow-y: auto;
            display: none;
        }

        .autocomplete-item {
            padding: 12px 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.15s ease;
        }

        .autocomplete-item:last-child {
            border-bottom: none;
        }

        .autocomplete-item:hover {
            background-color: #eff6ff;
        }

        /* Tabs Navigation */
        .nav-tabs-custom {
            border-bottom: 2px solid #cbd5e1;
            gap: 8px;
        }

        .nav-tabs-custom .nav-link {
            border: 1px solid transparent;
            color: var(--text-muted);
            font-weight: 700;
            padding: 12px 22px;
            border-radius: 8px 8px 0 0;
            background: #e2e8f0;
            transition: all 0.2s ease-in-out;
        }

        .nav-tabs-custom .nav-link:hover {
            color: var(--primary-blue);
            background: #ffffff;
            border-color: #cbd5e1 #cbd5e1 transparent;
        }

        .nav-tabs-custom .nav-link.active {
            color: var(--primary-blue);
            background: #ffffff;
            border: 2px solid #cbd5e1;
            border-bottom: 3px solid #ffffff;
            margin-bottom: -2px;
        }

        .form-control, .form-select {
            min-height: 45px;
            border-radius: 8px;
            border: 1.5px solid #94a3b8;
            color: #0f172a;
            font-size: 14px;
            font-weight: 500;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.2);
        }

        .btn-primary-custom {
            background-color: var(--primary-blue);
            color: #ffffff;
            border-radius: 8px;
            padding: 12px 28px;
            font-weight: 700;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
            color: #ffffff;
        }

        .child-img-thumb {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #cbd5e1;
            background-color: #f1f5f9;
        }

        .modal-avatar-lg {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-blue);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .badge-status {
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
        }

        .badge-discharged { background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5; }
        .badge-adopted { background: #dcfce7; color: #14532d; border: 1px solid #86efac; }
        .badge-reunified { background: #e0e7ff; color: #1e1b4b; border: 1px solid #a5b4fc; }
        .badge-transferred { background: #fef3c7; color: #78350f; border: 1px solid #fde047; }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
        }
    </style>
</head>
<body>

<?php include 'usersidebar.php'; ?>
<?php include 'usernavbar.php'; ?>

<div class="main-wrapper">
    <main class="main-content">
        <div class="container-fluid p-0">
            
            <!-- Header & Top Search Engine -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                <div>
                    <h3 class="fw-bold text-dark m-0">Children Discharge Portal</h3>
                    <p class="text-secondary small fw-semibold m-0">Manage child exits, adoption records, and generate discharge documentation.</p>
                </div>

                <!-- Auto-Predict Search Bar -->
                <div class="top-search-container w-100">
                    <i class="fa-solid fa-magnifying-glass top-search-icon"></i>
                    <input type="text" id="topSearchInput" class="form-control top-search-input" placeholder="Search discharged child by name..." autocomplete="off">
                    <div id="autocompleteDropdown" class="autocomplete-dropdown"></div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs nav-tabs-custom mb-4" id="exitTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="process-tab" data-bs-toggle="tab" data-bs-target="#process-exit" type="button" role="tab">
                        <i class="fa-solid fa-user-minus me-2"></i>Process Child Exit
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="list-tab" data-bs-toggle="tab" data-bs-target="#exited-list" type="button" role="tab">
                        <i class="fa-solid fa-folder-open me-2"></i>Discharged Children Directory
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="exitTabsContent">
                
                <!-- TAB 1: Discharge Form -->
                <div class="tab-pane fade show active" id="process-exit" role="tabpanel">
                    <div class="card card-custom p-4">
                        <h5 class="fw-bold mb-4 text-dark"><i class="fa-solid fa-file-pen text-primary me-2"></i>Discharge Record Entry</h5>
                        <form id="dischargeForm">
                            <input type="hidden" name="action" value="discharge_child">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Select Child <span class="text-danger">*</span></label>
                                    <select class="form-select select2-searchable" name="child_id" required>
                                        <option value="" selected disabled>-- Search Child by Name --</option>
                                        <?php foreach ($active_kids as $child): ?>
                                            <option value="<?= $child['id']; ?>">
                                                <?= htmlspecialchars($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-bold">Exit Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="exit_date" value="<?= date('Y-m-d'); ?>" required>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-bold">Exit Status <span class="text-danger">*</span></label>
                                    <select class="form-select" name="exit_status" required>
                                        <option value="Discharged">Discharged (Aged Out)</option>
                                        <option value="Adopted">Adopted</option>
                                        <option value="Reunified">Family Reunification</option>
                                        <option value="Transferred">Transferred</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Reason for Exit <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="exit_reason" placeholder="e.g., Reached age of majority (18+), Legal adoption" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Destination / New Address</label>
                                    <input type="text" class="form-control" name="destination" placeholder="Where the child is relocating to">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Guardian / Contact Person</label>
                                    <input type="text" class="form-control" name="guardian_contact" placeholder="Name and Phone number of receiving party">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Additional Remarks</label>
                                    <textarea class="form-control" name="remarks" rows="2" placeholder="Any final observations or legal file references..."></textarea>
                                </div>

                                <div class="col-12 mt-4 text-end">
                                    <button type="submit" class="btn btn-primary-custom" id="btnSubmitExit">
                                        <span class="btn-text"><i class="fa-solid fa-box-archive me-2"></i>Complete & Archive Exit</span>
                                        <span class="btn-spinner d-none"><i class="fa-solid fa-circle-notch fa-spin me-2"></i>Processing...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TAB 2: Discharged Directory Table -->
                <div class="tab-pane fade" id="exited-list" role="tabpanel">
                    <div class="card card-custom p-4">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 60px;">S.No</th>
                                        <th>Photo</th>
                                        <th>Full Name</th>
                                        <th>Exit Date</th>
                                        <th>Status</th>
                                        <th>Reason</th>
                                        <th>Destination</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($exited_kids)): ?>
                                        <?php $sno = 1; foreach ($exited_kids as $exited): ?>
                                            <tr>
                                                <td class="fw-bold text-secondary"><?= $sno++; ?></td>
                                                <td>
                                                    <img src="uploads/photos/<?= htmlspecialchars($exited['passport_photo']); ?>" 
                                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($exited['first_name'] . '+' . $exited['surname']); ?>&background=1e40af&color=fff';" 
                                                         class="child-img-thumb" alt="Photo">
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($exited['first_name'] . ' ' . $exited['second_name'] . ' ' . $exited['surname']); ?></div>
                                                    <small class="text-secondary fw-semibold"><?= htmlspecialchars($exited['gender']); ?></small>
                                                </td>
                                                <td class="fw-semibold"><?= date('M d, Y', strtotime($exited['exit_date'])); ?></td>
                                                <td>
                                                    <?php 
                                                        $badge = 'badge-discharged';
                                                        if($exited['exit_status'] === 'Adopted') $badge = 'badge-adopted';
                                                        if($exited['exit_status'] === 'Reunified') $badge = 'badge-reunified';
                                                        if($exited['exit_status'] === 'Transferred') $badge = 'badge-transferred';
                                                    ?>
                                                    <span class="badge-status <?= $badge; ?>"><?= htmlspecialchars($exited['exit_status']); ?></span>
                                                </td>
                                                <td class="fw-medium"><?= htmlspecialchars($exited['exit_reason']); ?></td>
                                                <td class="fw-medium"><?= htmlspecialchars($exited['destination'] ?: 'N/A'); ?></td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm btn-outline-info me-1 view-details-btn" 
                                                            data-child='<?= json_encode($exited, JSON_HEX_APOS); ?>' 
                                                            title="View Full Profile">
                                                        <i class="fa-solid fa-eye"></i>
                                                    </button>
                                                    <a href="printexit.php?id=<?= $exited['id']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1" title="Print Exit Letter">
                                                        <i class="fa-solid fa-print"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-primary edit-full-btn" 
                                                            data-id="<?= $exited['id']; ?>"
                                                            data-status="<?= htmlspecialchars($exited['exit_status']); ?>"
                                                            data-date="<?= htmlspecialchars($exited['exit_date']); ?>"
                                                            data-reason="<?= htmlspecialchars($exited['exit_reason']); ?>"
                                                            data-destination="<?= htmlspecialchars($exited['destination'] ?? ''); ?>"
                                                            data-guardian="<?= htmlspecialchars($exited['guardian_contact'] ?? ''); ?>"
                                                            data-remarks="<?= htmlspecialchars($exited['remarks'] ?? ''); ?>"
                                                            title="Edit All Exit Details">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">No exited children records found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<!-- Full Edit Modal -->
<div class="modal fade" id="editFullModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Discharged Child Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFullForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_exit_full">
                    <input type="hidden" name="exit_id" id="edit_modal_exit_id">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Exit Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="exit_status" id="edit_modal_status" required>
                                <option value="Discharged">Discharged</option>
                                <option value="Adopted">Adopted</option>
                                <option value="Reunified">Reunified</option>
                                <option value="Transferred">Transferred</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Exit Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="exit_date" id="edit_modal_date" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Reason for Exit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="exit_reason" id="edit_modal_reason" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Destination / New Address</label>
                            <input type="text" class="form-control" name="destination" id="edit_modal_destination">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Guardian / Contact Person</label>
                            <input type="text" class="form-control" name="guardian_contact" id="edit_modal_guardian">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Remarks</label>
                            <textarea class="form-control" name="remarks" id="edit_modal_remarks" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom" id="btnUpdateFull">
                        <span class="btn-text">Save Changes</span>
                        <span class="btn-spinner d-none"><i class="fa-solid fa-circle-notch fa-spin me-2"></i>Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Child Full Details View Modal Card -->
<div class="modal fade" id="viewDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-card me-2"></i>Child Exit Profile Record</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <img id="view_photo" src="" class="modal-avatar-lg mb-2" alt="Photo">
                    <h4 class="fw-bold mb-1 text-dark" id="view_name"></h4>
                    <span id="view_status_badge"></span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 border rounded bg-light">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-user me-2"></i>Personal Info</h6>
                            <p class="mb-1"><strong>Gender:</strong> <span id="view_gender"></span></p>
                            <p class="mb-1"><strong>Date of Birth:</strong> <span id="view_dob"></span></p>
                            <p class="mb-1"><strong>Religion:</strong> <span id="view_religion"></span></p>
                            <p class="mb-0"><strong>County/Town:</strong> <span id="view_location"></span></p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 border rounded bg-light">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-graduation-cap me-2"></i>Education & Admission</h6>
                            <p class="mb-1"><strong>Date Joined:</strong> <span id="view_date_joined"></span></p>
                            <p class="mb-1"><strong>Education Level:</strong> <span id="view_education"></span></p>
                            <p class="mb-1"><strong>School Name:</strong> <span id="view_school"></span></p>
                            <p class="mb-0"><strong>Current Grade:</strong> <span id="view_grade"></span></p>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="p-3 border rounded bg-light">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-box-archive me-2"></i>Exit & Discharge Records</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Exit Date:</strong> <span id="view_exit_date"></span></p>
                                    <p class="mb-1"><strong>Exit Reason:</strong> <span id="view_exit_reason"></span></p>
                                    <p class="mb-0"><strong>Admission Reason:</strong> <span id="view_admission_reason"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Destination:</strong> <span id="view_destination"></span></p>
                                    <p class="mb-1"><strong>Guardian Contact:</strong> <span id="view_guardian"></span></p>
                                    <p class="mb-0"><strong>Remarks:</strong> <span id="view_remarks"></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {

    // Select2 Integration
    $('.select2-searchable').select2({
        theme: 'bootstrap-5',
        placeholder: '-- Search Child by Name --',
        allowClear: true,
        width: '100%'
    });

    // Auto-predict Top Search Input Engine
    $('#topSearchInput').on('input', function() {
        let term = $(this).val().trim();
        let dropdown = $('#autocompleteDropdown');

        if (term.length < 1) {
            dropdown.hide().empty();
            return;
        }

        $.ajax({
            url: 'exit_kids.php',
            type: 'GET',
            data: { action: 'search_kids', term: term },
            dataType: 'json',
            success: function(data) {
                dropdown.empty();
                if (data.length > 0) {
                    $.each(data, function(index, child) {
                        let fullName = `${child.first_name} ${child.second_name || ''} ${child.surname}`.trim();
                        let photoUrl = `uploads/photos/${child.passport_photo}`;
                        let fallbackUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}&background=1e40af&color=fff`;

                        let itemHtml = `
                            <div class="autocomplete-item" data-child='${JSON.stringify(child)}'>
                                <img src="${photoUrl}" onerror="this.src='${fallbackUrl}'" class="child-img-thumb me-3">
                                <div>
                                    <div class="fw-bold text-dark">${fullName}</div>
                                    <small class="text-muted">Exit Status: ${child.exit_status} | Exited: ${child.exit_date}</small>
                                </div>
                            </div>
                        `;
                        dropdown.append(itemHtml);
                    });
                    dropdown.show();
                } else {
                    dropdown.html('<div class="p-3 text-muted text-center small">No matching discharged kids found</div>').show();
                }
            }
        });
    });

    // Hide Search Dropdown on Click Outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.top-search-container').length) {
            $('#autocompleteDropdown').hide();
        }
    });

    // Handle Selection from Autocomplete Dropdown to Open Details Modal
    $(document).on('click', '.autocomplete-item', function() {
        let childData = $(this).data('child');
        $('#autocompleteDropdown').hide();
        $('#topSearchInput').val('');
        showChildModal(childData);
    });

    // Handle Eye Icon Click in Directory
    $('.view-details-btn').on('click', function() {
        let childData = $(this).data('child');
        showChildModal(childData);
    });

    // Populate and Show Child Details Popup Card Modal
    function showChildModal(child) {
        let fullName = `${child.first_name} ${child.second_name || ''} ${child.surname}`.trim();
        let photoUrl = `uploads/photos/${child.passport_photo}`;
        let fallbackUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}&background=1e40af&color=fff`;

        $('#view_photo').attr('src', photoUrl).attr('onerror', `this.src='${fallbackUrl}'`);
        $('#view_name').text(fullName);
        $('#view_status_badge').html(`<span class="badge-status badge-discharged">${child.exit_status}</span>`);
        $('#view_gender').text(child.gender || 'N/A');
        $('#view_dob').text(child.dob || 'N/A');
        $('#view_religion').text(child.religion || 'N/A');
        $('#view_location').text(`${child.county || ''} ${child.town_area ? '/ ' + child.town_area : ''}` || 'N/A');
        $('#view_date_joined').text(child.date_joined || 'N/A');
        $('#view_education').text(child.education_level || 'N/A');
        $('#view_school').text(child.school_name || 'N/A');
        $('#view_grade').text(child.current_grade || 'N/A');
        $('#view_exit_date').text(child.exit_date || 'N/A');
        $('#view_exit_reason').text(child.exit_reason || 'N/A');
        $('#view_admission_reason').text(child.reason_for_admission || 'N/A');
        $('#view_destination').text(child.destination || 'N/A');
        $('#view_guardian').text(child.guardian_contact || 'N/A');
        $('#view_remarks').text(child.remarks || 'None');

        var modal = new bootstrap.Modal(document.getElementById('viewDetailsModal'));
        modal.show();
    }

    // Process Discharge Submission
    $('#dischargeForm').on('submit', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Confirm Discharge',
            text: "This child will be permanently archived and removed from active records.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#1e40af',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Archive & Exit'
        }).then((result) => {
            if (result.isConfirmed) {
                var $btn = $('#btnSubmitExit');
                $btn.prop('disabled', true);
                $btn.find('.btn-text').addClass('d-none');
                $btn.find('.btn-spinner').removeClass('d-none');

                $.ajax({
                    url: 'exit_kids.php',
                    type: 'POST',
                    data: $('#dischargeForm').serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                confirmButtonColor: '#1e40af'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message,
                                confirmButtonColor: '#1e40af'
                            });
                            $btn.prop('disabled', false);
                            $btn.find('.btn-text').removeClass('d-none');
                            $btn.find('.btn-spinner').addClass('d-none');
                        }
                    }
                });
            }
        });
    });

    // Open Full Edit Modal
    $('.edit-full-btn').on('click', function() {
        $('#edit_modal_exit_id').val($(this).data('id'));
        $('#edit_modal_status').val($(this).data('status'));
        $('#edit_modal_date').val($(this).data('date'));
        $('#edit_modal_reason').val($(this).data('reason'));
        $('#edit_modal_destination').val($(this).data('destination'));
        $('#edit_modal_guardian').val($(this).data('guardian'));
        $('#edit_modal_remarks').val($(this).data('remarks'));

        var modal = new bootstrap.Modal(document.getElementById('editFullModal'));
        modal.show();
    });

    // Submit Full Edit Form
    $('#editFullForm').on('submit', function(e) {
        e.preventDefault();
        
        var $btn = $('#btnUpdateFull');
        $btn.prop('disabled', true);
        $btn.find('.btn-text').addClass('d-none');
        $btn.find('.btn-spinner').removeClass('d-none');

        $.ajax({
            url: 'exit_kids.php',
            type: 'POST',
            data: $('#editFullForm').serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message,
                        confirmButtonColor: '#1e40af'
                    });
                    $btn.prop('disabled', false);
                    $btn.find('.btn-text').removeClass('d-none');
                    $btn.find('.btn-spinner').addClass('d-none');
                }
            }
        });
    });

});
</script>

</body>
</html>