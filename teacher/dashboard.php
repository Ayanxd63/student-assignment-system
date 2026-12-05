<?php
/**
 * ============================================================
 * dashboard.php — Teacher Dashboard
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) enforces teacher-only access.
 *  - All queries use the logged-in teacher's ID to scope data.
 *  - Students and admins are redirected away automatically.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$pageTitle   = 'Teacher Dashboard';
$currentPage = 'dashboard';

// ─── Resolve Teacher Record ───────────────────────────────────
// Fetch the teachers.id and full profile for the logged-in user.
$teacherRecord = null;
$teacherId     = null; // teachers.id (NOT users.id)

try {
    $stmt = $pdo->prepare("
        SELECT t.id AS teacher_id, t.employee_id, t.department, t.status AS teacher_status,
               u.id AS user_id, u.full_name, u.email, u.phone, u.status AS user_status, u.created_at
        FROM users u
        LEFT JOIN teachers t ON u.id = t.user_id
        WHERE u.id = ? AND u.role = 'teacher'
        LIMIT 1
    ");
    $stmt->execute([getUserId()]);
    $teacherRecord = $stmt->fetch();

    if ($teacherRecord && !empty($teacherRecord['teacher_id'])) {
        $teacherId = (int)$teacherRecord['teacher_id'];
    }
} catch (PDOException $e) {
    setFlash('error', 'Error loading teacher profile: ' . $e->getMessage());
}

// ─── Dashboard Statistics (teacher-scoped) ───────────────────
$stats = [
    'my_subjects'          => 0,
    'my_assignments'       => 0,
    'total_submissions'    => 0,
    'pending_submissions'  => 0,
    'graded_submissions'   => 0,
];

if ($teacherId) {
    try {
        // My Subjects — subjects where teacher_id = this teacher's teachers.id
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE teacher_id = ? AND status = 'active'");
        $stmt->execute([$teacherId]);
        $stats['my_subjects'] = (int)$stmt->fetchColumn();

        // My Assignments — assignments created by this teacher
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE teacher_id = ?");
        $stmt->execute([$teacherId]);
        $stats['my_assignments'] = (int)$stmt->fetchColumn();

        // Total Submissions — all submissions for this teacher's assignments
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            WHERE a.teacher_id = ?
        ");
        $stmt->execute([$teacherId]);
        $stats['total_submissions'] = (int)$stmt->fetchColumn();

        // Pending Submissions — submitted but NOT yet graded
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            WHERE a.teacher_id = ?
              AND sub.status IN ('submitted', 'late', 'resubmitted')
        ");
        $stmt->execute([$teacherId]);
        $stats['pending_submissions'] = (int)$stmt->fetchColumn();

        // Graded Submissions — status = 'graded'
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            WHERE a.teacher_id = ? AND sub.status = 'graded'
        ");
        $stmt->execute([$teacherId]);
        $stats['graded_submissions'] = (int)$stmt->fetchColumn();

    } catch (PDOException $e) {
        setFlash('error', 'Error fetching dashboard statistics: ' . $e->getMessage());
    }
}

// ─── Recent Subjects (last 5) ─────────────────────────────────
$recentSubjects = [];
if ($teacherId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id, s.subject_name, s.subject_code, s.credit_hours, s.status,
                   p.program_name, p.program_code,
                   sem.semester_name
            FROM subjects s
            JOIN programs p  ON s.program_id  = p.id
            JOIN semesters sem ON s.semester_id = sem.id
            WHERE s.teacher_id = ?
            ORDER BY s.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$teacherId]);
        $recentSubjects = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Continue with empty list
    }
}

// ─── Recent Assignments (last 5) ─────────────────────────────
$recentAssignments = [];
if ($teacherId) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.id, a.title, a.due_date, a.total_marks, a.status, a.created_at,
                   s.subject_name, s.subject_code,
                   COUNT(sub.id) AS submission_count
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            LEFT JOIN submissions sub ON a.id = sub.assignment_id
            WHERE a.teacher_id = ?
            GROUP BY a.id
            ORDER BY a.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$teacherId]);
        $recentAssignments = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Continue with empty list
    }
}

include 'includes/teacher_header.php';
include 'includes/teacher_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/teacher_topbar.php'; ?>

    <main class="admin-body">

        <!-- ── Welcome Banner ───────────────────────────────── -->
        <div class="teacher-welcome-banner mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 position-relative" style="z-index:1;">
                <div>
                    <div class="welcome-title">
                        Welcome back, <?= htmlspecialchars($teacherRecord['full_name'] ?? getUserName()) ?> 👋
                    </div>
                    <div class="welcome-sub">
                        <i class="bi bi-bank2 me-1"></i>
                        Government Degree College Totakan &bull; Faculty Dashboard
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($teacherRecord): ?>
                        <span class="info-pill">
                            <i class="bi bi-person-badge"></i>
                            ID: <?= htmlspecialchars($teacherRecord['employee_id'] ?? 'N/A') ?>
                        </span>
                        <span class="info-pill">
                            <i class="bi bi-envelope"></i>
                            <?= htmlspecialchars($teacherRecord['email'] ?? getUserEmail()) ?>
                        </span>
                    <?php endif; ?>
                    <span class="info-pill">
                        <i class="bi bi-clock-history"></i>
                        <?= date('d F Y') ?>
                    </span>
                </div>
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

        <?php if (!$teacherRecord): ?>
            <!-- Teacher record not found warning -->
            <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning"></i>
                <div>
                    <strong class="d-block">Teacher Profile Incomplete</strong>
                    <span class="small">Your teacher profile has not been fully set up yet. Please contact an administrator to complete your profile in the system.</span>
                </div>
            </div>
        <?php endif; ?>

        <!-- ── Statistics Grid ──────────────────────────────── -->
        <div class="row g-3 mb-4">

            <!-- Card 1: My Subjects -->
            <div class="col-sm-6 col-xl-3">
                <div class="teacher-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">My Subjects</span>
                        <div class="stat-icon purple-t">
                            <i class="bi bi-book"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['my_subjects']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Assigned Courses</small>
                        <a href="subjects.php" class="small fw-semibold text-decoration-none" style="color:#7c3aed;">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 2: My Assignments -->
            <div class="col-sm-6 col-xl-3">
                <div class="teacher-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">My Assignments</span>
                        <div class="stat-icon indigo">
                            <i class="bi bi-journal-check"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['my_assignments']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Posted Tasks</small>
                        <a href="assignments.php" class="small fw-semibold text-decoration-none" style="color:#7c3aed;">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 3: Total Submissions -->
            <div class="col-sm-6 col-xl-3">
                <div class="teacher-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Total Submissions</span>
                        <div class="stat-icon teal">
                            <i class="bi bi-cloud-arrow-up"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['total_submissions']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Student Uploads</small>
                        <a href="submissions.php" class="small fw-semibold text-decoration-none" style="color:#7c3aed;">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 4: Pending Reviews -->
            <div class="col-sm-6 col-xl-3">
                <div class="teacher-stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Pending Grading</span>
                        <div class="stat-icon violet">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                    <div class="stat-count"><?= number_format($stats['pending_submissions']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Awaiting Review</small>
                        <a href="submissions.php" class="small fw-semibold text-decoration-none" style="color:#7c3aed;">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 5: Graded Submissions -->
            <div class="col-sm-6 col-xl-3">
                <div class="teacher-stat-card" style="border-left: 4px solid #22c55e !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-title">Graded</span>
                        <div class="stat-icon" style="background:#dcfce7; color:#16a34a;">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                    </div>
                    <div class="stat-count text-success"><?= number_format($stats['graded_submissions']) ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Marks &amp; Feedback Given</small>
                        <a href="submissions.php" class="small fw-semibold text-decoration-none text-success">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div><!-- /.row stats -->

        <?php
        // ── Notification indicator for teacher dashboard ────────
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
             style="background:linear-gradient(135deg,#f5f0ff,#ede9fe);border-left:4px solid #7c3aed !important;">
            <i class="bi bi-bell-fill fs-4" style="color:#7c3aed;"></i>
            <div class="flex-grow-1">
                <strong>You have <?= $dashUnread ?> unread notification<?= $dashUnread > 1 ? 's' : '' ?></strong>
                <div class="small text-muted">New student submissions or activity require your attention.</div>
            </div>
            <a href="notifications.php" class="btn btn-sm" style="background:#7c3aed;color:#fff;">
                <i class="bi bi-bell me-1"></i>View Notifications
            </a>
        </div>
        <?php endif; ?>

        <!-- ── Recent Activity Row ───────────────────────────── -->
        <div class="row g-4">

            <!-- Left: My Recent Subjects -->
            <div class="col-lg-5">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-book" style="color:#7c3aed;"></i>
                            My Assigned Subjects
                        </h6>
                        <a href="subjects.php" class="btn btn-sm btn-light border" style="color:#7c3aed;">View All</a>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($recentSubjects)): ?>
                            <div class="teacher-empty-state py-4">
                                <div class="empty-icon mx-auto">
                                    <i class="bi bi-book"></i>
                                </div>
                                <h5>No Subjects Assigned</h5>
                                <p>You have no subjects assigned yet. An administrator will assign subjects to your account.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Subject</th>
                                        <th>Program</th>
                                        <th>Semester</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentSubjects as $sub): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($sub['subject_name']) ?></div>
                                                <small class="text-muted font-monospace"><?= htmlspecialchars($sub['subject_code']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($sub['program_code']) ?></span>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($sub['semester_name']) ?></td>
                                            <td>
                                                <?php if ($sub['status'] === 'active'): ?>
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($sub['status']) ?></span>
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

            <!-- Right: My Recent Assignments -->
            <div class="col-lg-7">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-journal-check" style="color:#7c3aed;"></i>
                            My Recent Assignments
                        </h6>
                        <a href="assignments.php" class="btn btn-sm btn-light border" style="color:#7c3aed;">View All</a>
                    </div>
                    <div class="table-responsive">
                        <?php if (empty($recentAssignments)): ?>
                            <div class="teacher-empty-state py-4">
                                <div class="empty-icon mx-auto">
                                    <i class="bi bi-journal-plus"></i>
                                </div>
                                <h5>No Assignments Yet</h5>
                                <p>You haven't created any assignments yet. Assignment creation will be available in the next update.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Title</th>
                                        <th>Subject</th>
                                        <th>Due Date</th>
                                        <th>Submissions</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAssignments as $asg): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars($asg['title']) ?></td>
                                            <td>
                                                <small><?= htmlspecialchars($asg['subject_name']) ?></small>
                                                <br><small class="text-muted font-monospace"><?= htmlspecialchars($asg['subject_code']) ?></small>
                                            </td>
                                            <td class="text-muted small"><?= date('d M Y', strtotime($asg['due_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= (int)$asg['submission_count'] ?></span>
                                            </td>
                                            <td>
                                                <?php if ($asg['status'] === 'active'): ?>
                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                <?php elseif ($asg['status'] === 'closed'): ?>
                                                    <span class="badge bg-danger-subtle text-danger">Closed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($asg['status']) ?></span>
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

        </div><!-- /.row activity -->

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
