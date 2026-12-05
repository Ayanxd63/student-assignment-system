<?php
/**
 * ============================================================
 * marks_feedback.php — Student Marks & Teacher Feedback
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY & SCOPE:
 *  1. requireRole(ROLE_STUDENT) — students only.
 *  2. All queries scoped strictly to logged-in student's student_id.
 *  3. URL parameters cannot access another student's marks or records.
 *  4. Read-only view — marks and feedback cannot be modified by students.
 *  5. Server-side search, subject filter, status filter, and pagination.
 *  6. All output escaped with htmlspecialchars().
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle   = 'Marks & Feedback';
$currentPage = 'marks_feedback';

$userId = getUserId();

// ─── 1. Resolve Student Profile ───────────────────────────────
$studentProfile = null;
$studentId      = null;
$studentRollNo  = '';

try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.roll_number, s.program_id, s.semester_id,
               p.program_name, p.program_code,
               sem.semester_name,
               u.full_name AS student_full_name
        FROM users u
        JOIN students s     ON u.id = s.user_id
        JOIN programs p     ON s.program_id = p.id
        JOIN semesters sem  ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentProfile = $stmt->fetch();

    if ($studentProfile) {
        $studentId     = (int)$studentProfile['student_id'];
        $studentRollNo = $studentProfile['roll_number'] ?? '';
    } else {
        setFlash('error', 'Student profile not found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error loading profile: ' . $e->getMessage());
    redirect('dashboard.php');
}

// ─── 2. Fetch Enrolled Subjects for Filter Dropdown ───────────
$enrolledSubjects = [];
try {
    $stmtS = $pdo->prepare("
        SELECT id, subject_name, subject_code
        FROM subjects
        WHERE program_id = ? AND semester_id = ?
        ORDER BY subject_name ASC
    ");
    $stmtS->execute([(int)$studentProfile['program_id'], (int)$studentProfile['semester_id']]);
    $enrolledSubjects = $stmtS->fetchAll();
} catch (PDOException $e) {
    $enrolledSubjects = [];
}

// ─── 3. Overall Statistics (Unfiltered for this student) ──────
$gradingStats = [
    'total'                  => 0,
    'graded'                 => 0,
    'pending'                => 0,
    'total_marks_available'  => 0,
    'total_marks_obtained'   => 0
];

try {
    $statStmt = $pdo->prepare("
        SELECT sub.status, sub.marks, a.total_marks
        FROM submissions sub
        JOIN assignments a ON sub.assignment_id = a.id
        WHERE sub.student_id = ?
    ");
    $statStmt->execute([$studentId]);
    $allStatsRows = $statStmt->fetchAll();

    foreach ($allStatsRows as $r) {
        $gradingStats['total']++;
        if ($r['status'] === 'graded') {
            $gradingStats['graded']++;
            $gradingStats['total_marks_available'] += (int)$r['total_marks'];
            $gradingStats['total_marks_obtained']  += (float)$r['marks'];
        } else {
            $gradingStats['pending']++;
        }
    }
} catch (PDOException $e) {
    // Continue
}

$overallPct = 0;
if ($gradingStats['total_marks_available'] > 0) {
    $overallPct = round(($gradingStats['total_marks_obtained'] / $gradingStats['total_marks_available']) * 100, 1);
}

// ─── 4. Filter & Search Parameters ────────────────────────────
$search          = trim($_GET['search'] ?? '');
$filterSubjectId = isset($_GET['subject_id']) && is_numeric($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$filterStatus    = trim($_GET['status'] ?? 'all'); // 'all', 'graded', 'pending'

// ─── 5. Paginated Submissions Query ───────────────────────────
$perPage          = 15;
$currentPg        = get_page();
$totalSubmissions = 0;
$totalPages       = 1;
$submissions      = [];

try {
    $whereClauses = ['sub.student_id = ?'];
    $params       = [$studentId];

    if (!empty($search)) {
        $whereClauses[] = "(a.title LIKE ? OR s.subject_name LIKE ? OR s.subject_code LIKE ?)";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filterSubjectId > 0) {
        $whereClauses[] = "s.id = ?";
        $params[]       = $filterSubjectId;
    }

    if ($filterStatus === 'graded') {
        $whereClauses[] = "sub.status = 'graded'";
    } elseif ($filterStatus === 'pending') {
        $whereClauses[] = "sub.status != 'graded'";
    }

    $whereSQL = implode(' AND ', $whereClauses);

    $baseJoins = "
        FROM submissions sub
        JOIN assignments a       ON sub.assignment_id = a.id
        JOIN subjects s          ON a.subject_id       = s.id
        JOIN teachers t          ON a.teacher_id       = t.id
        JOIN users u_teacher     ON t.user_id           = u_teacher.id
        LEFT JOIN users u_grader ON sub.graded_by      = u_grader.id
    ";

    // Count
    $countStmt = $pdo->prepare("SELECT COUNT(sub.id) {$baseJoins} WHERE {$whereSQL}");
    $countStmt->execute($params);
    $totalSubmissions = (int)$countStmt->fetchColumn();

    $totalPages = $totalSubmissions > 0 ? (int)ceil($totalSubmissions / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    // Data query
    $dataStmt = $pdo->prepare("
        SELECT sub.id              AS submission_id,
               sub.file_name,
               sub.submitted_at,
               sub.status          AS submission_status,
               sub.marks           AS awarded_marks,
               sub.feedback,
               sub.graded_at,
               a.id                AS assignment_id,
               a.title             AS assignment_title,
               a.due_date,
               a.total_marks,
               s.subject_name, s.subject_code,
               u_teacher.full_name AS teacher_name,
               u_grader.full_name  AS grader_name
        {$baseJoins}
        WHERE {$whereSQL}
        ORDER BY sub.submitted_at DESC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
    ");
    $dataStmt->execute($params);
    $submissions = $dataStmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error loading marks and feedback: ' . $e->getMessage());
}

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
                    <i class="bi bi-award text-emerald me-2"></i>Marks &amp; Teacher Feedback
                </h4>
                <p class="text-muted small mb-0">
                    Review your graded assignments, marks obtained, percentage scores, and teacher evaluations.
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Marks &amp; Feedback</li>
                </ol>
            </nav>
        </div>

        <!-- Flash Messages -->
        <?php if ($msg = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss d-flex align-items-center gap-2" role="alert">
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

        <!-- ── Summary Statistics Cards ─────────────────────── -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-sm-3">
                <div class="card border-0 shadow-sm text-center p-3 bg-white rounded-3">
                    <div class="fs-3 fw-bold text-dark"><?= $gradingStats['total'] ?></div>
                    <small class="text-muted">Total Submitted</small>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="card border-0 shadow-sm text-center p-3 bg-white rounded-3">
                    <div class="fs-3 fw-bold text-success"><?= $gradingStats['graded'] ?></div>
                    <small class="text-muted">Graded Tasks</small>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="card border-0 shadow-sm text-center p-3 bg-white rounded-3">
                    <div class="fs-3 fw-bold text-warning"><?= $gradingStats['pending'] ?></div>
                    <small class="text-muted">Pending Grading</small>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="card border-0 shadow-sm text-center p-3 rounded-3"
                     style="background: linear-gradient(135deg, #059669, #10b981); color: white;">
                    <div class="fs-3 fw-bold"><?= $overallPct ?>%</div>
                    <small style="opacity:0.9;">Overall Average</small>
                </div>
            </div>
        </div>

        <!-- ── Search & Filter Toolbar ───────────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="marks_feedback.php" class="row g-2 align-items-center">

                    <!-- Search Input -->
                    <div class="col-lg-4 col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   class="form-control"
                                   placeholder="Search assignment or subject..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <!-- Subject Dropdown Filter -->
                    <div class="col-lg-3 col-md-4">
                        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0">All Enrolled Subjects</option>
                            <?php foreach ($enrolledSubjects as $esub): ?>
                                <option value="<?= (int)$esub['id'] ?>" <?= ($filterSubjectId === (int)$esub['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($esub['subject_code']) ?> &bull; <?= htmlspecialchars($esub['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Status Dropdown Filter -->
                    <div class="col-lg-3 col-md-3">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all"     <?= ($filterStatus === 'all')     ? 'selected' : '' ?>>All Statuses</option>
                            <option value="graded"  <?= ($filterStatus === 'graded')  ? 'selected' : '' ?>>Graded Only (<?= $gradingStats['graded'] ?>)</option>
                            <option value="pending" <?= ($filterStatus === 'pending') ? 'selected' : '' ?>>Pending Grading (<?= $gradingStats['pending'] ?>)</option>
                        </select>
                    </div>

                    <!-- Submit / Reset Buttons -->
                    <div class="col-lg-2 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-success flex-fill" style="background:#059669; border-color:#059669;">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <?php if (!empty($search) || $filterSubjectId > 0 || $filterStatus !== 'all'): ?>
                            <a href="marks_feedback.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                </form>
            </div>
        </div>

        <!-- ── Submissions & Grades Table ────────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-patch-check-fill text-success fs-5"></i>
                    <h5 class="fw-bold mb-0 text-dark">Submissions &amp; Evaluations</h5>
                    <span class="badge bg-success-subtle text-success px-2"><?= $totalSubmissions ?></span>
                </div>
            </div>

            <?php if (empty($submissions)): ?>
                <div class="text-center p-5">
                    <i class="bi bi-hourglass-split fs-1 text-muted"></i>
                    <h6 class="fw-bold text-dark mt-3">No Submissions Found</h6>
                    <p class="text-muted small">
                        <?php if (!empty($search) || $filterSubjectId > 0 || $filterStatus !== 'all'): ?>
                            No records matched your search/filter criteria. Try clearing the filters.
                        <?php else: ?>
                            You have not submitted any assignments yet.
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($search) || $filterSubjectId > 0 || $filterStatus !== 'all'): ?>
                        <a href="marks_feedback.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-1"></i>Reset All Filters
                        </a>
                    <?php else: ?>
                        <a href="assignments.php" class="btn btn-sm btn-success" style="background:#059669; border-color:#059669;">
                            <i class="bi bi-journal-text me-1"></i>Browse Assignments
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Assignment &amp; Course</th>
                                <th>Instructor</th>
                                <th>Submitted</th>
                                <th class="text-center">Marks</th>
                                <th class="text-center">Percentage</th>
                                <th>Status / Date</th>
                                <th class="text-end pe-4">Teacher Feedback</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $sub):
                                $isGraded      = ($sub['submission_status'] === 'graded');
                                $obtainedMarks = $isGraded ? (float)$sub['awarded_marks'] : null;
                                $totalMarks    = (int)$sub['total_marks'];
                                $pct           = ($isGraded && $totalMarks > 0) ? round(($obtainedMarks / $totalMarks) * 100, 1) : 0;
                                $pctClass      = $pct >= 60 ? 'text-success' : ($pct >= 40 ? 'text-warning' : 'text-danger');
                                $pctBarClass   = $pct >= 60 ? 'bg-success' : ($pct >= 40 ? 'bg-warning' : 'bg-danger');
                                $submittedTs   = strtotime($sub['submitted_at']);
                                $gradedTs      = !empty($sub['graded_at']) ? strtotime($sub['graded_at']) : null;
                            ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($sub['assignment_title']) ?></div>
                                    <div class="small text-muted">
                                        <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                        <?= htmlspecialchars($sub['subject_name']) ?>
                                    </div>
                                </td>
                                <td class="small text-muted">
                                    <i class="bi bi-person me-1"></i><?= htmlspecialchars($sub['teacher_name']) ?>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-dark"><?= date('M d, Y', $submittedTs) ?></div>
                                    <div class="text-muted" style="font-size:.75rem;"><?= date('h:i A', $submittedTs) ?></div>
                                    <?php if ($sub['submission_status'] === 'late'): ?>
                                        <span class="badge bg-danger-subtle text-danger" style="font-size:.7rem;">Late</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($isGraded): ?>
                                        <span class="fw-bold fs-5 <?= $pctClass ?>">
                                            <?= $obtainedMarks ?>
                                        </span>
                                        <small class="text-muted d-block"><?= $totalMarks ?> total</small>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">
                                            <?= $totalMarks ?> Marks
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="min-width: 100px;">
                                    <?php if ($isGraded): ?>
                                        <div class="fw-bold <?= $pctClass ?>"><?= $pct ?>%</div>
                                        <div class="progress mt-1" style="height:5px;">
                                            <div class="progress-bar <?= $pctBarClass ?>"
                                                 style="width:<?= $pct ?>%"
                                                 role="progressbar"
                                                 aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if ($isGraded && $gradedTs): ?>
                                        <div class="fw-semibold text-success">
                                            <i class="bi bi-check-circle me-1"></i><?= date('M d, Y', $gradedTs) ?>
                                        </div>
                                        <div class="text-muted" style="font-size:.75rem;"><?= date('h:i A', $gradedTs) ?></div>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-2 py-1">
                                            <i class="bi bi-hourglass-split me-1"></i>Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($isGraded && !empty($sub['feedback'])): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#feedbackModal"
                                                data-assignment="<?= htmlspecialchars($sub['assignment_title']) ?>"
                                                data-marks="<?= $obtainedMarks ?> / <?= $totalMarks ?>"
                                                data-pct="<?= $pct ?>%"
                                                data-grader="<?= htmlspecialchars($sub['grader_name'] ?? $sub['teacher_name']) ?>"
                                                data-feedback="<?= htmlspecialchars($sub['feedback']) ?>">
                                            <i class="bi bi-chat-left-text me-1"></i>View Feedback
                                        </button>
                                    <?php elseif ($isGraded): ?>
                                        <span class="text-muted small fst-italic">No feedback</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            Awaiting Grade
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Pagination ────────────────────────────────────────────── -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalSubmissions) ?> of <?= $totalSubmissions ?> submissions
            </small>
            <?= render_pagination($currentPg, $totalPages, [
                'search'     => $search,
                'subject_id' => $filterSubjectId,
                'status'     => $filterStatus,
            ]) ?>
        </div>
        <?php endif; ?>

    </main>

<?php include 'includes/student_footer.php'; ?>

</div><!-- /.admin-main -->

<!-- ── Feedback Detail Modal ────────────────────────────────── -->
<div class="modal fade" id="feedbackModal" tabindex="-1" aria-labelledby="feedbackModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0" style="background: linear-gradient(135deg, #059669, #10b981);">
                <div class="text-white">
                    <h5 class="modal-title fw-bold mb-0" id="feedbackModalLabel">
                        <i class="bi bi-chat-left-text me-2"></i>Teacher Feedback
                    </h5>
                    <small id="feedbackModalAssignment" class="opacity-75"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-4">
                <!-- Marks Summary -->
                <div class="d-flex gap-3 mb-4 p-3 bg-light rounded-3 border">
                    <div class="text-center flex-grow-1 border-end">
                        <div class="fs-4 fw-bold" style="color:#059669;" id="feedbackModalMarks">—</div>
                        <small class="text-muted">Marks Obtained</small>
                    </div>
                    <div class="text-center flex-grow-1">
                        <div class="fs-4 fw-bold text-primary" id="feedbackModalPct">—</div>
                        <small class="text-muted">Percentage</small>
                    </div>
                </div>
                <!-- Feedback Text -->
                <div>
                    <small class="text-muted d-block mb-2">
                        <i class="bi bi-person-badge me-1"></i>
                        Graded by: <strong id="feedbackModalGrader"></strong>
                    </small>
                    <div id="feedbackModalText"
                         class="p-3 bg-white border rounded-3 text-dark"
                         style="white-space: pre-wrap; min-height: 80px; font-size: 0.95rem; line-height: 1.7;">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Populate feedback modal
(function () {
    var modal = document.getElementById('feedbackModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        var btn        = event.relatedTarget;
        var assignment = btn.getAttribute('data-assignment');
        var marks      = btn.getAttribute('data-marks');
        var pct        = btn.getAttribute('data-pct');
        var grader     = btn.getAttribute('data-grader');
        var feedback   = btn.getAttribute('data-feedback');

        modal.querySelector('#feedbackModalAssignment').textContent = assignment;
        modal.querySelector('#feedbackModalMarks').textContent      = marks;
        modal.querySelector('#feedbackModalPct').textContent        = pct;
        modal.querySelector('#feedbackModalGrader').textContent     = grader;
        modal.querySelector('#feedbackModalText').textContent       = feedback;
    });
})();
</script>
