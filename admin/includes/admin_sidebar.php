<?php
/**
 * ============================================================
 * admin_sidebar.php — Admin Panel Navigation Sidebar
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */
$currentPage = $currentPage ?? '';
?>
<!-- Mobile Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Admin Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand Header -->
    <div class="sidebar-brand">
        <i class="bi bi-mortarboard-fill"></i>
        <div>
            <h6>GDC Totakan</h6>
            <small>Admin Portal</small>
        </div>
    </div>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu">

        <li class="sidebar-heading">Core</li>
        <li class="sidebar-item">
            <a href="dashboard.php" class="sidebar-link <?= ($currentPage === 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-heading">Academic Management</li>
        <li class="sidebar-item">
            <a href="programs.php" class="sidebar-link <?= ($currentPage === 'programs') ? 'active' : '' ?>">
                <i class="bi bi-mortarboard"></i>
                <span>Programs</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="semesters.php" class="sidebar-link <?= ($currentPage === 'semesters') ? 'active' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <span>Semesters</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="subjects.php" class="sidebar-link <?= ($currentPage === 'subjects') ? 'active' : '' ?>">
                <i class="bi bi-book"></i>
                <span>Subjects</span>
            </a>
        </li>

        <li class="sidebar-heading">User Management</li>
        <li class="sidebar-item">
            <a href="students.php" class="sidebar-link <?= ($currentPage === 'students') ? 'active' : '' ?>">
                <i class="bi bi-person-workspace"></i>
                <span>Students</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="teachers.php" class="sidebar-link <?= ($currentPage === 'teachers') ? 'active' : '' ?>">
                <i class="bi bi-easel2"></i>
                <span>Teachers</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="users.php" class="sidebar-link <?= ($currentPage === 'users') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>All Users</span>
            </a>
        </li>

        <li class="sidebar-heading">Coursework Management</li>
        <li class="sidebar-item">
            <a href="assignments.php" class="sidebar-link <?= ($currentPage === 'assignments') ? 'active' : '' ?>">
                <i class="bi bi-journal-text"></i>
                <span>Assignments</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="submissions.php" class="sidebar-link <?= ($currentPage === 'submissions') ? 'active' : '' ?>">
                <i class="bi bi-cloud-arrow-up"></i>
                <span>Submissions</span>
            </a>
        </li>

        <li class="sidebar-heading">System</li>
        <li class="sidebar-item">
            <a href="notifications.php" class="sidebar-link <?= ($currentPage === 'notifications') ? 'active' : '' ?>">
                <i class="bi bi-bell"></i>
                <span>Notifications</span>
                <?php
                $__adminSidebarUnread = 0;
                if (isset($pdo) && isLoggedIn()) {
                    if (!function_exists('countUnreadNotifications')) {
                        require_once __DIR__ . '/../../includes/notifications.php';
                    }
                    $__adminSidebarUnread = countUnreadNotifications($pdo, getUserId());
                }
                if ($__adminSidebarUnread > 0): ?>
                <span class="badge bg-danger ms-auto" style="font-size:0.65rem;">
                    <?= $__adminSidebarUnread > 99 ? '99+' : $__adminSidebarUnread ?>
                </span>
                <?php endif; ?>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="profile.php" class="sidebar-link <?= ($currentPage === 'profile') ? 'active' : '' ?>">
                <i class="bi bi-person-circle"></i>
                <span>Profile</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="settings.php" class="sidebar-link <?= ($currentPage === 'settings') ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="../logout.php" class="sidebar-link text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </li>

    </ul>

    <!-- Sidebar Footer / Logged-in Info -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; font-size: 0.85rem;">
                <?= strtoupper(substr(getUserName(), 0, 1)) ?>
            </div>
            <div class="text-truncate">
                <div class="text-white small fw-bold text-truncate"><?= htmlspecialchars(getUserName()) ?></div>
                <div class="text-white-50" style="font-size: 0.72rem;">Administrator</div>
            </div>
        </div>
    </div>

</aside>
