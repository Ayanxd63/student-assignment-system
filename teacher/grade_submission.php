<?php
/**
 * ============================================================
 * grade_submission.php — Teacher: Grade a Student Submission
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  1. requireRole(ROLE_TEACHER) — teacher-only.
 *  2. Resolves teachers.id from session user_id (never from GET/POST).
 *  3. Verifies submission → assignment → teacher ownership via JOIN.
 *  4. CSRF token required on all POST requests.
 *  5. marks validated server-side: numeric, 0 <= marks <= total_marks.
 *  6. graded_by set to the authenticated teacher's users.id (from session).
 *  7. Never trusts GET/POST for teacher ID, student ID, assignment ID,
 *     total_marks or graded_by.
 *
 * USAGE: teacher/grade_submission.php?id=<submission_id>
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$pageTitle   = 'Grade Submission';
$currentPage = 'submissions';

$loggedInUserId = getUserId();   // users.id of the logged-in teacher
$submissionId   = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($submissionId <= 0) {
    setFlash('error', 'Invalid submission ID.');
    redirect('submissions.php');
}

// ─── 1. Resolve teachers.id ───────────────────────────────────
$teacherId = null;
try {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$loggedInUserId]);
    $row = $stmt->fetch();
    if ($row) {
        $teacherId = (int)$row['id'];
    } else {
        setFlash('error', 'Teacher profile not found. Contact administrator.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error resolving teacher profile.');
    redirect('dashboard.php');
}

// ─── 2. Fetch Submission (with full teacher ownership check) ───
$submission = null;
try {
    $stmt = $pdo->prepare("
        SELECT sub.id              AS submission_id,
               sub.file_name, sub.file_path, sub.submitted_at,
               sub.status         AS submission_status,
               sub.marks          AS awarded_marks,
               sub.feedback,
               sub.graded_at,

               a.id               AS assignment_id,
               a.title            AS assignment_title,
               a.due_date,
               a.total_marks,
               a.status           AS assignment_status,

               s.subject_name, s.subject_code,

               p.program_name, p.program_code,
               sem.semester_name,

               u_student.full_name AS student_name,
               u_student.email     AS student_email,
               st.roll_number,

               u_grader.full_name  AS grader_name
        FROM submissions sub
        JOIN assignments a   ON sub.assignment_id = a.id
        JOIN subjects s      ON a.subject_id       = s.id
        JOIN programs p      ON s.program_id       = p.id
        JOIN semesters sem   ON s.semester_id      = sem.id
        JOIN students st     ON sub.student_id     = st.id
        JOIN users u_student ON st.user_id         = u_student.id
        LEFT JOIN users u_grader ON sub.graded_by  = u_grader.id
        WHERE sub.id = ? AND a.teacher_id = ?
        LIMIT 1
    ");
    $stmt->execute([$submissionId, $teacherId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        setFlash('error', 'Submission not found or you do not have permission to grade it.');
        redirect('submissions.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error loading submission.');
    redirect('submissions.php');
}

// ─── 3. Check file existence for display ──────────────────────
$hasFile = false;
$allowedBaseDir = realpath(__DIR__ . '/../uploads/submissions');
if ($allowedBaseDir && !empty($submission['file_path'])) {
    $cleanedRel   = str_replace(['../', '..\\'], '', $submission['file_path']);
    $absPath      = realpath(__DIR__ . '/../' . $cleanedRel);
    if ($absPath !== false && strpos($absPath, $allowedBaseDir) === 0 && is_file($absPath)) {
        $hasFile = true;
    }
}

// ─── 4. Handle POST — Save Grade ──────────────────────────────
$errors    = [];
$formMarks = '';
$formFeedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    $postedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        setFlash('error', 'Security token mismatch. Please try again.');
        redirect('grade_submission.php?id=' . $submissionId);
    }

    // Verify POST submission_id matches URL param
    $postSubId = isset($_POST['submission_id']) && is_numeric($_POST['submission_id'])
        ? (int)$_POST['submission_id'] : 0;
    if ($postSubId !== $submissionId) {
        setFlash('error', 'Form data mismatch. Please try again.');
        redirect('grade_submission.php?id=' . $submissionId);
    }

    // ── Marks Validation ──────────────────────────────────────
    $rawMarks      = trim($_POST['marks'] ?? '');
    $totalMarks    = (int)$submission['total_marks']; // fetched from DB — never from POST
    $formFeedback  = trim($_POST['feedback'] ?? '');

    if ($rawMarks === '') {
        $errors[] = 'Marks are required. Please enter a numeric value.';
    } elseif (!is_numeric($rawMarks)) {
        $errors[] = 'Marks must be a valid number (e.g., 18, 22.5).';
    } else {
        $marksFloat = (float)$rawMarks;
        if ($marksFloat < 0) {
            $errors[] = 'Marks cannot be negative.';
        } elseif ($marksFloat > $totalMarks) {
            $errors[] = "Marks cannot exceed the total marks for this assignment ({$totalMarks}).";
        } elseif ($rawMarks !== (string)round($marksFloat, 2)) {
            // Ensure no arbitrary precision oddities — safe check
        }
    }

    // Feedback length check (safety)
    if (mb_strlen($formFeedback) > 3000) {
        $errors[] = 'Feedback is too long (max 3000 characters).';
    }

    $formMarks = $rawMarks;

    if (empty($errors)) {
        try {
            $marksToSave = round((float)$rawMarks, 2);

            // graded_by = logged-in teacher's users.id (from session, NOT from POST)
            $stmt = $pdo->prepare("
                UPDATE submissions
                SET marks       = ?,
                    feedback    = ?,
                    status      = 'graded',
                    graded_at   = NOW(),
                    graded_by   = ?
                WHERE id = ? AND assignment_id = ?
            ");
            $stmt->execute([
                $marksToSave,
                $formFeedback !== '' ? $formFeedback : null,
                $loggedInUserId,   // users.id — matches FK → users.id
                $submissionId,
                (int)$submission['assignment_id'],
            ]);

            setFlash('success', 'Submission graded successfully! Marks and feedback have been saved.');

            // ── Notify the student that their work has been graded ─
            try {
                if (!function_exists('createNotification')) {
                    require_once __DIR__ . '/../includes/notifications.php';
                }
                $stuStmt = $pdo->prepare("
                    SELECT u.id AS student_user_id
                    FROM students st
                    JOIN users u ON st.user_id = u.id
                    WHERE st.id = (
                        SELECT student_id FROM submissions WHERE id = ? LIMIT 1
                    ) AND u.status = 'active'
                    LIMIT 1
                ");
                $stuStmt->execute([$submissionId]);
                $stuRow = $stuStmt->fetch();
                if ($stuRow) {
                    $hasFeedback = !empty($formFeedback);
                    $notifTitle  = "Assignment Graded: {$submission['assignment_title']}";
                    $notifMsg    = "Your submission for \"{$submission['assignment_title']}\""
                        . " ({$submission['subject_code']}) has been graded."
                        . " Marks awarded: {$marksToSave}/{$totalMarks}."
                        . ($hasFeedback ? " Teacher feedback is available." : '');
                    createNotification(
                        $pdo,
                        (int)$stuRow['student_user_id'],
                        $notifTitle,
                        $notifMsg,
                        'grade_released',
                        (int)$submission['assignment_id'],
                        'marks_feedback.php'
                    );
                }
            } catch (Exception $e) {
                error_log('grade_submission notification error: ' . $e->getMessage());
            }
            // ─────────────────────────────────────────────────────────

            redirect('grade_submission.php?id=' . $submissionId);

        } catch (PDOException $e) {
            $errors[] = 'Database error saving grade: ' . $e->getMessage();
        }
    }
} else {
    // Pre-fill form with existing grading if re-editing
    $formMarks    = $submission['awarded_marks'] !== null ? $submission['awarded_marks'] : '';
    $formFeedback = $submission['feedback'] ?? '';
}

// ─── 5. CSRF Token ────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ─── 6. Computed display helpers ──────────────────────────────
$isGraded      = $submission['submission_status'] === 'graded';
$dueTs         = strtotime($submission['due_date']);
$submittedTs   = strtotime($submission['submitted_at']);
$isLate        = $submission['submission_status'] === 'late';
$totalMarks    = (int)$submission['total_marks'];

$statusBadge = [
    'submitted'   => ['class' => 'bg-primary-subtle text-primary',   'icon' => 'bi-upload',          'label' => 'Submitted'],
    'late'        => ['class' => 'bg-danger-subtle text-danger',     'icon' => 'bi-clock-history',   'label' => 'Late Submission'],
    'graded'      => ['class' => 'bg-success-subtle text-success',   'icon' => 'bi-check-circle',    'label' => 'Graded'],
    'resubmitted' => ['class' => 'bg-info-subtle text-info',         'icon' => 'bi-arrow-repeat',    'label' => 'Resubmitted'],
][$submission['submission_status']] ?? ['class' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-question', 'label' => 'Unknown'];

// File ext for icon
$fileExt = '';
$fileIcon = 'bi-file-earmark-fill text-secondary';
if (!empty($submission['file_name'])) {
    $fileExt = strtolower(pathinfo($submission['file_name'], PATHINFO_EXTENSION));
    $iconMap = [
        'pdf'  => 'bi-file-earmark-pdf-fill text-danger',
        'doc'  => 'bi-file-earmark-word-fill text-primary',
        'docx' => 'bi-file-earmark-word-fill text-primary',
        'ppt'  => 'bi-file-earmark-ppt-fill text-warning',
        'pptx' => 'bi-file-earmark-ppt-fill text-warning',
        'zip'  => 'bi-file-earmark-zip-fill text-info',
        'txt'  => 'bi-file-earmark-text-fill text-secondary',
    ];
    $fileIcon = $iconMap[$fileExt] ?? 'bi-file-earmark-fill text-secondary';
}

include 'includes/teacher_header.php';
include 'includes/teacher_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/teacher_topbar.php'; ?>

    <main class="admin-body">

        <!-- Page Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="submissions.php" class="text-decoration-none">Submissions</a></li>
                        <li class="breadcrumb-item active">Grade Submission</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-patch-check me-2" style="color:#7c3aed;"></i>Grade Student Submission
                </h3>
                <small class="text-muted"><?= htmlspecialchars($submission['assignment_title']) ?> &bull; <?= htmlspecialchars($submission['subject_code']) ?></small>
            </div>
            <a href="submissions.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Submissions
            </a>
        </div>

        <!-- Flash Messages -->
        <?php if ($msg = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 auto-dismiss" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><?= htmlspecialchars($msg) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($msg = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><?= htmlspecialchars($msg) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Validation Errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                <div>
                    <strong>Grading could not be saved:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- ── Left Column: Student & Assignment Info + Grading Form ── -->
            <div class="col-lg-8">

                <!-- Student Information Card -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-person-badge" style="color:#7c3aed;"></i>
                            Student Information
                        </h6>
                        <span class="badge <?= $statusBadge['class'] ?> px-3 py-1">
                            <i class="bi <?= $statusBadge['icon'] ?> me-1"></i><?= $statusBadge['label'] ?>
                        </span>
                    </div>
                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Student Name</small>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($submission['student_name']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Roll Number</small>
                                <span class="badge bg-light text-dark border font-monospace fs-6"><?= htmlspecialchars($submission['roll_number']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Program</small>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($submission['program_name']) ?></span>
                                <span class="badge bg-light text-dark border ms-1"><?= htmlspecialchars($submission['program_code']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Semester</small>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($submission['semester_name']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assignment & Submission Info Card -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-journal-text" style="color:#7c3aed;"></i>
                            Assignment &amp; Submission Details
                        </h6>
                        <span class="badge bg-warning text-dark px-3 py-1">
                            <i class="bi bi-award me-1"></i>Total: <?= $totalMarks ?> Marks
                        </span>
                    </div>
                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Assignment Title</small>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($submission['assignment_title']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Subject</small>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($submission['subject_name']) ?></span>
                                <span class="badge bg-light text-dark border font-monospace ms-1"><?= htmlspecialchars($submission['subject_code']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Due Date</small>
                                <span class="fw-semibold text-dark <?= time() > $dueTs ? 'text-danger' : '' ?>">
                                    <i class="bi bi-calendar-event me-1"></i><?= date('M d, Y h:i A', $dueTs) ?>
                                </span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Submitted At</small>
                                <span class="fw-semibold text-dark">
                                    <i class="bi bi-clock-history me-1"></i><?= date('M d, Y h:i A', $submittedTs) ?>
                                    <?php if ($isLate): ?>
                                        <span class="badge bg-danger ms-1">Late</span>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <!-- Submitted File -->
                            <div class="col-12">
                                <small class="text-muted d-block mb-1">Submitted File</small>
                                <?php if ($hasFile): ?>
                                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                                        <i class="bi <?= $fileIcon ?> fs-2"></i>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-semibold text-dark text-truncate"><?= htmlspecialchars($submission['file_name']) ?></div>
                                            <small class="text-muted text-uppercase"><?= htmlspecialchars($fileExt) ?> file</small>
                                        </div>
                                        <a href="download_submission.php?id=<?= $submissionId ?>"
                                           class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 flex-shrink-0">
                                            <i class="bi bi-download"></i>
                                            <span class="d-none d-sm-inline">Download</span>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-0">
                                        <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                                        <span class="small">The submitted file could not be located on the server.</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($isGraded && $submission['graded_at']): ?>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Graded At</small>
                                <span class="fw-semibold text-success">
                                    <i class="bi bi-check-circle me-1"></i><?= date('M d, Y h:i A', strtotime($submission['graded_at'])) ?>
                                </span>
                            </div>
                            <?php if (!empty($submission['grader_name'])): ?>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Graded By</small>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($submission['grader_name']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ── Grading Form ──────────────────────────────── -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-pencil-square" style="color:#7c3aed;"></i>
                            <?= $isGraded ? 'Update Grade &amp; Feedback' : 'Enter Marks &amp; Feedback' ?>
                        </h6>
                        <?php if ($isGraded): ?>
                            <span class="badge bg-success-subtle text-success px-3 py-1">
                                <i class="bi bi-check-circle me-1"></i>Already Graded
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="p-4">

                        <form action="grade_submission.php?id=<?= $submissionId ?>"
                              method="POST"
                              id="gradeForm"
                              novalidate>

                            <input type="hidden" name="csrf_token"    value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="submission_id" value="<?= $submissionId ?>">

                            <!-- Marks Input -->
                            <div class="mb-4">
                                <label for="marks" class="fw-semibold text-dark mb-2 d-block">
                                    <i class="bi bi-award text-warning me-1"></i>
                                    Marks Awarded <span class="text-danger">*</span>
                                    <span class="text-muted fw-normal">(out of <?= $totalMarks ?>)</span>
                                </label>
                                <div class="input-group" style="max-width:280px;">
                                    <input type="number"
                                           name="marks"
                                           id="marks"
                                           class="form-control form-control-lg fw-bold text-center <?= !empty($errors) && $formMarks !== '' ? 'is-invalid' : '' ?>"
                                           value="<?= htmlspecialchars((string)$formMarks) ?>"
                                           min="0"
                                           max="<?= $totalMarks ?>"
                                           step="0.5"
                                           placeholder="0"
                                           required
                                           autocomplete="off">
                                    <span class="input-group-text fw-bold fs-5">/ <?= $totalMarks ?></span>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Enter a value between <strong>0</strong> and <strong><?= $totalMarks ?></strong>.
                                    Marks are validated server-side.
                                </small>
                                <!-- Live marks indicator -->
                                <div id="marksPreview" class="mt-2 d-none">
                                    <span class="badge bg-light text-dark border fs-6 px-3 py-2" id="marksPreviewText"></span>
                                </div>
                            </div>

                            <!-- Feedback Textarea -->
                            <div class="mb-4">
                                <label for="feedback" class="fw-semibold text-dark mb-2 d-block">
                                    <i class="bi bi-chat-left-text text-primary me-1"></i>
                                    Teacher Feedback
                                    <span class="text-muted fw-normal small">(optional — max 3000 characters)</span>
                                </label>
                                <textarea name="feedback"
                                          id="feedback"
                                          class="form-control"
                                          rows="5"
                                          maxlength="3000"
                                          placeholder="Provide constructive feedback to the student about their submission..."><?= htmlspecialchars($formFeedback) ?></textarea>
                                <div class="d-flex justify-content-between mt-1">
                                    <small class="text-muted">
                                        <i class="bi bi-shield-check text-success me-1"></i>
                                        Feedback is stored securely and displayed only to the submitting student.
                                    </small>
                                    <small class="text-muted" id="feedbackCount">0 / 3000</small>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex flex-column flex-sm-row gap-3 pt-2 border-top">
                                <button type="submit"
                                        id="saveGradeBtn"
                                        class="btn fw-semibold px-5 py-2 d-inline-flex align-items-center gap-2 text-white"
                                        style="background:#7c3aed; border-color:#7c3aed;">
                                    <i class="bi bi-patch-check-fill fs-6" id="saveIcon"></i>
                                    <span id="saveBtnText">
                                        <?= $isGraded ? 'Update Grade' : 'Save Grade' ?>
                                    </span>
                                </button>
                                <a href="submissions.php"
                                   class="btn btn-outline-secondary fw-semibold px-4 py-2">
                                    <i class="bi bi-x-lg me-1"></i>Cancel
                                </a>
                            </div>

                        </form>
                    </div>
                </div>

            </div><!-- /.col-lg-8 -->

            <!-- ── Right Column: Quick Reference ──────────────── -->
            <div class="col-lg-4">

                <!-- Current Grade Summary -->
                <?php if ($isGraded): ?>
                <div class="admin-card mb-4" style="border-left: 4px solid #22c55e !important;">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-graph-up-arrow text-success"></i>
                            Current Grade
                        </h6>
                    </div>
                    <div class="p-4 text-center">
                        <div class="display-4 fw-bold mb-1" style="color:#7c3aed;">
                            <?= (float)$submission['awarded_marks'] ?>
                        </div>
                        <div class="text-muted small mb-2">out of <?= $totalMarks ?> marks</div>
                        <?php
                            $pct = $totalMarks > 0 ? round(((float)$submission['awarded_marks'] / $totalMarks) * 100, 1) : 0;
                            $pctClass = $pct >= 60 ? 'text-success' : ($pct >= 40 ? 'text-warning' : 'text-danger');
                        ?>
                        <div class="fs-3 fw-bold <?= $pctClass ?>">
                            <?= $pct ?>%
                        </div>
                        <div class="progress mt-2" style="height: 8px;">
                            <div class="progress-bar <?= $pct >= 60 ? 'bg-success' : ($pct >= 40 ? 'bg-warning' : 'bg-danger') ?>"
                                 role="progressbar"
                                 style="width: <?= $pct ?>%"
                                 aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                        <?php if (!empty($submission['feedback'])): ?>
                        <div class="mt-3 text-start">
                            <small class="text-muted d-block mb-1">Current Feedback:</small>
                            <div class="p-2 bg-light rounded-2 border small text-dark" style="max-height:100px; overflow-y:auto;">
                                <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Grading Guidelines -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-info-circle" style="color:#7c3aed;"></i>
                            Grading Guidelines
                        </h6>
                    </div>
                    <div class="p-3">
                        <ul class="list-unstyled mb-0 small">
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>Enter marks between <strong>0</strong> and <strong><?= $totalMarks ?></strong>.</span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>Feedback is optional but strongly recommended.</span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>You can update a grade any time before the student resubmits.</span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-exclamation-triangle-fill text-warning mt-1 flex-shrink-0"></i>
                                <span>If a student resubmits, the status resets and the submission will require re-grading.</span>
                            </li>
                            <li class="d-flex gap-2 text-muted">
                                <i class="bi bi-shield-check text-primary mt-1 flex-shrink-0"></i>
                                <span>All grades are validated server-side. Browser values are not trusted.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Assignment Quick Info -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-bookmark" style="color:#7c3aed;"></i>
                            Assignment Info
                        </h6>
                    </div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Subject Code:</span>
                            <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($submission['subject_code']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Program:</span>
                            <span class="fw-semibold small text-dark"><?= htmlspecialchars($submission['program_code']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Semester:</span>
                            <span class="fw-semibold small text-dark"><?= htmlspecialchars($submission['semester_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted small">Total Marks:</span>
                            <span class="badge bg-warning text-dark"><?= $totalMarks ?></span>
                        </div>
                    </div>
                </div>

            </div><!-- /.col-lg-4 -->

        </div><!-- /.row -->

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->

<script>
(function () {
    var marksInput    = document.getElementById('marks');
    var totalMarks    = <?= $totalMarks ?>;
    var preview       = document.getElementById('marksPreview');
    var previewText   = document.getElementById('marksPreviewText');
    var feedbackArea  = document.getElementById('feedback');
    var feedbackCount = document.getElementById('feedbackCount');
    var saveBtn       = document.getElementById('saveGradeBtn');
    var saveTxt       = document.getElementById('saveBtnText');
    var saveIco       = document.getElementById('saveIcon');

    // Live marks preview
    marksInput.addEventListener('input', function () {
        var val = parseFloat(this.value);
        if (!isNaN(val) && this.value !== '') {
            var pct = totalMarks > 0 ? Math.round((val / totalMarks) * 100 * 10) / 10 : 0;
            preview.classList.remove('d-none');
            previewText.textContent = val + ' / ' + totalMarks + ' = ' + pct + '%';
            previewText.className = 'badge fs-6 px-3 py-2 ' +
                (pct >= 60 ? 'bg-success text-white' : (pct >= 40 ? 'bg-warning text-dark' : 'bg-danger text-white'));
        } else {
            preview.classList.add('d-none');
        }
    });

    // Trigger once for prefilled value
    if (marksInput.value !== '') {
        marksInput.dispatchEvent(new Event('input'));
    }

    // Feedback character count
    function updateCount() {
        feedbackCount.textContent = feedbackArea.value.length + ' / 3000';
    }
    feedbackArea.addEventListener('input', updateCount);
    updateCount();

    // Submit loading state
    document.getElementById('gradeForm').addEventListener('submit', function (e) {
        var val = parseFloat(marksInput.value);
        if (marksInput.value === '' || isNaN(val)) {
            e.preventDefault();
            alert('Please enter a valid numeric marks value.');
            return;
        }
        if (val < 0 || val > totalMarks) {
            e.preventDefault();
            alert('Marks must be between 0 and ' + totalMarks + '.');
            return;
        }
        saveBtn.disabled  = true;
        saveIco.className = 'spinner-border spinner-border-sm';
        saveTxt.textContent = 'Saving...';
    });
})();
</script>
