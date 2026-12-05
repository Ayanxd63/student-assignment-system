<?php
/**
 * ============================================================
 * submissions.php — Student Submissions (Teacher View)
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) — teacher-only page.
 *  - Submissions are fetched only for assignments that belong
 *    to THIS teacher (a.teacher_id = $teacherId).
 *  - A teacher cannot view submissions for another teacher's
 *    assignments by manipulating URL parameters.
 *
 * NOTE: Grading functionality will be implemented in a later step.
 *       This page currently provides the submissions listing view.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle   = 'Student Submissions';
$currentPage = 'submissions';

$currentUserId = getUserId();
$teacherId     = null;

// ─── Resolve teachers.id ─────────────────────────────────────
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

// ─── Filter Parameters ──────────────────────────────────────────────
$search          = trim($_GET['search'] ?? '');
$filterAssignId  = isset($_GET['assignment_id']) && is_numeric($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;
$filterSubjectId = isset($_GET['subject_id'])    && is_numeric($_GET['subject_id'])    ? (int)$_GET['subject_id']    : 0;
$filterGradeStatus = trim($_GET['grade_status'] ?? '');

// ─── Fetch teacher's assignments for the filter dropdown ────────────────────
$teacherAssignments = [];
$teacherSubjects    = [];
if ($teacherId) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT a.id, a.title, s.subject_name, s.subject_code
            FROM assignments a
            JOIN subjects s ON a.subject_id = s.id
            WHERE a.teacher_id = ?
            ORDER BY a.title ASC
        ");
        $stmt->execute([$teacherId]);
        $teacherAssignments = $stmt->fetchAll();

        $stmtS = $pdo->prepare("
            SELECT DISTINCT s.id, s.subject_name, s.subject_code
            FROM subjects s
            JOIN assignments a ON a.subject_id = s.id
            WHERE a.teacher_id = ?
            ORDER BY s.subject_name ASC
        ");
        $stmtS->execute([$teacherId]);
        $teacherSubjects = $stmtS->fetchAll();
    } catch (PDOException $e) { }
}

// ─── Overall stats (unfiltered) ──────────────────────────────────────────
$statusStats = ['total' => 0, 'submitted' => 0, 'late' => 0, 'graded' => 0, 'resubmitted' => 0];
if ($teacherId) {
    try {
        $statStmt = $pdo->prepare("
            SELECT sub.status, COUNT(*) AS cnt
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            WHERE a.teacher_id = ?
            GROUP BY sub.status
        ");
        $statStmt->execute([$teacherId]);
        foreach ($statStmt->fetchAll() as $row) {
            $statusStats['total'] += (int)$row['cnt'];
            if (isset($statusStats[$row['status']])) {
                $statusStats[$row['status']] = (int)$row['cnt'];
            }
        }
    } catch (PDOException $e) { }
}

// ─── Paginated filtered submissions ──────────────────────────────────────────
$perPage         = 15;
$currentPg       = get_page();
$submissions     = [];
$totalFiltered   = 0;
$totalPages      = 1;
$hasFilter       = !empty($search) || $filterAssignId > 0 || $filterSubjectId > 0 || !empty($filterGradeStatus);

if ($teacherId) {
    try {
        $whereClauses = ['a.teacher_id = ?'];
        $params       = [$teacherId];

        if (!empty($search)) {
            $whereClauses[] = "(u.full_name LIKE ? OR st.roll_number LIKE ?)";
            $term = "%{$search}%";
            $params[] = $term;
            $params[] = $term;
        }

        if ($filterAssignId > 0) {
            $whereClauses[] = 'a.id = ?';
            $params[]       = $filterAssignId;
        }

        if ($filterSubjectId > 0) {
            $whereClauses[] = 's.id = ?';
            $params[]       = $filterSubjectId;
        }

        $allowedGradeStatuses = ['submitted', 'late', 'graded', 'resubmitted'];
        if (!empty($filterGradeStatus) && in_array($filterGradeStatus, $allowedGradeStatuses, true)) {
            $whereClauses[] = 'sub.status = ?';
            $params[]       = $filterGradeStatus;
        }

        $whereSQL = implode(' AND ', $whereClauses);
        $joinSQL  = "
            FROM submissions sub
            JOIN assignments a   ON sub.assignment_id = a.id
            JOIN subjects s      ON a.subject_id       = s.id
            JOIN programs p      ON s.program_id       = p.id
            JOIN semesters sem   ON s.semester_id      = sem.id
            JOIN students st     ON sub.student_id     = st.id
            JOIN users u         ON st.user_id         = u.id
        ";

        $countStmt = $pdo->prepare("SELECT COUNT(sub.id) {$joinSQL} WHERE {$whereSQL}");
        $countStmt->execute($params);
        $totalFiltered = (int)$countStmt->fetchColumn();

        $totalPages = $totalFiltered > 0 ? (int)ceil($totalFiltered / $perPage) : 1;
        $currentPg  = max(1, min($currentPg, $totalPages));
        $offset     = ($currentPg - 1) * $perPage;

        $dataStmt = $pdo->prepare("
            SELECT sub.id,
                   sub.submitted_at, sub.status AS submission_status,
                   sub.marks, sub.feedback, sub.graded_at,
                   a.id AS assignment_id, a.title AS assignment_title,
                   a.due_date AS assignment_due_date, a.total_marks,
                   s.subject_name, s.subject_code,
                   p.program_code, sem.semester_name,
                   u.full_name AS student_name,
                   st.roll_number
            {$joinSQL}
            WHERE {$whereSQL}
            ORDER BY sub.submitted_at DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ");
        $dataStmt->execute($params);
        $submissions = $dataStmt->fetchAll();

    } catch (PDOException $e) {
        setFlash('error', 'Error fetching submissions: ' . $e->getMessage());
    }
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
                        <li class="breadcrumb-item active">Student Submissions</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Student Submissions</h3>
                <small class="text-muted">All student submissions for your assignments</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-cloud-arrow-up me-1" style="color:#7c3aed;"></i>
                    Total: <?= $statusStats['total'] ?> Submission<?= $statusStats['total'] !== 1 ? 's' : '' ?>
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

        <?php if (!$teacherId): ?>
            <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning"></i>
                <div>
                    <strong>Teacher Profile Missing</strong><br>
                    <span class="small">Your teacher profile has not been set up. Contact the administrator.</span>
                </div>
            </div>
        <?php else: ?>

            <!-- ── Status Summary Cards ───────────────────── -->
            <?php if ($statusStats['total'] > 0): ?>
            <div class="row g-3 mb-4">
                <div class="col-6 col-sm-3">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold" style="color:#7c3aed;"><?= $statusStats['total'] ?></div>
                        <small class="text-muted">Total</small>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-primary"><?= $statusStats['submitted'] + $statusStats['resubmitted'] ?></div>
                        <small class="text-muted">Submitted</small>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-danger"><?= $statusStats['late'] ?></div>
                        <small class="text-muted">Late</small>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-success"><?= $statusStats['graded'] ?></div>
                        <small class="text-muted">Graded</small>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Search & Filter Toolbar ──────────────────────────────── -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
                <form action="submissions.php" method="get" class="row g-2 align-items-center">

                    <!-- Search -->
                    <div class="col-lg-3 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control"
                                   placeholder="Student name or roll #..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <!-- Assignment Filter -->
                    <div class="col-lg-3 col-md-6">
                        <select name="assignment_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0">All Assignments</option>
                            <?php foreach ($teacherAssignments as $ta): ?>
                                <option value="<?= (int)$ta['id'] ?>" <?= $filterAssignId === (int)$ta['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ta['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Subject Filter -->
                    <div class="col-lg-2 col-md-4">
                        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0">All Subjects</option>
                            <?php foreach ($teacherSubjects as $tsub): ?>
                                <option value="<?= (int)$tsub['id'] ?>" <?= $filterSubjectId === (int)$tsub['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tsub['subject_code']) ?> &bull; <?= htmlspecialchars($tsub['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Grading Status Filter -->
                    <div class="col-lg-2 col-md-4">
                        <select name="grade_status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="submitted"   <?= $filterGradeStatus === 'submitted'   ? 'selected' : '' ?>>Submitted</option>
                            <option value="late"        <?= $filterGradeStatus === 'late'        ? 'selected' : '' ?>>Late</option>
                            <option value="resubmitted" <?= $filterGradeStatus === 'resubmitted' ? 'selected' : '' ?>>Resubmitted</option>
                            <option value="graded"      <?= $filterGradeStatus === 'graded'      ? 'selected' : '' ?>>Graded</option>
                        </select>
                    </div>

                    <!-- Buttons -->
                    <div class="col-lg-2 col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary flex-fill">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <?php if ($hasFilter): ?>
                            <a href="submissions.php" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-circle"></i></a>
                        <?php endif; ?>
                    </div>

                </form>
            </div>

            <!-- ── Submissions Table ──────────────────────────────────── -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h6 class="admin-card-title">
                        <i class="bi bi-cloud-arrow-up" style="color:#7c3aed;"></i>
                        <?php if ($hasFilter): ?>
                            Filtered Submissions (<?= $totalFiltered ?> of <?= $statusStats['total'] ?> total)
                        <?php else: ?>
                            All Student Submissions (<?= $statusStats['total'] ?>)
                        <?php endif; ?>
                    </h6>
                    <small class="text-muted">Page <?= $currentPg ?> of <?= $totalPages ?></small>
                </div>

                <?php if (empty($submissions)): ?>
                    <div class="teacher-empty-state">
                        <div class="empty-icon mx-auto">
                            <i class="bi bi-inbox"></i>
                        </div>
                        <h5><?= $hasFilter ? 'No Submissions Match Your Filters' : 'No Submissions Yet' ?></h5>
                        <p>
                            <?php if ($hasFilter): ?>
                                No submissions match your current search or filter criteria.
                            <?php else: ?>
                                No students have submitted work for your assignments yet.
                            <?php endif; ?>
                        </p>
                        <?php if ($hasFilter): ?>
                            <a href="submissions.php" class="btn btn-sm btn-outline-secondary mt-2">Reset Filters</a>
                        <?php else: ?>
                            <a href="assignments.php" class="btn btn-sm text-white mt-3" style="background:#7c3aed;">
                                <i class="bi bi-journal-check me-1"></i> View My Assignments
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th>Student Name</th>
                                    <th>Roll Number</th>
                                    <th>Assignment</th>
                                    <th>Subject</th>
                                    <th>Submitted Date</th>
                                    <th>Status</th>
                                    <th>Marks</th>
                                    <th>Feedback</th>
                                    <th class="text-end pe-3">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $idx => $sub): ?>
                                    <?php $rowNum = ($currentPg - 1) * $perPage + $idx + 1; ?>
                                    <tr>
                                        <td class="text-muted fw-semibold"><?= $rowNum ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($sub['student_name']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border font-monospace">
                                                <?= htmlspecialchars($sub['roll_number']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($sub['assignment_title']) ?></div>
                                            <small class="text-muted">
                                                Due: <?= date('d M Y', strtotime($sub['assignment_due_date'])) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars($sub['subject_name']) ?></div>
                                            <small>
                                                <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                                <span class="text-muted"><?= htmlspecialchars($sub['program_code']) ?></span>
                                            </small>
                                        </td>
                                        <td class="text-muted">
                                            <?= date('d M Y', strtotime($sub['submitted_at'])) ?>
                                            <br>
                                            <small><?= date('h:i A', strtotime($sub['submitted_at'])) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($sub['submission_status'] === 'graded'): ?>
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="bi bi-check-circle me-1"></i>Graded
                                                </span>
                                            <?php elseif ($sub['submission_status'] === 'late'): ?>
                                                <span class="badge bg-danger-subtle text-danger">
                                                    <i class="bi bi-clock-history me-1"></i>Late
                                                </span>
                                            <?php elseif ($sub['submission_status'] === 'resubmitted'): ?>
                                                <span class="badge bg-info-subtle text-info">
                                                    <i class="bi bi-arrow-repeat me-1"></i>Resubmitted
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary">
                                                    <i class="bi bi-upload me-1"></i>Submitted
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-semibold text-center">
                                            <?php if ($sub['marks'] !== null): ?>
                                                <span class="badge" style="background:#f5f3ff; color:#7c3aed;">
                                                    <?= (int)$sub['marks'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($sub['feedback'])): ?>
                                                <span class="d-inline-block text-truncate" style="max-width: 150px;"
                                                      title="<?= htmlspecialchars($sub['feedback']) ?>">
                                                    <?= htmlspecialchars($sub['feedback']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic small">No feedback yet</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <a href="grade_submission.php?id=<?= (int)$sub['id'] ?>"
                                               class="btn btn-sm <?= $sub['submission_status'] === 'graded' ? 'btn-success' : 'btn-outline-success' ?> d-inline-flex align-items-center gap-1 me-1"
                                               title="<?= $sub['submission_status'] === 'graded' ? 'View / Update Grade' : 'Grade this Submission' ?>">
                                                <i class="bi <?= $sub['submission_status'] === 'graded' ? 'bi-patch-check-fill' : 'bi-patch-check' ?>"></i>
                                                <span class="d-none d-xl-inline ms-1"><?= $sub['submission_status'] === 'graded' ? 'Graded' : 'Grade' ?></span>
                                            </a>
                                            <a href="download_submission.php?id=<?= (int)$sub['id'] ?>"
                                               class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                                               title="Download Student's File">
                                                <i class="bi bi-download"></i>
                                                <span class="d-none d-xl-inline ms-1">Download</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="mt-3 d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalFiltered) ?> of <?= $totalFiltered ?> results
                </small>
                <?= render_pagination($currentPg, $totalPages, [
                    'search'        => $search,
                    'assignment_id' => $filterAssignId,
                    'subject_id'    => $filterSubjectId,
                    'grade_status'  => $filterGradeStatus,
                ]) ?>
            </div>
            <?php endif; ?>



        <?php endif; ?>

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
