<?php
/**
 * ============================================================
 * dashboard.php — Administrator Dashboard
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// ─── Fetch Statistics from MySQL ──────────────────────────────
$stats = [
    'students'    => 0,
    'teachers'    => 0,
    'programs'    => 0,
    'subjects'    => 0,
    'assignments' => 0,
    'submissions' => 0,
];

try {
    // Total Students
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
    $stats['students'] = (int)$stmt->fetchColumn();

    // Total Teachers
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
    $stats['teachers'] = (int)$stmt->fetchColumn();

    // Total Programs
    $stmt = $pdo->query("SELECT COUNT(*) FROM programs");
    $stats['programs'] = (int)$stmt->fetchColumn();

    // Total Subjects
    $stmt = $pdo->query("SELECT COUNT(*) FROM subjects");
    $stats['subjects'] = (int)$stmt->fetchColumn();

    // Total Assignments
    $stmt = $pdo->query("SELECT COUNT(*) FROM assignments");
    $stats['assignments'] = (int)$stmt->fetchColumn();

    // Total Submissions
    $stmt = $pdo->query("SELECT COUNT(*) FROM submissions");
    $stats['submissions'] = (int)$stmt->fetchColumn();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching dashboard metrics: ' . $e->getMessage());
}

// ─── Fetch Recent Activity ───────────────────────────────────
$recentStudents = [];
$recentTeachers = [];
$recentAssignments = [];

try {
    // Recent Students (Last 5)
    $stmt = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.status, u.created_at,
               s.roll_number, p.program_code, sem.semester_name
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN programs p ON s.program_id = p.id
        LEFT JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.role = 'student'
        ORDER BY u.created_at DESC
        LIMIT 5
    ");
    $recentStudents = $stmt->fetchAll();

    // Recent Teachers (Last 5)
    $stmt = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at,
               t.employee_id, t.department
        FROM users u
        LEFT JOIN teachers t ON u.id = t.user_id
        WHERE u.role = 'teacher'
        ORDER BY u.created_at DESC
        LIMIT 5
    ");
    $recentTeachers = $stmt->fetchAll();

    // Recent Assignments (Last 5)
    $stmt = $pdo->query("
        SELECT a.id, a.title, a.due_date, a.status, a.created_at,
               s.subject_name, s.subject_code,
               u.full_name AS teacher_name
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        LEFT JOIN teachers t ON a.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $recentAssignments = $stmt->fetchAll();

} catch (PDOException $e) {
    // Silently continue if tables are empty or error occurs
}

include 'includes/admin_header.php';
include 'includes/admin_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/admin_topbar.php'; ?>

    <main class="admin-body">

        <!-- Welcome Banner -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    Welcome, <?= htmlspecialchars(getUserName()) ?> 👋
                </h3>
                <p class="text-muted mb-0 small">
                    <i class="bi bi-bank2 me-1 text-primary"></i>
                    <strong>Government Degree College Totakan</strong> &bull; Administrative Overview &amp; Control Center
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-clock-history me-1 text-primary"></i>
                    <?= date('l, d F Y') ?>
                </span>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($msg = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($msg = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ── Dashboard Statistics Grid ──────────────────────── -->
        <div class="row g-3 mb-4">

            <!-- Card 1: Students -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Total Students</span>
                        <div class="stat-icon blue">
                            <i class="bi bi-person-workspace"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['students']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Enrolled Learners</small>
                        <a href="students.php" class="small text-primary fw-semibold text-decoration-none">
                            View Students <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 2: Teachers -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Total Teachers</span>
                        <div class="stat-icon purple">
                            <i class="bi bi-easel2"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['teachers']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Faculty Members</small>
                        <a href="teachers.php" class="small text-primary fw-semibold text-decoration-none">
                            View Teachers <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 3: Programs -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Academic Programs</span>
                        <div class="stat-icon amber">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['programs']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">BS, AD &amp; ADS</small>
                        <a href="programs.php" class="small text-primary fw-semibold text-decoration-none">
                            View Programs <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 4: Subjects -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Active Subjects</span>
                        <div class="stat-icon cyan">
                            <i class="bi bi-book"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['subjects']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Across All Semesters</small>
                        <a href="subjects.php" class="small text-primary fw-semibold text-decoration-none">
                            View Subjects <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 5: Assignments -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Assignments</span>
                        <div class="stat-icon green">
                            <i class="bi bi-journal-check"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['assignments']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Coursework Given</small>
                        <a href="assignments.php" class="small text-primary fw-semibold text-decoration-none">
                            View Assignments <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 6: Submissions -->
            <div class="col-sm-6 col-xl-4">
                <div class="admin-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Student Submissions</span>
                        <div class="stat-icon rose">
                            <i class="bi bi-cloud-arrow-up"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['submissions']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Uploaded Files</small>
                        <a href="submissions.php" class="small text-primary fw-semibold text-decoration-none">
                            View Submissions <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div><!-- /.row -->

        <?php
        // ── Notification indicator for admin dashboard ─────────
        $dashUnread = 0;
        try {
            if (!function_exists('countUnreadNotifications')) {
                require_once __DIR__ . '/../includes/notifications.php';
            }
            $dashUnread = countUnreadNotifications($pdo, getUserId());
        } catch (Exception $e) { /* ignore */ }
        if ($dashUnread > 0):
        ?>
        <div class="alert border-0 shadow-sm d-flex align-items-center gap-3 mb-4"
             style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border-left:4px solid #3b82f6 !important;">
            <i class="bi bi-bell-fill text-primary fs-4"></i>
            <div class="flex-grow-1">
                <strong>You have <?= $dashUnread ?> unread notification<?= $dashUnread > 1 ? 's' : '' ?></strong>
                <div class="small text-muted">Check your inbox for new activity alerts.</div>
            </div>
            <a href="notifications.php" class="btn btn-sm btn-primary">
                <i class="bi bi-bell me-1"></i>View Notifications
            </a>
        </div>
        <?php endif; ?>

        <!-- ── Quick Actions Row ──────────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-lightning-charge-fill text-warning"></i>
                    <span>Quick Management Actions</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="programs.php" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i>Add Program
                    </a>
                    <a href="semesters.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-calendar-plus me-1"></i>Manage Semesters
                    </a>
                    <a href="teachers.php" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-person-plus me-1"></i>Teachers List
                    </a>
                    <a href="students.php" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-search me-1"></i>Search Students
                    </a>
                    <a href="users.php" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-shield-lock me-1"></i>User Accounts
                    </a>
                </div>
            </div>
        </div>

        <!-- ── Recent Activity Section ────────────────────────── -->
        <div class="row g-4">

            <!-- Left: Recently Registered Students -->
            <div class="col-lg-6">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-person-workspace text-primary"></i>
                            Recently Registered Students
                        </h6>
                        <a href="students.php" class="btn btn-sm btn-light border text-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($recentStudents)): ?>
                            <div class="text-center py-4 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                <p class="mb-0 small">No students registered yet in the database.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Roll #</th>
                                        <th>Program</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $student): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($student['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?= htmlspecialchars($student['roll_number'] ?? 'N/A') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($student['program_code'] ?? '—') ?>
                                            </td>
                                            <td>
                                                <?php if ($student['status'] === 'active'): ?>
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($student['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Recently Registered Teachers -->
            <div class="col-lg-6">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-easel2 text-purple"></i>
                            Recently Registered Teachers
                        </h6>
                        <a href="teachers.php" class="btn btn-sm btn-light border text-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($recentTeachers)): ?>
                            <div class="text-center py-4 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                <p class="mb-0 small">No teachers registered yet in the database.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Teacher Name</th>
                                        <th>Employee ID</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTeachers as $teacher): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($teacher['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($teacher['email']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?= htmlspecialchars($teacher['employee_id'] ?? 'N/A') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($teacher['department'] ?? 'General') ?>
                                            </td>
                                            <td>
                                                <?php if ($teacher['status'] === 'active'): ?>
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($teacher['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Full Width: Recently Created Assignments -->
            <div class="col-12">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-journal-text text-success"></i>
                            Recently Created Assignments
                        </h6>
                        <a href="assignments.php" class="btn btn-sm btn-light border text-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($recentAssignments)): ?>
                            <div class="text-center py-4 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                <p class="mb-0 small">No assignments have been posted yet.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Assignment Title</th>
                                        <th>Subject</th>
                                        <th>Teacher</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAssignments as $assignment): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark">
                                                <?= htmlspecialchars($assignment['title']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($assignment['subject_name']) ?>
                                                <small class="text-muted">(<?= htmlspecialchars($assignment['subject_code']) ?>)</small>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($assignment['teacher_name'] ?? 'Faculty') ?>
                                            </td>
                                            <td>
                                                <?= date('d M Y, h:i A', strtotime($assignment['due_date'])) ?>
                                            </td>
                                            <td>
                                                <?php if ($assignment['status'] === 'active'): ?>
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                <?php elseif ($assignment['status'] === 'closed'): ?>
                                                    <span class="badge bg-danger-subtle text-danger">Closed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($assignment['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /.row -->

    </main>

    <?php include 'includes/admin_footer.php'; ?>
