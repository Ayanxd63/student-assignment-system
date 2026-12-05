<?php
/**
 * ============================================================
 * create_assignment.php — Create Academic Assignment
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) strictly restricts to teachers.
 *  - Subject list is scoped exclusively to the logged-in teacher.
 *  - Server-side validates ownership: subject_id MUST belong to teacher.
 *  - File upload whitelist, MIME check, size limit, unique filename.
 *  - CSRF token verified on POST.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';
require_once 'includes/upload_helper.php';

$pageTitle   = 'Create Assignment';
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
    setFlash('error', 'Teacher profile not found. Please contact administration.');
    redirect('assignments.php');
}

// ─── Fetch Subjects Assigned to THIS Teacher ONLY ─────────────
$assignedSubjects = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.subject_name, s.subject_code, s.credit_hours,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number
        FROM subjects s
        JOIN programs p    ON s.program_id  = p.id
        JOIN semesters sem ON s.semester_id  = sem.id
        WHERE s.teacher_id = ? AND s.status = 'active'
        ORDER BY p.program_name ASC, sem.semester_number ASC, s.subject_name ASC
    ");
    $stmt->execute([$teacherId]);
    $assignedSubjects = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlash('error', 'Error loading subjects: ' . $e->getMessage());
}

// Retain form input values on validation error
$formSubjectId    = (int)($_POST['subject_id'] ?? ($_GET['subject_id'] ?? 0));
$formTitle        = trim($_POST['title'] ?? '');
$formDescription  = trim($_POST['description'] ?? '');
$formAssignedDate = trim($_POST['assigned_date'] ?? date('Y-m-d'));
$formDueDate      = trim($_POST['due_date'] ?? date('Y-m-d\TH:i', strtotime('+7 days 23:59')));
$formTotalMarks   = (int)($_POST['total_marks'] ?? 100);
$formStatus       = trim($_POST['status'] ?? 'active');

$errors = [];

// ─── Handle Form Submission ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Security token expired or invalid. Please refresh the page and try again.';
    } else {
        // 1. Validate Subject
        if ($formSubjectId <= 0) {
            $errors[] = 'Please select a valid subject for the assignment.';
        } else {
            // CRITICAL OWNERSHIP CHECK: Ensure subject belongs to THIS teacher
            try {
                $checkSub = $pdo->prepare("
                    SELECT id, subject_name, subject_code
                    FROM subjects
                    WHERE id = ? AND teacher_id = ? AND status = 'active'
                    LIMIT 1
                ");
                $checkSub->execute([$formSubjectId, $teacherId]);
                $subjectExists = $checkSub->fetch();

                if (!$subjectExists) {
                    $errors[] = 'Security Alert: The selected subject does not belong to you or is inactive.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error verifying subject: ' . $e->getMessage();
            }
        }

        // 2. Validate Title
        if (empty($formTitle)) {
            $errors[] = 'Assignment Title is required.';
        } elseif (strlen($formTitle) < 3) {
            $errors[] = 'Assignment Title must be at least 3 characters long.';
        } elseif (strlen($formTitle) > 200) {
            $errors[] = 'Assignment Title cannot exceed 200 characters.';
        }

        // 3. Validate Description
        if (empty($formDescription)) {
            $errors[] = 'Assignment Description / Instructions are required.';
        } elseif (strlen($formDescription) < 10) {
            $errors[] = 'Assignment Description must be at least 10 characters long.';
        }

        // 4. Validate Assigned Date
        if (empty($formAssignedDate) || !strtotime($formAssignedDate)) {
            $errors[] = 'Please provide a valid assignment start date.';
        }

        // 5. Validate Due Date
        if (empty($formDueDate) || !strtotime($formDueDate)) {
            $errors[] = 'Please provide a valid submission deadline (due date & time).';
        } else {
            $assignedTimestamp = strtotime($formAssignedDate);
            $dueTimestamp      = strtotime($formDueDate);

            // Due date must not be before assigned date
            if ($dueTimestamp < $assignedTimestamp) {
                $errors[] = 'Due Date cannot be earlier than the Assigned Date.';
            }
        }

        // 6. Validate Total Marks
        if ($formTotalMarks <= 0 || $formTotalMarks > 1000) {
            $errors[] = 'Total Marks must be a positive number between 1 and 1000.';
        }

        // 7. Validate Status
        $allowedStatuses = ['active', 'inactive', 'archived', 'draft'];
        if (!in_array($formStatus, $allowedStatuses, true)) {
            $formStatus = 'active';
        }

        // 8. Process Attachment Upload (Optional)
        $attachmentPath = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = null;
            $attachmentPath = handleAssignmentAttachment($_FILES['attachment'], $uploadError);
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        // 9. Insert Assignment into Database
        if (empty($errors)) {
            try {
                $formattedDueDate = date('Y-m-d H:i:s', strtotime($formDueDate));
                $formattedAssigned = date('Y-m-d', strtotime($formAssignedDate));

                $stmt = $pdo->prepare("
                    INSERT INTO assignments (
                        subject_id, teacher_id, title, description,
                        attachment, assigned_date, due_date, total_marks,
                        status, created_at, updated_at
                    ) VALUES (
                        ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, NOW(), NOW()
                    )
                ");

                $stmt->execute([
                    $formSubjectId,
                    $teacherId,
                    $formTitle,
                    $formDescription,
                    $attachmentPath,
                    $formattedAssigned,
                    $formattedDueDate,
                    $formTotalMarks,
                    $formStatus
                ]);

                $newAssignmentId = (int)$pdo->lastInsertId();

                // ── Send notifications to enrolled students ────────────
                require_once '../includes/notifications.php';
                $dueFormatted = date('d M Y, g:i A', strtotime($formDueDate));
                // $subjectExists was set in the ownership-check block above;
                // capture the name safely before the loop.
                $notifSubjectName = $subjectExists['subject_name'] ?? 'your subject';
                try {
                    // Find all active students in the subject's program+semester
                    $notifStmt = $pdo->prepare("
                        SELECT u.id AS user_id
                        FROM students s
                        JOIN users u ON u.id = s.user_id
                        JOIN subjects sub ON sub.program_id = s.program_id
                                        AND sub.semester_id = s.semester_id
                        WHERE sub.id = :subj_id
                          AND s.status = 'active'
                          AND u.status = 'active'
                    ");
                    $notifStmt->execute([':subj_id' => $formSubjectId]);
                    $enrolledStudents = $notifStmt->fetchAll();

                    foreach ($enrolledStudents as $stu) {
                        createNotification(
                            $pdo,
                            (int)$stu['user_id'],
                            "New Assignment: {$formTitle}",
                            "A new assignment has been posted for {$notifSubjectName}."
                            . " Due: {$dueFormatted}.",
                            'assignment_new',
                            $newAssignmentId,
                            'assignments.php'
                        );
                    }
                } catch (PDOException $e) {
                    // Notifications failing should NOT block assignment creation
                    error_log('Notification error on create_assignment: ' . $e->getMessage());
                }
                // ─────────────────────────────────────────────────────

                setFlash('success', "Assignment '{$formTitle}' created successfully!");
                redirect('view_assignment.php?id=' . $newAssignmentId);
            } catch (PDOException $e) {
                // If DB insert failed, clean up uploaded attachment
                if ($attachmentPath) {
                    deleteAttachmentFile($attachmentPath);
                }
                $errors[] = 'Database error saving assignment: ' . $e->getMessage();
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
                        <li class="breadcrumb-item active">Create Assignment</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-plus-circle me-1" style="color:#7c3aed;"></i>
                    Create New Assignment
                </h3>
                <small class="text-muted">Post a task with deadlines and instructions for your students</small>
            </div>
            <div>
                <a href="assignments.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to Assignments
                </a>
            </div>
        </div>

        <!-- Validation Errors Alert -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
                    <div>
                        <strong>Please resolve the following issues:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($assignedSubjects)): ?>
            <!-- Warning: No subjects assigned to this teacher -->
            <div class="admin-card text-center p-5">
                <div class="teacher-empty-state">
                    <div class="empty-icon mx-auto">
                        <i class="bi bi-book-half"></i>
                    </div>
                    <h5>No Active Subjects Assigned</h5>
                    <p>
                        You cannot create assignments yet because you do not have any active subjects assigned to your account.
                        Please contact the college administration to assign your courses.
                    </p>
                    <a href="subjects.php" class="btn btn-sm btn-outline-secondary mt-3">
                        <i class="bi bi-book me-1"></i>View My Subjects
                    </a>
                </div>
            </div>
        <?php else: ?>

            <!-- Assignment Creation Form Card -->
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h6 class="admin-card-title mb-0">
                        <i class="bi bi-pencil-square" style="color:#7c3aed;"></i>
                        Assignment Details &amp; Deadlines
                    </h6>
                    <span class="badge bg-light text-dark border">
                        <i class="bi bi-shield-check text-success me-1"></i>Teacher Scoped
                    </span>
                </div>

                <div class="card-body p-4">
                    <form action="create_assignment.php" method="POST" enctype="multipart/form-data" id="createAssignmentForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                        <div class="row g-4">

                            <!-- 1. Subject Selection (Strictly Teacher-Scoped) -->
                            <div class="col-md-6">
                                <label for="subject_id" class="form-label fw-semibold">
                                    Course / Subject <span class="text-danger">*</span>
                                </label>
                                <select name="subject_id" id="subject_id" class="form-select" required>
                                    <option value="">-- Choose Assigned Subject --</option>
                                    <?php foreach ($assignedSubjects as $sub): ?>
                                        <option value="<?= (int)$sub['id'] ?>" <?= ($formSubjectId === (int)$sub['id']) ? 'selected' : '' ?>>
                                            [<?= htmlspecialchars($sub['program_code']) ?> - <?= htmlspecialchars($sub['semester_name']) ?>]
                                            <?= htmlspecialchars($sub['subject_name']) ?> (<?= htmlspecialchars($sub['subject_code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">
                                    Only subjects officially assigned to you by administration are listed.
                                </div>
                            </div>

                            <!-- 2. Assignment Title -->
                            <div class="col-md-6">
                                <label for="title" class="form-label fw-semibold">
                                    Assignment Title <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="title" id="title" class="form-control"
                                       placeholder="e.g. Binary Search Tree Implementation"
                                       value="<?= htmlspecialchars($formTitle) ?>"
                                       maxlength="200" required>
                                <div class="form-text">Concise, descriptive title (maximum 200 characters).</div>
                            </div>

                            <!-- 3. Assignment Description -->
                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">
                                    Description &amp; Detailed Instructions <span class="text-danger">*</span>
                                </label>
                                <textarea name="description" id="description" rows="6" class="form-control"
                                          placeholder="Specify what students need to accomplish, deliverables, coding standards, report structure, etc..."
                                          required><?= htmlspecialchars($formDescription) ?></textarea>
                                <div class="form-text">Detailed guidelines will help students submit high quality work.</div>
                            </div>

                            <!-- 4. Assigned Date -->
                            <div class="col-md-4">
                                <label for="assigned_date" class="form-label fw-semibold">
                                    Assigned Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="assigned_date" id="assigned_date" class="form-control"
                                       value="<?= htmlspecialchars($formAssignedDate) ?>" required>
                                <div class="form-text">Date the assignment was announced.</div>
                            </div>

                            <!-- 5. Due Date & Time -->
                            <div class="col-md-4">
                                <label for="due_date" class="form-label fw-semibold">
                                    Submission Deadline (Due Date) <span class="text-danger">*</span>
                                </label>
                                <input type="datetime-local" name="due_date" id="due_date" class="form-control"
                                       value="<?= htmlspecialchars($formDueDate) ?>" required>
                                <div class="form-text">Students submitting after this timestamp will be marked as late.</div>
                            </div>

                            <!-- 6. Total Marks -->
                            <div class="col-md-4">
                                <label for="total_marks" class="form-label fw-semibold">
                                    Total Marks <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-award"></i></span>
                                    <input type="number" name="total_marks" id="total_marks" class="form-control"
                                           min="1" max="1000" value="<?= htmlspecialchars((string)$formTotalMarks) ?>" required>
                                </div>
                                <div class="form-text">Maximum marks obtainable (e.g. 20, 50, 100).</div>
                            </div>

                            <!-- 7. Optional File Attachment -->
                            <div class="col-md-8">
                                <label for="attachment" class="form-label fw-semibold">
                                    Reference Material / Question File <span class="text-muted fw-normal">(Optional)</span>
                                </label>
                                <input type="file" name="attachment" id="attachment" class="form-control"
                                       accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
                                <div class="form-text">
                                    Allowed file formats: <strong>PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP</strong>. Maximum size: <strong>10 MB</strong>.
                                </div>
                            </div>

                            <!-- 8. Initial Status -->
                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">
                                    Publish Status <span class="text-danger">*</span>
                                </label>
                                <select name="status" id="status" class="form-select">
                                    <option value="active" <?= ($formStatus === 'active') ? 'selected' : '' ?>>
                                        Active (Visible to Students)
                                    </option>
                                    <option value="draft" <?= ($formStatus === 'draft') ? 'selected' : '' ?>>
                                        Draft (Save without Publishing)
                                    </option>
                                    <option value="inactive" <?= ($formStatus === 'inactive') ? 'selected' : '' ?>>
                                        Inactive (Hidden)
                                    </option>
                                </select>
                                <div class="form-text">Drafts are saved for later publication.</div>
                            </div>

                        </div><!-- /.row -->

                        <!-- Security Notice Banner -->
                        <div class="alert alert-light border mt-4 mb-4 small d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock-fill text-primary fs-5"></i>
                            <div>
                                <strong>Ownership Protection:</strong>
                                This assignment will be tied to your faculty ID (<code><?= htmlspecialchars($teacherRecord['employee_id'] ?? 'Teacher') ?></code>).
                                Only you can modify or manage submissions for this task.
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <a href="assignments.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                                <i class="bi bi-check2-circle me-1"></i>Publish Assignment
                            </button>
                        </div>

                    </form>
                </div>
            </div><!-- /.admin-card -->

        <?php endif; ?>

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->

<!-- Client-Side Validation Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('createAssignmentForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const subject = document.getElementById('subject_id').value;
        const description = document.getElementById('description').value.trim();
        const assignedDate = document.getElementById('assigned_date').value;
        const dueDate = document.getElementById('due_date').value;
        const totalMarks = parseInt(document.getElementById('total_marks').value, 10);
        const attachment = document.getElementById('attachment');

        let errors = [];

        if (!subject) {
            errors.push('Please select a course/subject.');
        }

        if (title.length < 3) {
            errors.push('Assignment title must be at least 3 characters.');
        }

        if (description.length < 10) {
            errors.push('Please enter a description with at least 10 characters.');
        }

        if (!dueDate) {
            errors.push('Please set a due date and time.');
        } else if (assignedDate && new Date(dueDate) < new Date(assignedDate)) {
            errors.push('The due date cannot be earlier than the assigned date.');
        }

        if (isNaN(totalMarks) || totalMarks <= 0) {
            errors.push('Total marks must be greater than zero.');
        }

        if (attachment.files && attachment.files.length > 0) {
            const file = attachment.files[0];
            const maxSize = 10 * 1024 * 1024; // 10MB
            const allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];
            const fileExt = file.name.split('.').pop().toLowerCase();

            if (!allowedExts.includes(fileExt)) {
                errors.push('Invalid attachment file format. Allowed: ' + allowedExts.join(', ').toUpperCase());
            }

            if (file.size > maxSize) {
                errors.push('Attachment file exceeds 10MB size limit.');
            }
        }

        if (errors.length > 0) {
            e.preventDefault();
            alert(errors.join("\n"));
            return false;
        }

        // Disable submit button to prevent double submissions
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';
        }
    });
});
</script>
