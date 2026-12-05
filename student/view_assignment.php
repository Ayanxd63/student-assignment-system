<?php
/**
 * ============================================================
 * view_assignment.php — Student Assignment Details & Attachment
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY & AUTHORIZATION:
 *  - Enforces requireRole(ROLE_STUDENT).
 *  - Strictly scopes assignment to student's enrolled Program + Semester.
 *  - Blocks URL parameter tampering across courses and programs.
 *  - Routes attachment downloads exclusively through the secure
 *    download handler (download_assignment.php).
 *  - Displays dynamic assignment status: Active, Due Soon, Overdue, Submitted.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$pageTitle   = 'View Assignment';
$currentPage = 'assignments';

$userId = getUserId();
$assignmentId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment ID requested.');
    redirect('assignments.php');
}

// ─── 1. Resolve Student Academic Enrollment ───────────────────
$studentProfile = null;
$studentId      = null;
$programId      = null;
$semesterId     = null;

try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.roll_number, s.program_id, s.semester_id,
               p.program_name, p.program_code,
               sem.semester_name
        FROM users u
        JOIN students s ON u.id = s.user_id
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentProfile = $stmt->fetch();

    if ($studentProfile) {
        $studentId     = (int)$studentProfile['student_id'];
        $programId     = (int)$studentProfile['program_id'];
        $semesterId    = (int)$studentProfile['semester_id'];
    } else {
        setFlash('error', 'Student profile record not found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving profile: ' . $e->getMessage());
    redirect('dashboard.php');
}

// ─── 2. Fetch Assignment with Strict Program & Semester Scoping
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.subject_id, a.teacher_id, a.title, a.description, a.attachment,
               a.assigned_date, a.due_date, a.total_marks, a.status AS assignment_status,
               a.created_at, a.updated_at,
               s.subject_name, s.subject_code, s.credit_hours, s.program_id, s.semester_id,
               p.program_name, p.program_code,
               sem.semester_name,
               u.full_name AS teacher_name, u.email AS teacher_email,
               t.employee_id AS teacher_emp_id, t.department AS teacher_dept
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        JOIN teachers t ON a.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId]);
    $assignment = $stmt->fetch();

    if (!$assignment) {
        setFlash('error', 'Assignment not found or does not exist.');
        redirect('assignments.php');
    }

    // STRICT SECURITY VERIFICATION:
    // Does this assignment belong to the student's program and semester?
    if ((int)$assignment['program_id'] !== $programId || (int)$assignment['semester_id'] !== $semesterId) {
        setFlash('error', 'Access Denied: You are not enrolled in the academic course associated with this assignment.');
        redirect('assignments.php');
    }

    // Must be an active assignment
    if ($assignment['assignment_status'] !== 'active') {
        setFlash('error', 'This assignment is not currently active.');
        redirect('assignments.php');
    }

} catch (PDOException $e) {
    setFlash('error', 'Database error: ' . $e->getMessage());
    redirect('assignments.php');
}

// ─── 3. Check Student's Submission Status for this Assignment ──
$submission = null;
try {
    $stmt = $pdo->prepare("
        SELECT sub.id, sub.file_name, sub.file_path, sub.submitted_at,
               sub.status AS submission_status, sub.marks, sub.feedback, sub.graded_at,
               grader.full_name AS grader_name
        FROM submissions sub
        LEFT JOIN users grader ON sub.graded_by = grader.id
        WHERE sub.assignment_id = ? AND sub.student_id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId, $studentId]);
    $submission = $stmt->fetch();
} catch (PDOException $e) {
    $submission = null;
}

// ─── 4. Dynamic Status & Time Calculation ─────────────────────
$nowTs    = time();
$dueTs    = strtotime($assignment['due_date']);
$diffSecs = $dueTs - $nowTs;
$isPast   = $diffSecs < 0;

if ($submission) {
    $displayStatus = 'Submitted';
    $statusBadgeClass = 'badge-status-submitted';
    $statusIcon = 'bi-check-circle-fill';
    $statusDesc = 'You have submitted your work for this assignment.';
} elseif ($isPast) {
    $displayStatus = 'Overdue';
    $statusBadgeClass = 'badge-status-overdue';
    $statusIcon = 'bi-exclamation-octagon-fill';
    $statusDesc = 'The submission deadline has passed. No submission was recorded.';
} elseif ($diffSecs <= 48 * 3600) {
    $displayStatus = 'Due Soon';
    $statusBadgeClass = 'badge-status-pending';
    $statusIcon = 'bi-alarm-fill';
    $hoursLeft = max(1, round($diffSecs / 3600));
    $statusDesc = "Deadline approaching! Due in approximately {$hoursLeft} hours.";
} else {
    $displayStatus = 'Active';
    $statusBadgeClass = 'badge-status-graded';
    $statusIcon = 'bi-calendar-check-fill';
    $daysLeft = ceil($diffSecs / 86400);
    $statusDesc = "Open for submissions. Due in {$daysLeft} days.";
}

// ─── 5. Check Attachment Metadata On Disk ──────────────────────
$hasValidAttachment = false;
$attachmentFileSize = '0 KB';
$attachmentExt = '';
$attachmentName = '';
$attachmentIcon = 'bi-file-earmark-arrow-down-fill text-primary';

if (!empty($assignment['attachment'])) {
    $cleanedPath = str_replace(['../', '..\\'], '', $assignment['attachment']);
    $absPath = __DIR__ . '/../' . $cleanedPath;
    if (file_exists($absPath) && is_file($absPath)) {
        $hasValidAttachment = true;
        $bytes = (int)filesize($absPath);
        if ($bytes >= 1048576) {
            $attachmentFileSize = number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            $attachmentFileSize = number_format($bytes / 1024, 1) . ' KB';
        } else {
            $attachmentFileSize = $bytes . ' B';
        }
        $attachmentExt  = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $attachmentName = basename($absPath);

        $iconMap = [
            'pdf'  => 'bi-file-earmark-pdf-fill text-danger',
            'doc'  => 'bi-file-earmark-word-fill text-primary',
            'docx' => 'bi-file-earmark-word-fill text-primary',
            'ppt'  => 'bi-file-earmark-ppt-fill text-warning',
            'pptx' => 'bi-file-earmark-ppt-fill text-warning',
            'zip'  => 'bi-file-earmark-zip-fill text-info',
            'txt'  => 'bi-file-earmark-text-fill text-secondary',
        ];
        $attachmentIcon = $iconMap[$attachmentExt] ?? 'bi-file-earmark-fill text-secondary';
    }
}

$studentRollNo = $studentProfile['roll_number'] ?? '';

// Include layout headers
include 'includes/student_header.php';
include 'includes/student_sidebar.php';
?>

<!-- ── Main Content Area ──────────────────────────────────────── -->
<div class="admin-main">

    <?php include 'includes/student_topbar.php'; ?>

    <main class="admin-content p-3 p-md-4">

        <!-- Breadcrumb / Header Title -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-journal-text text-emerald me-2"></i>Assignment Details
                </h4>
                <p class="text-muted small mb-0">
                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($assignment['subject_code']) ?></span>
                    <?= htmlspecialchars($assignment['subject_name']) ?> &bull; <?= htmlspecialchars($assignment['program_name']) ?>
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="assignments.php" class="text-decoration-none">Assignments</a></li>
                    <li class="breadcrumb-item active" aria-current="page">View Details</li>
                </ol>
            </nav>
        </div>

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

        <!-- Dynamic Status Banner -->
        <div class="alert <?= $isPast && !$submission ? 'alert-danger' : ($displayStatus === 'Due Soon' ? 'alert-warning' : ($submission ? 'alert-success' : 'alert-info')) ?> border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4 rounded-3">
            <div class="d-flex align-items-center gap-3">
                <i class="bi <?= $statusIcon ?> fs-2"></i>
                <div>
                    <div class="fw-bold fs-6">
                        Status: <span class="badge <?= $statusBadgeClass ?> px-2 py-1"><?= htmlspecialchars($displayStatus) ?></span>
                        <?php if (!$submission): ?>
                            <span class="badge bg-secondary-subtle text-dark border ms-1">Not Submitted</span>
                        <?php endif; ?>
                    </div>
                    <small class="mb-0"><?= htmlspecialchars($statusDesc) ?></small>
                </div>
            </div>
            <div class="d-none d-md-block text-end">
                <small class="text-muted d-block" style="font-size:0.75rem;">CURRENT TIME</small>
                <strong class="text-dark small"><?= date('M d, Y h:i A') ?></strong>
            </div>
        </div>

        <div class="row g-4">

            <!-- Left Col (8 cols): Main Assignment Details -->
            <div class="col-lg-8">

                <!-- Assignment Overview Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-text text-emerald fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($assignment['title']) ?></h5>
                        </div>
                        <span class="badge bg-light text-dark border fs-6">
                            <i class="bi bi-award text-warning me-1"></i><?= (int)$assignment['total_marks'] ?> Total Marks
                        </span>
                    </div>

                    <div class="card-body p-4">

                        <!-- Meta badges bar -->
                        <div class="d-flex flex-wrap gap-2 mb-4 p-3 bg-light rounded-3 border">
                            <div class="me-3">
                                <small class="text-muted d-block" style="font-size:0.72rem;">COURSE CODE</small>
                                <span class="fw-bold text-dark">
                                    <?= htmlspecialchars($assignment['subject_code']) ?>
                                </span>
                            </div>
                            <div class="vr me-3 d-none d-sm-block"></div>
                            <div class="me-3">
                                <small class="text-muted d-block" style="font-size:0.72rem;">ASSIGNED DATE</small>
                                <span class="fw-semibold text-dark">
                                    <i class="bi bi-calendar3 me-1 text-muted"></i><?= date('M d, Y', strtotime($assignment['assigned_date'])) ?>
                                </span>
                            </div>
                            <div class="vr me-3 d-none d-sm-block"></div>
                            <div>
                                <small class="text-muted d-block" style="font-size:0.72rem;">SUBMISSION DEADLINE</small>
                                <span class="fw-bold <?= $isPast ? 'text-danger' : 'text-primary' ?>">
                                    <i class="bi bi-clock-history me-1"></i><?= date('M d, Y h:i A', $dueTs) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Assignment Description / Instructions -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-dark mb-2">
                                <i class="bi bi-card-text text-emerald me-1"></i>Assignment Instructions &amp; Description
                            </h6>
                            <div class="p-3 bg-white rounded-3 border text-dark" style="white-space: pre-wrap; line-height: 1.8; min-height: 130px; font-size: 0.95rem;">
                                <?= htmlspecialchars($assignment['description']) ?>
                            </div>
                        </div>

                        <!-- Teacher Reference Material / Attachment (if provided) -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-dark mb-2">
                                <i class="bi bi-paperclip text-emerald me-1"></i>Reference Attachment
                            </h6>

                            <?php if ($hasValidAttachment): ?>
                                <div class="p-3 rounded-3 border bg-light shadow-sm d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 bg-white p-2 border shadow-sm text-center" style="width: 52px; height: 52px;">
                                            <i class="bi <?= $attachmentIcon ?> fs-2"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark text-truncate" style="max-width: 320px;">
                                                <?= htmlspecialchars($attachmentName) ?>
                                            </div>
                                            <div class="text-muted small">
                                                <span class="badge bg-white text-dark border me-1 text-uppercase"><?= htmlspecialchars($attachmentExt) ?></span>
                                                Size: <strong><?= htmlspecialchars($attachmentFileSize) ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <!-- Secure Download Endpoint Link -->
                                        <a href="download_assignment.php?id=<?= (int)$assignment['id'] ?>"
                                           class="btn btn-success btn-sm px-3 d-inline-flex align-items-center gap-2 shadow-sm"
                                           style="background:#059669; border-color:#059669;">
                                            <i class="bi bi-download fs-6"></i>
                                            <span>Download Attachment</span>
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small fst-italic p-3 bg-light rounded-3 border d-flex align-items-center gap-2">
                                    <i class="bi bi-info-circle text-secondary"></i>
                                    <span>No reference file was attached to this assignment by the course instructor.</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- ── Submission Action Buttons ─────────────────── -->
                        <div class="mt-4">
                            <?php if ($submission && $submission['status'] === 'graded'): ?>
                                <!-- Graded: locked, download only -->
                                <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-3">
                                    <i class="bi bi-patch-check-fill fs-3 text-success flex-shrink-0"></i>
                                    <div>
                                        <div class="fw-bold">Assignment Graded</div>
                                        <small>Your submission has been evaluated. You cannot resubmit a graded assignment.</small>
                                    </div>
                                </div>
                                <a href="download_submission.php?id=<?= (int)$submission['id'] ?>"
                                   class="btn btn-outline-success d-inline-flex align-items-center gap-2 mt-2">
                                    <i class="bi bi-download"></i>Download My Submission
                                </a>
                            <?php elseif ($submission): ?>
                                <!-- Already submitted, not yet graded — allow resubmit + download -->
                                <div class="d-flex flex-wrap gap-3">
                                    <a href="submit_assignment.php?id=<?= $assignmentId ?>"
                                       class="btn btn-warning fw-semibold px-4 py-2 d-inline-flex align-items-center gap-2">
                                        <i class="bi bi-arrow-repeat fs-6"></i>Resubmit Assignment
                                    </a>
                                    <a href="download_submission.php?id=<?= (int)$submission['id'] ?>"
                                       class="btn btn-outline-secondary fw-semibold px-4 py-2 d-inline-flex align-items-center gap-2">
                                        <i class="bi bi-download fs-6"></i>Download My Submission
                                    </a>
                                </div>
                            <?php elseif (!$isPast): ?>
                                <!-- Not yet submitted and deadline not passed -->
                                <a href="submit_assignment.php?id=<?= $assignmentId ?>"
                                   class="btn btn-success fw-semibold px-5 py-2 d-inline-flex align-items-center gap-2 shadow-sm"
                                   style="background:#059669; border-color:#059669;">
                                    <i class="bi bi-cloud-upload fs-6"></i>Submit Assignment
                                </a>
                            <?php else: ?>
                                <!-- Past deadline, no submission -->
                                <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-3">
                                    <i class="bi bi-exclamation-octagon-fill fs-3 flex-shrink-0"></i>
                                    <div>
                                        <div class="fw-bold">Deadline Passed — Not Submitted</div>
                                        <small>You may still submit but it will be recorded as <span class="badge bg-danger px-2">Late</span>.</small>
                                    </div>
                                </div>
                                <a href="submit_assignment.php?id=<?= $assignmentId ?>"
                                   class="btn btn-danger fw-semibold px-4 py-2 d-inline-flex align-items-center gap-2 mt-2">
                                    <i class="bi bi-cloud-upload fs-6"></i>Submit Late
                                </a>
                            <?php endif; ?>
                        </div>

                    </div><!-- /.card-body -->
                </div>

                <!-- Previous Submission Status Card (if student already submitted) -->
                <?php if ($submission): ?>
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-cloud-check-fill text-success fs-5"></i>
                                <h5 class="fw-bold mb-0 text-dark">Your Submission Record</h5>
                            </div>
                            <span class="badge bg-success text-white px-3 py-1">
                                <i class="bi bi-check2-circle me-1"></i>Recorded
                            </span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <span class="text-muted small d-block">Submitted File:</span>
                                    <span class="fw-semibold text-dark">
                                        <i class="bi bi-file-earmark-code me-1 text-emerald"></i><?= htmlspecialchars($submission['file_name']) ?>
                                    </span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted small d-block">Turned In At:</span>
                                    <span class="fw-semibold text-dark">
                                        <?= date('M d, Y h:i A', strtotime($submission['submitted_at'])) ?>
                                    </span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted small d-block">Evaluation Status:</span>
                                    <span class="badge bg-light text-dark border px-2 py-1 text-capitalize">
                                        <?= htmlspecialchars($submission['submission_status']) ?>
                                    </span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted small d-block">Marks Awarded:</span>
                                    <?php if ($submission['marks'] !== null): ?>
                                        <span class="fw-bold text-success fs-6">
                                            <?= (int)$submission['marks'] ?> / <?= (int)$assignment['total_marks'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Pending Teacher Evaluation</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($submission['feedback'])): ?>
                                    <div class="col-12 mt-3">
                                        <span class="text-muted small d-block mb-1">Teacher Feedback:</span>
                                        <div class="p-3 bg-light rounded-2 border small">
                                            <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <!-- Download own submission -->
                                <div class="col-12 mt-2 d-flex gap-3">
                                    <a href="download_submission.php?id=<?= (int)$submission['id'] ?>"
                                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2">
                                        <i class="bi bi-download"></i>Download My Submission
                                    </a>
                                    <?php if ($submission['status'] !== 'graded'): ?>
                                        <a href="submit_assignment.php?id=<?= $assignmentId ?>"
                                           class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-2">
                                            <i class="bi bi-arrow-repeat"></i>Resubmit
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div><!-- /.col-lg-8 -->

            <!-- Right Col (4 cols): Course & Instructor Metadata -->
            <div class="col-lg-4">

                <!-- Course & Academic Scope Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-book text-emerald me-1"></i>Academic Scope
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Course Code:</span>
                            <span class="badge bg-light text-dark border fw-bold"><?= htmlspecialchars($assignment['subject_code']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Subject Name:</span>
                            <span class="fw-semibold text-dark text-end small"><?= htmlspecialchars($assignment['subject_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Degree Program:</span>
                            <span class="fw-semibold text-dark small text-end"><?= htmlspecialchars($assignment['program_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Semester:</span>
                            <span class="fw-semibold text-dark small"><?= htmlspecialchars($assignment['semester_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted small">Credit Hours:</span>
                            <span class="badge bg-emerald text-white rounded-pill"><?= (int)$assignment['credit_hours'] ?> Credit Hrs</span>
                        </div>
                    </div>
                </div>

                <!-- Instructor Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-person-badge text-emerald me-1"></i>Course Instructor
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold bg-primary shadow-sm"
                                 style="width: 44px; height: 44px; font-size: 1.1rem; flex-shrink:0;">
                                <?= strtoupper(substr($assignment['teacher_name'], 0, 1)) ?>
                            </div>
                            <div class="text-truncate">
                                <div class="fw-bold text-dark"><?= htmlspecialchars($assignment['teacher_name']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($assignment['teacher_dept'] ?? 'Faculty') ?></div>
                            </div>
                        </div>

                        <div class="small">
                            <div class="py-1">
                                <i class="bi bi-envelope text-muted me-2"></i>
                                <span class="text-muted"><?= htmlspecialchars($assignment['teacher_email']) ?></span>
                            </div>
                            <div class="py-1">
                                <i class="bi bi-card-text text-muted me-2"></i>
                                <span class="text-muted">Staff ID: <?= htmlspecialchars($assignment['teacher_emp_id']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Back button -->
                <div class="d-grid">
                    <a href="assignments.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Back to Assignments
                    </a>
                </div>

            </div><!-- /.col-lg-4 -->

        </div><!-- /.row -->

    </main>

<?php include 'includes/student_footer.php'; ?>
