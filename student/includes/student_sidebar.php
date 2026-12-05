<?php
/**
 * ============================================================
 * student_sidebar.php — Student Panel Navigation Sidebar
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 */
$currentPage = $currentPage ?? '';
$studentRollNo = $studentRollNo ?? ($studentProfile['roll_number'] ?? '');
?>
<!-- Mobile Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Student Sidebar -->
<aside class="admin-sidebar student-sidebar" id="adminSidebar">

    <!-- Brand Header -->
    <div class="sidebar-brand">
        <i class="bi bi-mortarboard-fill text-warning"></i>
        <div>
            <h6>GDC Totakan</h6>
            <small class="text-white-50">Student Portal</small>
        </div>
    </div>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu">

        <li class="sidebar-heading">My Academic Hub</li>
        <li class="sidebar-item">
            <a href="dashboard.php" class="sidebar-link <?= ($currentPage === 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="profile.php" class="sidebar-link <?= ($currentPage === 'profile') ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i>
                <span>My Profile</span>
            </a>
        </li>

        <li class="sidebar-heading">Courses &amp; Work</li>
        <li class="sidebar-item">
            <a href="subjects.php" class="sidebar-link <?= ($currentPage === 'subjects') ? 'active' : '' ?>">
                <i class="bi bi-book"></i>
                <span>My Subjects</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="assignments.php" class="sidebar-link <?= ($currentPage === 'assignments') ? 'active' : '' ?>">
                <i class="bi bi-journal-text"></i>
                <span>Assignments</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="submissions.php" class="sidebar-link <?= ($currentPage === 'submissions') ? 'active' : '' ?>">
                <i class="bi bi-cloud-arrow-up"></i>
                <span>My Submissions</span>
            </a>
        </li>

        <li class="sidebar-heading">Progress</li>
        <li class="sidebar-item">
            <a href="marks_feedback.php" class="sidebar-link <?= ($currentPage === 'marks_feedback') ? 'active' : '' ?>">
                <i class="bi bi-award"></i>
                <span>Marks &amp; Feedback</span>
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
            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold bg-emerald"
                 style="width: 38px; height: 38px; font-size: 0.9rem; flex-shrink: 0;">
                <?= strtoupper(substr(getUserName(), 0, 1)) ?>
            </div>
            <div class="text-truncate">
                <div class="text-white small fw-bold text-truncate"><?= htmlspecialchars(getUserName()) ?></div>
                <div class="text-white-50 d-flex align-items-center gap-1" style="font-size: 0.72rem;">
                    <span>Student</span>
                    <?php if (!empty($studentRollNo)): ?>
                        <span>&bull;</span>
                        <span class="text-truncate"><?= htmlspecialchars($studentRollNo) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</aside>
