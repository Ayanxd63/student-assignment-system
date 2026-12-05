<?php
/**
 * ============================================================
 * submissions.php — Student Submissions Overview
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SCOPE:
 *  - Enforces requireRole(ROLE_STUDENT).
 *  - Displays history of submissions completed by the student.
 *  - Informational placeholder preparing for full submission
 *    workflow in Step 9.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle   = 'My Submissions';
$currentPage = 'submissions';

$userId = getUserId();

// ─── Resolve Student Profile ──────────────────────────────────
$studentProfile = null;
$studentId      = null;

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
        $studentId = (int)$studentProfile['student_id'];
    } else {
        setFlash('error', 'Student profile record not found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error loading student profile: ' . $e->getMessage());
    redirect('dashboard.php');
}

$studentRollNo = $studentProfile['roll_number'] ?? '';

// ─── Fetch Enrolled Subjects for Filter Dropdown ──────────────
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

// ─── Filter & Search Parameters ───────────────────────────────
$search        = trim($_GET['search'] ?? '');
$filterSubject = (int)($_GET['subject_id'] ?? 0);
$filterStatus  = trim($_GET['status'] ?? '');

$perPage          = 15;
$currentPg        = get_page();
$totalSubmissions = 0;
$totalPages       = 1;
$submissions      = [];

try {
    $whereClauses = ['sub.student_id = ?'];
    $params       = [$studentId];

    if (!empty($search)) {
        $whereClauses[] = '(a.title LIKE ? OR s.subject_name LIKE ? OR s.subject_code LIKE ?)';
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filterSubject > 0) {
        $whereClauses[] = 's.id = ?';
        $params[]       = $filterSubject;
    }

    $allowedStatuses = ['submitted', 'late', 'graded', 'resubmitted'];
    if (!empty($filterStatus) && in_array($filterStatus, $allowedStatuses, true)) {
        $whereClauses[] = 'sub.status = ?';
        $params[]       = $filterStatus;
    }

    $whereSQL = implode(' AND ', $whereClauses);

    $joinSQL = "
        FROM submissions sub
        JOIN assignments a ON sub.assignment_id = a.id
        JOIN subjects s    ON a.subject_id = s.id
        JOIN teachers t    ON a.teacher_id = t.id
        JOIN users u       ON t.user_id = u.id
    ";

    // Count
    $countStmt = $pdo->prepare("SELECT COUNT(sub.id) {$joinSQL} WHERE {$whereSQL}");
    $countStmt->execute($params);
    $totalSubmissions = (int)$countStmt->fetchColumn();

    $totalPages = $totalSubmissions > 0 ? (int)ceil($totalSubmissions / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    // Data query
    $dataStmt = $pdo->prepare("
        SELECT sub.id, sub.file_name, sub.file_path, sub.submitted_at,
               sub.status AS submission_status, sub.marks, sub.feedback, sub.graded_at,
               a.id AS assignment_id, a.title AS assignment_title, a.due_date, a.total_marks,
               s.subject_name, s.subject_code,
               u.full_name AS teacher_name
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
                    <i class="bi bi-cloud-arrow-up text-emerald me-2"></i>My Assignment Submissions
                </h4>
                <p class="text-muted small mb-0">
                    Track the status, dates, and preliminary evaluation of your submitted work.
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Submissions</li>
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



        <!-- ── Search & Filter Toolbar ──────────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <form action="submissions.php" method="GET" class="row g-2 align-items-center">
                <!-- Search -->
                <div class="col-lg-5 col-md-5 col-sm-12">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search assignment title or subject code..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <!-- Subject Filter -->
                <div class="col-lg-3 col-md-3 col-sm-6">
                    <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Subjects</option>
                        <?php foreach ($enrolledSubjects as $es): ?>
                            <option value="<?= (int)$es['id'] ?>" <?= ($filterSubject === (int)$es['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($es['subject_code']) ?> — <?= htmlspecialchars($es['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="col-lg-2 col-md-2 col-sm-6">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="submitted"   <?= ($filterStatus === 'submitted')   ? 'selected' : '' ?>>Submitted</option>
                        <option value="graded"      <?= ($filterStatus === 'graded')      ? 'selected' : '' ?>>Graded</option>
                        <option value="late"        <?= ($filterStatus === 'late')        ? 'selected' : '' ?>>Late</option>
                        <option value="resubmitted" <?= ($filterStatus === 'resubmitted') ? 'selected' : '' ?>>Resubmitted</option>
                    </select>
                </div>

                <!-- Filter & Clear Buttons -->
                <div class="col-lg-2 col-md-2 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-success flex-fill" style="background:#059669; border-color:#059669;">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <?php if (!empty($search) || $filterSubject > 0 || !empty($filterStatus)): ?>
                        <a href="submissions.php" class="btn btn-sm btn-outline-secondary" title="Clear Filters">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- ── Submissions Table ─────────────────────────────────── -->
        <?php if (empty($submissions)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-cloud-slash"></i>
                </div>
                <?php if (!empty($search) || $filterSubject > 0 || !empty($filterStatus)): ?>
                    <h5 class="fw-bold text-dark">No Submissions Match Filters</h5>
                    <p class="text-muted small mb-3">
                        No submissions matched your search or filter settings. Try adjusting your search query.
                    </p>
                    <a href="submissions.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise me-1"></i>Reset All Filters
                    </a>
                <?php else: ?>
                    <h5 class="fw-bold text-dark">No Submissions Recorded Yet</h5>
                    <p class="text-muted small mb-3">
                        You have not submitted any assignments yet. Visit the Assignments page to review pending tasks.
                    </p>
                    <a href="assignments.php" class="btn btn-sm btn-success" style="background:#059669; border-color:#059669;">
                        <i class="bi bi-journal-text me-1"></i>Explore Assignments
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Assignment &amp; Course</th>
                                <th>Submitted File</th>
                                <th>Date &amp; Time</th>
                                <th>Status</th>
                                <th>Marks</th>
                                        <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $sub):
                                $submittedTs = strtotime($sub['submitted_at']);
                                $statusClass = [
                                    'submitted'   => 'badge-status-submitted',
                                    'late'        => 'badge-status-overdue',
                                    'graded'      => 'badge-status-graded',
                                    'resubmitted' => 'badge-status-pending',
                                ][$sub['submission_status']] ?? 'badge-status-submitted';
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($sub['assignment_title']) ?></div>
                                        <div class="small text-muted">
                                            <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                            <?= htmlspecialchars($sub['subject_name']) ?> &bull; <?= htmlspecialchars($sub['teacher_name']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-file-earmark-code me-1 text-emerald"></i>
                                            <?= htmlspecialchars($sub['file_name']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <?= date('M d, Y', $submittedTs) ?>
                                        </div>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            <?= date('h:i A', $submittedTs) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statusClass ?> px-2 py-1 text-capitalize">
                                            <?= htmlspecialchars($sub['submission_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($sub['marks'] !== null && $sub['submission_status'] === 'graded'): ?>
                                            <?php
                                                $totalMk  = (int)$sub['total_marks'];
                                                $obtMk    = (float)$sub['marks'];
                                                $pctSub   = $totalMk > 0 ? round(($obtMk / $totalMk) * 100, 1) : 0;
                                                $pctClsSub = $pctSub >= 60 ? 'text-success' : ($pctSub >= 40 ? 'text-warning' : 'text-danger');
                                            ?>
                                            <span class="fw-bold <?= $pctClsSub ?> fs-6">
                                                <?= $obtMk ?> / <?= $totalMk ?>
                                            </span>
                                            <small class="<?= $pctClsSub ?> d-block"><?= $pctSub ?>%</small>
                                        <?php elseif ($sub['marks'] !== null): ?>
                                            <span class="fw-bold text-success fs-6">
                                                <?= (float)$sub['marks'] ?> / <?= (int)$sub['total_marks'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">Not Graded Yet</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="view_assignment.php?id=<?= (int)$sub['assignment_id'] ?>" class="btn btn-sm btn-outline-secondary me-1">
                                            <i class="bi bi-eye me-1"></i>View Task
                                        </a>
                                        <a href="download_submission.php?id=<?= (int)$sub['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                            <i class="bi bi-download me-1"></i>Download
                                        </a>
                                        <?php if ($sub['submission_status'] === 'graded'): ?>
                                            <a href="marks_feedback.php" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-award me-1"></i>Feedback
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                    <small class="text-muted">
                        Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalSubmissions) ?> of <?= $totalSubmissions ?> submissions
                    </small>
                    <?= render_pagination($currentPg, $totalPages, [
                        'search'     => $search,
                        'subject_id' => $filterSubject,
                        'status'     => $filterStatus,
                    ]) ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </main>

<?php include 'includes/student_footer.php'; ?>
