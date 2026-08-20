<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Parameters
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'grace_home';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Handle AJAX Requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        header('Content-Type: application/json');
        $action = $_POST['action'];

        // 1. Fetch Single User for Editing
        if ($action === 'get_user') {
            $userId = (int)($_POST['user_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT id, first_name, second_name, third_name, gender, email, phone, status FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $userData = $stmt->fetch();

            if ($userData) {
                echo json_encode(['status' => 'success', 'data' => $userData]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'User account not found.']);
            }
            exit;
        }

        // 2. Update User Details
        if ($action === 'update_user') {
            $userId     = (int)($_POST['user_id'] ?? 0);
            $firstName  = trim($_POST['first_name'] ?? '');
            $secondName = trim($_POST['second_name'] ?? '');
            $thirdName  = trim($_POST['third_name'] ?? '');
            $gender     = trim($_POST['gender'] ?? 'other');
            $phone      = trim($_POST['phone'] ?? '');
            $status     = trim($_POST['status'] ?? 'approved');

            if ($userId > 0 && !empty($firstName) && !empty($secondName) && !empty($phone)) {
                $stmt = $pdo->prepare("UPDATE users SET first_name = :fn, second_name = :sn, third_name = :tn, gender = :gender, phone = :phone, status = :status WHERE id = :id");
                $stmt->execute([
                    'fn'     => $firstName,
                    'sn'     => $secondName,
                    'tn'     => !empty($thirdName) ? $thirdName : null,
                    'gender' => $gender,
                    'phone'  => $phone,
                    'status' => $status,
                    'id'     => $userId
                ]);

                echo json_encode(['status' => 'success', 'message' => 'User details updated successfully!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Please complete all required fields.']);
            }
            exit;
        }

        // 3. Toggle Block / Unblock Access
        if ($action === 'toggle_status') {
            $userId    = (int)($_POST['user_id'] ?? 0);
            $newStatus = trim($_POST['new_status'] ?? '');

            if ($userId > 0 && in_array($newStatus, ['approved', 'blocked', 'pending'])) {
                $stmt = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id");
                $stmt->execute(['status' => $newStatus, 'id' => $userId]);

                $msg = ($newStatus === 'blocked') ? 'User access blocked successfully.' : 'User account unblocked and approved.';
                echo json_encode(['status' => 'success', 'message' => $msg]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid status operation.']);
            }
            exit;
        }

        // 4. Delete User Account Permanently
        if ($action === 'delete_user') {
            $userId = (int)($_POST['user_id'] ?? 0);

            if ($userId > 0) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute(['id' => $userId]);

                echo json_encode(['status' => 'success', 'message' => 'User account permanently removed.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid user ID.']);
            }
            exit;
        }
    }

    // System Metrics
    $totalUsers   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $activeUsers  = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'approved'")->fetchColumn();
    $pendingUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    $blockedUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'blocked'")->fetchColumn();

    // Filters and Pagination
    $search = trim($_GET['search'] ?? '');
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 10;
    $offset = ($page - 1) * $limit;

    $whereClauses = [];
    $params = [];

    if (!empty($search)) {
        $whereClauses[] = "(first_name LIKE :s OR second_name LIKE :s OR third_name LIKE :s OR email LIKE :s OR phone LIKE :s)";
        $params['s'] = "%$search%";
    }

    $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

    // Count Filtered Rows
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users $whereSQL");
    $countStmt->execute($params);
    $totalFiltered = $countStmt->fetchColumn();
    $totalPages = ceil($totalFiltered / $limit);

    // Fetch Filtered Users
    $query = "SELECT * FROM users $whereSQL ORDER BY id DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Grace Mwatate Admin</title>

    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-blue: #0000bd;
            --primary-hover: #00008b;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --sidebar-width: 260px;
            --danger-red: #ef4444;
            --success-green: #10b981;
            --warning-orange: #f59e0b;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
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
            transition: all 0.3s ease;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header p {
            margin: 4px 0 0 0;
            font-size: 14px;
            color: var(--text-muted);
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .metric-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .metric-icon.blue { background: #e0e7ff; color: var(--primary-blue); }
        .metric-icon.green { background: #d1fae5; color: var(--success-green); }
        .metric-icon.orange { background: #fef3c7; color: var(--warning-orange); }
        .metric-icon.red { background: #fee2e2; color: var(--danger-red); }

        .metric-details h4 {
            margin: 0;
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .metric-details span {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-dark);
        }

        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .table-header-bar {
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 16px;
        }

        .search-box {
            position: relative;
            min-width: 320px;
        }

        .search-box input {
            width: 100%;
            padding: 10px 16px 10px 40px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }

        .search-box input:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0,0,189,0.1);
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px;
        }

        .data-table th {
            background: #f8fafc;
            padding: 14px 20px;
            font-weight: 600;
            color: #475569;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        .data-table td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
        }

        .data-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .user-avatar-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            margin-right: 12px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.approved { background: #dcfce7; color: #15803d; }
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.blocked { background: #fee2e2; color: #b91c1c; }

        .action-btns {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-icon {
            width: 34px;
            height: 34px;
            border-radius: 6px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }

        .btn-edit { background: #e0e7ff; color: var(--primary-blue); }
        .btn-edit:hover { background: var(--primary-blue); color: white; }

        .btn-block { background: #fef3c7; color: var(--warning-orange); }
        .btn-block:hover { background: var(--warning-orange); color: white; }

        .btn-unblock { background: #dcfce7; color: var(--success-green); }
        .btn-unblock:hover { background: var(--success-green); color: white; }

        .btn-delete { background: #fee2e2; color: var(--danger-red); }
        .btn-delete:hover { background: var(--danger-red); color: white; }

        .pagination-bar {
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border-color);
        }

        .pagination-links {
            display: flex;
            gap: 6px;
        }

        .page-link {
            padding: 6px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: #475569;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .page-link.active {
            background: var(--primary-blue);
            color: white;
            border-color: var(--primary-blue);
        }

        @media (max-width: 992px) {
            .admin-page-container {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 16px;
            }
            .search-box { min-width: 100%; }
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
            <div>
                <h2><i class="fa-solid fa-users-gear"></i> User Directory</h2>
                <p>Manage system users, update profile information, and handle permissions.</p>
            </div>
        </div>

        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon blue"><i class="fa-solid fa-users"></i></div>
                <div class="metric-details">
                    <h4>Total Registered</h4>
                    <span><?= number_format($totalUsers) ?></span>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon green"><i class="fa-solid fa-user-check"></i></div>
                <div class="metric-details">
                    <h4>Approved Users</h4>
                    <span><?= number_format($activeUsers) ?></span>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon orange"><i class="fa-solid fa-user-clock"></i></div>
                <div class="metric-details">
                    <h4>Pending Approval</h4>
                    <span><?= number_format($pendingUsers) ?></span>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon red"><i class="fa-solid fa-user-slash"></i></div>
                <div class="metric-details">
                    <h4>Blocked Users</h4>
                    <span><?= number_format($blockedUsers) ?></span>
                </div>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header-bar">
                <form method="GET" class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, email, or phone..." onchange="this.form.submit()">
                </form>
                <div>
                    <span style="font-size: 13px; color: var(--text-muted);">
                        Showing <strong><?= count($users) ?></strong> of <strong><?= $totalFiltered ?></strong> users
                    </span>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 60px; text-align: center;">S.No.</th>
                            <th>User Profile</th>
                            <th>Email Address</th>
                            <th>Phone</th>
                            <th>Gender</th>
                            <th>Status</th>
                            <th>Joined Date</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php 
                            $sn = $offset + 1;
                            foreach ($users as $user): 
                                $fullName = trim($user['first_name'] . ' ' . $user['second_name'] . ' ' . ($user['third_name'] ?? ''));
                                $initial = strtoupper(substr($user['first_name'], 0, 1));
                            ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?= $sn++ ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <div class="user-avatar-badge"><?= $initial ?></div>
                                            <div>
                                                <strong style="color: var(--text-dark); display: block;"><?= htmlspecialchars($fullName) ?></strong>
                                                <span style="font-size: 12px; color: var(--text-muted);">ID: #<?= $user['id'] ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= htmlspecialchars($user['phone']) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($user['gender'])) ?></td>
                                    <td>
                                        <span class="status-badge <?= htmlspecialchars($user['status']) ?>">
                                            <?= htmlspecialchars(ucfirst($user['status'])) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                    <td style="text-align: right;">
                                        <div class="action-btns" style="justify-content: flex-end;">
                                            <button class="btn-icon btn-edit" title="Edit Profile Details" onclick="openEditModal(<?= $user['id'] ?>)">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <?php if ($user['status'] === 'blocked'): ?>
                                                <button class="btn-icon btn-unblock" title="Unblock User Access" onclick="toggleBlockStatus(<?= $user['id'] ?>, 'approved')">
                                                    <i class="fa-solid fa-unlock"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-icon btn-block" title="Block Account Access" onclick="toggleBlockStatus(<?= $user['id'] ?>, 'blocked')">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                            <?php endif; ?>

                                            <button class="btn-icon btn-delete" title="Permanently Delete User" onclick="deleteUserAccount(<?= $user['id'] ?>, '<?= htmlspecialchars($fullName) ?>')">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fa-solid fa-users-slash" style="font-size: 32px; display: block; margin-bottom: 10px;"></i>
                                    No user accounts matched your search criteria.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination-bar">
                    <span style="font-size: 13px; color: var(--text-muted);">Page <?= $page ?> of <?= $totalPages ?></span>
                    <div class="pagination-links">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <script>
        // Open Edit Modal via SweetAlert2
        function openEditModal(userId) {
            Swal.fire({
                title: 'Fetching User Details...',
                didOpen: () => { Swal.showLoading(); }
            });

            const formData = new FormData();
            formData.append('action', 'get_user');
            formData.append('user_id', userId);

            fetch('manage_users.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    const u = res.data;
                    Swal.fire({
                        title: 'Edit User Profile',
                        html: `
                            <div style="text-align: left; font-size: 13px; display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
                                <div>
                                    <label style="font-weight: 600; color: #475569;">First Name *</label>
                                    <input type="text" id="swal-fn" class="swal2-input" style="width:100%!important; margin:4px 0!important;" value="${u.first_name}">
                                </div>
                                <div>
                                    <label style="font-weight: 600; color: #475569;">Second Name *</label>
                                    <input type="text" id="swal-sn" class="swal2-input" style="width:100%!important; margin:4px 0!important;" value="${u.second_name}">
                                </div>
                                <div>
                                    <label style="font-weight: 600; color: #475569;">Third Name</label>
                                    <input type="text" id="swal-tn" class="swal2-input" style="width:100%!important; margin:4px 0!important;" value="${u.third_name || ''}">
                                </div>
                                <div>
                                    <label style="font-weight: 600; color: #475569;">Gender *</label>
                                    <select id="swal-gender" class="swal2-input" style="width:100%!important; margin:4px 0!important;">
                                        <option value="male" ${u.gender === 'male' ? 'selected' : ''}>Male</option>
                                        <option value="female" ${u.gender === 'female' ? 'selected' : ''}>Female</option>
                                        <option value="other" ${u.gender === 'other' ? 'selected' : ''}>Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-weight: 600; color: #475569;">Phone Number *</label>
                                    <input type="text" id="swal-phone" class="swal2-input" style="width:100%!important; margin:4px 0!important;" value="${u.phone}">
                                </div>
                                <div>
                                    <label style="font-weight: 600; color: #475569;">Account Status *</label>
                                    <select id="swal-status" class="swal2-input" style="width:100%!important; margin:4px 0!important;">
                                        <option value="approved" ${u.status === 'approved' ? 'selected' : ''}>Approved</option>
                                        <option value="pending" ${u.status === 'pending' ? 'selected' : ''}>Pending</option>
                                        <option value="blocked" ${u.status === 'blocked' ? 'selected' : ''}>Blocked</option>
                                    </select>
                                </div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Save Changes',
                        confirmButtonColor: '#0000bd',
                        cancelButtonColor: '#64748b',
                        focusConfirm: false,
                        preConfirm: () => {
                            const fn = document.getElementById('swal-fn').value.trim();
                            const sn = document.getElementById('swal-sn').value.trim();
                            const phone = document.getElementById('swal-phone').value.trim();

                            if (!fn || !sn || !phone) {
                                Swal.showValidationMessage('Please fill in all required fields (*)');
                                return false;
                            }

                            return {
                                action: 'update_user',
                                user_id: userId,
                                first_name: fn,
                                second_name: sn,
                                third_name: document.getElementById('swal-tn').value.trim(),
                                gender: document.getElementById('swal-gender').value,
                                phone: phone,
                                status: document.getElementById('swal-status').value
                            };
                        }
                    }).then(result => {
                        if (result.isConfirmed) {
                            sendAjaxRequest(result.value);
                        }
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            });
        }

        // Toggle Block / Unblock Status
        function toggleBlockStatus(userId, newStatus) {
            const isBlocking = newStatus === 'blocked';
            Swal.fire({
                title: isBlocking ? 'Block User Access?' : 'Unblock User Access?',
                text: isBlocking ? 'This user will be restricted from accessing the application.' : 'This user will regain normal user access.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: isBlocking ? 'Yes, Block User' : 'Yes, Unblock User',
                confirmButtonColor: isBlocking ? '#f59e0b' : '#10b981',
                cancelButtonColor: '#64748b'
            }).then(result => {
                if (result.isConfirmed) {
                    sendAjaxRequest({ action: 'toggle_status', user_id: userId, new_status: newStatus });
                }
            });
        }

        // Delete User Account
        function deleteUserAccount(userId, userName) {
            Swal.fire({
                title: 'Delete User Account?',
                text: `Are you sure you want to permanently delete "${userName}"? This action cannot be undone.`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete Permanently',
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b'
            }).then(result => {
                if (result.isConfirmed) {
                    sendAjaxRequest({ action: 'delete_user', user_id: userId });
                }
            });
        }

        // Common AJAX Handler
        function sendAjaxRequest(dataObj) {
            const formData = new FormData();
            for (const key in dataObj) {
                formData.append(key, dataObj[key]);
            }

            fetch('manage_users.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'An unexpected error occurred.', 'error'));
        }
    </script>
</body>
</html>