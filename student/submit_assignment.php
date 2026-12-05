<?php
/**
 * ============================================================
 * submit_assignment.php — Student Assignment Submission Portal
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY & AUTHORIZATION:
 *  1. Requires authenticated student session (ROLE_STUDENT).
 *  2. Verifies the assignment belongs to the student's Program + Semester.
 *  3. Blocks submissions after the due date only if already graded.
 *  4. NEVER trusts GET/POST IDs — verifies all against MySQL.
 *  5. Whitelists allowed file extensions and MIME types server-side.
 *  6. Generates a cryptographically random UUID-based filename.
 *  7. Uses realpath() for directory traversal prevention.
 *  8. On resubmission: updates existing row, removes old file from disk.
 *  9. Status set to 'submitted' if on-time; 'late' if past due date.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$pageTitle   = 'Submit Assignment';
$currentPage = 'assignments';

$userId       = getUserId();
$assignmentId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment ID.');
    redirect('assignments.php');
}

// ─── 1. Resolve Student Profile ───────────────────────────────
$studentProfile = null;
$studentId      = null;
$programId      = null;
$semesterId     = null;

try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.roll_number, s.program_id, s.semester_id,
               p.program_name, p.program_code,
               sem.semester_name,
               u.full_name AS student_full_name
        FROM users u
        JOIN students s    ON u.id = s.user_id
        JOIN programs p    ON s.program_id = p.id
        JOIN semesters sem  ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentProfile = $stmt->fetch();

    if ($studentProfile) {
        $studentId  = (int)$studentProfile['student_id'];
        $programId  = (int)$studentProfile['program_id'];
        $semesterId = (int)$studentProfile['semester_id'];
    } else {
        setFlash('error', 'Student profile not found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving profile: ' . $e->getMessage());
    redirect('dashboard.php');
}

// ─── 2. Fetch & Scope Assignment ──────────────────────────────
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.description, a.due_date, a.total_marks,
               a.status AS assignment_status,
               s.subject_name, s.subject_code, s.program_id, s.semester_id,
               u.full_name AS teacher_name
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        JOIN teachers t ON a.teacher_id = t.id
        JOIN users u    ON t.user_id = u.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId]);
    $assignment = $stmt->fetch();

    if (!$assignment) {
        setFlash('error', 'Assignment not found.');
        redirect('assignments.php');
    }

    if ((int)$assignment['program_id'] !== $programId || (int)$assignment['semester_id'] !== $semesterId) {
        setFlash('error', 'Access Denied: This assignment is not in your academic scope.');
        redirect('assignments.php');
    }

    if ($assignment['assignment_status'] !== 'active') {
        setFlash('error', 'This assignment is not currently active.');
        redirect('assignments.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error: ' . $e->getMessage());
    redirect('assignments.php');
}

// ─── 3. Check Existing Submission ─────────────────────────────
$existingSubmission = null;
try {
    $stmt = $pdo->prepare("
        SELECT id, file_name, file_path, submitted_at, status, marks, feedback
        FROM submissions
        WHERE assignment_id = ? AND student_id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId, $studentId]);
    $existingSubmission = $stmt->fetch();
} catch (PDOException $e) {
    $existingSubmission = null;
}

// Graded submissions are locked
if ($existingSubmission && $existingSubmission['status'] === 'graded') {
    setFlash('error', 'This submission has already been graded. Resubmission is not allowed after grading.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

$nowTs          = time();
$dueTs          = strtotime($assignment['due_date']);
$isPastDeadline = $nowTs > $dueTs;

// ─── 4. Handle POST ───────────────────────────────────────────
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    $postedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        setFlash('error', 'Security token mismatch. Please try again.');
        redirect('submit_assignment.php?id=' . $assignmentId);
    }

    // Verify form assignment_id matches URL param
    $formAssignmentId = isset($_POST['assignment_id']) && is_numeric($_POST['assignment_id'])
        ? (int)$_POST['assignment_id'] : 0;

    if ($formAssignmentId !== $assignmentId) {
        setFlash('error', 'Invalid form data. Please try again.');
        redirect('submit_assignment.php?id=' . $assignmentId);
    }

    // File validation
    $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];
    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'application/zip',
        'application/x-zip-compressed',
    ];
    $maxFileSizeBytes = 10 * 1024 * 1024; // 10 MB

    if (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select a file to upload.';
    } elseif ($_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server maximum upload size.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form maximum upload size.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server error: Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Server error: Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'File upload blocked by server extension.',
        ];
        $errors[] = $uploadErrors[$_FILES['submission_file']['error']] ?? 'Unknown upload error.';
    } else {
        $uploadedFile = $_FILES['submission_file'];
        $originalName = $uploadedFile['name'];
        $tmpPath      = $uploadedFile['tmp_name'];
        $uploadedSize = $uploadedFile['size'];

        if ($uploadedSize > $maxFileSizeBytes) {
            $errors[] = 'File size exceeds the 10 MB limit. Please compress your file and try again.';
        }

        $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($originalExt, $allowedExtensions, true)) {
            $errors[] = 'File type .' . htmlspecialchars($originalExt) . ' is not allowed. Permitted types: PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP.';
        }

        // Server-side MIME type check
        if (empty($errors) && function_exists('finfo_open')) {
            $finfo        = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
            if (!in_array($detectedMime, $allowedMimes, true)) {
                $errors[] = 'File content type is not permitted (detected: ' . htmlspecialchars($detectedMime) . ').';
            }
        }

        if (empty($errors)) {
            $uploadDir = realpath(__DIR__ . '/../uploads/submissions');
            if ($uploadDir === false || !is_dir($uploadDir)) {
                $errors[] = 'Server storage directory is unavailable. Contact the administrator.';
            } else {
                $randomHex  = bin2hex(random_bytes(16));
                $safeExt    = $originalExt;
                $storedName = $randomHex . '.' . $safeExt;
                $storedPath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
                $relPath    = 'uploads/submissions/' . $storedName;

                $destReal = realpath(dirname($storedPath));
                if ($destReal === false || strpos($destReal . DIRECTORY_SEPARATOR, $uploadDir . DIRECTORY_SEPARATOR) !== 0) {
                    // fallback: check without trailing sep
                    if ($destReal !== $uploadDir) {
                        $errors[] = 'Security error: Invalid storage path.';
                    }
                }

                if (empty($errors)) {
                    if (!move_uploaded_file($tmpPath, $storedPath)) {
                        $errors[] = 'Failed to save uploaded file. Please try again.';
                    } else {
                        $submissionStatus = $isPastDeadline ? 'late' : 'submitted';

                        try {
                            if ($existingSubmission) {
                                // Remove old file
                                $oldRelPath = $existingSubmission['file_path'];
                                $oldAbsPath = realpath(__DIR__ . '/../' . $oldRelPath);
                                if ($oldAbsPath !== false &&
                                    strpos($oldAbsPath, $uploadDir) === 0 &&
                                    is_file($oldAbsPath)) {
                                    @unlink($oldAbsPath);
                                }

                                $stmt = $pdo->prepare("
                                    UPDATE submissions
                                    SET file_name    = ?,
                                        file_path    = ?,
                                        submitted_at = NOW(),
                                        status       = ?,
                                        marks        = NULL,
                                        feedback     = NULL,
                                        graded_at    = NULL,
                                        graded_by    = NULL
                                    WHERE id = ? AND student_id = ? AND assignment_id = ?
                                ");
                                $stmt->execute([
                                    $originalName,
                                    $relPath,
                                    $submissionStatus,
                                    (int)$existingSubmission['id'],
                                    $studentId,
                                    $assignmentId,
                                ]);

                                setFlash('success', 'Your assignment has been resubmitted successfully.');
                            } else {
                                $stmt = $pdo->prepare("
                                    INSERT INTO submissions
                                        (assignment_id, student_id, file_name, file_path, submitted_at, status)
                                    VALUES (?, ?, ?, ?, NOW(), ?)
                                ");
                                $stmt->execute([
                                    $assignmentId,
                                    $studentId,
                                    $originalName,
                                    $relPath,
                                    $submissionStatus,
                                ]);

                                setFlash('success', 'Assignment submitted successfully! Your work has been recorded.');
                            }

                            // ── Notify the teacher who owns this assignment ───────
                            try {
                                if (!function_exists('createNotification')) {
                                    require_once __DIR__ . '/../includes/notifications.php';
                                }
                                // Find the teacher's user_id via assignment → teacher
                                $tStmt = $pdo->prepare("
                                    SELECT u.id AS teacher_user_id, u.full_name AS teacher_name
                                    FROM assignments a
                                    JOIN teachers t ON a.teacher_id = t.id
                                    JOIN users u    ON t.user_id    = u.id
                                    WHERE a.id = ? AND u.status = 'active'
                                    LIMIT 1
                                ");
                                $tStmt->execute([$assignmentId]);
                                $tRow = $tStmt->fetch();
                                if ($tRow) {
                                    $studentFullName = $studentProfile['student_full_name'] ?? getUserName();
                                    $rollNo          = $studentProfile['roll_number'] ?? '';
                                    $isResub         = !empty($existingSubmission);
                                    $notifTitle = $isResub
                                        ? "Resubmission: {$assignment['title']}"
                                        : "New Submission: {$assignment['title']}";
                                    $notifMsg = ($isResub ? 'Resubmission' : 'Submission') . " received from "
                                        . htmlspecialchars($studentFullName)
                                        . ($rollNo ? " (Roll: {$rollNo})" : '')
                                        . " for \"{$assignment['title']}\""
                                        . ($submissionStatus === 'late' ? ' [LATE]' : '') . '.';
                                    createNotification(
                                        $pdo,
                                        (int)$tRow['teacher_user_id'],
                                        $notifTitle,
                                        $notifMsg,
                                        'submission_received',
                                        $assignmentId,
                                        'submissions.php'
                                    );
                                }
                            } catch (Exception $e) {
                                error_log('submit_assignment notification error: ' . $e->getMessage());
                            }
                            // ─────────────────────────────────────────────────────

                            redirect('view_assignment.php?id=' . $assignmentId);

                        } catch (PDOException $e) {
                            if (is_file($storedPath)) @unlink($storedPath);
                            $errors[] = 'Database error recording submission: ' . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

// ─── 5. Generate CSRF Token ────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$daysLeft  = $isPastDeadline ? 0 : ceil(($dueTs - $nowTs) / 86400);
$hoursLeft = $isPastDeadline ? 0 : max(0, round(($dueTs - $nowTs) / 3600));

$studentRollNo = $studentProfile['roll_number'] ?? '';

include 'includes/student_header.php';
include 'includes/student_sidebar.php';
?>

<!-- ── Main Content Area ──────────────────────────────────────── -->
<div class="admin-main">

    <?php include 'includes/student_topbar.php'; ?>

    <main class="admin-content p-3 p-md-4">

        <!-- Page Header -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-cloud-arrow-up text-emerald me-2"></i>
                    <?= $existingSubmission ? 'Resubmit Assignment' : 'Submit Assignment' ?>
                </h4>
                <p class="text-muted small mb-0">
                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($assignment['subject_code']) ?></span>
                    <?= htmlspecialchars($assignment['subject_name']) ?>
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="assignments.php" class="text-decoration-none">Assignments</a></li>
                    <li class="breadcrumb-item"><a href="view_assignment.php?id=<?= $assignmentId ?>" class="text-decoration-none">View Assignment</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $existingSubmission ? 'Resubmit' : 'Submit' ?></li>
                </ol>
            </nav>
        </div>

        <!-- Validation Errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                <div>
                    <strong>Please fix the following:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Deadline Status Banner -->
        <?php if ($isPastDeadline): ?>
            <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
                <i class="bi bi-exclamation-octagon-fill fs-2 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">Submission Deadline Has Passed</div>
                    <small>Deadline was <strong><?= date('M d, Y h:i A', $dueTs) ?></strong>.
                    You may still submit, but it will be marked <span class="badge bg-danger px-2">Late</span>.</small>
                </div>
            </div>
        <?php elseif ($hoursLeft <= 48): ?>
            <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
                <i class="bi bi-alarm-fill fs-2 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">Deadline Approaching!</div>
                    <small>Due in approximately <strong><?= $hoursLeft ?> hour<?= $hoursLeft !== 1 ? 's' : '' ?></strong>
                    — <strong><?= date('M d, Y h:i A', $dueTs) ?></strong></small>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
                <i class="bi bi-calendar-check-fill fs-2 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">Open for Submission</div>
                    <small>Deadline: <strong><?= date('M d, Y h:i A', $dueTs) ?></strong>
                    — <?= $daysLeft ?> day<?= $daysLeft !== 1 ? 's' : '' ?> remaining</small>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- ── Left Column: Upload Form ──────────────────── -->
            <div class="col-lg-8">

                <!-- Resubmission Warning -->
                <?php if ($existingSubmission): ?>
                    <div class="card border-0 shadow-sm rounded-3 mb-4" style="border-left: 4px solid #f59e0b !important;">
                        <div class="card-body p-4 d-flex align-items-start gap-3">
                            <i class="bi bi-arrow-repeat fs-3 text-warning flex-shrink-0"></i>
                            <div>
                                <h6 class="fw-bold text-dark mb-1">You Are Resubmitting This Assignment</h6>
                                <p class="text-muted small mb-1">
                                    Previously submitted:
                                    <strong><?= htmlspecialchars($existingSubmission['file_name']) ?></strong>
                                    on <?= date('M d, Y h:i A', strtotime($existingSubmission['submitted_at'])) ?>.
                                </p>
                                <p class="small mb-0 text-danger">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    Uploading a new file will <strong>permanently replace</strong> your existing submission.
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Upload Card -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-cloud-upload text-emerald fs-5"></i>
                        <h5 class="fw-bold mb-0 text-dark">Upload Your Work</h5>
                    </div>
                    <div class="card-body p-4">

                        <form action="submit_assignment.php?id=<?= $assignmentId ?>"
                              method="POST"
                              enctype="multipart/form-data"
                              id="submissionForm"
                              novalidate>

                            <input type="hidden" name="csrf_token"    value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="assignment_id" value="<?= $assignmentId ?>">

                            <!-- Drag & Drop Zone -->
                            <div class="mb-4">
                                <label class="fw-semibold text-dark mb-2 d-block" for="submission_file">
                                    <i class="bi bi-file-earmark-arrow-up text-emerald me-1"></i>
                                    Select Assignment File <span class="text-danger">*</span>
                                </label>

                                <div id="dropZone"
                                     class="rounded-3 text-center p-5"
                                     style="border: 2px dashed #d1d5db; background: #f9fafb; cursor: pointer; transition: all 0.25s ease;"
                                     onclick="document.getElementById('submission_file').click()">

                                    <i class="bi bi-cloud-arrow-up fs-1 text-muted" id="dropIcon"></i>
                                    <p class="fw-semibold text-dark mb-1 mt-2" id="dropText">
                                        Click or Drag &amp; Drop your file here
                                    </p>
                                    <p class="small text-muted mb-0" id="dropSubtext">
                                        Allowed: PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP &mdash; Max 10 MB
                                    </p>
                                    <div id="filePreview" class="d-none mt-3">
                                        <div class="d-inline-flex align-items-center gap-2 bg-white border rounded-3 px-3 py-2 shadow-sm">
                                            <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                            <span class="fw-semibold text-dark small" id="filePreviewName"></span>
                                            <span class="text-muted small" id="filePreviewSize"></span>
                                        </div>
                                    </div>
                                </div>

                                <input type="file" name="submission_file" id="submission_file"
                                       class="d-none"
                                       accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">

                                <small class="text-muted d-block mt-2">
                                    <i class="bi bi-shield-check text-success me-1"></i>
                                    Files are validated server-side, stored securely, and only accessible via authenticated download.
                                </small>
                            </div>

                            <!-- Checklist -->
                            <div class="mb-4">
                                <h6 class="fw-bold text-dark mb-3">
                                    <i class="bi bi-check2-square text-emerald me-1"></i>Submission Checklist
                                </h6>
                                <div class="d-flex flex-column gap-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="chk1">
                                        <label class="form-check-label small text-dark" for="chk1">
                                            My file is in an accepted format (PDF, DOC, DOCX, PPT, PPTX, TXT, or ZIP).
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="chk2">
                                        <label class="form-check-label small text-dark" for="chk2">
                                            My file contains the complete and final version of my assignment.
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="chk3">
                                        <label class="form-check-label small text-dark" for="chk3">
                                            I confirm this is my own original work.
                                        </label>
                                    </div>
                                    <?php if ($existingSubmission): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="chk4">
                                        <label class="form-check-label small text-danger fw-semibold" for="chk4">
                                            I understand this new upload will permanently replace my previous submission.
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="d-flex flex-column flex-sm-row gap-3">
                                <button type="submit"
                                        id="submitBtn"
                                        class="btn btn-success fw-semibold px-5 py-2 d-inline-flex align-items-center gap-2"
                                        style="background:#059669; border-color:#059669;">
                                    <i class="bi bi-cloud-upload fs-6" id="submitIcon"></i>
                                    <span id="submitBtnText">
                                        <?= $existingSubmission ? 'Replace &amp; Resubmit' : 'Submit Assignment' ?>
                                    </span>
                                </button>
                                <a href="view_assignment.php?id=<?= $assignmentId ?>"
                                   class="btn btn-outline-secondary fw-semibold px-4 py-2">
                                    <i class="bi bi-arrow-left me-1"></i>Cancel
                                </a>
                            </div>

                        </form>
                    </div>
                </div>

            </div><!-- /.col-lg-8 -->

            <!-- ── Right Column: Assignment Summary ──────────── -->
            <div class="col-lg-4">

                <!-- Assignment Info -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-journal-text text-emerald me-1"></i>Assignment Summary
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="fw-bold text-dark mb-3 fs-6"><?= htmlspecialchars($assignment['title']) ?></div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Subject:</span>
                            <span class="fw-semibold small text-dark text-end"><?= htmlspecialchars($assignment['subject_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Instructor:</span>
                            <span class="fw-semibold small text-dark"><?= htmlspecialchars($assignment['teacher_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Total Marks:</span>
                            <span class="badge bg-warning text-dark"><?= (int)$assignment['total_marks'] ?> Marks</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted small">Due Date:</span>
                            <span class="fw-semibold small <?= $isPastDeadline ? 'text-danger' : 'text-primary' ?>">
                                <?= date('M d, Y', $dueTs) ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted small">Your Roll No:</span>
                            <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($studentRollNo) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Guidelines -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 px-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-info-circle text-primary me-1"></i>Upload Guidelines
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-unstyled mb-0 small">
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>Allowed: <strong>PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP</strong></span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>Maximum file size: <strong>10 MB</strong></span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0"></i>
                                <span>You may resubmit before the deadline to update your file.</span>
                            </li>
                            <li class="d-flex gap-2 mb-2 text-muted">
                                <i class="bi bi-exclamation-triangle-fill text-warning mt-1 flex-shrink-0"></i>
                                <span>Graded submissions <strong>cannot be resubmitted</strong>.</span>
                            </li>
                            <li class="d-flex gap-2 text-muted">
                                <i class="bi bi-shield-check text-primary mt-1 flex-shrink-0"></i>
                                <span>All uploads are server-validated and stored securely.</span>
                            </li>
                        </ul>
                    </div>
                </div>

            </div><!-- /.col-lg-4 -->

        </div><!-- /.row -->

    </main>

<?php include 'includes/student_footer.php'; ?>

</div><!-- /.admin-main -->

<script>
(function () {
    const dropZone  = document.getElementById('dropZone');
    const fileInput = document.getElementById('submission_file');
    const dropIcon  = document.getElementById('dropIcon');
    const dropText  = document.getElementById('dropText');
    const dropSub   = document.getElementById('dropSubtext');
    const preview   = document.getElementById('filePreview');
    const prevName  = document.getElementById('filePreviewName');
    const prevSize  = document.getElementById('filePreviewSize');

    function formatSize(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return bytes + ' B';
    }

    function showFilePreview(file) {
        dropIcon.className = 'bi bi-file-earmark-check-fill fs-1 text-success';
        dropText.textContent = 'File selected!';
        dropSub.textContent  = '';
        dropZone.style.borderColor = '#059669';
        dropZone.style.background  = '#f0fdf4';
        preview.classList.remove('d-none');
        prevName.textContent = file.name;
        prevSize.textContent = '(' + formatSize(file.size) + ')';
    }

    fileInput.addEventListener('change', function () {
        if (this.files.length > 0) showFilePreview(this.files[0]);
    });

    ['dragover', 'dragenter'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) {
            e.preventDefault();
            this.style.borderColor = '#059669';
            this.style.background  = '#ecfdf5';
        });
    });

    ['dragleave', 'dragend'].forEach(function (evt) {
        dropZone.addEventListener(evt, function () {
            if (!fileInput.files.length) {
                this.style.borderColor = '#d1d5db';
                this.style.background  = '#f9fafb';
            }
        });
    });

    dropZone.addEventListener('drop', function (e) {
        e.preventDefault();
        var files = e.dataTransfer.files;
        if (files.length > 0) {
            var dt = new DataTransfer();
            dt.items.add(files[0]);
            fileInput.files = dt.files;
            showFilePreview(files[0]);
        }
    });

    // Form submit validation
    var form      = document.getElementById('submissionForm');
    var submitBtn = document.getElementById('submitBtn');
    var submitTxt = document.getElementById('submitBtnText');
    var submitIco = document.getElementById('submitIcon');

    form.addEventListener('submit', function (e) {
        var chks = form.querySelectorAll('input[type="checkbox"]');
        var allChecked = true;
        chks.forEach(function (c) { if (!c.checked) allChecked = false; });

        if (!allChecked) {
            e.preventDefault();
            alert('Please confirm all checklist items before submitting.');
            return;
        }
        if (!fileInput.files.length) {
            e.preventDefault();
            alert('Please select a file to upload.');
            return;
        }
        submitBtn.disabled   = true;
        submitIco.className  = 'spinner-border spinner-border-sm';
        submitTxt.textContent = 'Uploading...';
    });
})();
</script>
