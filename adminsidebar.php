<?php
// Ensure session is started if not already
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page script name for active highlight
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch Pending Approvals Count from `users` table
$pendingCount = 0;
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
    try {
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'");
            $pendingCount = (int) $stmt->fetchColumn();
        }
    } catch (PDOException $e) {
        $pendingCount = 0;
    }
}
?>

<!-- Include Offline Handler Logic -->
<?php 
if (file_exists(__DIR__ . '/offlinenotice.php')) {
    include_once __DIR__ . '/offlinenotice.php'; 
}
?>

<!-- Font Awesome 6 & Google Fonts -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --sidebar-bg: #ffffff;
    --sidebar-color: #64748b;
    --sidebar-active-bg: #2251cc;
    --sidebar-active-color: #ffffff;
    --sidebar-hover-bg: #f1f5f9;
    --sidebar-hover-color: #0f172a;
    --sidebar-border: #e2e8f0;
    --brand-text-color: #0f172a;
    --navbar-bg: #ffffff;
    --navbar-text: #0f172a;
    --card-bg: #ffffff;
    --card-text: #0f172a;
    --body-bg: #f8fafc;

    /* Vibrant 3D Cartoon Palette */
    --anime-blue: #3b82f6;
    --anime-purple: #8b5cf6;
    --anime-pink: #ec4899;
    --anime-yellow: #f59e0b;
    --anime-dark: #0f172a;
}

[data-theme="dark"] {
    --sidebar-bg: #0f172a;
    --sidebar-color: #94a3b8;
    --sidebar-active-bg: #2251cc;
    --sidebar-active-color: #ffffff;
    --sidebar-hover-bg: #1e293b;
    --sidebar-hover-color: #f8fafc;
    --sidebar-border: #1e293b;
    --brand-text-color: #ffffff;
    --navbar-bg: #0f172a;
    --navbar-text: #f8fafc;
    --card-bg: #1e293b;
    --card-text: #f8fafc;
    --body-bg: #0b0f19;
}

body {
    font-family: 'Inter', sans-serif;
    background-color: var(--body-bg);
    color: var(--card-text);
    transition: background-color 0.3s ease, color 0.3s ease;
    margin: 0;
    padding: 0;
}

/* Fixed Full-Height Sidebar */
.admin-sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background-color: var(--sidebar-bg);
    border-right: 1px solid var(--sidebar-border);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px 14px;
    box-sizing: border-box;
    z-index: 1040;
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s ease, border-color 0.3s ease;
}

/* Collapsed Sidebar State */
.admin-sidebar.collapsed {
    width: 80px;
}

.admin-sidebar.collapsed .brand-text,
.admin-sidebar.collapsed .link-text,
.admin-sidebar.collapsed .section-header,
.admin-sidebar.collapsed .nav-badge-count {
    display: none !important;
}

.admin-sidebar.collapsed .sidebar-brand {
    justify-content: center;
    padding: 0;
}

.admin-sidebar.collapsed .nav-link,
.admin-sidebar.collapsed .theme-toggle-btn,
.admin-sidebar.collapsed .logout-btn {
    justify-content: center;
    padding: 12px;
}

/* Header & Brand */
.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--sidebar-border);
    margin-bottom: 15px;
}

.sidebar-header-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: var(--brand-text-color);
    font-weight: 700;
    font-size: 16px;
}

.brand-logo {
    width: 38px;
    height: 38px;
    background: linear-gradient(135deg, #2251cc, #4f46e5);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 18px;
    flex-shrink: 0;
}

/* Interactive Bell Notification */
.notif-bell-btn {
    position: relative;
    background: transparent;
    border: none;
    color: var(--sidebar-color);
    font-size: 16px;
    cursor: pointer;
    padding: 6px 8px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.2s ease;
}

.notif-bell-btn:hover {
    background-color: var(--sidebar-hover-bg);
    color: var(--sidebar-hover-color);
}

.notif-badge-pill {
    position: absolute;
    top: 2px;
    right: 2px;
    background-color: #ef4444;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    min-width: 17px;
    height: 17px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    box-shadow: 0 2px 5px rgba(239, 68, 68, 0.4);
    animation: pulseRing 2s infinite;
}

@keyframes pulseRing {
    0% { transform: scale(1); }
    50% { transform: scale(1.15); }
    100% { transform: scale(1); }
}

.toggle-sidebar-btn {
    background: transparent;
    border: none;
    color: var(--sidebar-color);
    font-size: 16px;
    cursor: pointer;
    padding: 6px;
    border-radius: 8px;
    transition: all 0.2s;
}

.toggle-sidebar-btn:hover {
    background-color: var(--sidebar-hover-bg);
    color: var(--sidebar-hover-color);
}

/* Navigation Links */
.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex-grow: 1;
    overflow-y: auto;
}

.section-header {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #94a3b8;
    margin: 14px 0 6px 12px;
    font-weight: 700;
}

.nav-item {
    width: 100%;
}

.nav-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 14px;
    color: var(--sidebar-color);
    text-decoration: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.nav-link-content {
    display: flex;
    align-items: center;
    gap: 14px;
}

.nav-link i {
    font-size: 18px;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

.nav-link:hover {
    background-color: var(--sidebar-hover-bg);
    color: var(--sidebar-hover-color);
}

.nav-link.active {
    background-color: var(--sidebar-active-bg);
    color: var(--sidebar-active-color);
    box-shadow: 0 4px 12px rgba(34, 81, 204, 0.25);
}

.nav-badge-count {
    background: #ef4444;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 12px;
    line-height: 1.2;
}

.nav-link.active .nav-badge-count {
    background: #ffffff;
    color: #2251cc;
}

/* Footer Section */
.sidebar-footer {
    padding-top: 15px;
    border-top: 1px solid var(--sidebar-border);
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.theme-toggle-btn {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    background-color: var(--sidebar-hover-bg);
    border: 1px solid var(--sidebar-border);
    border-radius: 10px;
    color: var(--sidebar-hover-color);
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
}

.logout-btn {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    background-color: rgba(239, 68, 68, 0.08);
    border: 1px solid rgba(239, 68, 68, 0.15);
    border-radius: 10px;
    color: #ef4444;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    box-sizing: border-box;
    transition: all 0.2s;
}

.logout-btn:hover {
    background-color: #ef4444;
    color: #ffffff;
}

.logout-btn i {
    font-size: 16px;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

/* Layout Wrapper Adjustment for Main Pages */
.admin-main-wrapper {
    margin-left: 260px;
    padding: 20px 24px;
    transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.admin-main-wrapper.expanded {
    margin-left: 80px;
}

@media (max-width: 992px) {
    .admin-sidebar {
        transform: translateX(-100%);
    }
    .admin-sidebar.mobile-open {
        transform: translateX(0);
    }
    .admin-main-wrapper, .admin-main-wrapper.expanded {
        margin-left: 0;
        padding: 16px;
    }
}

/* 3D CARTOON PAGE TRANSITION LOADER */
#anime-loader-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.78);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 999999;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

#anime-loader-overlay.active {
    opacity: 1;
    pointer-events: all;
}

.anime-loader-card {
    background: #ffffff;
    border: 4px solid var(--anime-dark);
    border-radius: 24px;
    padding: 34px 44px;
    box-shadow: 8px 8px 0px var(--anime-dark);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    transform: scale(0.85) translateY(10px);
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
}

#anime-loader-overlay.active .anime-loader-card {
    transform: scale(1) translateY(0);
}

.anime-spinner-3d {
    width: 86px;
    height: 86px;
    position: relative;
    perspective: 800px;
}

.anime-sphere {
    width: 100%;
    height: 100%;
    position: absolute;
    transform-style: preserve-3d;
    animation: animeRotate 1.1s infinite linear;
}

.anime-ring {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 6px solid transparent;
    box-sizing: border-box;
}

.anime-ring:nth-child(1) {
    border-top-color: var(--anime-pink);
    border-bottom-color: var(--anime-pink);
    transform: rotateX(35deg) rotateY(55deg);
    filter: drop-shadow(2px 3px 0px var(--anime-dark));
}

.anime-ring:nth-child(2) {
    border-left-color: var(--anime-blue);
    border-right-color: var(--anime-blue);
    transform: rotateX(65deg) rotateY(155deg);
    filter: drop-shadow(-2px 3px 0px var(--anime-dark));
}

.anime-ring:nth-child(3) {
    border-top-color: var(--anime-purple);
    border-right-color: var(--anime-purple);
    transform: rotateX(115deg) rotateY(25deg);
    filter: drop-shadow(0px 3px 0px var(--anime-dark));
}

.anime-core {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 24px;
    height: 24px;
    background: var(--anime-yellow);
    border: 3px solid var(--anime-dark);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    box-shadow: 2px 2px 0px var(--anime-dark);
    animation: animePulse 0.5s infinite alternate cubic-bezier(0.4, 0, 0.6, 1);
}

.anime-loader-title {
    font-family: 'Fredoka', cursive, sans-serif;
    font-size: 19px;
    color: var(--anime-dark);
    letter-spacing: 0.5px;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 6px;
}

.anime-dots span {
    animation: animeBlink 1.2s infinite repeating-linear;
    opacity: 0;
}

.anime-dots span:nth-child(1) { animation-delay: 0s; }
.anime-dots span:nth-child(2) { animation-delay: 0.2s; }
.anime-dots span:nth-child(3) { animation-delay: 0.4s; }

@keyframes animeRotate {
    0% { transform: rotateX(0deg) rotateY(0deg) rotateZ(0deg); }
    100% { transform: rotateX(360deg) rotateY(180deg) rotateZ(360deg); }
}

@keyframes animePulse {
    0% { transform: translate(-50%, -50%) scale(0.8); }
    100% { transform: translate(-50%, -50%) scale(1.2); }
}

@keyframes animeBlink {
    0%, 100% { opacity: 0; }
    50% { opacity: 1; }
}
</style>

<!-- 3D Cartoon Navigation Spinner Overlay -->
<div id="anime-loader-overlay" aria-hidden="true">
    <div class="anime-loader-card">
        <div class="anime-spinner-3d">
            <div class="anime-sphere">
                <div class="anime-ring"></div>
                <div class="anime-ring"></div>
                <div class="anime-ring"></div>
            </div>
            <div class="anime-core"></div>
        </div>
        <h4 class="anime-loader-title">
            Opening Page<span class="anime-dots"><span>.</span><span>.</span><span>.</span></span>
        </h4>
    </div>
</div>

<aside class="admin-sidebar" id="adminSidebar">
    <div>
        <!-- Sidebar Brand & Header Controls -->
        <div class="sidebar-header">
            <a href="admindashboard.php" class="sidebar-brand">
                <div class="brand-logo">
                    <i class="fa-solid fa-hands-holding-child"></i>
                </div>
                <span class="brand-text">Grace Home</span>
            </a>
            <div class="sidebar-header-controls">
                <!-- Interactive Bell Notification Icon -->
                <a href="user_approvals.php" class="notif-bell-btn" title="<?= $pendingCount ?> Pending Approvals">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($pendingCount > 0): ?>
                        <span class="notif-badge-pill"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
                <button class="toggle-sidebar-btn" id="sidebarToggle" title="Toggle Sidebar">
                    <i class="fa-solid fa-bars-staggered"></i>
                </button>
            </div>
        </div>

        <!-- Sidebar Navigation Items -->
        <ul class="sidebar-nav">
            <span class="section-header">Main Menu</span>
            
            <li class="nav-item">
                <a href="admindashboard.php" class="nav-link <?= ($currentPage == 'admindashboard.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span class="link-text">Dashboard</span>
                    </div>
                </a>
            </li>

            <li class="nav-item">
                <a href="user_approvals.php" class="nav-link <?= ($currentPage == 'user_approvals.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-user-check"></i>
                        <span class="link-text">User Approvals</span>
                    </div>
                    <?php if ($pendingCount > 0): ?>
                        <span class="nav-badge-count"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a href="manage_users.php" class="nav-link <?= ($currentPage == 'manage_users.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-users"></i>
                        <span class="link-text">Manage Users</span>
                    </div>
                </a>
            </li>

            <li class="nav-item">
                <a href="add_admin.php" class="nav-link <?= ($currentPage == 'add_admin.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-user-plus"></i>
                        <span class="link-text">Add Admin</span>
                    </div>
                </a>
            </li>

            <span class="section-header">Management</span>

            <li class="nav-item">
                <a href="children_records.php" class="nav-link <?= ($currentPage == 'children_records.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-child"></i>
                        <span class="link-text">Children Records</span>
                    </div>
                </a>
            </li>

            <li class="nav-item">
                <a href="reports.php" class="nav-link <?= ($currentPage == 'reports.php') ? 'active' : '' ?>">
                    <div class="nav-link-content">
                        <i class="fa-solid fa-file-invoice"></i>
                        <span class="link-text">Reports</span>
                    </div>
                </a>
            </li>
        </ul>
    </div>

    <!-- Sidebar Footer with Theme Switcher & Logout -->
    <div class="sidebar-footer">
        <button class="theme-toggle-btn" id="themeToggleBtn" type="button">
            <i class="fa-solid fa-moon" id="themeIcon"></i>
            <span class="link-text" id="themeText">Dark Mode</span>
        </button>

        <a href="logout.php" class="logout-btn" title="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span class="link-text">Logout</span>
        </a>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mainWrapper = document.getElementById('adminMainWrapper');
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');
    const loaderOverlay = document.getElementById('anime-loader-overlay');

    // 1. Sidebar Collapse Persistence
    const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (isCollapsed && sidebar) {
        sidebar.classList.add('collapsed');
        if (mainWrapper) mainWrapper.classList.add('expanded');
    }

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            if (mainWrapper) mainWrapper.classList.toggle('expanded');
            localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
        });
    }

    // 2. Global Theme Toggle Logic
    const currentTheme = localStorage.getItem('app_theme') || 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeUI(currentTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const activeTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = activeTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('app_theme', newTheme);
            updateThemeUI(newTheme);
        });
    }

    function updateThemeUI(theme) {
        if (!themeIcon || !themeText) return;
        if (theme === 'dark') {
            themeIcon.className = 'fa-solid fa-sun';
            themeText.textContent = 'Light Mode';
        } else {
            themeIcon.className = 'fa-solid fa-moon';
            themeText.textContent = 'Dark Mode';
        }
    }

    // 3. 3D Cartoon Navigation Spinner with Controlled Smooth Delay
    const navLinks = document.querySelectorAll('.sidebar-nav .nav-link, .sidebar-brand, .logout-btn, .notif-bell-btn');
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            const targetUrl = link.getAttribute('href');
            
            if (targetUrl && !targetUrl.startsWith('#') && !targetUrl.startsWith('javascript:')) {
                e.preventDefault();
                
                if (loaderOverlay) {
                    loaderOverlay.classList.add('active');
                    loaderOverlay.setAttribute('aria-hidden', 'false');
                }

                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 450);
            }
        });
    });

    // Hide loader when navigating back via browser back-forward cache
    window.addEventListener('pageshow', () => {
        if (loaderOverlay && loaderOverlay.classList.contains('active')) {
            loaderOverlay.classList.remove('active');
            loaderOverlay.setAttribute('aria-hidden', 'true');
        }
    });
});
</script>