<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Database Connection Integration (Supports PDO or MySQLi)
if (!isset($conn) && !isset($pdo)) {
    @include_once __DIR__ . '/db.php';
    if (!isset($conn) && !isset($pdo)) {
        @include_once __DIR__ . '/db_connect.php';
    }
}

// 2. Automatically Update Presence / Last Activity Timestamp
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['id'] ?? null;

// Helper function to update user active timestamp
function updateUserHeartbeat($id, $pdoConn = null, $mysqliConn = null) {
    if (!$id) return;
    try {
        if (isset($pdoConn)) {
            $upStmt = $pdoConn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            $upStmt->execute([$id]);
        } elseif (isset($mysqliConn)) {
            $upStmt = $mysqliConn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            if ($upStmt) {
                $upStmt->bind_param("i", $id);
                $upStmt->execute();
                $upStmt->close();
            }
        }
    } catch (Exception $e) {}
}

// Instant heartbeat trigger on page load
if ($currentUserId) {
    updateUserHeartbeat($currentUserId, $pdo ?? null, $conn ?? null);
}

// Handle Background Heartbeat AJAX Ping (Keep-Alive Engine)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'user_heartbeat_ping') {
    header('Content-Type: application/json');
    if ($currentUserId) {
        updateUserHeartbeat($currentUserId, $pdo ?? null, $conn ?? null);
        echo json_encode(['status' => 'online', 'timestamp' => date('Y-m-d H:i:s')]);
    } else {
        echo json_encode(['status' => 'offline']);
    }
    exit;
}

// 3. Session Security Check: Kick Out User If Force Logged Out / Status Changed
if ((isset($_SESSION['user_id']) || isset($_SESSION['id'])) && !isset($_SESSION['admin_id'])) {
    $checkId = (int)($currentUserId);
    $userStatus = '';
    
    try {
        if (isset($pdo)) {
            $st = $pdo->prepare("SELECT status FROM users WHERE id = ?");
            $st->execute([$checkId]);
            $userStatus = $st->fetchColumn();
        } elseif (isset($conn)) {
            $st = $conn->prepare("SELECT status FROM users WHERE id = ?");
            if ($st) {
                $st->bind_param("i", $checkId);
                $st->execute();
                $res = $st->get_result();
                if ($r = $res->fetch_assoc()) {
                    $userStatus = $r['status'];
                }
                $st->close();
            }
        }
    } catch (Exception $e) {}

    // If account was blocked or non-approved, terminate session and redirect to index.php
    if ($userStatus === 'blocked' || ($userStatus && $userStatus !== 'approved')) {
        session_unset();
        session_destroy();
        header("Location: index.php?reason=force_logout");
        exit;
    }
}

// 4. Handle AJAX Instant Force Logout Request (Admin Action)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'force_logout_user') {
    header('Content-Type: application/json');
    
    // Authorization check: Only Admin can perform force logouts
    $isAdmin = isset($_SESSION['admin_id']) || ($_SESSION['account_type'] ?? '') === 'admin' || strtolower($_SESSION['user_role'] ?? '') === 'administrator';
    
    if (!$isAdmin) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
        exit;
    }

    $targetUserId = (int)($_POST['target_user_id'] ?? 0);
    if ($targetUserId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid target user ID']);
        exit;
    }

    try {
        // Reset last_activity timestamp and mark status as blocked
        if (isset($pdo)) {
            $fStmt = $pdo->prepare("UPDATE users SET last_activity = '2000-01-01 00:00:00', status = 'blocked' WHERE id = ?");
            $fStmt->execute([$targetUserId]);
        } elseif (isset($conn)) {
            $fStmt = $conn->prepare("UPDATE users SET last_activity = '2000-01-01 00:00:00', status = 'blocked' WHERE id = ?");
            if ($fStmt) {
                $fStmt->bind_param("i", $targetUserId);
                $fStmt->execute();
                $fStmt->close();
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'User logged out and blocked successfully.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// 5. Fetch Active Users Count & Online Users List (Active within 5 minutes)
$onlineUsersList = [];
$onlineUsersCount = 0;

try {
    if (isset($pdo)) {
        $onlineStmt = $pdo->query("SELECT id, first_name, second_name, email, last_activity FROM users WHERE last_activity >= NOW() - INTERVAL 5 MINUTE AND status = 'approved' ORDER BY last_activity DESC");
        $onlineUsersList = $onlineStmt->fetchAll(PDO::FETCH_ASSOC);
        $onlineUsersCount = count($onlineUsersList);
    } elseif (isset($conn)) {
        $resOnline = $conn->query("SELECT id, first_name, second_name, email, last_activity FROM users WHERE last_activity >= NOW() - INTERVAL 5 MINUTE AND status = 'approved' ORDER BY last_activity DESC");
        if ($resOnline) {
            while ($row = $resOnline->fetch_assoc()) {
                $onlineUsersList[] = $row;
            }
            $onlineUsersCount = count($onlineUsersList);
        }
    }
} catch (Exception $e) {
    $onlineUsersCount = 0;
}

// Dynamic Session Identity Resolution
$sessionUserName = $_SESSION['user_name'] 
    ?? $_SESSION['full_name'] 
    ?? (isset($_SESSION['first_name']) ? trim($_SESSION['first_name'] . ' ' . ($_SESSION['last_name'] ?? $_SESSION['second_name'] ?? '')) : null)
    ?? $_SESSION['name'] 
    ?? 'Nicolus Ndege';

$sessionUserRole = $_SESSION['user_role'] ?? (isset($_SESSION['admin_id']) ? 'Administrator' : 'SYSTEM USER');
$isAdminUser = isset($_SESSION['admin_id']) || ($_SESSION['account_type'] ?? '') === 'admin' || strtolower($sessionUserRole) === 'administrator';
?>

<!-- FontAwesome CDN & SweetAlert2 -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- User Top Navigation Bar -->
<header class="user-navbar" id="userNavbar">
    <div class="navbar-left">
        <button class="mobile-toggle-btn" id="sidebarToggle" onclick="toggleSidebarLayout()" aria-label="Toggle Navigation">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="navbar-page-title">
            <h3 class="header-brand-title">GRACE MWATATE CHILDREN'S HOME</h3>
        </div>
    </div>

    <div class="navbar-right">
        <!-- Live Time & Date Display -->
        <div class="header-time-badge" id="liveHeaderClock">
            <i class="fa-regular fa-clock"></i>
            <span id="clockText">--:--:--</span>
        </div>

        <!-- Active Users Online Monitor Dropdown -->
        <div class="nav-icon-container">
            <button class="nav-icon-btn" id="activeUsersBtn" onclick="toggleActiveUsersDropdown(event)" title="Active System Users" aria-expanded="false">
                <i class="fa-solid fa-users-viewfinder"></i>
                <?php if ($onlineUsersCount > 0): ?>
                    <span class="active-online-badge"><?= $onlineUsersCount ?></span>
                <?php endif; ?>
            </button>

            <div class="active-users-dropdown-menu" id="activeUsersDropdown">
                <div class="dropdown-header-bar">
                    <span><i class="fa-solid fa-circle" style="color: #10b981; font-size: 9px; margin-right: 6px;"></i> Active Users</span>
                    <span class="active-count-tag"><?= $onlineUsersCount ?> Online</span>
                </div>
                
                <div class="dropdown-scroll-body">
                    <?php if (!empty($onlineUsersList)): ?>
                        <?php foreach ($onlineUsersList as $onlineUser): 
                            $uName = trim($onlineUser['first_name'] . ' ' . ($onlineUser['second_name'] ?? ''));
                            $isSelf = ((int)$onlineUser['id'] === (int)$currentUserId);
                        ?>
                            <div class="active-user-item-row" id="user-row-<?= $onlineUser['id'] ?>">
                                <div class="active-icon-box">
                                    <i class="fa-solid fa-user-check"></i>
                                </div>
                                <div class="active-user-details">
                                    <div class="active-user-name">
                                        <?= htmlspecialchars($uName) ?>
                                        <?php if ($isSelf): ?>
                                            <span class="you-pill">You</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="active-user-time">Active <?= date('H:i', strtotime($onlineUser['last_activity'])) ?></div>
                                </div>

                                <?php if ($isAdminUser && !$isSelf): ?>
                                    <button class="btn-instant-logout" onclick="instantLogoutUser(<?= $onlineUser['id'] ?>, '<?= htmlspecialchars(addslashes($uName)) ?>')" title="Instant Logout User">
                                        <i class="fa-solid fa-power-off"></i> Logout
                                    </button>
                                <?php else: ?>
                                    <span class="live-dot" title="Active Now"></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-active-state">
                            <i class="fa-solid fa-user-slash"></i>
                            <p>No other users currently active.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- System User Account Info & Dropdown Trigger -->
        <div class="user-profile-wrapper">
            <div class="user-profile-menu" onclick="toggleProfileDropdown(event)">
                <div class="user-profile-info">
                    <span class="user-profile-name"><?= htmlspecialchars($sessionUserName) ?></span>
                    <span class="user-profile-role"><?= htmlspecialchars(strtoupper($sessionUserRole)) ?></span>
                </div>
                <div class="navbar-avatar">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
            </div>

            <!-- Profile Dropdown Menu -->
            <div class="profile-dropdown-menu" id="profileDropdown">
                <div class="dropdown-user-header">
                    <div class="dropdown-user-name"><?= htmlspecialchars($sessionUserName) ?></div>
                    <div class="dropdown-user-role"><?= htmlspecialchars($sessionUserRole) ?></div>
                </div>
                <div class="dropdown-divider"></div>
                <ul class="dropdown-list">
                    <li>
                        <button type="button" class="dropdown-item" onclick="openChangePasswordModal()">
                            <i class="fa-solid fa-key dropdown-icon"></i>
                            <span>Change Password</span>
                        </button>
                    </li>
                    <li>
                        <a href="logout.php" class="dropdown-item logout-item">
                            <i class="fa-solid fa-right-from-bracket dropdown-icon"></i>
                            <span>Log Out</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

    </div>
</header>

<style>
/* Define Sidebar Dimensions */
:root {
    --user-sidebar-width: 260px;
    --user-sidebar-collapsed-width: 70px;
}

/* Navbar Dynamic CSS Layout */
.user-navbar {
    position: fixed;
    top: 0;
    right: 0;
    left: var(--user-sidebar-width);
    height: 64px;
    background-color: var(--sidebar-bg, #0000bd);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    z-index: 999;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

body.sidebar-collapsed .user-navbar {
    left: var(--user-sidebar-collapsed-width);
}

.navbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.mobile-toggle-btn {
    display: flex;
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 20px;
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    transition: background 0.2s ease;
}

.mobile-toggle-btn:hover {
    background: rgba(255, 255, 255, 0.1);
}

.header-brand-title {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: #ffffff;
    text-transform: uppercase;
}

.navbar-right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.header-time-badge {
    background: rgba(255, 255, 255, 0.1);
    padding: 6px 14px;
    border-radius: 20px;
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(255, 255, 255, 0.15);
}

.header-time-badge i {
    color: var(--active-highlight, #dfff00);
}

/* Active Users Icon & Badge Button */
.nav-icon-container {
    position: relative;
}

.nav-icon-btn {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 15px;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
}

.nav-icon-btn:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateY(-1px);
}

.active-online-badge {
    position: absolute;
    top: -3px;
    right: -3px;
    background-color: #10b981;
    color: #ffffff;
    font-size: 10px;
    font-weight: 800;
    min-width: 18px;
    height: 18px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    box-shadow: 0 0 0 2px #0000bd;
}

/* Active Users Dropdown Menu */
.active-users-dropdown-menu {
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    width: 310px;
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    z-index: 1050;
    overflow: hidden;
    animation: fadeInSlide 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.active-users-dropdown-menu.show {
    display: flex;
}

.dropdown-header-bar {
    padding: 12px 16px;
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
}

.active-count-tag {
    font-size: 11px;
    background-color: rgba(16, 185, 129, 0.12);
    color: #10b981;
    padding: 3px 8px;
    border-radius: 12px;
    font-weight: 700;
}

.dropdown-scroll-body {
    max-height: 300px;
    overflow-y: auto;
}

.active-user-item-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.2s;
}

.active-user-item-row:hover {
    background-color: #f8fafc;
}

.active-icon-box {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background-color: rgba(16, 185, 129, 0.12);
    color: #10b981;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.active-user-details {
    flex-grow: 1;
    overflow: hidden;
}

.active-user-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.you-pill {
    font-size: 9px;
    background-color: #2251cc;
    color: #ffffff;
    padding: 1px 5px;
    border-radius: 6px;
    font-weight: 700;
    text-transform: uppercase;
}

.active-user-time {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
}

.live-dot {
    width: 8px;
    height: 8px;
    background-color: #10b981;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
}

.btn-instant-logout {
    background-color: #ef4444;
    color: #ffffff;
    border: none;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 4px;
    transition: background-color 0.2s ease, transform 0.1s ease;
}

.btn-instant-logout:hover {
    background-color: #dc2626;
    transform: scale(1.03);
}

.empty-active-state {
    padding: 24px;
    text-align: center;
    color: #64748b;
}

.empty-active-state i {
    font-size: 24px;
    color: #94a3b8;
    margin-bottom: 6px;
    display: block;
}

.empty-active-state p {
    margin: 0;
    font-size: 12px;
}

/* User Profile & Dropdown Component */
.user-profile-wrapper {
    position: relative;
}

.user-profile-menu {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 6px 10px;
    border-radius: 12px;
    transition: background-color 0.2s ease;
    user-select: none;
}

.user-profile-menu:hover {
    background: rgba(255, 255, 255, 0.1);
}

.user-profile-info {
    display: flex;
    flex-direction: column;
    text-align: right;
}

.user-profile-name {
    font-size: 13px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.2;
}

.user-profile-role {
    font-size: 10px;
    font-weight: 600;
    color: var(--sidebar-text-muted, #a3b8f0);
    letter-spacing: 0.5px;
}

.navbar-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.dropdown-arrow {
    font-size: 11px;
    color: rgba(255, 255, 255, 0.7);
    transition: transform 0.2s ease;
}

.user-profile-wrapper.active .dropdown-arrow {
    transform: rotate(180deg);
}

/* Dropdown Menu Container */
.profile-dropdown-menu {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 220px;
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    z-index: 1000;
    overflow: hidden;
    animation: fadeInSlide 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.profile-dropdown-menu.show {
    display: flex;
}

@keyframes fadeInSlide {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-user-header {
    padding: 14px 16px;
    background: var(--app-bg, #f8fafc);
}

.dropdown-user-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-primary, #0f172a);
}

.dropdown-user-role {
    font-size: 11px;
    color: var(--text-secondary, #64748b);
    margin-top: 2px;
}

.dropdown-divider {
    height: 1px;
    background-color: var(--border-color, #e2e8f0);
}

.dropdown-list {
    list-style: none;
    margin: 0;
    padding: 6px;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.dropdown-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-primary, #334155);
    background: transparent;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    box-sizing: border-box;
    transition: all 0.2s ease;
    text-align: left;
}

.dropdown-item:hover {
    background-color: var(--app-bg, #f1f5f9);
    color: #0000bd;
}

.dropdown-icon {
    font-size: 14px;
    width: 18px;
    text-align: center;
}

.logout-item {
    color: #ef4444;
}

.logout-item:hover {
    background-color: #fef2f2;
    color: #dc2626;
}

/* Modal Password Field Eye Toggle Wrapper */
.swal-pass-field-group {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.swal-pass-input {
    width: 100% !important;
    padding-right: 40px !important;
    margin: 0 !important;
    box-sizing: border-box !important;
}

.swal-toggle-eye {
    position: absolute;
    right: 12px;
    cursor: pointer;
    color: #64748b;
    font-size: 15px;
    user-select: none;
    transition: color 0.2s ease;
}

.swal-toggle-eye:hover {
    color: #0000bd;
}

/* Mobile Responsive Adjustments */
@media (max-width: 992px) {
    .user-navbar, body.sidebar-collapsed .user-navbar {
        left: 0;
        padding: 0 16px;
    }

    .header-brand-title {
        font-size: 13px;
    }

    .user-profile-info {
        display: none;
    }
}
</style>

<script>
// Realtime Live Clock Script
function startLiveClock() {
    const clockEl = document.getElementById('clockText');
    if (!clockEl) return;

    function updateTime() {
        const now = new Date();
        clockEl.textContent = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
    }

    updateTime();
    setInterval(updateTime, 1000);
}

// Background Automatic Presence Heartbeat Engine
function startUserHeartbeat() {
    function sendHeartbeat() {
        const formData = new FormData();
        formData.append('action', 'user_heartbeat_ping');

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        }).catch(err => console.debug("Heartbeat ping failure:", err));
    }

    // Ping every 30 seconds to maintain online status seamlessly
    setInterval(sendHeartbeat, 30000);
}

// Unified Sidebar & Navbar Toggle Function
function toggleSidebarLayout() {
    const sidebar = document.getElementById('userSidebar');
    const body = document.body;

    if (window.innerWidth <= 992) {
        if (sidebar) sidebar.classList.toggle('mobile-open');
    } else {
        body.classList.toggle('sidebar-collapsed');
        if (sidebar) sidebar.classList.toggle('collapsed');
        
        const isCollapsed = body.classList.contains('sidebar-collapsed');
        localStorage.setItem('sidebar_state', isCollapsed ? 'collapsed' : 'expanded');
    }
}

// Restore saved sidebar toggle state on page load
function restoreSidebarState() {
    if (window.innerWidth > 992) {
        const savedState = localStorage.getItem('sidebar_state');
        const sidebar = document.getElementById('userSidebar');
        if (savedState === 'collapsed') {
            document.body.classList.add('sidebar-collapsed');
            if (sidebar) sidebar.classList.add('collapsed');
        }
    }
}

// Toggle Active Users Dropdown
function toggleActiveUsersDropdown(event) {
    event.stopPropagation();
    const dropdown = document.getElementById('activeUsersDropdown');
    const profileDropdown = document.getElementById('profileDropdown');
    
    if (profileDropdown) profileDropdown.classList.remove('show');
    if (dropdown) dropdown.classList.toggle('show');
}

// Toggle Profile Dropdown
function toggleProfileDropdown(event) {
    event.stopPropagation();
    const wrapper = event.currentTarget.closest('.user-profile-wrapper');
    const dropdown = document.getElementById('profileDropdown');
    const activeUsersDropdown = document.getElementById('activeUsersDropdown');
    
    if (activeUsersDropdown) activeUsersDropdown.classList.remove('show');
    if (wrapper) wrapper.classList.toggle('active');
    if (dropdown) dropdown.classList.toggle('show');
}

// Close Dropdowns when clicking anywhere outside
document.addEventListener('click', function(event) {
    const wrapper = document.querySelector('.user-profile-wrapper');
    const profileDropdown = document.getElementById('profileDropdown');
    const activeUsersDropdown = document.getElementById('activeUsersDropdown');
    const activeUsersBtn = document.getElementById('activeUsersBtn');
    
    if (wrapper && profileDropdown && !wrapper.contains(event.target)) {
        wrapper.classList.remove('active');
        profileDropdown.classList.remove('show');
    }
    
    if (activeUsersDropdown && !activeUsersDropdown.contains(event.target) && activeUsersBtn && !activeUsersBtn.contains(event.target)) {
        activeUsersDropdown.classList.remove('show');
    }
});

// Admin Instant User Logout Action
function instantLogoutUser(userId, userName) {
    if (typeof Swal === 'undefined') {
        if (!confirm(`Are you sure you want to force logout ${userName}?`)) return;
    } else {
        Swal.fire({
            title: 'Force Logout User?',
            text: `This will immediately terminate ${userName}'s active session and block access.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-power-off"></i> Force Logout',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                executeForceLogout(userId, userName);
            }
        });
        return;
    }

    executeForceLogout(userId, userName);
}

function executeForceLogout(userId, userName) {
    const formData = new FormData();
    formData.append('action', 'force_logout_user');
    formData.append('target_user_id', userId);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            const userRow = document.getElementById(`user-row-${userId}`);
            if (userRow) userRow.remove();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'User Disconnected',
                    text: `${userName} has been successfully logged out.`,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => location.reload());
            } else {
                alert(`${userName} has been successfully logged out.`);
                location.reload();
            }
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', data.message || 'Failed to logout user.', 'error');
            } else {
                alert(data.message || 'Failed to logout user.');
            }
        }
    })
    .catch(err => {
        console.error('Instant Logout Error:', err);
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Server communication failure.', 'error');
        }
    });
}

// Eye Icon Show/Hide Password Toggle
function toggleModalPasswordVisibility(inputId, iconEl) {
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

// Open Change Password Modal
function openChangePasswordModal() {
    const dropdown = document.getElementById('profileDropdown');
    if (dropdown) dropdown.classList.remove('show');

    if (typeof Swal === 'undefined') {
        alert("SweetAlert2 is required to process password changes.");
        return;
    }

    Swal.fire({
        title: 'Change Password',
        html: `
            <div style="text-align: left; font-size: 13px; display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Current Password</label>
                    <div class="swal-pass-field-group">
                        <input type="password" id="swal-curr-pass" class="swal2-input swal-pass-input" placeholder="Enter current password">
                        <i class="fa-solid fa-eye swal-toggle-eye" onclick="toggleModalPasswordVisibility('swal-curr-pass', this)"></i>
                    </div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">New Password</label>
                    <div class="swal-pass-field-group">
                        <input type="password" id="swal-new-pass" class="swal2-input swal-pass-input" placeholder="Enter new password">
                        <i class="fa-solid fa-eye swal-toggle-eye" onclick="toggleModalPasswordVisibility('swal-new-pass', this)"></i>
                    </div>
                </div>
                <div>
                    <label style="font-weight: 600; color: #334155; margin-bottom: 4px; display: block;">Confirm New Password</label>
                    <div class="swal-pass-field-group">
                        <input type="password" id="swal-confirm-pass" class="swal2-input swal-pass-input" placeholder="Confirm new password">
                        <i class="fa-solid fa-eye swal-toggle-eye" onclick="toggleModalPasswordVisibility('swal-confirm-pass', this)"></i>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Update Password',
        confirmButtonColor: '#0000bd',
        cancelButtonColor: '#64748b',
        focusConfirm: false,
        preConfirm: () => {
            const currentPass = document.getElementById('swal-curr-pass').value;
            const newPass = document.getElementById('swal-new-pass').value;
            const confirmPass = document.getElementById('swal-confirm-pass').value;

            if (!currentPass || !newPass || !confirmPass) {
                Swal.showValidationMessage('Please fill in all fields');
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

            fetch('change_password_process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(result.value)
            })
            .then(async response => {
                const data = await response.json();
                return data;
            })
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message || 'Password updated successfully!',
                        confirmButtonColor: '#0000bd'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: data.message || 'Unable to update password.',
                        confirmButtonColor: '#0000bd'
                    });
                }
            })
            .catch(err => {
                console.error("Password update error:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to reach change_password_process.php. Make sure the file exists in the root directory.',
                    confirmButtonColor: '#0000bd'
                });
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    startLiveClock();
    restoreSidebarState();
    startUserHeartbeat();
});
</script>