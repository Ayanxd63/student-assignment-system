<?php
/**
 * ============================================================
 * dashboard.php — Student Dashboard
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_STUDENT) enforces student-only access.
 *  - Resolves student record by logged-in user_id from session.
 *  - All statistics and course listings are strictly scoped to
 *    the student's enrolled Program and Current Semester.
 *  - Non-student users (teachers, admins, guests) are redirected.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$pageTitle   = 'Student Dashboard';
$currentPage = 'dashboard';

// ─── Resolve Student Profile ──────────────────────────────────
$studentProfile = null;
$studentId      = null;
$programId      = null;
$semesterId     = null;
$studentRollNo  = '';

try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id,
               s.roll_number,
               s.program_id,
               s.semester_id,
               s.admission_year,
               s.status AS student_status,
               u.id AS user_id,
               u.full_name,
               u.email,
               u.phone,
               u.status AS user_status,
               u.created_at AS account_created,
               p.program_name,
               p.program_code,
               sem.semester_name,
               sem.semester_number
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN programs p ON s.program_id = p.id
        LEFT JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([getUserId()]);
    $studentProfile = $stmt->fetch();

    if ($studentProfile && !empty($studentProfile['student_id'])) {
        $studentId     = (int)$studentProfile['student_id'];
        $programId     = (int)$studentProfile['program_id'];
        $semesterId    = (int)$studentProfile['semester_id'];
        $studentRollNo = $studentProfile['roll_number'] ?? '';
    }
} catch (PDOException $e) {
    setFlash('error', 'Error loading student profile: ' . $e->getMessage());
}

// ─── Dashboard Statistics (real DB data) ──────────────────────
$stats = [
    'enrolled_subjects'     => 0,
    'available_assignments' => 0,
    'pending_assignments'   => 0,
    'submitted_assignments' => 0,
    'overdue_assignments'   => 0,
    'graded_assignments'    => 0,
    'pending_grading'       => 0,
];

if ($studentId && $programId && $semesterId) {
    try {
        // 1. Total Enrolled Subjects (in student's program and semester)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM subjects 
            WHERE program_id = ? AND semester_id = ? AND status = 'active'
        ");
        $stmt->execute([$programId, $semesterId]);
        $stats['enrolled_subjects'] = (int)$stmt->fetchColumn();

        // 2. Available Assignments (active assignments in student's enrolled subjects)
        $stmt = $pdo->prepare("
            SELECT COUNT(a.id)
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            WHERE s.program_id = ? AND s.semester_id = ? AND a.status = 'active'
        ");
        $stmt->execute([$programId, $semesterId]);
        $stats['available_assignments'] = (int)$stmt->fetchColumn();

        // 3. Submitted Assignments (submissions made by this student for assignments in their program/semester)
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            JOIN subjects s ON a.subject_id = s.id
            WHERE sub.student_id = ? AND s.program_id = ? AND s.semester_id = ?
        ");
        $stmt->execute([$studentId, $programId, $semesterId]);
        $stats['submitted_assignments'] = (int)$stmt->fetchColumn();

        // 4. Pending Assignments (Active, not yet submitted, deadline in future: due_date >= NOW())
        $stmt = $pdo->prepare("
            SELECT COUNT(a.id)
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            LEFT JOIN submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE s.program_id = ? AND s.semester_id = ? AND a.status = 'active'
              AND sub.id IS NULL
              AND a.due_date >= NOW()
        ");
        $stmt->execute([$studentId, $programId, $semesterId]);
        $stats['pending_assignments'] = (int)$stmt->fetchColumn();

        // 5. Overdue Assignments (Active, not yet submitted, deadline has passed: due_date < NOW())
        $stmt = $pdo->prepare("
            SELECT COUNT(a.id)
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            LEFT JOIN submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE s.program_id = ? AND s.semester_id = ? AND a.status = 'active'
              AND sub.id IS NULL
              AND a.due_date < NOW()
        ");
        $stmt->execute([$studentId, $programId, $semesterId]);
        $stats['overdue_assignments'] = (int)$stmt->fetchColumn();

        // 6. Graded Assignments — submissions by this student with status = 'graded'
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            WHERE sub.student_id = ? AND sub.status = 'graded'
        ");
        $stmt->execute([$studentId]);
        $stats['graded_assignments'] = (int)$stmt->fetchColumn();

        // 7. Pending Grading — submitted but not yet graded
        $stmt = $pdo->prepare("
            SELECT COUNT(sub.id)
            FROM submissions sub
            WHERE sub.student_id = ? AND sub.status IN ('submitted', 'late', 'resubmitted')
        ");
        $stmt->execute([$studentId]);
        $stats['pending_grading'] = (int)$stmt->fetchColumn();

    } catch (PDOException $e) {
        setFlash('error', 'Error calculating academic statistics: ' . $e->getMessage());
    }
}

// ─── Fetch Recent Active Assignments (Top 5) ─────────────────
$recentAssignments = [];
if ($studentId && $programId && $semesterId) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.id, a.title, a.due_date, a.total_marks, a.status AS assignment_status,
                   s.subject_name, s.subject_code,
                   u.full_name AS teacher_name,
                   sub.id AS submission_id,
                   sub.submitted_at,
                   sub.status AS submission_status,
                   sub.marks AS awarded_marks
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            JOIN teachers t ON a.teacher_id = t.id
            JOIN users u ON t.user_id = u.id
            LEFT JOIN submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE s.program_id = ? AND s.semester_id = ? AND a.status = 'active'
            ORDER BY a.due_date ASC
            LIMIT 5
        ");
        $stmt->execute([$studentId, $programId, $semesterId]);
        $recentAssignments = $stmt->fetchAll();
    } catch (PDOException $e) {
        $recentAssignments = [];
    }
}

// ─── Fetch Enrolled Subjects (List preview) ───────────────────
$enrolledSubjects = [];
if ($programId && $semesterId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id, s.subject_name, s.subject_code, s.credit_hours, s.status,
                   u.full_name AS teacher_name
            FROM subjects s
            LEFT JOIN teachers t ON s.teacher_id = t.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE s.program_id = ? AND s.semester_id = ? AND s.status = 'active'
            ORDER BY s.subject_code ASC
        ");
        $stmt->execute([$programId, $semesterId]);
        $enrolledSubjects = $stmt->fetchAll();
    } catch (PDOException $e) {
        $enrolledSubjects = [];
    }
}

// Include layout headers
include 'includes/student_header.php';
include 'includes/student_sidebar.php';
?>

<!-- ── Main Content Area ──────────────────────────────────────── -->
<div class="admin-main">

    <?php include 'includes/student_topbar.php'; ?>

    <main class="admin-content p-3 p-md-4">

        <!-- Flash Messages -->
        <?php if ($flashSuccess = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><?= htmlspecialchars($flashSuccess) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashError = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><?= htmlspecialchars($flashError) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashInfo = getFlash('info')): ?>
            <div class="alert alert-info alert-dismissible fade show auto-dismiss d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-info-circle-fill fs-5"></i>
                <div><?= htmlspecialchars($flashInfo) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Academic Profile Warning (if student record is missing) -->
        <?php if (!$studentProfile || empty($studentProfile['student_id'])): ?>
            <div class="alert alert-warning border-0 shadow-sm mb-4">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-exclamation-diamond-fill fs-2 text-warning"></i>
                    <div>
                        <h5 class="fw-bold mb-1">Incomplete Student Record</h5>
                        <p class="mb-0 text-dark">
                            Your user account is not currently linked to an academic student record (Roll Number, Program, or Semester).
                            Please contact the college administration office at <strong>Government Degree College Totakan</strong> to enroll you in your program.
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ── Student Academic Profile Banner ───────────────────── -->
        <div class="student-banner mb-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="student-avatar">
                            <?= strtoupper(substr($studentProfile['full_name'] ?? getUserName(), 0, 1)) ?>
                        </div>
                        <div>
                            <div class="text-white-50 small mb-1">
                                <i class="bi bi-bank2 me-1"></i>Government Degree College Totakan
                            </div>
                            <h3 class="fw-bold text-white mb-1">
                                Welcome back, <?= htmlspecialchars($studentProfile['full_name'] ?? getUserName()) ?>!
                            </h3>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <?php if (!empty($studentProfile['roll_number'])): ?>
                                    <span class="academic-badge">
                                        <i class="bi bi-card-text"></i>
                                        Roll No: <strong><?= htmlspecialchars($studentProfile['roll_number']) ?></strong>
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($studentProfile['program_name'])): ?>
                                    <span class="academic-badge">
                                        <i class="bi bi-mortarboard"></i>
                                        <?= htmlspecialchars($studentProfile['program_name']) ?> (<?= htmlspecialchars($studentProfile['program_code']) ?>)
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($studentProfile['semester_name'])): ?>
                                    <span class="academic-badge">
                                        <i class="bi bi-calendar-event"></i>
                                        <?= htmlspecialchars($studentProfile['semester_name']) ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($studentProfile['admission_year'])): ?>
                                    <span class="academic-badge">
                                        <i class="bi bi-clock-history"></i>
                                        Batch: <?= htmlspecialchars($studentProfile['admission_year']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex flex-column gap-2 text-start text-lg-end">
                        <span class="badge bg-white text-dark px-3 py-2 fs-6 shadow-sm">
                            <i class="bi bi-patch-check-fill text-success me-1"></i>
                            Account: <span class="text-capitalize"><?= htmlspecialchars($studentProfile['student_status'] ?? 'Active') ?></span>
                        </span>
                        <small class="text-white-50">
                            Email: <?= htmlspecialchars($studentProfile['email'] ?? getUserEmail()) ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── 5 Stat Cards Grid ─────────────────────────────────── -->
        <div class="row g-3 mb-4">

            <!-- Stat 1: Enrolled Subjects -->
            <div class="col-xl col-md-6 col-sm-6">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Enrolled Subjects</span>
                        <div class="stat-icon emerald">
                            <i class="bi bi-book-half fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-dark mb-1">
                        <?= (int)$stats['enrolled_subjects'] ?>
                    </div>
                    <div class="text-muted small">
                        <span class="text-success fw-semibold"><?= htmlspecialchars($studentProfile['semester_name'] ?? 'Current') ?></span> courses
                    </div>
                </div>
            </div>

            <!-- Stat 2: Available Assignments -->
            <div class="col-xl col-md-6 col-sm-6">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Available Tasks</span>
                        <div class="stat-icon sky">
                            <i class="bi bi-journal-check fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-dark mb-1">
                        <?= (int)$stats['available_assignments'] ?>
                    </div>
                    <div class="text-muted small">
                        Active assignments posted
                    </div>
                </div>
            </div>

            <!-- Stat 3: Pending Submissions -->
            <div class="col-xl col-md-6 col-sm-6">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Pending</span>
                        <div class="stat-icon amber">
                            <i class="bi bi-hourglass-split fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-warning mb-1">
                        <?= (int)$stats['pending_assignments'] ?>
                    </div>
                    <div class="text-muted small">
                        Awaiting your submission
                    </div>
                </div>
            </div>

            <!-- Stat 4: Submitted Assignments -->
            <div class="col-xl col-md-6 col-sm-6">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Submitted</span>
                        <div class="stat-icon teal">
                            <i class="bi bi-cloud-check-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-success mb-1">
                        <?= (int)$stats['submitted_assignments'] ?>
                    </div>
                    <div class="text-muted small">
                        Turned in successfully
                    </div>
                </div>
            </div>

            <!-- Stat 5: Overdue Assignments -->
            <div class="col-xl col-md-6 col-sm-12">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Overdue</span>
                        <div class="stat-icon rose">
                            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold <?= ($stats['overdue_assignments'] > 0) ? 'text-danger' : 'text-muted' ?> mb-1">
                        <?= (int)$stats['overdue_assignments'] ?>
                    </div>
                    <div class="text-muted small">
                        <?= ($stats['overdue_assignments'] > 0) ? '<span class="text-danger fw-semibold">Deadline passed</span>' : 'None overdue' ?>
                    </div>
                </div>
            </div>

        </div><!-- /.row -->

        <?php
        // ── Notification indicator for student dashboard ────────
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
             style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-left:4px solid #10b981 !important;">
            <i class="bi bi-bell-fill fs-4" style="color:#059669;"></i>
            <div class="flex-grow-1">
                <strong>You have <?= $dashUnread ?> unread notification<?= $dashUnread > 1 ? 's' : '' ?></strong>
                <div class="small text-muted">New assignments, grades, or feedback are waiting for you.</div>
            </div>
            <a href="notifications.php" class="btn btn-sm btn-success">
                <i class="bi bi-bell me-1"></i>View Notifications
            </a>
        </div>
        <?php endif; ?>

        <!-- ── Grading Progress Row ──────────────────────────────── -->
        <?php if ($studentId): ?>
        <div class="row g-3 mb-4">

            <!-- Graded Assignments -->
            <div class="col-md-4">
                <div class="student-stat-card" style="border-left: 4px solid #22c55e;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Graded</span>
                        <div class="stat-icon emerald">
                            <i class="bi bi-patch-check-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-success mb-1">
                        <?= (int)$stats['graded_assignments'] ?>
                    </div>
                    <div class="text-muted small">
                        Assignments evaluated by teacher
                    </div>
                </div>
            </div>

            <!-- Pending Grading -->
            <div class="col-md-4">
                <div class="student-stat-card" style="border-left: 4px solid #f59e0b;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Awaiting Grade</span>
                        <div class="stat-icon amber">
                            <i class="bi bi-hourglass-split fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-warning mb-1">
                        <?= (int)$stats['pending_grading'] ?>
                    </div>
                    <div class="text-muted small">
                        Submitted, not yet graded
                    </div>
                </div>
            </div>

            <!-- Quick Link to Marks & Feedback -->
            <div class="col-md-4">
                <a href="marks_feedback.php" class="text-decoration-none">
                    <div class="student-stat-card h-100 d-flex flex-column justify-content-center text-center"
                         style="border: 2px dashed #059669; background: #f0fdf4;">
                        <i class="bi bi-award fs-1 text-success mb-2"></i>
                        <div class="fw-bold text-success">View Marks &amp; Feedback</div>
                        <small class="text-muted">See your grades and teacher comments</small>
                    </div>
                </a>
            </div>

        </div><!-- /.grading row -->
        <?php endif; ?>

        <!-- ── Main Workspace: Assignments & Enrolled Subjects ───── -->
        <div class="row g-4">

            <!-- Left Col (8 cols): Recent Active Assignments -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-journal-text fs-5 text-emerald"></i>
                            <h5 class="fw-bold mb-0 text-dark">Active Assignments</h5>
                        </div>
                        <a href="assignments.php" class="btn btn-sm btn-outline-success">
                            View All (<?= (int)$stats['available_assignments'] ?>) <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <div class="card-body p-0">
                        <?php if (empty($recentAssignments)): ?>
                            <div class="empty-state p-4 my-2 border-0">
                                <div class="empty-state-icon">
                                    <i class="bi bi-check2-all"></i>
                                </div>
                                <h6 class="fw-bold text-dark">No Active Assignments Available</h6>
                                <p class="text-muted small mb-0">
                                    There are no open assignments for your enrolled subjects at this time. Check back later!
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light small text-uppercase text-muted">
                                        <tr>
                                            <th class="ps-4">Assignment &amp; Subject</th>
                                            <th>Faculty</th>
                                            <th>Deadline</th>
                                            <th>Marks</th>
                                            <th>Status</th>
                                            <th class="text-end pe-4">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentAssignments as $asg):
                                            $dueTs    = strtotime($asg['due_date']);
                                            $nowTs    = time();
                                            $diffSecs = $dueTs - $nowTs;
                                            $isPast   = $diffSecs < 0;
                                            $isSubmitted = !empty($asg['submission_id']);
                                        ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($asg['title']) ?></div>
                                                    <div class="small text-muted">
                                                        <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($asg['subject_code']) ?></span>
                                                        <?= htmlspecialchars($asg['subject_name']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold text-secondary">
                                                        <i class="bi bi-person me-1"></i><?= htmlspecialchars($asg['teacher_name']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold text-dark">
                                                        <?= date('M d, Y', $dueTs) ?>
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">
                                                        <?= date('h:i A', $dueTs) ?>
                                                    </div>
                                                    <!-- Countdown indicator -->
                                                    <?php if ($isSubmitted): ?>
                                                        <span class="countdown-box countdown-normal mt-1">
                                                            <i class="bi bi-check-circle"></i> Done
                                                        </span>
                                                    <?php elseif ($isPast): ?>
                                                        <span class="countdown-box countdown-passed mt-1">
                                                            <i class="bi bi-clock-history"></i> Expired
                                                        </span>
                                                    <?php elseif ($diffSecs < 86400 * 2): ?>
                                                        <span class="countdown-box countdown-urgent mt-1">
                                                            <i class="bi bi-exclamation-triangle-fill"></i> Due Soon
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="countdown-box countdown-soon mt-1">
                                                            <i class="bi bi-clock"></i> <?= ceil($diffSecs / 86400) ?> days left
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border px-2 py-1 fw-bold">
                                                        <?= (int)$asg['total_marks'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($isSubmitted): ?>
                                                        <span class="badge badge-status-submitted px-2 py-1">
                                                            <i class="bi bi-check2-circle me-1"></i>Submitted
                                                        </span>
                                                    <?php elseif ($isPast): ?>
                                                        <span class="badge badge-status-overdue px-2 py-1">
                                                            <i class="bi bi-x-circle me-1"></i>Overdue
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge badge-status-pending px-2 py-1">
                                                            <i class="bi bi-hourglass-split me-1"></i>Pending
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <a href="view_assignment.php?id=<?= (int)$asg['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye me-1"></i>View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Col (4 cols): Enrolled Courses Preview & Quick Info -->
            <div class="col-lg-4">

                <!-- Enrolled Subjects Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-book fs-5 text-emerald"></i>
                            <h6 class="fw-bold mb-0 text-dark">My Enrolled Subjects</h6>
                        </div>
                        <a href="subjects.php" class="btn btn-sm btn-link text-emerald p-0 text-decoration-none">
                            View All <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                    <div class="card-body p-3">
                        <?php if (empty($enrolledSubjects)): ?>
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-inbox fs-3 d-block text-secondary mb-2"></i>
                                No subjects enrolled for this semester yet.
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($enrolledSubjects as $sub): ?>
                                    <div class="list-group-item px-0 py-2 border-bottom-dashed">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <span class="badge bg-light text-dark border fw-bold" style="font-size:0.75rem;">
                                                <?= htmlspecialchars($sub['subject_code']) ?>
                                            </span>
                                            <span class="badge bg-emerald text-white rounded-pill px-2 py-0" style="font-size:0.68rem;">
                                                <?= (int)$sub['credit_hours'] ?> Cr. Hrs
                                            </span>
                                        </div>
                                        <div class="fw-semibold text-dark small text-truncate">
                                            <?= htmlspecialchars($sub['subject_name']) ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($sub['teacher_name'] ?? 'Faculty Not Assigned') ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Academic Info / Notice Box -->
                <div class="notice-card shadow-sm">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle-fill text-emerald fs-4"></i>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Academic Session Info</h6>
                            <p class="text-muted small mb-2">
                                You are enrolled under <strong>Government Degree College Totakan</strong> academic guidelines.
                                All assignment submissions must be uploaded before the respective deadlines.
                            </p>
                            <div class="small fw-semibold text-dark">
                                <i class="bi bi-mortarboard me-1"></i>
                                <?= htmlspecialchars($studentProfile['program_name'] ?? 'Academic Program') ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /.col-lg-4 -->

        </div><!-- /.row -->

    </main>

<?php include 'includes/student_footer.php'; ?>
