<?php
/**
 * ============================================================
 * teacher_sidebar.php — Teacher Panel Navigation Sidebar
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 */
$currentPage = $currentPage ?? '';
?>
<!-- Mobile Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Teacher Sidebar -->
<aside class="admin-sidebar teacher-sidebar" id="adminSidebar">

    <!-- Brand Header -->
    <div class="sidebar-brand">
        <i class="bi bi-mortarboard-fill"></i>
        <div>
            <h6>GDC Totakan</h6>
            <small>Teacher Portal</small>
        </div>
    </div>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu">

        <li class="sidebar-heading">My Workspace</li>
        <li class="sidebar-item">
            <a href="dashboard.php" class="sidebar-link <?= ($currentPage === 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="profile.php" class="sidebar-link <?= ($currentPage === 'profile') ? 'active' : '' ?>">
                <i class="bi bi-person-circle"></i>
                <span>My Profile</span>
            </a>
        </li>

        <li class="sidebar-heading">Academic</li>
        <li class="sidebar-item">
            <a href="subjects.php" class="sidebar-link <?= ($currentPage === 'subjects') ? 'active' : '' ?>">
                <i class="bi bi-book"></i>
                <span>My Subjects</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="assignments.php" class="sidebar-link <?= ($currentPage === 'assignments') ? 'active' : '' ?>">
                <i class="bi bi-journal-check"></i>
                <span>My Assignments</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="submissions.php" class="sidebar-link <?= ($currentPage === 'submissions') ? 'active' : '' ?>">
                <i class="bi bi-cloud-arrow-up"></i>
                <span>Student Submissions</span>
            </a>
        </li>

        <li class="sidebar-heading">Gradebook</li>
        <li class="sidebar-item">
            <a href="submissions.php" class="sidebar-link <?= in_array($currentPage, ['submissions', 'grade_submission']) ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Marks &amp; Grading</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="notifications.php" class="sidebar-link <?= ($currentPage === 'notifications') ? 'active' : '' ?>">
                <i class="bi bi-bell"></i>
                <span>Notifications</span>
                <?php
                $__sidebarUnread = 0;
                if (isset($pdo) && isLoggedIn()) {
                    if (!function_exists('countUnreadNotifications')) {
                        require_once __DIR__ . '/../../includes/notifications.php';
                    }
                    $__sidebarUnread = countUnreadNotifications($pdo, getUserId());
                }
                if ($__sidebarUnread > 0): ?>
                <span class="badge bg-danger ms-auto" style="font-size:0.65rem;">
                    <?= $__sidebarUnread > 99 ? '99+' : $__sidebarUnread ?>
                </span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sidebar-heading">Account</li>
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
            <div class="rounded-circle bg-purple text-white d-flex align-items-center justify-content-center fw-bold"
                 style="width: 36px; height: 36px; font-size: 0.85rem; background: #7c3aed !important;">
                <?= strtoupper(substr(getUserName(), 0, 1)) ?>
            </div>
            <div class="text-truncate">
                <div class="text-white small fw-bold text-truncate"><?= htmlspecialchars(getUserName()) ?></div>
                <div class="text-white-50" style="font-size: 0.72rem;">Faculty Member</div>
            </div>
        </div>
    </div>

</aside>
