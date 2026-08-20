<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'grace_home';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Ensure lock status column exists for administrative lock controls
    $pdo->exec("ALTER TABLE children ADD COLUMN IF NOT EXISTS is_locked TINYINT(1) DEFAULT 0");

    // Handle AJAX Requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        header('Content-Type: application/json');
        $action = $_POST['action'];

        // 1. Fetch View Data Category
        if ($action === 'load_category_view') {
            $category = $_POST['category'] ?? '';
            $filter   = $_POST['filter'] ?? '';
            $html     = '';

            // ACTIVE CHILDREN VIEW
            if ($category === 'active_children') {
                $sql = "SELECT * FROM children ORDER BY first_name ASC";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Photo</th><th>Full Name</th><th>DOB / Gender</th><th>School & Grade</th><th>County / Area</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $photoName = !empty($r['passport_photo']) ? $r['passport_photo'] : 'default_avatar.png';
                        $photoPath = "uploads/photos/" . htmlspecialchars($photoName);
                        $isLocked = !empty($r['is_locked']);
                        
                        $statusBadge = $isLocked 
                            ? '<span class="badge badge-warning"><i class="fa-solid fa-lock"></i> Locked</span>' 
                            : '<span class="badge badge-success"><i class="fa-solid fa-lock-open"></i> Active</span>';

                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><img src='{$photoPath}' class='table-avatar' onerror=\"this.src='https://ui-avatars.com/api/?name=".urlencode($name)."'\"></td>
                            <td><strong>{$name}</strong><br><small class='text-muted'>ID: #{$r['id']}</small></td>
                            <td>".date('M d, Y', strtotime($r['dob']))."<br><small class='text-muted'>".htmlspecialchars($r['gender'])."</small></td>
                            <td>".htmlspecialchars($r['school_name'] ?? 'N/A')."<br><small class='text-muted'>".htmlspecialchars($r['current_grade'] ?? 'N/A')."</small></td>
                            <td>".htmlspecialchars($r['county'] ?? 'N/A')." / ".htmlspecialchars($r['town_area'] ?? 'N/A')."</td>
                            <td>{$statusBadge}</td>
                            <td>
                                <div class='action-btn-group'>
                                    <button class='btn-view' onclick='viewFullChildDossier({$r['id']}, \"active\")' title='View Details'><i class='fa-solid fa-address-card'></i></button>
                                    <button class='btn-edit' onclick='editChildRecord(".json_encode($r).")' title='Edit Child'><i class='fa-solid fa-pen-to-square'></i></button>
                                    <button class='btn-lock ".($isLocked ? 'locked' : '')."' onclick='toggleLockChild({$r['id']}, ".($isLocked ? 0 : 1).")' title='".($isLocked ? 'Unlock Record' : 'Lock Record')."'><i class='fa-solid ".($isLocked ? 'fa-lock-open' : 'fa-lock')."'></i></button>
                                    ".(!$isLocked ? "<button class='btn-delete' onclick='deleteChildRecord({$r['id']}, \"active\", \"{$name}\")' title='Delete Record'><i class='fa-solid fa-trash-can'></i></button>" : "<button class='btn-delete disabled' title='Record locked against deletion' disabled><i class='fa-solid fa-ban'></i></button>")."
                                </div>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="8" class="text-center">No active children records found.</td></tr>';
                }
                $html .= '</tbody></table>';
            } 
            // EXITED CHILDREN VIEW
            elseif ($category === 'exited_children') {
                $sql = "SELECT * FROM exited_children " . ($filter ? "WHERE exit_status = :filter " : "") . "ORDER BY exit_date DESC";
                $stmt = $pdo->prepare($sql);
                if ($filter) $stmt->execute(['filter' => $filter]);
                else $stmt->execute();
                $data = $stmt->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Photo</th><th>Name</th><th>Exit Status</th><th>Exit Date</th><th>Destination</th><th>Guardian Contact</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $photoName = !empty($r['passport_photo']) ? $r['passport_photo'] : 'default_avatar.png';
                        $photoPath = "uploads/photos/" . htmlspecialchars($photoName);

                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><img src='{$photoPath}' class='table-avatar' onerror=\"this.src='https://ui-avatars.com/api/?name=".urlencode($name)."'\"></td>
                            <td><strong>{$name}</strong></td>
                            <td><span class='badge badge-info'>".htmlspecialchars($r['exit_status'])."</span></td>
                            <td>".date('M d, Y', strtotime($r['exit_date']))."</td>
                            <td>".htmlspecialchars($r['destination'] ?? 'N/A')."</td>
                            <td>".htmlspecialchars($r['guardian_contact'] ?? 'N/A')."</td>
                            <td>
                                <div class='action-btn-group'>
                                    <button class='btn-view' onclick='viewFullChildDossier({$r['id']}, \"exited\")' title='View Archive'><i class='fa-solid fa-folder-open'></i> Archive</button>
                                    <button class='btn-delete' onclick='deleteChildRecord({$r['id']}, \"exited\", \"{$name}\")' title='Delete Record'><i class='fa-solid fa-trash-can'></i> Delete</button>
                                </div>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="8" class="text-center">No exited children records found.</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            // GENERAL & BIRTH DOCUMENTS
            elseif ($category === 'child_documents') {
                $sql = "SELECT d.*, c.first_name, c.second_name, c.surname 
                        FROM child_documents d 
                        JOIN children c ON d.child_id = c.id 
                        ORDER BY d.uploaded_at DESC";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Child Name</th><th>Document Title</th><th>Type</th><th>Size</th><th>Uploaded At</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $filePath = "uploads/documents/" . htmlspecialchars(basename($r['file_path']));
                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><strong>{$name}</strong></td>
                            <td>".htmlspecialchars($r['document_title'])."</td>
                            <td><span class='badge badge-primary'>".htmlspecialchars($r['document_type'])."</span></td>
                            <td>".htmlspecialchars($r['file_size'] ?? 'N/A')."</td>
                            <td>".date('M d, Y H:i', strtotime($r['uploaded_at']))."</td>
                            <td>
                                <div class='action-btn-group'>
                                    <a href='{$filePath}' target='_blank' class='btn-view'><i class='fa-solid fa-file-arrow-down'></i> Open</a>
                                    <button class='btn-delete' onclick='deleteSubRecord({$r['id']}, \"child_documents\", \"{$r['document_title']}\")'><i class='fa-solid fa-trash-can'></i></button>
                                </div>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="7" class="text-center">No general documents uploaded yet.</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            // HEALTH DOCUMENTS VIEW
            elseif ($category === 'health_documents') {
                $sql = "SELECT h.*, c.first_name, c.second_name, c.surname 
                        FROM health_documents h 
                        JOIN children c ON h.child_id = c.id 
                        ORDER BY h.uploaded_at DESC";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Child Name</th><th>Document Title</th><th>Category</th><th>File Size</th><th>Uploaded Date</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $filePath = "uploads/health_docs/" . htmlspecialchars(basename($r['file_path']));
                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><strong>{$name}</strong></td>
                            <td>".htmlspecialchars($r['document_title'])."</td>
                            <td><span class='badge badge-info'>".htmlspecialchars($r['document_category'])."</span></td>
                            <td>".htmlspecialchars($r['file_size'] ?? 'N/A')."</td>
                            <td>".date('M d, Y H:i', strtotime($r['uploaded_at']))."</td>
                            <td>
                                <div class='action-btn-group'>
                                    <a href='{$filePath}' target='_blank' class='btn-view'><i class='fa-solid fa-notes-medical'></i> View</a>
                                    <button class='btn-delete' onclick='deleteSubRecord({$r['id']}, \"health_documents\", \"{$r['document_title']}\")'><i class='fa-solid fa-trash-can'></i></button>
                                </div>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="7" class="text-center">No health documents uploaded yet.</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            // HEALTH PROFILES
            elseif ($category === 'health_profiles') {
                $sql = "SELECT h.*, c.first_name, c.second_name, c.surname 
                        FROM child_health_profiles h 
                        JOIN children c ON h.child_id = c.id 
                        ORDER BY c.first_name ASC";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Child Name</th><th>Blood Group</th><th>Allergies</th><th>Chronic Conditions</th><th>Regular Medication</th><th>Emergency Contact</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><strong>{$name}</strong></td>
                            <td><span class='badge badge-danger'>".htmlspecialchars($r['blood_group'] ?? 'Unknown')."</span></td>
                            <td>".htmlspecialchars($r['allergies'] ?? 'None')."</td>
                            <td>".htmlspecialchars($r['chronic_conditions'] ?? 'None')."</td>
                            <td>".htmlspecialchars($r['regular_medication'] ?? 'None')."</td>
                            <td>".htmlspecialchars($r['emergency_contact_name'] ?? 'N/A')."<br><small class='text-muted'>".htmlspecialchars($r['emergency_contact_phone'] ?? '')."</small></td>
                            <td>
                                <button class='btn-delete' onclick='deleteSubRecord({$r['id']}, \"child_health_profiles\", \"{$name} Health Profile\")'><i class='fa-solid fa-trash-can'></i></button>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="8" class="text-center">No health profiles recorded.</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            // ATTENDANCE LOGS
            elseif ($category === 'attendance') {
                $sql = "SELECT a.*, c.first_name, c.second_name, c.surname 
                        FROM attendance a 
                        JOIN children c ON a.child_id = c.id 
                        ORDER BY a.date DESC LIMIT 50";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Date</th><th>Child Name</th><th>Status</th><th>Remarks</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}"));
                        $statusBadge = ($r['status'] === 'X') 
                            ? '<span class="badge badge-success">Present (X)</span>' 
                            : '<span class="badge badge-danger">Absent (O)</span>';
                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td>".date('M d, Y', strtotime($r['date']))."</td>
                            <td><strong>{$name}</strong></td>
                            <td>{$statusBadge}</td>
                            <td>".htmlspecialchars($r['remarks'] ?? 'N/A')."</td>
                            <td>
                                <button class='btn-delete' onclick='deleteSubRecord({$r['id']}, \"attendance\", \"Attendance entry\")'><i class='fa-solid fa-trash-can'></i></button>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="6" class="text-center">No attendance logs found.</td></tr>';
                }
                $html .= '</tbody></table>';
            }
            // CHILD BUDGETS
            elseif ($category === 'child_budgets') {
                $sql = "SELECT b.*, c.first_name, c.second_name, c.surname 
                        FROM child_budgets b 
                        LEFT JOIN children c ON b.child_id = c.id 
                        ORDER BY b.created_at DESC";
                $data = $pdo->query($sql)->fetchAll();

                $html .= '<table class="data-table"><thead><tr><th>#</th><th>Child / Entity</th><th>Budget Title</th><th>Category</th><th>Allocated Amount</th><th>Period</th><th>Actions</th></tr></thead><tbody>';
                if ($data) {
                    $sn = 1;
                    foreach ($data as $r) {
                        $name = !empty($r['first_name']) ? htmlspecialchars(trim("{$r['first_name']} {$r['second_name']} {$r['surname']}")) : 'General Facility';
                        $html .= "<tr>
                            <td>{$sn}</td>
                            <td><strong>{$name}</strong></td>
                            <td>".htmlspecialchars($r['title'])."</td>
                            <td><span class='badge badge-primary'>".htmlspecialchars($r['category'])."</span></td>
                            <td><strong>KES ".number_format($r['allocated_amount'], 2)."</strong></td>
                            <td>Month {$r['period_month']}, {$r['period_year']}</td>
                            <td>
                                <button class='btn-delete' onclick='deleteSubRecord({$r['id']}, \"child_budgets\", \"{$r['title']}\")'><i class='fa-solid fa-trash-can'></i></button>
                            </td>
                        </tr>";
                        $sn++;
                    }
                } else {
                    $html .= '<tr><td colspan="7" class="text-center">No budget allocations found.</td></tr>';
                }
                $html .= '</tbody></table>';
            }

            echo json_encode(['status' => 'success', 'html' => $html]);
            exit;
        }

        // 2. Fetch Comprehensive Dossier Modal Data
        if ($action === 'get_child_dossier') {
            $childId = (int)($_POST['child_id'] ?? 0);
            $type    = $_POST['type'] ?? 'active';

            if ($type === 'exited') {
                $stmt = $pdo->prepare("SELECT * FROM exited_children WHERE id = :id");
            } else {
                $stmt = $pdo->prepare("SELECT * FROM children WHERE id = :id");
            }
            $stmt->execute(['id' => $childId]);
            $child = $stmt->fetch();

            if ($child) {
                $realChildId = ($type === 'exited') ? ($child['original_child_id'] ?? $child['id']) : $child['id'];

                $hStmt = $pdo->prepare("SELECT * FROM child_health_profiles WHERE child_id = :cid");
                $hStmt->execute(['cid' => $realChildId]);
                $health = $hStmt->fetch();

                $dStmt = $pdo->prepare("SELECT * FROM child_documents WHERE child_id = :cid");
                $dStmt->execute(['cid' => $realChildId]);
                $docs = $dStmt->fetchAll();

                $mStmt = $pdo->prepare("SELECT * FROM health_documents WHERE child_id = :cid");
                $mStmt->execute(['cid' => $realChildId]);
                $healthDocs = $mStmt->fetchAll();

                echo json_encode([
                    'status' => 'success',
                    'child'  => $child,
                    'health' => $health,
                    'docs'   => $docs,
                    'healthDocs' => $healthDocs,
                    'type'   => $type
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Record not found.']);
            }
            exit;
        }

        // 3. Administrative Toggle Lock State
        if ($action === 'toggle_lock') {
            $childId = (int)($_POST['child_id'] ?? 0);
            $status  = (int)($_POST['status'] ?? 0);

            $stmt = $pdo->prepare("UPDATE children SET is_locked = :status WHERE id = :id");
            $stmt->execute(['status' => $status, 'id' => $childId]);

            echo json_encode(['status' => 'success', 'message' => $status ? 'Record has been locked successfully.' : 'Record has been unlocked.']);
            exit;
        }

        // 4. Administrative Update Child Details
        if ($action === 'update_child_record') {
            $id = (int)$_POST['id'];
            
            // Check lock state before allowing edits
            $lockCheck = $pdo->prepare("SELECT is_locked FROM children WHERE id = :id");
            $lockCheck->execute(['id' => $id]);
            if ($lockCheck->fetchColumn() == 1) {
                echo json_encode(['status' => 'error', 'message' => 'This child record is locked and cannot be updated. Unlock it first.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE children SET 
                first_name = :first_name, 
                second_name = :second_name, 
                surname = :surname, 
                dob = :dob, 
                gender = :gender, 
                county = :county, 
                town_area = :town_area, 
                school_name = :school_name, 
                current_grade = :current_grade, 
                has_disability = :has_disability 
                WHERE id = :id");

            $stmt->execute([
                'first_name'     => $_POST['first_name'],
                'second_name'    => $_POST['second_name'],
                'surname'        => $_POST['surname'],
                'dob'            => $_POST['dob'],
                'gender'         => $_POST['gender'],
                'county'         => $_POST['county'],
                'town_area'      => $_POST['town_area'],
                'school_name'    => $_POST['school_name'],
                'current_grade'  => $_POST['current_grade'],
                'has_disability' => $_POST['has_disability'],
                'id'             => $id
            ]);

            echo json_encode(['status' => 'success', 'message' => 'Child record updated successfully.']);
            exit;
        }

        // 5. Administrative Delete Child Record
        if ($action === 'delete_child_record') {
            $id   = (int)$_POST['id'];
            $type = $_POST['type'] ?? 'active';

            if ($type === 'active') {
                $check = $pdo->prepare("SELECT is_locked FROM children WHERE id = :id");
                $check->execute(['id' => $id]);
                if ($check->fetchColumn() == 1) {
                    echo json_encode(['status' => 'error', 'message' => 'Action denied! Record is locked against deletion.']);
                    exit;
                }
                $stmt = $pdo->prepare("DELETE FROM children WHERE id = :id");
            } else {
                $stmt = $pdo->prepare("DELETE FROM exited_children WHERE id = :id");
            }

            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'success', 'message' => 'Record deleted permanently.']);
            exit;
        }

        // 6. Generic Sub-Record Deletion
        if ($action === 'delete_sub_record') {
            $id    = (int)$_POST['id'];
            $table = $_POST['table'];
            
            $allowedTables = ['child_documents', 'health_documents', 'child_health_profiles', 'attendance', 'child_budgets'];
            if (in_array($table, $allowedTables)) {
                $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE id = :id");
                $stmt->execute(['id' => $id]);
                echo json_encode(['status' => 'success', 'message' => 'Item removed successfully.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid table specification.']);
            }
            exit;
        }
    }

    // Top Metric Counters
    $activeCount   = $pdo->query("SELECT COUNT(*) FROM children")->fetchColumn();
    $exitedCount   = $pdo->query("SELECT COUNT(*) FROM exited_children")->fetchColumn();
    $healthCount   = $pdo->query("SELECT COUNT(*) FROM child_health_profiles")->fetchColumn();
    $docCount      = $pdo->query("SELECT (SELECT COUNT(*) FROM child_documents) + (SELECT COUNT(*) FROM health_documents)")->fetchColumn();

} catch (PDOException $e) {
    $activeCount = 0; $exitedCount = 0; $healthCount = 0; $docCount = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children Management & Detailed Directory | Grace Home Admin</title>

    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-blue: #0000bd;
            --primary-hover: #00008b;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --sidebar-width: 260px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            min-height: 100vh;
        }

        .admin-page-container {
            margin-left: var(--sidebar-width);
            margin-top: 70px;
            padding: 28px 32px;
            width: calc(100% - var(--sidebar-width));
            min-height: calc(100vh - 70px);
        }

        .page-header h2 {
            margin: 0 0 4px 0;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin: 20px 0 24px 0;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .stat-card span {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-card h3 {
            margin: 4px 0 0 0;
            font-size: 20px;
            font-weight: 700;
        }

        .stat-card i {
            font-size: 22px;
            color: var(--primary-blue);
            background: #e0e7ff;
            padding: 10px;
            border-radius: 8px;
        }

        /* 4-Column Layout with Clean Vertical Divider Lines */
        .records-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            padding: 24px 0;
            margin-bottom: 28px;
        }

        .records-columns-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            width: 100%;
        }

        .record-column {
            padding: 0 24px;
            border-right: 2px solid #e2e8f0;
        }

        .record-column:last-child {
            border-right: none;
        }

        .column-title {
            font-size: 15px;
            font-weight: 700;
            color: #334155;
            margin: 0 0 16px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .record-links-list {
            list-style: none;
            padding: 0; margin: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .record-item-btn {
            background: transparent;
            border: none;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #0284c7;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 10px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            text-align: left;
            transition: all 0.2s ease;
        }

        .record-item-btn:hover, .record-item-btn.active {
            background-color: #f0f9ff;
            color: var(--primary-blue);
            font-weight: 700;
        }

        .record-item-btn i {
            font-size: 15px;
            color: #64748b;
        }

        .record-item-btn:hover i, .record-item-btn.active i {
            color: var(--primary-blue);
        }

        /* Dynamic View Container Panel */
        .viewer-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .viewer-header {
            padding: 18px 24px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .viewer-header h3 {
            margin: 0;
            font-size: 18px;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .viewer-body {
            padding: 20px;
            min-height: 280px;
            position: relative;
        }

        /* Tables & Avatars */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .data-table th {
            background: #f8fafc;
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            color: #475569;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .table-avatar {
            width: 44px; height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-blue);
        }

        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-primary { background: #e0e7ff; color: #3730a3; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-info    { background: #e0f2fe; color: #075985; }
        .badge-secondary{ background: #f1f5f9; color: #475569; }

        /* Action Buttons Styling */
        .action-btn-group {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-view, .btn-edit, .btn-lock, .btn-delete {
            padding: 6px 10px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }

        .btn-view { background: #e0e7ff; color: var(--primary-blue); }
        .btn-view:hover { background: var(--primary-blue); color: white; }

        .btn-edit { background: #fef3c7; color: #b45309; }
        .btn-edit:hover { background: #d97706; color: white; }

        .btn-lock { background: #e0f2fe; color: #0369a1; }
        .btn-lock.locked { background: #fee2e2; color: #b91c1c; }
        .btn-lock:hover { opacity: 0.85; }

        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #dc2626; color: white; }
        .btn-delete.disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }

        /* Form Modal Styling */
        .modal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            text-align: left;
        }

        .modal-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .modal-field label {
            font-weight: 600;
            font-size: 12px;
            color: #475569;
        }

        .modal-field input, .modal-field select {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 13px;
        }

        /* CSS Loading Spinner */
        .spinner-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255,255,255,0.9);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 10;
        }

        .spinner {
            width: 42px; height: 42px;
            border: 4px solid #cbd5e1;
            border-top: 4px solid var(--primary-blue);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        @media (max-width: 1100px) {
            .records-columns-grid { grid-template-columns: repeat(2, 1fr); }
            .record-column { border-right: none; border-bottom: 2px solid #e2e8f0; padding: 16px; }
        }

        @media (max-width: 768px) {
            .admin-page-container { margin-left: 0 !important; width: 100% !important; padding: 16px; }
            .records-columns-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <?php 
        if (file_exists('navbar.php')) include 'navbar.php'; 
        if (file_exists('adminsidebar.php')) include 'adminsidebar.php'; 
    ?>

    <div class="admin-page-container">
        
        <div class="page-header">
            <h2><i class="fa-solid fa-folder-tree"></i> Children Records Directory</h2>
            <p style="margin: 0; color: var(--text-muted);">Manage all database information for children in care, medical profiles, and document archives.</p>
        </div>

        <!-- Metric Counter Header -->
        <div class="stats-grid">
            <div class="stat-card">
                <div><span>Active Children</span><h3><?= number_format($activeCount) ?></h3></div>
                <i class="fa-solid fa-child"></i>
            </div>
            <div class="stat-card">
                <div><span>Exited Children</span><h3><?= number_format($exitedCount) ?></h3></div>
                <i class="fa-solid fa-door-open"></i>
            </div>
            <div class="stat-card">
                <div><span>Health Profiles</span><h3><?= number_format($healthCount) ?></h3></div>
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <div class="stat-card">
                <div><span>Uploaded Files</span><h3><?= number_format($docCount) ?></h3></div>
                <i class="fa-solid fa-file-shield"></i>
            </div>
        </div>

        <!-- Categories Navigation with Clean Vertical Lines -->
        <div class="records-card">
            <div class="records-columns-grid">
                
                <!-- Column 1: Admission & Children -->
                <div class="record-column">
                    <h3 class="column-title"><i class="fa-solid fa-address-card"></i> Admission & Profiles</h3>
                    <ul class="record-links-list">
                        <li>
                            <button class="record-item-btn active" onclick="loadRecordData('active_children', '', 'Active Children Directory', this)">
                                <i class="fa-solid fa-users"></i> Active Children List
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('child_documents', '', 'Legal & Birth Documents', this)">
                                <i class="fa-solid fa-file-pdf"></i> Birth & Legal Documents
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Column 2: Health & Attendance -->
                <div class="record-column">
                    <h3 class="column-title"><i class="fa-solid fa-notes-medical"></i> Health & Attendance</h3>
                    <ul class="record-links-list">
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('health_profiles', '', 'Medical & Health Profiles', this)">
                                <i class="fa-solid fa-notes-medical"></i> Health & Medical Logs
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('health_documents', '', 'Uploaded Medical Documents', this)">
                                <i class="fa-solid fa-file-medical"></i> Health Lab Reports & Docs
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('attendance', '', 'Daily Attendance Register', this)">
                                <i class="fa-solid fa-clipboard-user"></i> Attendance Register
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Column 3: Finance & Budgets -->
                <div class="record-column">
                    <h3 class="column-title"><i class="fa-solid fa-coins"></i> Budgets & Allocations</h3>
                    <ul class="record-links-list">
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('child_budgets', '', 'Individual Child Budgets', this)">
                                <i class="fa-solid fa-wallet"></i> Child Budget Allocations
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Column 4: Exited Children Archive -->
                <div class="record-column">
                    <h3 class="column-title"><i class="fa-solid fa-box-archive"></i> Exited Records Archive</h3>
                    <ul class="record-links-list">
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('exited_children', '', 'All Exited Children', this)">
                                <i class="fa-solid fa-door-open"></i> All Exited Children
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('exited_children', 'Discharged', 'Discharged Children', this)">
                                <i class="fa-solid fa-user-check"></i> Discharged Children
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('exited_children', 'Adopted', 'Adopted Children Archive', this)">
                                <i class="fa-solid fa-people-roof"></i> Adoption Archive
                            </button>
                        </li>
                        <li>
                            <button class="record-item-btn" onclick="loadRecordData('exited_children', 'Reunified', 'Reunified Records', this)">
                                <i class="fa-solid fa-house-chimney-user"></i> Family Reunification
                            </button>
                        </li>
                    </ul>
                </div>

            </div>
        </div>

        <!-- Dynamic Content Viewer Area -->
        <div class="viewer-card">
            <div class="viewer-header">
                <h3 id="viewerTitle"><i class="fa-solid fa-table-list"></i> Active Children Directory</h3>
                <span style="font-size: 13px; color: var(--text-muted);">Real-time Database Record View</span>
            </div>
            <div class="viewer-body">
                <!-- CSS Loading Spinner -->
                <div class="spinner-overlay" id="spinnerOverlay" style="display: none;">
                    <div class="spinner"></div>
                    <span style="margin-top: 12px; font-weight: 600; color: var(--primary-blue);">Loading Database Records...</span>
                </div>
                
                <div id="tableContainer"></div>
            </div>
        </div>

    </div>

    <script>
        let currentCategory = 'active_children';
        let currentFilter = '';

        document.addEventListener("DOMContentLoaded", () => {
            loadRecordData('active_children', '', 'Active Children Directory');
        });

        // Dynamic Table Loader
        function loadRecordData(category, filter = '', title = '', element = null) {
            currentCategory = category;
            currentFilter = filter;

            if (element) {
                document.querySelectorAll('.record-item-btn').forEach(btn => btn.classList.remove('active'));
                element.classList.add('active');
            }

            const titleElem = document.getElementById('viewerTitle');
            const spinner = document.getElementById('spinnerOverlay');
            const container = document.getElementById('tableContainer');

            if (title) {
                titleElem.innerHTML = `<i class="fa-solid fa-table-list"></i> ${title}`;
            }

            spinner.style.display = 'flex';

            const formData = new FormData();
            formData.append('action', 'load_category_view');
            formData.append('category', category);
            formData.append('filter', filter);

            fetch('children_records.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                spinner.style.display = 'none';
                if (res.status === 'success') {
                    container.innerHTML = res.html;
                } else {
                    container.innerHTML = `<div style="text-align: center; padding: 40px; color: var(--text-muted);">${res.message}</div>`;
                }
            })
            .catch(() => {
                spinner.style.display = 'none';
                container.innerHTML = `<div style="text-align: center; padding: 40px; color: red;">Error executing dynamic database request.</div>`;
            });
        }

        // Administrative Edit Record Modal
        function editChildRecord(child) {
            if (child.is_locked == 1) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Record Locked',
                    text: 'This child profile is locked by administrator privilege and cannot be edited. Unlock it first.',
                    confirmButtonColor: '#0000bd'
                });
                return;
            }

            Swal.fire({
                title: `<i class="fa-solid fa-user-pen"></i> Edit Child Record #${child.id}`,
                width: '700px',
                html: `
                    <form id="editChildForm" class="modal-grid">
                        <input type="hidden" name="id" value="${child.id}">
                        <div class="modal-field">
                            <label>First Name</label>
                            <input type="text" name="first_name" value="${child.first_name || ''}" required>
                        </div>
                        <div class="modal-field">
                            <label>Second Name</label>
                            <input type="text" name="second_name" value="${child.second_name || ''}">
                        </div>
                        <div class="modal-field">
                            <label>Surname</label>
                            <input type="text" name="surname" value="${child.surname || ''}" required>
                        </div>
                        <div class="modal-field">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" value="${child.dob || ''}" required>
                        </div>
                        <div class="modal-field">
                            <label>Gender</label>
                            <select name="gender">
                                <option value="Male" ${child.gender === 'Male' ? 'selected' : ''}>Male</option>
                                <option value="Female" ${child.gender === 'Female' ? 'selected' : ''}>Female</option>
                            </select>
                        </div>
                        <div class="modal-field">
                            <label>County</label>
                            <input type="text" name="county" value="${child.county || ''}">
                        </div>
                        <div class="modal-field">
                            <label>Town / Area</label>
                            <input type="text" name="town_area" value="${child.town_area || ''}">
                        </div>
                        <div class="modal-field">
                            <label>School Name</label>
                            <input type="text" name="school_name" value="${child.school_name || ''}">
                        </div>
                        <div class="modal-field">
                            <label>Current Grade</label>
                            <input type="text" name="current_grade" value="${child.current_grade || ''}">
                        </div>
                        <div class="modal-field">
                            <label>Has Disability</label>
                            <select name="has_disability">
                                <option value="No" ${child.has_disability === 'No' ? 'selected' : ''}>No</option>
                                <option value="Yes" ${child.has_disability === 'Yes' ? 'selected' : ''}>Yes</option>
                            </select>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Save Changes',
                confirmButtonColor: '#0000bd',
                cancelButtonColor: '#64748b',
                preConfirm: () => {
                    const form = document.getElementById('editChildForm');
                    const formData = new FormData(form);
                    formData.append('action', 'update_child_record');

                    return fetch('children_records.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status !== 'success') {
                            throw new Error(res.message);
                        }
                        return res;
                    })
                    .catch(err => {
                        Swal.showValidationMessage(err.message);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ icon: 'success', title: 'Updated!', text: result.value.message, timer: 1500, showConfirmButton: false });
                    loadRecordData(currentCategory, currentFilter);
                }
            });
        }

        // Administrative Toggle Lock State
        function toggleLockChild(childId, newStatus) {
            const actionText = newStatus ? 'lock this record against deletion' : 'unlock this child record';
            
            Swal.fire({
                title: 'Confirm Lock Action',
                text: `Are you sure you want to ${actionText}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0000bd',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, proceed'
            }).then((res) => {
                if (res.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'toggle_lock');
                    formData.append('child_id', childId);
                    formData.append('status', newStatus);

                    fetch('children_records.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Status Updated', text: data.message, timer: 1500, showConfirmButton: false });
                            loadRecordData(currentCategory, currentFilter);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Delete Main Child Record
        function deleteChildRecord(childId, type, childName) {
            Swal.fire({
                title: `Delete ${childName}?`,
                text: "This action cannot be undone and will permanently remove this record from the database.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete Permanently'
            }).then((res) => {
                if (res.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_child_record');
                    formData.append('id', childId);
                    formData.append('type', type);

                    fetch('children_records.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Deleted', text: data.message, timer: 1500, showConfirmButton: false });
                            loadRecordData(currentCategory, currentFilter);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Delete Sub-Record Entry (Docs, Health, Budgets, Attendance)
        function deleteSubRecord(id, table, title) {
            Swal.fire({
                title: `Delete Entry?`,
                text: `Are you sure you want to delete "${title}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Delete'
            }).then((res) => {
                if (res.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_sub_record');
                    formData.append('id', id);
                    formData.append('table', table);

                    fetch('children_records.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Removed', text: data.message, timer: 1500, showConfirmButton: false });
                            loadRecordData(currentCategory, currentFilter);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Full Detailed Dossier Popup
        function viewFullChildDossier(childId, type = 'active') {
            Swal.fire({
                title: 'Retrieving Complete Child File...',
                didOpen: () => { Swal.showLoading(); }
            });

            const formData = new FormData();
            formData.append('action', 'get_child_dossier');
            formData.append('child_id', childId);
            formData.append('type', type);

            fetch('children_records.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    const c = res.child;
                    const h = res.health || {};
                    const fullName = `${c.first_name} ${c.second_name || ''} ${c.surname}`.trim();
                    const photoPath = `uploads/photos/${c.passport_photo || 'default_avatar.png'}`;

                    let docsList = '';
                    if (res.docs && res.docs.length > 0) {
                        res.docs.forEach(doc => {
                            docsList += `<li style="margin-bottom:4px;"><a href="uploads/documents/${doc.file_path.split('/').pop()}" target="_blank" style="color:#0000bd;"><i class="fa-solid fa-file-pdf"></i> ${doc.document_title} (${doc.document_type})</a></li>`;
                        });
                    } else {
                        docsList = '<li style="color:#94a3b8;">No legal documents uploaded.</li>';
                    }

                    let healthDocsList = '';
                    if (res.healthDocs && res.healthDocs.length > 0) {
                        res.healthDocs.forEach(hdoc => {
                            healthDocsList += `<li style="margin-bottom:4px;"><a href="uploads/health_docs/${hdoc.file_path.split('/').pop()}" target="_blank" style="color:#0000bd;"><i class="fa-solid fa-notes-medical"></i> ${hdoc.document_title} (${hdoc.document_category})</a></li>`;
                        });
                    } else {
                        healthDocsList = '<li style="color:#94a3b8;">No medical reports uploaded.</li>';
                    }

                    Swal.fire({
                        title: `Full Child Dossier: ${fullName}`,
                        width: '850px',
                        html: `
                            <div style="text-align: left; font-size: 13px; font-family: system-ui, sans-serif; display: flex; flex-direction: column; gap: 16px;">
                                
                                <!-- Top Header Profile Card -->
                                <div style="display: flex; gap: 16px; align-items: center; background: #f8fafc; border: 1px solid #cbd5e1; padding: 16px; border-radius: 10px;">
                                    <img src="${photoPath}" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0000bd;" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}'">
                                    <div style="flex-grow: 1;">
                                        <h3 style="margin: 0 0 4px 0; color: #0000bd; font-size: 20px;">${fullName}</h3>
                                        <p style="margin: 2px 0; color: #475569;"><strong>System Record ID:</strong> #${c.id} ${c.original_child_id ? '(Original ID: #' + c.original_child_id + ')' : ''}</p>
                                        <p style="margin: 2px 0; color: #475569;"><strong>Gender:</strong> ${c.gender} | <strong>DOB:</strong> ${c.dob} | <strong>Religion:</strong> ${c.religion || 'N/A'}</p>
                                        <p style="margin: 2px 0; color: #475569;"><strong>Date Joined Grace Home:</strong> ${c.date_joined || 'N/A'}</p>
                                    </div>
                                </div>

                                <!-- Grid Details -->
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                    <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 8px 0; color: #0000bd; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;"><i class="fa-solid fa-location-dot"></i> Origin & Location</h4>
                                        <p style="margin: 4px 0;"><strong>County:</strong> ${c.county || 'N/A'}</p>
                                        <p style="margin: 4px 0;"><strong>Town / Area:</strong> ${c.town_area || 'N/A'}</p>
                                        <p style="margin: 4px 0;"><strong>Admission Reason:</strong> ${c.reason_for_admission || 'N/A'}</p>
                                    </div>

                                    <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 8px 0; color: #0000bd; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;"><i class="fa-solid fa-graduation-cap"></i> School & Education</h4>
                                        <p style="margin: 4px 0;"><strong>Level:</strong> ${c.education_level || 'N/A'}</p>
                                        <p style="margin: 4px 0;"><strong>School Name:</strong> ${c.school_name || 'N/A'}</p>
                                        <p style="margin: 4px 0;"><strong>Current Grade:</strong> ${c.current_grade || 'N/A'}</p>
                                    </div>

                                    <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 8px 0; color: #0000bd; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;"><i class="fa-solid fa-wheelchair"></i> Disability Record</h4>
                                        <p style="margin: 4px 0;"><strong>Has Disability:</strong> ${c.has_disability || 'No'}</p>
                                        <p style="margin: 4px 0;"><strong>Details:</strong> ${c.disability_details || 'None'}</p>
                                    </div>

                                    <div style="background: #ffffff; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 8px 0; color: #0000bd; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;"><i class="fa-solid fa-heart-pulse"></i> Health Status</h4>
                                        <p style="margin: 4px 0;"><strong>Blood Group:</strong> ${h.blood_group || 'Unknown'}</p>
                                        <p style="margin: 4px 0;"><strong>Allergies:</strong> ${h.allergies || 'None'}</p>
                                        <p style="margin: 4px 0;"><strong>Chronic Conditions:</strong> ${h.chronic_conditions || 'None'}</p>
                                        <p style="margin: 4px 0;"><strong>Regular Medication:</strong> ${h.regular_medication || 'None'}</p>
                                        <p style="margin: 4px 0;"><strong>Emergency Contact:</strong> ${h.emergency_contact_name || 'N/A'} (${h.emergency_contact_phone || 'N/A'})</p>
                                    </div>
                                </div>

                                <!-- Exited Specific Details -->
                                ${type === 'exited' ? `
                                    <div style="background: #fff1f2; border: 1px solid #fecdd3; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 8px 0; color: #991b1b;"><i class="fa-solid fa-door-open"></i> Exit & Discharge Details</h4>
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                            <p style="margin: 2px 0;"><strong>Exit Status:</strong> ${c.exit_status}</p>
                                            <p style="margin: 2px 0;"><strong>Exit Date:</strong> ${c.exit_date}</p>
                                            <p style="margin: 2px 0;"><strong>Exit Reason:</strong> ${c.exit_reason}</p>
                                            <p style="margin: 2px 0;"><strong>Destination:</strong> ${c.destination || 'N/A'}</p>
                                            <p style="margin: 2px 0;"><strong>Guardian Contact:</strong> ${c.guardian_contact || 'N/A'}</p>
                                            <p style="margin: 2px 0;"><strong>Remarks:</strong> ${c.remarks || 'None'}</p>
                                        </div>
                                    </div>
                                ` : ''}

                                <!-- Document Files Attachments -->
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 6px 0; color: #334155;"><i class="fa-solid fa-folder"></i> Legal Documents</h4>
                                        <ul style="margin: 0; padding-left: 18px;">${docsList}</ul>
                                    </div>
                                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px 16px; border-radius: 8px;">
                                        <h4 style="margin: 0 0 6px 0; color: #334155;"><i class="fa-solid fa-notes-medical"></i> Medical Records</h4>
                                        <ul style="margin: 0; padding-left: 18px;">${healthDocsList}</ul>
                                    </div>
                                </div>

                            </div>
                        `,
                        confirmButtonText: 'Close Dossier',
                        confirmButtonColor: '#0000bd'
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            });
        }
    </script>

</body>
</html>