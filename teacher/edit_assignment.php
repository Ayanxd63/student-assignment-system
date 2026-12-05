<?php
/**
 * ============================================================
 * edit_assignment.php — Edit Academic Assignment
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * CRITICAL SECURITY:
 *  - requireRole(ROLE_TEACHER) strictly restricts to teachers.
 *  - Ownership verification: assignment.teacher_id = $teacherId.
 *  - Never trust assignment ID from URL without ownership check.
 *  - Subject dropdown strictly limited to teacher's subjects.
 *  - Attachment replacement securely deletes previous file.
 *  - CSRF token verified on POST.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';
require_once 'includes/upload_helper.php';

$pageTitle   = 'Edit Assignment';
$currentPage = 'assignments';

$currentUserId = getUserId();
$teacherId     = null;
$teacherRecord = null;

// ─── Resolve Teacher Record ───────────────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT t.id AS teacher_id, t.employee_id, t.department, u.full_name
        FROM users u
        JOIN teachers t ON u.id = t.user_id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$currentUserId]);
    $teacherRecord = $stmt->fetch();

    if ($teacherRecord) {
        $teacherId = (int)$teacherRecord['teacher_id'];
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving teacher account: ' . $e->getMessage());
}

if (!$teacherId) {
    setFlash('error', 'Teacher profile not found.');
    redirect('assignments.php');
}

// ─── Resolve Assignment ID from GET or POST ───────────────────
$assignmentId = (int)($_POST['assignment_id'] ?? ($_GET['id'] ?? 0));

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment specified.');
    redirect('assignments.php');
}

// ─── OWNERSHIP CHECK: Fetch Assignment for THIS Teacher ONLY ──
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.*,
               s.subject_name, s.subject_code,
               p.program_code, p.program_name,
               sem.semester_name,
               (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.id) AS submission_count
        FROM assignments a
        JOIN subjects s      ON a.subject_id  = s.id
        JOIN programs p      ON s.program_id  = p.id
        JOIN semesters sem   ON s.semester_id = sem.id
        WHERE a.id = ? AND a.teacher_id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId, $teacherId]);
    $assignment = $stmt->fetch();
} catch (PDOException $e) {
    setFlash('error', 'Database error: ' . $e->getMessage());
}

// If assignment does not exist OR belongs to another teacher -> Block access!
if (!$assignment) {
    setFlash('error', 'Access Denied: You do not own this assignment or it does not exist.');
    redirect('assignments.php');
}

// ─── Fetch Teacher's Assigned Subjects ────────────────────────
$assignedSubjects = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.subject_name, s.subject_code,
               p.program_code, sem.semester_name
        FROM subjects s
        JOIN programs p    ON s.program_id  = p.id
        JOIN semesters sem ON s.semester_id  = sem.id
        WHERE s.teacher_id = ? AND s.status = 'active'
        ORDER BY s.subject_name ASC
    ");
    $stmt->execute([$teacherId]);
    $assignedSubjects = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlash('error', 'Error loading subjects: ' . $e->getMessage());
}

// Form values with defaults from the database
$formSubjectId    = (int)($_POST['subject_id'] ?? $assignment['subject_id']);
$formTitle        = trim($_POST['title'] ?? $assignment['title']);
$formDescription  = trim($_POST['description'] ?? $assignment['description']);
$formAssignedDate = trim($_POST['assigned_date'] ?? date('Y-m-d', strtotime($assignment['assigned_date'])));
$formDueDate      = trim($_POST['due_date'] ?? date('Y-m-d\TH:i', strtotime($assignment['due_date'])));
$formTotalMarks   = (int)($_POST['total_marks'] ?? $assignment['total_marks']);
$formStatus       = trim($_POST['status'] ?? $assignment['status']);
$removeAttachment = isset($_POST['remove_attachment']) && $_POST['remove_attachment'] === '1';

$errors = [];

// ─── Handle Form Submission ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Security token expired. Please refresh the page and try again.';
    } else {

        // 1. Validate Subject Ownership
        if ($formSubjectId <= 0) {
            $errors[] = 'Please select a valid subject.';
        } else {
            try {
                $checkSub = $pdo->prepare("
                    SELECT id FROM subjects
                    WHERE id = ? AND teacher_id = ?
                    LIMIT 1
                ");
                $checkSub->execute([$formSubjectId, $teacherId]);
                if (!$checkSub->fetch()) {
                    $errors[] = 'Security Alert: You can only assign tasks to your own subjects.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error verifying subject: ' . $e->getMessage();
            }
        }

        // 2. Validate Title
        if (empty($formTitle)) {
            $errors[] = 'Assignment Title is required.';
        } elseif (strlen($formTitle) < 3 || strlen($formTitle) > 200) {
            $errors[] = 'Assignment Title must be between 3 and 200 characters.';
        }

        // 3. Validate Description
        if (empty($formDescription)) {
            $errors[] = 'Assignment Description is required.';
        } elseif (strlen($formDescription) < 10) {
            $errors[] = 'Assignment Description must be at least 10 characters.';
        }

        // 4. Validate Dates
        if (empty($formAssignedDate) || !strtotime($formAssignedDate)) {
            $errors[] = 'Assigned date is invalid.';
        }
        if (empty($formDueDate) || !strtotime($formDueDate)) {
            $errors[] = 'Submission deadline is invalid.';
        } else {
            if (strtotime($formDueDate) < strtotime($formAssignedDate)) {
                $errors[] = 'Due date cannot be earlier than the assigned date.';
            }
        }

        // 5. Validate Marks
        if ($formTotalMarks <= 0 || $formTotalMarks > 1000) {
            $errors[] = 'Total Marks must be between 1 and 1000.';
        }

        // 6. Validate Status
        $allowedStatuses = ['active', 'inactive', 'archived', 'draft', 'closed'];
        if (!in_array($formStatus, $allowedStatuses, true)) {
            $formStatus = 'active';
        }

        // 7. Handle Attachment
        $newAttachmentPath = $assignment['attachment'];

        // If teacher requested to remove current attachment
        if ($removeAttachment && $assignment['attachment']) {
            deleteAttachmentFile($assignment['attachment']);
            $newAttachmentPath = null;
        }

        // If a new file was uploaded
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = null;
            $uploadedPath = handleAssignmentAttachment($_FILES['attachment'], $uploadError);
            if ($uploadError) {
                $errors[] = $uploadError;
            } elseif ($uploadedPath) {
                // Delete old file if existed
                if (!empty($assignment['attachment'])) {
                    deleteAttachmentFile($assignment['attachment']);
                }
                $newAttachmentPath = $uploadedPath;
            }
        }

        // 8. Update in Database
        if (empty($errors)) {
            try {
                $formattedDueDate  = date('Y-m-d H:i:s', strtotime($formDueDate));
                $formattedAssigned = date('Y-m-d', strtotime($formAssignedDate));

                $stmt = $pdo->prepare("
                    UPDATE assignments
                    SET subject_id    = ?,
                        title         = ?,
                        description   = ?,
                        attachment    = ?,
                        assigned_date = ?,
                        due_date      = ?,
                        total_marks   = ?,
                        status        = ?,
                        updated_at    = NOW()
                    WHERE id = ? AND teacher_id = ?
                ");

                $stmt->execute([
                    $formSubjectId,
                    $formTitle,
                    $formDescription,
                    $newAttachmentPath,
                    $formattedAssigned,
                    $formattedDueDate,
                    $formTotalMarks,
                    $formStatus,
                    $assignmentId,
                    $teacherId
                ]);

                setFlash('success', "Assignment '{$formTitle}' updated successfully.");
                redirect('view_assignment.php?id=' . $assignmentId);
            } catch (PDOException $e) {
                $errors[] = 'Database update error: ' . $e->getMessage();
            }
        }
    }
}

include 'includes/teacher_header.php';
include 'includes/teacher_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/teacher_topbar.php'; ?>

    <main class="admin-body">

        <!-- Page Header & Breadcrumb -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="assignments.php" class="text-decoration-none">My Assignments</a></li>
                        <li class="breadcrumb-item"><a href="view_assignment.php?id=<?= $assignmentId ?>" class="text-decoration-none"><?= htmlspecialchars(mb_strimwidth($assignment['title'], 0, 25, '...')) ?></a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-pencil-square me-1" style="color:#7c3aed;"></i>
                    Edit Assignment
                </h3>
                <small class="text-muted">Modify instructions, update deadlines, or change publication status</small>
            </div>
            <div class="d-flex gap-2">
                <a href="view_assignment.php?id=<?= $assignmentId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-eye me-1"></i>View Details
                </a>
                <a href="assignments.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>

        <!-- Validation Errors Alert -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
                    <div>
                        <strong>Please resolve the following errors:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Submissions Warning Alert (if any student already submitted) -->
        <?php if ((int)$assignment['submission_count'] > 0): ?>
            <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 shadow-sm mb-4">
                <i class="bi bi-exclamation-circle-fill fs-3 text-warning"></i>
                <div>
                    <strong>Student Submissions Active:</strong>
                    This assignment already has <strong><?= (int)$assignment['submission_count'] ?></strong> submitted student response(s).
                    Changing total marks or subject might affect student records.
                </div>
            </div>
        <?php endif; ?>

        <!-- Edit Form Card -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h6 class="admin-card-title mb-0">
                    <i class="bi bi-file-earmark-diff" style="color:#7c3aed;"></i>
                    Editing Assignment #<?= $assignmentId ?>
                </h6>
                <span class="badge bg-light text-dark border">
                    Created: <?= date('d M Y', strtotime($assignment['created_at'])) ?>
                </span>
            </div>

            <div class="card-body p-4">
                <form action="edit_assignment.php" method="POST" enctype="multipart/form-data" id="editAssignmentForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="assignment_id" value="<?= $assignmentId ?>">

                    <div class="row g-4">

                        <!-- Subject -->
                        <div class="col-md-6">
                            <label for="subject_id" class="form-label fw-semibold">
                                Course / Subject <span class="text-danger">*</span>
                            </label>
                            <select name="subject_id" id="subject_id" class="form-select" required>
                                <?php foreach ($assignedSubjects as $sub): ?>
                                    <option value="<?= (int)$sub['id'] ?>" <?= ($formSubjectId === (int)$sub['id']) ? 'selected' : '' ?>>
                                        [<?= htmlspecialchars($sub['program_code']) ?> - <?= htmlspecialchars($sub['semester_name']) ?>]
                                        <?= htmlspecialchars($sub['subject_name']) ?> (<?= htmlspecialchars($sub['subject_code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Assignment Title -->
                        <div class="col-md-6">
                            <label for="title" class="form-label fw-semibold">
                                Assignment Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="title" id="title" class="form-control"
                                   value="<?= htmlspecialchars($formTitle) ?>"
                                   maxlength="200" required>
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold">
                                Description &amp; Detailed Instructions <span class="text-danger">*</span>
                            </label>
                            <textarea name="description" id="description" rows="6" class="form-control"
                                      required><?= htmlspecialchars($formDescription) ?></textarea>
                        </div>

                        <!-- Assigned Date -->
                        <div class="col-md-4">
                            <label for="assigned_date" class="form-label fw-semibold">
                                Assigned Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="assigned_date" id="assigned_date" class="form-control"
                                   value="<?= htmlspecialchars($formAssignedDate) ?>" required>
                        </div>

                        <!-- Due Date -->
                        <div class="col-md-4">
                            <label for="due_date" class="form-label fw-semibold">
                                Submission Deadline (Due Date) <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" name="due_date" id="due_date" class="form-control"
                                   value="<?= htmlspecialchars($formDueDate) ?>" required>
                        </div>

                        <!-- Total Marks -->
                        <div class="col-md-4">
                            <label for="total_marks" class="form-label fw-semibold">
                                Total Marks <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-award"></i></span>
                                <input type="number" name="total_marks" id="total_marks" class="form-control"
                                       min="1" max="1000" value="<?= htmlspecialchars((string)$formTotalMarks) ?>" required>
                            </div>
                        </div>

                        <!-- Attachment Section -->
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Reference Material Attachment</label>

                            <?php if (!empty($assignment['attachment']) && file_exists(__DIR__ . '/../../' . $assignment['attachment'])): ?>
                                <div class="p-3 bg-light rounded border mb-2 d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi <?= getFileIcon($assignment['attachment']) ?> fs-4"></i>
                                        <div>
                                            <div class="fw-semibold text-dark text-truncate" style="max-width: 250px;">
                                                <?= htmlspecialchars(basename($assignment['attachment'])) ?>
                                            </div>
                                            <small class="text-muted">
                                                Size: <?= formatFileSize((int)filesize(__DIR__ . '/../../' . $assignment['attachment'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <a href="../<?= htmlspecialchars($assignment['attachment']) ?>" target="_blank"
                                           class="btn btn-sm btn-outline-primary" download>
                                            <i class="bi bi-download me-1"></i>Download
                                        </a>
                                        <div class="form-check form-check-inline mb-0">
                                            <input class="form-check-input" type="checkbox" name="remove_attachment" id="remove_attachment" value="1">
                                            <label class="form-check-label text-danger small fw-semibold" for="remove_attachment">
                                                Delete File
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small mb-2 fst-italic">No file currently attached.</div>
                            <?php endif; ?>

                            <input type="file" name="attachment" id="attachment" class="form-control"
                                   accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
                            <div class="form-text">
                                Upload a new file to replace or add an attachment. Allowed: <strong>PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP</strong> (Max: 10 MB).
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold">
                                Assignment Status <span class="text-danger">*</span>
                            </label>
                            <select name="status" id="status" class="form-select">
                                <option value="active" <?= ($formStatus === 'active') ? 'selected' : '' ?>>
                                    Active (Published)
                                </option>
                                <option value="draft" <?= ($formStatus === 'draft') ? 'selected' : '' ?>>
                                    Draft (Hidden)
                                </option>
                                <option value="inactive" <?= ($formStatus === 'inactive') ? 'selected' : '' ?>>
                                    Inactive (Hidden from students)
                                </option>
                                <option value="archived" <?= ($formStatus === 'archived') ? 'selected' : '' ?>>
                                    Archived (Closed for submission)
                                </option>
                                <option value="closed" <?= ($formStatus === 'closed') ? 'selected' : '' ?>>
                                    Closed (Past deadline)
                                </option>
                            </select>
                        </div>

                    </div><!-- /.row -->

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between align-items-center pt-4 mt-4 border-top">
                        <a href="assignments.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i>Save Changes
                        </button>
                    </div>

                </form>
            </div>
        </div><!-- /.admin-card -->

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
