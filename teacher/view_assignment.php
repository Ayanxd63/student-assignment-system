<?php
/**
 * ============================================================
 * view_assignment.php — View Assignment Details
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) strictly restricts to teachers.
 *  - Verifies assignment ownership: a.teacher_id = $teacherId.
 *  - Safe attachment download link with verified file existence.
 *  - Escape all output to prevent XSS.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';
require_once 'includes/upload_helper.php';

$pageTitle   = 'View Assignment';
$currentPage = 'assignments';

$currentUserId = getUserId();
$teacherId     = null;

// ─── Resolve Teacher Record ───────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$currentUserId]);
    $row = $stmt->fetch();
    if ($row) {
        $teacherId = (int)$row['id'];
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving teacher record: ' . $e->getMessage());
}

if (!$teacherId) {
    setFlash('error', 'Teacher profile not found.');
    redirect('assignments.php');
}

$assignmentId = (int)($_GET['id'] ?? 0);

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment specified.');
    redirect('assignments.php');
}

// ─── OWNERSHIP CHECK: Fetch Assignment Owned by THIS Teacher ──
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.*,
               s.subject_name, s.subject_code, s.credit_hours,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number,
               (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.id) AS submission_count,
               (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.id AND sub.status IN ('submitted', 'late', 'resubmitted')) AS pending_count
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

if (!$assignment) {
    setFlash('error', 'Access Denied: Assignment not found or you do not have permission to view it.');
    redirect('assignments.php');
}

// Calculate due date status
$dueTs     = strtotime($assignment['due_date']);
$nowTs     = time();
$isPastDue = $dueTs < $nowTs;
$diffSecs  = abs($dueTs - $nowTs);
$diffDays  = floor($diffSecs / 86400);
$diffHours = floor(($diffSecs % 86400) / 3600);

if ($isPastDue) {
    $timeStatusText = "Deadline passed " . ($diffDays > 0 ? "{$diffDays}d " : "") . "{$diffHours}h ago";
    $timeStatusClass = "badge bg-danger-subtle text-danger";
} else {
    $timeStatusText = "Due in " . ($diffDays > 0 ? "{$diffDays}d " : "") . "{$diffHours}h";
    $timeStatusClass = "badge bg-success-subtle text-success";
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
                        <li class="breadcrumb-item active"><?= htmlspecialchars(mb_strimwidth($assignment['title'], 0, 30, '...')) ?></li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0"><?= htmlspecialchars($assignment['title']) ?></h3>
                <small class="text-muted">
                    Assignment #<?= (int)$assignment['id'] ?> &bull;
                    <?= htmlspecialchars($assignment['subject_name']) ?> (<?= htmlspecialchars($assignment['subject_code']) ?>)
                </small>
            </div>
            <div class="d-flex gap-2">
                <a href="edit_assignment.php?id=<?= (int)$assignment['id'] ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil-square me-1"></i>Edit Assignment
                </a>
                <a href="assignments.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($msg = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- Left Column: Assignment Details -->
            <div class="col-lg-8">

                <!-- Main Content Card -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <h6 class="admin-card-title mb-0">
                            <i class="bi bi-file-text" style="color:#7c3aed;"></i>
                            Assignment Instructions &amp; Specifications
                        </h6>
                        <span class="badge bg-light text-dark border">
                            <i class="bi bi-award text-warning me-1"></i><?= (int)$assignment['total_marks'] ?> Total Marks
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="p-3 bg-light rounded-3 border mb-4" style="line-height: 1.8; font-size: 0.96rem; white-space: pre-wrap;"><?= htmlspecialchars($assignment['description']) ?></div>

                        <!-- Reference Attachment -->
                        <?php if (!empty($assignment['attachment']) && file_exists(__DIR__ . '/../../' . $assignment['attachment'])): ?>
                            <div class="p-3 rounded-3 border bg-white shadow-sm d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-light p-2 text-center" style="width: 50px; height: 50px;">
                                        <i class="bi <?= getFileIcon($assignment['attachment']) ?> fs-3"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 320px;">
                                            <?= htmlspecialchars(basename($assignment['attachment'])) ?>
                                        </div>
                                        <small class="text-muted">
                                            Size: <?= formatFileSize((int)filesize(__DIR__ . '/../../' . $assignment['attachment'])) ?>
                                            &bull; Format: <?= strtoupper(pathinfo($assignment['attachment'], PATHINFO_EXTENSION)) ?>
                                        </small>
                                    </div>
                                </div>
                                <div>
                                    <a href="download_assignment.php?id=<?= (int)$assignment['id'] ?>" class="btn btn-outline-primary btn-sm px-3">
                                        <i class="bi bi-download me-1"></i>Download Attachment
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-muted small fst-italic p-2 bg-light rounded">
                                <i class="bi bi-paperclip me-1"></i>No file attached to this assignment.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Submissions Preview Panel -->
                <div class="admin-card">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <h6 class="admin-card-title mb-0">
                            <i class="bi bi-cloud-arrow-up" style="color:#7c3aed;"></i>
                            Student Submissions for this Task (<?= (int)$assignment['submission_count'] ?>)
                        </h6>
                        <a href="submissions.php" class="btn btn-sm btn-light border text-purple" style="color:#7c3aed;">
                            View Submissions Portal
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <?php if ((int)$assignment['submission_count'] === 0): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>No submissions yet</h6>
                                <p class="small mb-0">Students have not uploaded work for this assignment yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded border">
                                <div>
                                    <div class="fw-bold text-dark">
                                        <?= (int)$assignment['submission_count'] ?> student(s) submitted work
                                    </div>
                                    <small class="text-muted">
                                        <?= (int)$assignment['pending_count'] ?> submission(s) pending grading
                                    </small>
                                </div>
                                <a href="submissions.php" class="btn btn-sm text-white" style="background:#7c3aed;">
                                    <i class="bi bi-list-check me-1"></i>Open Submissions
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div><!-- /.col-lg-8 -->

            <!-- Right Column: Metadata & Schedule Info -->
            <div class="col-lg-4">

                <!-- Metadata Card -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title mb-0">
                            <i class="bi bi-info-circle" style="color:#7c3aed;"></i>
                            Academic Metadata
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Status:</span>
                                <div>
                                    <?php if ($assignment['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success">
                                            <i class="bi bi-circle-fill me-1" style="font-size:0.5rem;"></i>Active (Visible)
                                        </span>
                                    <?php elseif ($assignment['status'] === 'inactive'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Inactive (Hidden)</span>
                                    <?php elseif ($assignment['status'] === 'archived'): ?>
                                        <span class="badge bg-info-subtle text-info">Archived</span>
                                    <?php elseif ($assignment['status'] === 'draft'): ?>
                                        <span class="badge bg-warning-subtle text-warning">Draft</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger">Closed</span>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Program:</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($assignment['program_name']) ?> (<?= htmlspecialchars($assignment['program_code']) ?>)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Semester:</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($assignment['semester_name']) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Course Code:</span>
                                <span class="font-monospace fw-bold text-dark"><?= htmlspecialchars($assignment['subject_code']) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Credit Hours:</span>
                                <span class="fw-semibold text-dark"><?= (int)$assignment['credit_hours'] ?> hrs</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Total Marks:</span>
                                <span class="fw-bold text-primary"><?= (int)$assignment['total_marks'] ?> Marks</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Schedule Card -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title mb-0">
                            <i class="bi bi-calendar-event" style="color:#7c3aed;"></i>
                            Timeline &amp; Deadlines
                        </h6>
                    </div>
                    <div class="card-body p-3 small">
                        <div class="mb-3">
                            <div class="text-muted">Assigned Date:</div>
                            <div class="fw-semibold text-dark fs-6">
                                <?= date('d F Y', strtotime($assignment['assigned_date'])) ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="text-muted">Submission Deadline:</div>
                            <div class="fw-bold text-dark fs-6">
                                <?= date('d F Y, h:i A', $dueTs) ?>
                            </div>
                            <div class="mt-1">
                                <span class="<?= $timeStatusClass ?>"><?= $timeStatusText ?></span>
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="text-muted" style="font-size:0.75rem;">
                            <div>Created on: <?= date('d M Y, h:i A', strtotime($assignment['created_at'])) ?></div>
                            <div>Last modified: <?= date('d M Y, h:i A', strtotime($assignment['updated_at'])) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Card -->
                <div class="admin-card">
                    <div class="card-body p-3">
                        <div class="d-grid gap-2">
                            <a href="edit_assignment.php?id=<?= (int)$assignment['id'] ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-pencil-square me-1"></i>Edit Assignment
                            </a>
                            <a href="assignments.php" class="btn btn-light border btn-sm">
                                <i class="bi bi-arrow-left me-1"></i>Back to My Assignments
                            </a>
                        </div>
                    </div>
                </div>

            </div><!-- /.col-lg-4 -->

        </div><!-- /.row -->

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
