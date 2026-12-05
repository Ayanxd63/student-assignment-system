<?php
/**
 * ============================================================
 * assignments.php — Student Academic Assignments
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SCOPE & PERMISSIONS:
 *  - Enforces requireRole(ROLE_STUDENT).
 *  - Strictly filters assignments belonging to subjects in the
 *    logged-in student's current Program & Semester.
 *  - Resolves submission status (Submitted, Pending, Overdue)
 *    by joining with submissions table for current student.
 *  - Only active assignments are presented.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle   = 'Assignments';
$currentPage = 'assignments';

$userId = getUserId();

// ─── Resolve Student Enrollment ───────────────────────────────
$studentProfile = null;
$studentId      = null;
$programId      = null;
$semesterId     = null;
$studentRollNo  = '';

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
        $studentRollNo = $studentProfile['roll_number'] ?? '';
    } else {
        setFlash('error', 'Student enrollment profile could not be loaded.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving student profile: ' . $e->getMessage());
    redirect('dashboard.php');
}

// ─── Fetch Enrolled Subjects for Filter Dropdown ──────────────
$filterSubjects = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, subject_name, subject_code 
        FROM subjects 
        WHERE program_id = ? AND semester_id = ? AND status = 'active'
        ORDER BY subject_code ASC
    ");
    $stmt->execute([$programId, $semesterId]);
    $filterSubjects = $stmt->fetchAll();
} catch (PDOException $e) {
    $filterSubjects = [];
}

// ─── Filter Parameters (GET) ──────────────────────────────────
$filterSubjectId = isset($_GET['subject_id']) && is_numeric($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$filterStatus    = trim($_GET['status'] ?? 'all');
$searchQuery     = trim($_GET['q'] ?? '');

// ─── Query Assignments for Student's Program & Semester ───────
$assignments   = [];
$statsCounts = [
    'all'       => 0,
    'not_submitted' => 0,
    'due_soon'  => 0,
    'submitted' => 0,
    'graded'    => 0,
    'overdue'   => 0,
];
$perPage    = 15;
$currentPg  = get_page();
$totalItems = 0;
$totalPages = 1;

try {
    // Base SQL for all active assignments in student's enrolled subjects
    $sql = "
        SELECT a.id, a.subject_id, a.title, a.description, a.attachment,
               a.assigned_date, a.due_date, a.total_marks, a.status AS assignment_status,
               s.subject_name, s.subject_code,
               u.full_name AS teacher_name,
               sub.id AS submission_id,
               sub.file_name AS submission_file,
               sub.submitted_at,
               sub.status AS submission_status,
               sub.marks AS awarded_marks
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        JOIN teachers t ON a.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        LEFT JOIN submissions sub ON sub.assignment_id = a.id AND sub.student_id = :student_id
        WHERE s.program_id = :program_id 
          AND s.semester_id = :semester_id 
          AND a.status = 'active'
    ";

    $params = [
        ':student_id'  => $studentId,
        ':program_id'  => $programId,
        ':semester_id' => $semesterId,
    ];

    if ($filterSubjectId > 0) {
        $sql .= " AND a.subject_id = :filter_subject_id";
        $params[':filter_subject_id'] = $filterSubjectId;
    }

    if (!empty($searchQuery)) {
        $sql .= " AND (a.title LIKE :search OR s.subject_name LIKE :search OR s.subject_code LIKE :search)";
        $params[':search'] = '%' . $searchQuery . '%';
    }

    $sql .= " ORDER BY a.due_date ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $allFetched = $stmt->fetchAll();

    $nowTs = time();
    $DUE_SOON_SECS = 86400 * 2; // 48 hours
    $all_computed = [];

    // Process submission status for each assignment and calculate counts
    foreach ($allFetched as $item) {
        $dueTs       = strtotime($item['due_date']);
        $isPast      = $dueTs < $nowTs;
        $isSubmitted = !empty($item['submission_id']);
        $isGraded    = $isSubmitted && ($item['submission_status'] === 'graded');
        $isDueSoon   = !$isSubmitted && !$isPast && ($dueTs - $nowTs) < $DUE_SOON_SECS;

        if ($isGraded) {
            $computedStatus = 'graded';
        } elseif ($isSubmitted) {
            $computedStatus = 'submitted';
        } elseif ($isPast) {
            $computedStatus = 'overdue';
        } elseif ($isDueSoon) {
            $computedStatus = 'due_soon';
        } else {
            $computedStatus = 'not_submitted';
        }

        $item['computed_status'] = $computedStatus;

        // Tally stats (all before status filter)
        $statsCounts['all']++;
        if (isset($statsCounts[$computedStatus])) {
            $statsCounts[$computedStatus]++;
        }

        $all_computed[] = $item;
    }

    // Apply status filter (PHP-side, since computed status isn't in DB)
    $validStatuses = ['not_submitted', 'due_soon', 'submitted', 'graded', 'overdue'];
    $filtered = [];
    foreach ($all_computed as $item) {
        if ($filterStatus === 'all' || $filterStatus === $item['computed_status']) {
            $filtered[] = $item;
        }
    }

    // Paginate the filtered results in PHP (needed because computed status is in PHP)
    $totalItems = count($filtered);
    $totalPages = $totalItems > 0 ? (int)ceil($totalItems / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;
    $assignments = array_slice($filtered, $offset, $perPage);

} catch (PDOException $e) {
    setFlash('error', 'Error fetching assignments: ' . $e->getMessage());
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
                    <i class="bi bi-journal-text text-emerald me-2"></i>Academic Assignments
                </h4>
                <p class="text-muted small mb-0">
                    Tasks and homework assigned for <strong><?= htmlspecialchars($studentProfile['program_name']) ?></strong> &bull;
                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($studentProfile['semester_name']) ?></span>
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Assignments</li>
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

        <!-- ── Filter & Search Toolbar ───────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="assignments.php" class="row g-2 align-items-center">

                    <!-- Search Input -->
                    <div class="col-lg-4 col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   name="q"
                                   class="form-control"
                                   placeholder="Search by assignment or subject..."
                                   value="<?= htmlspecialchars($searchQuery) ?>">
                        </div>
                    </div>

                    <!-- Subject Dropdown Filter -->
                    <div class="col-lg-3 col-md-4">
                        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0">All Enrolled Subjects</option>
                            <?php foreach ($filterSubjects as $fsub): ?>
                                <option value="<?= (int)$fsub['id'] ?>" <?= ($filterSubjectId === (int)$fsub['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fsub['subject_code']) ?> &bull; <?= htmlspecialchars($fsub['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Status Dropdown Filter -->
                    <div class="col-lg-3 col-md-3">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all"          <?= ($filterStatus === 'all')           ? 'selected' : '' ?>>All (<?= $statsCounts['all'] ?>)</option>
                            <option value="not_submitted" <?= ($filterStatus === 'not_submitted') ? 'selected' : '' ?>>Not Submitted (<?= $statsCounts['not_submitted'] ?>)</option>
                            <option value="due_soon"      <?= ($filterStatus === 'due_soon')      ? 'selected' : '' ?>>Due Soon (<?= $statsCounts['due_soon'] ?>)</option>
                            <option value="submitted"     <?= ($filterStatus === 'submitted')     ? 'selected' : '' ?>>Submitted (<?= $statsCounts['submitted'] ?>)</option>
                            <option value="graded"        <?= ($filterStatus === 'graded')        ? 'selected' : '' ?>>Graded (<?= $statsCounts['graded'] ?>)</option>
                            <option value="overdue"       <?= ($filterStatus === 'overdue')       ? 'selected' : '' ?>>Overdue (<?= $statsCounts['overdue'] ?>)</option>
                        </select>
                    </div>

                    <!-- Reset / Filter Button -->
                    <div class="col-lg-2 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-success flex-fill" style="background:#059669; border-color:#059669;">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <?php if ($filterSubjectId > 0 || $filterStatus !== 'all' || !empty($searchQuery)): ?>
                            <a href="assignments.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                </form>
            </div>
        </div>

        <!-- ── Assignments List ──────────────────────────────────── -->
        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-clipboard2-check"></i>
                </div>
                <h5 class="fw-bold text-dark">No Assignments Found</h5>
                <p class="text-muted small mb-3">
                    <?php if ($filterSubjectId > 0 || $filterStatus !== 'all' || !empty($searchQuery)): ?>
                        No assignments matched your filter criteria. Try resetting the filters.
                    <?php else: ?>
                        No active assignments have been posted for your subjects in this semester yet.
                    <?php endif; ?>
                </p>
                <?php if ($filterSubjectId > 0 || $filterStatus !== 'all' || !empty($searchQuery)): ?>
                    <a href="assignments.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise me-1"></i>Reset All Filters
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
                                <th>Teacher</th>
                                <th>Assigned Date</th>
                                <th>Due Date</th>
                                <th>Total Marks</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $asg):
                                $dueTs    = strtotime($asg['due_date']);
                                $assignedTs = strtotime($asg['assigned_date']);
                                $nowTs    = time();
                                $diffSecs = $dueTs - $nowTs;
                                $status   = $asg['computed_status'];
                            ?>
                                <tr>
                                    <!-- Assignment Title & Subject -->
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark fs-6 mb-1">
                                            <?= htmlspecialchars($asg['title']) ?>
                                            <?php if (!empty($asg['attachment'])): ?>
                                                <i class="bi bi-paperclip text-emerald ms-1" title="Reference attachment available"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted d-flex align-items-center gap-1">
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($asg['subject_code']) ?></span>
                                            <span><?= htmlspecialchars($asg['subject_name']) ?></span>
                                        </div>
                                    </td>

                                    <!-- Teacher -->
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-person me-1 text-secondary"></i><?= htmlspecialchars($asg['teacher_name']) ?>
                                        </div>
                                    </td>

                                    <!-- Assigned Date -->
                                    <td>
                                        <div class="small text-muted">
                                            <?= date('M d, Y', $assignedTs) ?>
                                        </div>
                                    </td>

                                    <!-- Due Date with Countdown Badge -->
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <?= date('M d, Y', $dueTs) ?>
                                        </div>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            <?= date('h:i A', $dueTs) ?>
                                        </div>

                                        <?php if ($status === 'submitted'): ?>
                                            <span class="countdown-box countdown-normal mt-1">
                                                <i class="bi bi-check2"></i> Submitted
                                            </span>
                                        <?php elseif ($status === 'overdue'): ?>
                                            <span class="countdown-box countdown-passed mt-1">
                                                <i class="bi bi-exclamation-triangle"></i> Closed
                                            </span>
                                        <?php elseif ($diffSecs < 86400 * 2): ?>
                                            <span class="countdown-box countdown-urgent mt-1">
                                                <i class="bi bi-alarm-fill"></i> Due Soon
                                            </span>
                                        <?php else: ?>
                                            <span class="countdown-box countdown-soon mt-1">
                                                <i class="bi bi-clock"></i> <?= ceil($diffSecs / 86400) ?>d left
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Total Marks -->
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold fs-6">
                                            <?= (int)$asg['total_marks'] ?>
                                        </span>
                                    </td>

                                    <!-- Status Badge -->
                                    <td>
                                        <?php if ($status === 'graded'): ?>
                                            <span class="badge bg-primary text-white px-2 py-1">
                                                <i class="bi bi-award-fill me-1"></i>Graded
                                            </span>
                                        <?php elseif ($status === 'submitted'): ?>
                                            <span class="badge badge-status-submitted px-2 py-1">
                                                <i class="bi bi-check-circle-fill me-1"></i>Submitted
                                            </span>
                                        <?php elseif ($status === 'due_soon'): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-alarm-fill me-1"></i>Due Soon
                                            </span>
                                        <?php elseif ($status === 'overdue'): ?>
                                            <span class="badge badge-status-overdue px-2 py-1">
                                                <i class="bi bi-x-circle-fill me-1"></i>Overdue
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-status-pending px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1"></i>Not Submitted
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Action: View Assignment & Download -->
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <a href="view_assignment.php?id=<?= (int)$asg['id'] ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-eye"></i>
                                                <span>View</span>
                                            </a>
                                            <?php if (!empty($asg['attachment'])): ?>
                                                <a href="download_assignment.php?id=<?= (int)$asg['id'] ?>" class="btn btn-sm btn-outline-success" title="Download Reference Attachment">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalItems) ?> of <?= $totalItems ?> assignments
            </small>
            <?= render_pagination($currentPg, $totalPages, [
                'q'          => $searchQuery,
                'subject_id' => $filterSubjectId,
                'status'     => $filterStatus,
            ]) ?>
        </div>
        <?php endif; ?>

    </main>

<?php include 'includes/student_footer.php'; ?>
