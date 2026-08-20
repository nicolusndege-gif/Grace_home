<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = strtolower(basename($_SERVER['PHP_SELF'] ?? 'dashboard.php'));
?>

<!-- 3D CARTOON PAGE TRANSITION LOADER OVERLAY -->
<div id="page-loader-overlay">
    <div class="loader-cartoon-box">
        <div class="cartoon-spinner-3d">
            <i class="fa-solid fa-child-reaching"></i>
        </div>
        <div class="loader-text-group">
            <span class="loader-title">Grace Mwatate</span>
            <span class="loader-subtitle">Loading Children's Home...</span>
        </div>
    </div>
</div>

<!-- User Sidebar Module -->
<aside class="user-sidebar" id="userSidebar">

    <!-- Brand Logo / Header -->
    <div class="sidebar-header">
        <div class="brand-avatar">
            <i class="fa-solid fa-child-reaching"></i>
        </div>
        <div class="brand-details">
            <h2 class="brand-title">Grace Mwatate</h2>
            <span class="brand-subtitle">Children's Home</span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <ul class="nav-list">
            
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link nav-page-trigger <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>" data-tooltip="Dashboard">
                    <i class="fa-solid fa-house nav-icon"></i>
                    <span class="nav-label">Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="add_child.php" class="nav-link nav-page-trigger <?= ($currentPage === 'add_child.php') ? 'active' : '' ?>" data-tooltip="Add Child">
                    <i class="fa-solid fa-user-plus nav-icon"></i>
                    <span class="nav-label">Add Child</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="all_kids.php" class="nav-link nav-page-trigger <?= ($currentPage === 'all_kids.php') ? 'active' : '' ?>" data-tooltip="All Kids">
                    <i class="fa-solid fa-children nav-icon"></i>
                    <span class="nav-label">All Kids</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="attendance.php" class="nav-link nav-page-trigger <?= ($currentPage === 'attendance.php') ? 'active' : '' ?>" data-tooltip="Attendance Register">
                    <i class="fa-solid fa-clipboard-user nav-icon"></i>
                    <span class="nav-label">Attendance Register</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="documents.php" class="nav-link nav-page-trigger <?= ($currentPage === 'documents.php') ? 'active' : '' ?>" data-tooltip="Documents">
                    <i class="fa-solid fa-file-lines nav-icon"></i>
                    <span class="nav-label">Documents</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="health_records.php" class="nav-link nav-page-trigger <?= ($currentPage === 'health_records.php') ? 'active' : '' ?>" data-tooltip="Health Records">
                    <i class="fa-solid fa-heart-pulse nav-icon"></i>
                    <span class="nav-label">Health Records</span>
                </a>
            </li>

            <!-- Budget Management Link -->
            <li class="nav-item">
                <a href="budget.php" class="nav-link nav-page-trigger <?= ($currentPage === 'budget.php') ? 'active' : '' ?>" data-tooltip="Budget & Expenses">
                    <i class="fa-solid fa-calculator nav-icon"></i>
                    <span class="nav-label">Budget &amp; Expenses</span>
                </a>
            </li>

            <!-- Child Exit / Graduation Link -->
            <li class="nav-item">
                <a href="exit_kids.php" class="nav-link nav-page-trigger <?= ($currentPage === 'exit_kids.php') ? 'active' : '' ?>" data-tooltip="Exit / Discharge">
                    <i class="fa-solid fa-door-open nav-icon"></i>
                    <span class="nav-label">Exit / Discharge</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="staff_members.php" class="nav-link nav-page-trigger <?= ($currentPage === 'staff_members.php') ? 'active' : '' ?>" data-tooltip="Staff Members">
                    <i class="fa-solid fa-user-tie nav-icon"></i>
                    <span class="nav-label">Staff Members</span>
                </a>
            </li>

            <!-- Collapsible Reports Submenu -->
            <?php 
                $isReportPage = in_array($currentPage, ['visitor_records.php', 'store_graphs.php']); 
            ?>
            <li class="nav-item has-submenu <?= $isReportPage ? 'open' : '' ?>">
                <button type="button" class="nav-link submenu-toggle <?= $isReportPage ? 'active' : '' ?>" onclick="toggleSubmenu(this)" data-tooltip="Reports">
                    <i class="fa-solid fa-clipboard-check nav-icon"></i>
                    <span class="nav-label">Reports</span>
                    <i class="fa-solid fa-chevron-down submenu-arrow"></i>
                </button>
                <ul class="submenu-list">
                    <li>
                        <a href="visitor_records.php" class="submenu-link nav-page-trigger <?= ($currentPage === 'visitor_records.php') ? 'active' : '' ?>" data-tooltip="Visitor Records">
                            <span class="submenu-text">Visitor Records</span>
                        </a>
                    </li>
                    <li>
                        <a href="store_graphs.php" class="submenu-link nav-page-trigger <?= ($currentPage === 'store_graphs.php') ? 'active' : '' ?>" data-tooltip="Store &amp; Graphs">
                            <span class="submenu-text">Store &amp; Graphs</span>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="settings.php" class="nav-link nav-page-trigger <?= ($currentPage === 'settings.php') ? 'active' : '' ?>" data-tooltip="Settings">
                    <i class="fa-solid fa-gear nav-icon"></i>
                    <span class="nav-label">Settings</span>
                </a>
            </li>

        </ul>
    </nav>

    <!-- Sidebar Bottom Action Section -->
    <div class="sidebar-footer">
        
        <!-- Theme Switcher Toggle -->
        <div class="theme-switch-card" data-tooltip="Toggle Theme">
            <div class="theme-info">
                <i class="fa-solid fa-moon-stars" id="themeIcon"></i>
                <span class="theme-text" id="themeText">Dark Mode</span>
            </div>
            <label class="switch-toggle" title="Toggle Theme">
                <input type="checkbox" id="userThemeToggler" onchange="switchAppTheme()">
                <span class="slider round"></span>
            </label>
        </div>

        <!-- User Profile Card -->
        <?php
            $sessionUser = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'User';
            $sessionRole = $_SESSION['user_role'] ?? 'Staff Member';
            $userInitial = !empty($sessionUser) ? strtoupper(substr($sessionUser, 0, 1)) : 'U';
        ?>
        <div class="user-badge-card" data-tooltip="<?= htmlspecialchars($sessionUser) ?> (<?= htmlspecialchars($sessionRole) ?>)">
            <div class="user-avatar-circle"><?= $userInitial ?></div>
            <div class="user-meta">
                <div class="user-name"><?= htmlspecialchars($sessionUser) ?></div>
                <div class="user-role"><?= htmlspecialchars($sessionRole) ?></div>
            </div>
        </div>

        <!-- Logout Action Button -->
        <a href="logout.php" class="logout-btn nav-page-trigger" data-tooltip="Log Out">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span class="logout-label">Log Out</span>
        </a>

    </div>
</aside>

<style>
/* Global CSS Variables - Primary Theme Engine */
:root {
    --user-sidebar-width: 260px;
    --user-sidebar-collapsed-width: 70px;
    --sidebar-bg: #0000a3;
    --sidebar-bg-gradient: linear-gradient(180deg, #0000bd 0%, #00008b 100%);
    --sidebar-text: #ffffff;
    --sidebar-text-muted: #a3b8f0;
    --active-highlight: #dfff00;
    --active-text-color: #0f172a;
    --hover-bg: rgba(255, 255, 255, 0.1);
    
    --app-bg: #f4f6fa;
    --card-bg: #ffffff;
    --text-primary: #0f172a;
    --text-secondary: #64748b;
    --border-color: #e2e8f0;
    --shadow-color: rgba(0, 0, 0, 0.04);
}

/* Dark Mode Overrides */
[data-theme="dark"] {
    --app-bg: #0b0f19;
    --card-bg: #151c2c;
    --text-primary: #f8fafc;
    --text-secondary: #94a3b8;
    --border-color: #1e293b;
    --shadow-color: rgba(0, 0, 0, 0.3);
}

/* =========================================================
   3D CARTOON NAVIGATION PAGE LOADER STYLES
========================================================= */
#page-loader-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 9999999;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s ease, visibility 0.3s ease;
    pointer-events: none;
}

#page-loader-overlay.active {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}

.loader-cartoon-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
    background: #ffffff;
    padding: 32px 40px;
    border-radius: 30px;
    border: 3.5px solid #1e1e1e;
    box-shadow: 0 16px 0 0 #1e1e1e, 0 24px 40px rgba(0, 0, 0, 0.25);
    transform: scale(0.7);
    transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}

#page-loader-overlay.active .loader-cartoon-box {
    transform: scale(1);
}

.cartoon-spinner-3d {
    width: 75px;
    height: 75px;
    background: #0000bd;
    color: var(--active-highlight);
    border: 3.5px solid #1e1e1e;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    box-shadow: 0 6px 0 0 #1e1e1e;
    animation: cartoon-spin 1.2s infinite cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.loader-text-group {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}

.loader-title {
    font-size: 18px;
    font-weight: 800;
    color: #1e293b;
    letter-spacing: -0.3px;
}

.loader-subtitle {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

@keyframes cartoon-spin {
    0% { transform: rotate(0deg) scale(1); }
    50% { transform: rotate(180deg) scale(1.15); }
    100% { transform: rotate(360deg) scale(1); }
}

/* Sidebar Structural Base */
.user-sidebar {
    width: var(--user-sidebar-width);
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: var(--sidebar-bg-gradient);
    color: var(--sidebar-text);
    display: flex;
    flex-direction: column;
    z-index: 1000;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s ease;
    overflow: visible;
}

/* Mobile Drawer Overlay Support */
@media (max-width: 992px) {
    .user-sidebar {
        transform: translateX(-100%);
        width: var(--user-sidebar-width) !important;
    }
    .user-sidebar.mobile-open {
        transform: translateX(0);
    }
}

/* Header / Branding */
.sidebar-header {
    padding: 24px 16px;
    display: flex;
    align-items: center;
    gap: 14px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    overflow: hidden;
}

.brand-avatar {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(8px);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: var(--active-highlight);
    border: 1px solid rgba(255, 255, 255, 0.2);
    flex-shrink: 0;
}

.brand-details {
    transition: opacity 0.2s ease;
    white-space: nowrap;
}

.brand-title {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: #ffffff;
    line-height: 1.2;
}

.brand-subtitle {
    font-size: 11px;
    color: var(--sidebar-text-muted);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.8px;
}

/* Nav Section & Scrollable Area */
.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 18px 10px;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,0.2) transparent;
}

.nav-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 12px 14px;
    color: #ffffff;
    text-decoration: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s ease;
    border: none;
    background: transparent;
    width: 100%;
    cursor: pointer;
    box-sizing: border-box;
    position: relative;
}

.nav-link:hover {
    background: var(--hover-bg);
    color: #ffffff;
}

.nav-link.active {
    background: var(--active-highlight) !important;
    color: var(--active-text-color) !important;
    box-shadow: 0 4px 15px rgba(223, 255, 0, 0.3);
    font-weight: 700;
}

.nav-icon {
    width: 24px;
    font-size: 18px;
    text-align: center;
    flex-shrink: 0;
}

.nav-label {
    flex: 1;
    text-align: left;
    white-space: nowrap;
    margin-left: 10px;
    transition: opacity 0.2s ease;
}

/* Submenu Styles */
.has-submenu .submenu-arrow {
    font-size: 12px;
    transition: transform 0.3s ease;
    margin-left: auto;
}

.has-submenu.open .submenu-arrow {
    transform: rotate(180deg);
}

.submenu-list {
    list-style: none;
    padding: 4px 0 4px 38px;
    margin: 0;
    display: none;
    flex-direction: column;
    gap: 4px;
}

.has-submenu.open .submenu-list {
    display: flex;
}

.submenu-link {
    display: block;
    padding: 8px 14px;
    color: var(--sidebar-text-muted);
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    border-radius: 8px;
    transition: all 0.2s;
    white-space: nowrap;
    position: relative;
}

.submenu-link:hover, .submenu-link.active {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.08);
}

.submenu-link.active {
    color: var(--active-highlight);
    font-weight: 700;
}

/* Footer Section */
.sidebar-footer {
    padding: 14px 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: rgba(0, 0, 0, 0.12);
    overflow: hidden;
}

/* Theme Switcher Toggle Component */
.theme-switch-card {
    background: rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
}

.theme-info {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.switch-toggle {
    position: relative;
    display: inline-block;
    width: 38px;
    height: 20px;
    flex-shrink: 0;
}

.switch-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: rgba(255, 255, 255, 0.25);
    transition: .3s;
    border-radius: 34px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 14px;
    width: 14px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: var(--active-highlight);
}

input:checked + .slider:before {
    transform: translateX(18px);
    background-color: #0f172a;
}

/* User Badge Card */
.user-badge-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 6px 8px;
    position: relative;
}

.user-avatar-circle {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--active-highlight);
    color: #0f172a;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.user-meta {
    overflow: hidden;
    white-space: nowrap;
}

.user-name {
    font-size: 13px;
    font-weight: 700;
    color: #ffffff;
    text-overflow: ellipsis;
    overflow: hidden;
}

.user-role {
    font-size: 11px;
    color: var(--sidebar-text-muted);
}

/* Logout Button */
.logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: rgba(239, 68, 68, 0.15);
    color: #fca5a5;
    text-decoration: none;
    padding: 11px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.2s ease;
    border: 1px solid rgba(239, 68, 68, 0.3);
    position: relative;
    white-space: nowrap;
}

.logout-btn:hover {
    background: #ef4444;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

/* Collapsed States */
.user-sidebar.collapsed {
    width: var(--user-sidebar-collapsed-width);
}

.user-sidebar.collapsed .brand-details,
.user-sidebar.collapsed .nav-label,
.user-sidebar.collapsed .submenu-arrow,
.user-sidebar.collapsed .submenu-text,
.user-sidebar.collapsed .theme-text,
.user-sidebar.collapsed .switch-toggle,
.user-sidebar.collapsed .user-meta,
.user-sidebar.collapsed .logout-label {
    display: none !important;
}

.user-sidebar.collapsed .sidebar-header {
    justify-content: center;
    padding: 24px 0;
}

.user-sidebar.collapsed .nav-link {
    justify-content: center;
    padding: 12px 0;
}

.user-sidebar.collapsed .nav-icon {
    margin-right: 0;
}

.user-sidebar.collapsed .submenu-list {
    padding-left: 0;
    align-items: center;
}

.user-sidebar.collapsed .submenu-link {
    padding: 8px 0;
    text-align: center;
    width: 100%;
}

.user-sidebar.collapsed .theme-switch-card,
.user-sidebar.collapsed .user-badge-card,
.user-sidebar.collapsed .logout-btn {
    justify-content: center;
    padding: 10px 0;
}

/* Floating Tooltips */
.user-sidebar.collapsed [data-tooltip] {
    position: relative;
}

.user-sidebar.collapsed [data-tooltip]::after {
    content: attr(data-tooltip);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    margin-left: 14px;
    padding: 6px 12px;
    background: #0f172a;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.2s ease, visibility 0.2s ease;
    z-index: 1050;
    border: 1px solid rgba(255, 255, 255, 0.15);
}

.user-sidebar.collapsed [data-tooltip]::before {
    content: '';
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    margin-left: 6px;
    border-width: 5px;
    border-style: solid;
    border-color: transparent #0f172a transparent transparent;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.2s ease, visibility 0.2s ease;
    z-index: 1050;
}

.user-sidebar.collapsed [data-tooltip]:hover::after,
.user-sidebar.collapsed [data-tooltip]:hover::before {
    opacity: 1;
    visibility: visible;
}
</style>

<script>
const pageLoaderOverlay = document.getElementById('page-loader-overlay');

// Unified Toggle Handler (Driven via navbar hamburger toggle)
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
    
    window.dispatchEvent(new Event('sidebarToggle'));
}

// Submenu Accordion Handler
function toggleSubmenu(button) {
    const sidebar = document.getElementById('userSidebar');
    if (sidebar && sidebar.classList.contains('collapsed')) {
        toggleSidebarLayout();
    }
    const parent = button.closest('.has-submenu');
    if (parent) parent.classList.toggle('open');
}

// Handle Navigation Link Page Loader Triggering
function initLoaderNavigation() {
    document.querySelectorAll('.nav-page-trigger').forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            const targetUrl = this.getAttribute('href');
            if (targetUrl && !targetUrl.startsWith('#') && targetUrl !== 'javascript:void(0);' && !this.classList.contains('active')) {
                e.preventDefault();
                if (pageLoaderOverlay) pageLoaderOverlay.classList.add('active');
                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 200);
            }
        });
    });
}

// Global Cross-Page Theme & Sidebar State Management
(function() {
    function initSidebarAndTheme() {
        if (window.innerWidth > 992) {
            const savedState = localStorage.getItem('sidebar_state');
            const sidebar = document.getElementById('userSidebar');
            if (savedState === 'collapsed') {
                document.body.classList.add('sidebar-collapsed');
                if (sidebar) sidebar.classList.add('collapsed');
            }
        }

        const savedTheme = localStorage.getItem('app_user_theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        const toggler = document.getElementById('userThemeToggler');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        if (toggler) toggler.checked = (savedTheme === 'dark');

        if (themeIcon && themeText) {
            if (savedTheme === 'dark') {
                themeIcon.className = 'fa-solid fa-moon';
                themeText.textContent = 'Dark Mode';
            } else {
                themeIcon.className = 'fa-solid fa-sun';
                themeText.textContent = 'Light Mode';
            }
        }

        initLoaderNavigation();
    }

    // Apply immediate Theme attribute to prevent flash on load
    const savedTheme = localStorage.getItem('app_user_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);

    document.addEventListener("DOMContentLoaded", initSidebarAndTheme);

    // Hide loader immediately when returning via browser back/forward or on page complete
    window.addEventListener('pageshow', () => {
        if (pageLoaderOverlay) pageLoaderOverlay.classList.remove('active');
    });

    window.addEventListener('load', () => {
        if (pageLoaderOverlay) pageLoaderOverlay.classList.remove('active');
    });
})();

function switchAppTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('app_user_theme', newTheme);

    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');

    if (themeIcon && themeText) {
        if (newTheme === 'dark') {
            themeIcon.className = 'fa-solid fa-moon';
            themeText.textContent = 'Dark Mode';
        } else {
            themeIcon.className = 'fa-solid fa-sun';
            themeText.textContent = 'Light Mode';
        }
    }
}
</script>
<?php include_once 'offlinenotice.php'; ?>