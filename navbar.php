<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Database Connection (Supports PDO $pdo or MySQLi $conn)
if (!isset($conn) && !isset($pdo)) {
    @include_once __DIR__ . '/db.php';
    if (!isset($conn) && !isset($pdo)) {
        @include_once __DIR__ . '/db_connect.php';
    }
}

// 2. Auto-Update Last Activity Timestamp for Presence Tracking
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
if ($currentUserId) {
    try {
        if (isset($pdo)) {
            $upStmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            $upStmt->execute([$currentUserId]);
        } elseif (isset($conn)) {
            $upStmt = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            if ($upStmt) {
                $upStmt->bind_param("i", $currentUserId);
                $upStmt->execute();
                $upStmt->close();
            }
        }
    } catch (Exception $e) {}
}

// 3. Fetch Pending Approvals Count & Live Online Office Users
$pendingApprovalsCount = 0;
$onlineUsersList = [];
$onlineUsersCount = 0;

try {
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'");
        $pendingApprovalsCount = (int)$stmt->fetchColumn();

        $onlineStmt = $pdo->query("SELECT id, first_name, second_name, email, last_activity FROM users WHERE last_activity >= NOW() - INTERVAL 5 MINUTE AND status = 'approved' ORDER BY last_activity DESC");
        $onlineUsersList = $onlineStmt->fetchAll(PDO::FETCH_ASSOC);
        $onlineUsersCount = count($onlineUsersList);
    } elseif (isset($conn)) {
        $res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE status = 'pending'");
        if ($res && $row = $res->fetch_assoc()) {
            $pendingApprovalsCount = (int)$row['total'];
        }

        $resOnline = $conn->query("SELECT id, first_name, second_name, email, last_activity FROM users WHERE last_activity >= NOW() - INTERVAL 5 MINUTE AND status = 'approved' ORDER BY last_activity DESC");
        if ($resOnline) {
            while ($row = $resOnline->fetch_assoc()) {
                $onlineUsersList[] = $row;
            }
            $onlineUsersCount = count($onlineUsersList);
        }
    }
} catch (Exception $e) {
    $pendingApprovalsCount = 0;
}

// 4. Determine Time-Based Greeting
$hour = (int)date('H');
if ($hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour < 17) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}

// 5. Resolve Display Name & Role
$displayName = 'Admin';
$userRole = 'Administrator';
$userEmail = $_SESSION['admin_email'] ?? $_SESSION['user_email'] ?? 'User Account';

if (isset($_SESSION['admin_id']) || isset($_SESSION['admin_email']) || ($_SESSION['account_type'] ?? '') === 'admin') {
    $displayName = 'Admin';
    $userRole = 'Administrator';
} elseif (isset($_SESSION['user_first_name'])) {
    $displayName = $_SESSION['user_first_name'];
    $userRole = 'User';
} elseif (isset($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT first_name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $firstName = $stmt->fetchColumn();
            if ($firstName) {
                $displayName = $firstName;
            }
        } catch (Exception $e) {}
    } elseif (isset($conn)) {
        $stmt = $conn->prepare("SELECT first_name FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $displayName = $row['first_name'];
            }
            $stmt->close();
        }
    }
    $userRole = 'User';
}
?>

<!-- FontAwesome & SweetAlert2 Auto-Loader for Navbar Popup -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
/* Fixed Top Navbar */
.admin-navbar {
    position: fixed;
    top: 0;
    right: 0;
    left: 260px;
    height: 70px;
    background-color: var(--navbar-bg, #ffffff);
    border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
    padding: 0 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    z-index: 1030;
    box-sizing: border-box;
    transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s ease, border-color 0.3s ease;
}

/* Sync with Collapsed Sidebar */
body:has(.admin-sidebar.collapsed) .admin-navbar,
.admin-navbar.collapsed-nav {
    left: 80px;
}

.navbar-brand-title {
    color: var(--navbar-text, #0f172a);
    font-size: 17px;
    font-weight: 700;
    letter-spacing: 0.3px;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.navbar-right-section {
    display: flex;
    align-items: center;
    gap: 16px;
}

/* Time Greeting & Online Badge */
.user-greeting-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
    background-color: var(--sidebar-hover-bg, #f1f5f9);
    padding: 6px 14px;
    border-radius: 20px;
    border: 1px solid var(--sidebar-border, #e2e8f0);
}

.online-dot {
    width: 9px;
    height: 9px;
    background-color: #10b981;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
    animation: pulse-online 2s infinite;
}

@keyframes pulse-online {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
    70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.greeting-text {
    font-size: 13px;
    font-weight: 600;
    color: var(--navbar-text, #0f172a);
}

/* Icon Buttons & Badges */
.nav-icon-container {
    position: relative;
}

.nav-icon-btn {
    background-color: var(--sidebar-hover-bg, #f1f5f9);
    border: 1px solid var(--sidebar-border, #e2e8f0);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--card-text, #0f172a);
    font-size: 16px;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
}

.nav-icon-btn:hover {
    background-color: var(--sidebar-border, #e2e8f0);
    color: #2251cc;
}

.nav-badge {
    position: absolute;
    top: -3px;
    right: -3px;
    background-color: #ef4444;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    box-shadow: 0 0 0 2px var(--navbar-bg, #ffffff);
}

.nav-badge.green {
    background-color: #10b981;
}

/* Dropdown Menus */
.nav-dropdown-menu {
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    background-color: var(--card-bg, #ffffff);
    border: 1px solid var(--sidebar-border, #e2e8f0);
    border-radius: 14px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
    display: none;
    flex-direction: column;
    z-index: 1050;
    overflow: hidden;
    width: 300px;
}

.nav-dropdown-menu.show {
    display: flex;
}

.dropdown-header-bar {
    padding: 12px 16px;
    background-color: var(--sidebar-hover-bg, #f8fafc);
    border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 700;
    color: var(--card-text, #0f172a);
}

.dropdown-scroll-body {
    max-height: 280px;
    overflow-y: auto;
}

.dropdown-item-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    text-decoration: none;
    color: var(--card-text, #0f172a);
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.2s;
}

.dropdown-item-row:hover {
    background-color: var(--sidebar-hover-bg, #f1f5f9);
}

.dropdown-icon-box {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background-color: rgba(245, 158, 11, 0.12);
    color: #f59e0b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.dropdown-icon-box.green {
    background-color: rgba(16, 185, 129, 0.12);
    color: #10b981;
}

.item-title-text {
    font-weight: 600;
    font-size: 13px;
    line-height: 1.2;
}

.item-sub-text {
    font-size: 11px;
    color: var(--sidebar-color, #64748b);
    margin-top: 2px;
}

/* Profile Dropdown Specific */
.profile-menu {
    width: 220px;
    padding: 8px 0;
}

.profile-btn {
    background: transparent;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    padding: 2px;
    border-radius: 50%;
    transition: transform 0.2s;
}

.profile-btn:hover {
    transform: scale(1.05);
}

.svg-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #2251cc;
    fill: #ffffff;
    padding: 7px;
    box-sizing: border-box;
    box-shadow: 0 2px 8px rgba(34, 81, 204, 0.25);
}

.menu-user-header {
    padding: 10px 16px;
    border-bottom: 1px solid var(--sidebar-border, #e2e8f0);
    margin-bottom: 4px;
}

.menu-user-header .user-role {
    font-size: 11px;
    text-transform: uppercase;
    color: #2251cc;
    font-weight: 700;
}

.menu-user-header .user-email {
    font-size: 13px;
    color: var(--card-text, #0f172a);
    font-weight: 600;
    word-break: break-all;
}

.menu-link-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    color: var(--card-text, #0f172a);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.2s;
}

.menu-link-item:hover {
    background-color: var(--sidebar-hover-bg, #f1f5f9);
}

.menu-link-item.logout {
    color: #ef4444;
}

.menu-link-item.logout:hover {
    background-color: rgba(239, 68, 68, 0.08);
    color: #dc2626;
}

@media (max-width: 992px) {
    .admin-navbar {
        left: 0 !important;
        padding: 0 16px;
    }
    .greeting-text {
        font-size: 12px;
    }
}
</style>

<header class="admin-navbar" id="adminNavbar">
    <!-- Navbar Title -->
    <h1 class="navbar-brand-title">
        <i class="fa-solid fa-house-chimney-medical" style="color: #2251cc;"></i>
        <span>GRACE MWATATE CHILDREN'S HOME</span>
    </h1>

    <!-- Right Side Section -->
    <div class="navbar-right-section">
        <!-- Dynamic Greeting & Status -->
        <div class="user-greeting-wrapper">
            <span class="online-dot" title="Online Status"></span>
            <span class="greeting-text"><?= htmlspecialchars($greeting . ', ' . $displayName) ?></span>
        </div>

        <!-- Office Presence Monitor Dropdown -->
        <div class="nav-icon-container">
            <button class="nav-icon-btn" id="officePresenceBtn" title="Online Office Monitor" aria-expanded="false">
                <i class="fa-solid fa-users-viewfinder"></i>
                <?php if ($onlineUsersCount > 0): ?>
                    <span class="nav-badge green"><?= $onlineUsersCount ?></span>
                <?php endif; ?>
            </button>

            <div class="nav-dropdown-menu" id="officePresenceMenu">
                <div class="dropdown-header-bar">
                    <span><i class="fa-solid fa-signal" style="color: #10b981; margin-right: 6px;"></i> Active Office Staff</span>
                    <span style="color: #10b981;"><?= $onlineUsersCount ?> Online</span>
                </div>
                
                <div class="dropdown-scroll-body">
                    <?php if (!empty($onlineUsersList)): ?>
                        <?php foreach ($onlineUsersList as $onlineUser): 
                            $fullName = trim($onlineUser['first_name'] . ' ' . ($onlineUser['second_name'] ?? ''));
                        ?>
                            <div class="dropdown-item-row">
                                <div class="dropdown-icon-box green">
                                    <i class="fa-solid fa-user-check"></i>
                                </div>
                                <div style="flex-grow: 1; overflow: hidden;">
                                    <div class="item-title-text" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($fullName) ?></div>
                                    <div class="item-sub-text">Active <?= date('H:i', strtotime($onlineUser['last_activity'])) ?></div>
                                </div>
                                <span class="online-dot" title="Online Now"></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding: 20px; text-align: center; font-size: 13px; color: #64748b;">
                            <i class="fa-solid fa-user-slash" style="font-size: 24px; display: block; margin-bottom: 6px; color: #94a3b8;"></i>
                            No other users currently active.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pending Approvals Notification Bell -->
        <div class="nav-icon-container">
            <button class="nav-icon-btn" id="notifBellBtn" title="Account Approvals" aria-expanded="false">
                <i class="fa-regular fa-bell"></i>
                <?php if ($pendingApprovalsCount > 0): ?>
                    <span class="nav-badge"><?= $pendingApprovalsCount ?></span>
                <?php endif; ?>
            </button>

            <div class="nav-dropdown-menu" id="notifMenu">
                <div class="dropdown-header-bar">
                    <span>Notifications</span>
                    <span style="color: #2251cc;"><?= $pendingApprovalsCount ?> Pending</span>
                </div>
                
                <div class="dropdown-scroll-body">
                    <?php if ($pendingApprovalsCount > 0): ?>
                        <a href="user_approvals.php" class="dropdown-item-row" style="border: none;">
                            <div class="dropdown-icon-box">
                                <i class="fa-solid fa-user-clock"></i>
                            </div>
                            <div>
                                <div class="item-title-text">New Registration Requests</div>
                                <div class="item-sub-text"><?= $pendingApprovalsCount ?> account<?= $pendingApprovalsCount > 1 ? 's' : '' ?> awaiting approval</div>
                            </div>
                        </a>
                    <?php else: ?>
                        <div style="padding: 20px; text-align: center; font-size: 13px; color: #64748b;">
                            <i class="fa-regular fa-circle-check" style="color: #10b981; font-size: 20px; display: block; margin-bottom: 6px;"></i>
                            No pending account requests.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Profile Avatar & Dropdown -->
        <div class="nav-icon-container">
            <button class="profile-btn" id="profileDropdownBtn" aria-expanded="false" title="Account Menu">
                <svg class="svg-avatar" viewBox="0 0 24 24">
                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                </svg>
            </button>

            <div class="nav-dropdown-menu profile-menu" id="profileMenu">
                <div class="menu-user-header">
                    <div class="user-role"><?= htmlspecialchars($userRole) ?></div>
                    <div class="user-email"><?= htmlspecialchars($userEmail) ?></div>
                </div>
                
                <a href="javascript:void(0)" class="menu-link-item" onclick="openAdminChangePasswordModal()">
                    <i class="fa-solid fa-key"></i>
                    Change Password
                </a>
                
                <a href="logout.php" class="menu-link-item logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>

<script>
// Password field eye toggle helper function
function toggleAdminModalPassVisibility(inputId, iconEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        iconEl.classList.remove('fa-eye');
        iconEl.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        iconEl.classList.remove('fa-eye-slash');
        iconEl.classList.add('fa-eye');
    }
}

// Trigger Change Password SweetAlert Popup Card
function openAdminChangePasswordModal() {
    if (typeof Swal === 'undefined') {
        alert("SweetAlert2 library is loading... please try again.");
        return;
    }

    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu) profileMenu.classList.remove('show');

    Swal.fire({
        title: '<i class="fa-solid fa-lock" style="color:#2251cc; margin-right:8px;"></i> Change Admin Password',
        html: `
            <div style="text-align: left; font-size: 13px; display: flex; flex-direction: column; gap: 12px; margin-top: 15px;">
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Current Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="admin-curr-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important; font-size:14px;" placeholder="Enter current password">
                        <i class="fa-solid fa-eye" onclick="toggleAdminModalPassVisibility('admin-curr-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                    </div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">New Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="admin-new-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important; font-size:14px;" placeholder="Enter new password">
                        <i class="fa-solid fa-eye" onclick="toggleAdminModalPassVisibility('admin-new-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                    </div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Confirm New Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="admin-confirm-pass" class="swal2-input" style="width:100%!important; margin:0!important; padding-right:40px!important; font-size:14px;" placeholder="Confirm new password">
                        <i class="fa-solid fa-eye" onclick="toggleAdminModalPassVisibility('admin-confirm-pass', this)" style="position:absolute; right:12px; cursor:pointer; color:#64748b;"></i>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '<i class="fa-solid fa-floppy-disk"></i> Update Password',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#2251cc',
        cancelButtonColor: '#64748b',
        focusConfirm: false,
        preConfirm: () => {
            const currentPass = document.getElementById('admin-curr-pass').value;
            const newPass = document.getElementById('admin-new-pass').value;
            const confirmPass = document.getElementById('admin-confirm-pass').value;

            if (!currentPass || !newPass || !confirmPass) {
                Swal.showValidationMessage('All password fields are required');
                return false;
            }
            if (newPass.length < 6) {
                Swal.showValidationMessage('New password must be at least 6 characters long');
                return false;
            }
            if (newPass !== confirmPass) {
                Swal.showValidationMessage('New passwords do not match');
                return false;
            }
            return { currentPass: currentPass, newPass: newPass };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            
            fetch('adminchange_password_process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(result.value)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Password updated successfully.',
                        confirmButtonColor: '#2251cc'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: data.message || 'Incorrect current password or process failed.',
                        confirmButtonColor: '#2251cc'
                    });
                }
            })
            .catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to communicate with the server.',
                    confirmButtonColor: '#2251cc'
                });
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const officeBtn = document.getElementById('officePresenceBtn');
    const officeMenu = document.getElementById('officePresenceMenu');
    const notifBtn = document.getElementById('notifBellBtn');
    const notifMenu = document.getElementById('notifMenu');
    const profileBtn = document.getElementById('profileDropdownBtn');
    const profileMenu = document.getElementById('profileMenu');
    const navbar = document.getElementById('adminNavbar');
    const sidebar = document.getElementById('adminSidebar');

    // Toggle Office Presence Menu
    if (officeBtn && officeMenu) {
        officeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (notifMenu) notifMenu.classList.remove('show');
            if (profileMenu) profileMenu.classList.remove('show');
            officeMenu.classList.toggle('show');
        });
    }

    // Toggle Notification Menu
    if (notifBtn && notifMenu) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (officeMenu) officeMenu.classList.remove('show');
            if (profileMenu) profileMenu.classList.remove('show');
            notifMenu.classList.toggle('show');
        });
    }

    // Toggle Profile Menu
    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (officeMenu) officeMenu.classList.remove('show');
            if (notifMenu) notifMenu.classList.remove('show');
            profileMenu.classList.toggle('show');
        });
    }

    // Close Dropdowns on Click Outside
    document.addEventListener('click', (e) => {
        if (officeMenu && !officeMenu.contains(e.target) && !officeBtn.contains(e.target)) {
            officeMenu.classList.remove('show');
        }
        if (notifMenu && !notifMenu.contains(e.target) && !notifBtn.contains(e.target)) {
            notifMenu.classList.remove('show');
        }
        if (profileMenu && !profileMenu.contains(e.target) && !profileBtn.contains(e.target)) {
            profileMenu.classList.remove('show');
        }
    });

    // Sync navbar offset with collapsed sidebar
    function syncNavbarOffset() {
        if (sidebar && navbar) {
            if (sidebar.classList.contains('collapsed')) {
                navbar.classList.add('collapsed-nav');
            } else {
                navbar.classList.remove('collapsed-nav');
            }
        }
    }

    syncNavbarOffset();

    const sidebarToggleBtn = document.getElementById('sidebarToggle');
    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', () => {
            setTimeout(syncNavbarOffset, 10);
        });
    }
});
</script>