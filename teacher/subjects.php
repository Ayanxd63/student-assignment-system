<?php
/**
 * ============================================================
 * subjects.php — My Subjects (Teacher View)
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) — teacher-only page.
 *  - ALL queries are scoped to the logged-in teacher's teachers.id.
 *  - Filter values (program_id, semester_id) are validated before
 *    use; only programs/semesters linked to THIS teacher's subjects
 *    are offered as filter options.
 *  - A teacher cannot manipulate GET params to see another
 *    teacher's subjects because the WHERE clause always includes
 *    s.teacher_id = $teacherId.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$pageTitle   = 'My Subjects';
$currentPage = 'subjects';

$currentUserId = getUserId();
$teacherId     = null;

// ─── Resolve teachers.id for the logged-in user ──────────────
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

// ─── Build Database-Driven Filter Options ────────────────────
// ONLY programs/semesters connected to THIS teacher's subjects.
$filterPrograms  = [];
$filterSemesters = [];

if ($teacherId) {
    try {
        // Programs connected to this teacher's subjects
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.id, p.program_name, p.program_code
            FROM subjects s
            JOIN programs p ON s.program_id = p.id
            WHERE s.teacher_id = ?
            ORDER BY p.program_name ASC
        ");
        $stmt->execute([$teacherId]);
        $filterPrograms = $stmt->fetchAll();

        // Semesters connected to this teacher's subjects
        $stmt = $pdo->prepare("
            SELECT DISTINCT sem.id, sem.semester_name, sem.semester_number
            FROM subjects s
            JOIN semesters sem ON s.semester_id = sem.id
            WHERE s.teacher_id = ?
            ORDER BY sem.semester_number ASC
        ");
        $stmt->execute([$teacherId]);
        $filterSemesters = $stmt->fetchAll();

    } catch (PDOException $e) {
        // Continue with empty filters
    }
}

// ─── Read & Validate Filter GET Params ───────────────────────
// Only accept program/semester IDs that actually exist for THIS teacher.
$filterProgramId  = null;
$filterSemesterId = null;

if (!empty($_GET['program_id'])) {
    $pid = (int)$_GET['program_id'];
    // Validate against the teacher's own filter options
    $validPids = array_column($filterPrograms, 'id');
    if (in_array($pid, $validPids, true)) {
        $filterProgramId = $pid;
    }
}

if (!empty($_GET['semester_id'])) {
    $sid = (int)$_GET['semester_id'];
    $validSids = array_column($filterSemesters, 'id');
    if (in_array($sid, $validSids, true)) {
        $filterSemesterId = $sid;
    }
}

// ─── Fetch Subjects (scoped + filtered) ──────────────────────
$subjects   = [];
$totalCount = 0;

if ($teacherId) {
    try {
        // Build a parameterised query with optional filters
        $whereClauses = ['s.teacher_id = ?'];
        $params       = [$teacherId];

        if ($filterProgramId !== null) {
            $whereClauses[] = 's.program_id = ?';
            $params[]       = $filterProgramId;
        }
        if ($filterSemesterId !== null) {
            $whereClauses[] = 's.semester_id = ?';
            $params[]       = $filterSemesterId;
        }

        $whereSQL = implode(' AND ', $whereClauses);

        $stmt = $pdo->prepare("
            SELECT s.id, s.subject_name, s.subject_code, s.credit_hours, s.status, s.created_at,
                   p.program_name, p.program_code,
                   sem.semester_name, sem.semester_number,
                   COUNT(a.id) AS assignment_count
            FROM subjects s
            JOIN programs p    ON s.program_id  = p.id
            JOIN semesters sem ON s.semester_id  = sem.id
            LEFT JOIN assignments a ON a.subject_id = s.id
            WHERE {$whereSQL}
            GROUP BY s.id
            ORDER BY p.program_name ASC, sem.semester_number ASC, s.subject_name ASC
        ");
        $stmt->execute($params);
        $subjects   = $stmt->fetchAll();
        $totalCount = count($subjects);

    } catch (PDOException $e) {
        setFlash('error', 'Error fetching subjects: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">My Subjects</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">My Subjects</h3>
                <small class="text-muted">Subjects currently assigned to you</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-book me-1" style="color:#7c3aed;"></i><?= $totalCount ?> Subject<?= $totalCount !== 1 ? 's' : '' ?>
                </span>
                <?php if ($filterProgramId || $filterSemesterId): ?>
                    <a href="subjects.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Clear Filters
                    </a>
                <?php endif; ?>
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
            <!-- No teacher record -->
            <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning"></i>
                <div>
                    <strong>Teacher Profile Missing</strong><br>
                    <span class="small">Your teacher profile has not been set up. Please contact the administrator.</span>
                </div>
            </div>
        <?php else: ?>

            <!-- ── Filter Bar ─────────────────────────────── -->
            <?php if (!empty($filterPrograms) || !empty($filterSemesters)): ?>
            <form method="GET" action="subjects.php" class="filter-bar mb-4" id="filterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-sm-4">
                        <label for="filter_program" class="form-label">
                            <i class="bi bi-mortarboard me-1" style="color:#7c3aed;"></i>Filter by Program
                        </label>
                        <select id="filter_program" name="program_id" class="form-select form-select-sm"
                                onchange="this.form.submit()">
                            <option value="">All Programs</option>
                            <?php foreach ($filterPrograms as $prog): ?>
                                <option value="<?= (int)$prog['id'] ?>"
                                    <?= ($filterProgramId === (int)$prog['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prog['program_code']) ?> — <?= htmlspecialchars($prog['program_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="filter_semester" class="form-label">
                            <i class="bi bi-calendar3 me-1" style="color:#7c3aed;"></i>Filter by Semester
                        </label>
                        <select id="filter_semester" name="semester_id" class="form-select form-select-sm"
                                onchange="this.form.submit()">
                            <option value="">All Semesters</option>
                            <?php foreach ($filterSemesters as $sem): ?>
                                <option value="<?= (int)$sem['id'] ?>"
                                    <?= ($filterSemesterId === (int)$sem['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sem['semester_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bi bi-funnel me-1"></i>Apply Filter
                        </button>
                        <a href="subjects.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
            <?php endif; ?>

            <!-- ── Subject Display (Cards & Table) ─────────────────────── -->
            <?php if (empty($subjects)): ?>
                <div class="admin-card">
                    <div class="teacher-empty-state">
                        <div class="empty-icon mx-auto">
                            <i class="bi bi-book"></i>
                        </div>
                        <h5><?= ($filterProgramId || $filterSemesterId) ? 'No Subjects Match Your Filters' : 'No Subjects Assigned Yet' ?></h5>
                        <p>
                            <?= ($filterProgramId || $filterSemesterId)
                                ? 'Try clearing your filters or selecting different criteria.'
                                : 'You have no subjects assigned. An administrator will assign subjects to your account when they are set up.' ?>
                        </p>
                        <?php if ($filterProgramId || $filterSemesterId): ?>
                            <a href="subjects.php" class="btn btn-outline-secondary mt-3">
                                <i class="bi bi-x-circle me-1"></i> Clear Filters
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>

                <!-- View Switcher Tabs -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <ul class="nav nav-pills nav-pills-sm" id="subjectViewTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active btn-sm py-1 px-3" id="cards-tab" data-bs-toggle="pill"
                                    data-bs-target="#pills-cards" type="button" role="tab" aria-selected="true">
                                <i class="bi bi-grid me-1"></i>Card View
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm py-1 px-3" id="table-tab" data-bs-toggle="pill"
                                    data-bs-target="#pills-table" type="button" role="tab" aria-selected="false">
                                <i class="bi bi-table me-1"></i>Table View
                            </button>
                        </li>
                    </ul>
                    <small class="text-muted">
                        Showing <strong><?= $totalCount ?></strong> assigned subject<?= $totalCount !== 1 ? 's' : '' ?>
                    </small>
                </div>

                <div class="tab-content" id="subjectTabContent">

                    <!-- Tab 1: Cards View -->
                    <div class="tab-pane fade show active" id="pills-cards" role="tabpanel" aria-labelledby="cards-tab">
                        <div class="row g-3">
                            <?php foreach ($subjects as $sub): ?>
                                <div class="col-sm-6 col-xl-4">
                                    <div class="subject-card">
                                        <div class="subject-code-badge"><?= htmlspecialchars($sub['subject_code']) ?></div>
                                        <div class="subject-title"><?= htmlspecialchars($sub['subject_name']) ?></div>

                                        <div class="subject-meta">
                                            <i class="bi bi-mortarboard" style="color:#7c3aed;"></i>
                                            <?= htmlspecialchars($sub['program_code']) ?> — <?= htmlspecialchars($sub['program_name']) ?>
                                        </div>
                                        <div class="subject-meta">
                                            <i class="bi bi-calendar3 text-muted"></i>
                                            <?= htmlspecialchars($sub['semester_name']) ?>
                                        </div>
                                        <div class="subject-meta">
                                            <i class="bi bi-clock text-muted"></i>
                                            <?= (int)$sub['credit_hours'] ?> Credit Hour<?= (int)$sub['credit_hours'] !== 1 ? 's' : '' ?>
                                        </div>
                                        <div class="subject-meta">
                                            <i class="bi bi-journal-text text-muted"></i>
                                            <?= (int)$sub['assignment_count'] ?> Assignment<?= (int)$sub['assignment_count'] !== 1 ? 's' : '' ?>
                                        </div>

                                        <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                                            <?php if ($sub['status'] === 'active'): ?>
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="bi bi-check-circle me-1"></i>Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary">
                                                    <?= ucfirst(htmlspecialchars($sub['status'])) ?>
                                                </span>
                                            <?php endif; ?>
                                            <small class="text-muted">Added <?= date('d M Y', strtotime($sub['created_at'])) ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div><!-- /.row -->
                    </div><!-- /#pills-cards -->

                    <!-- Tab 2: Table View -->
                    <div class="tab-pane fade" id="pills-table" role="tabpanel" aria-labelledby="table-tab">
                        <div class="admin-card">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:40px;">#</th>
                                            <th>Subject Name</th>
                                            <th>Subject Code</th>
                                            <th>Program</th>
                                            <th>Semester</th>
                                            <th>Credit Hours</th>
                                            <th>Assignments</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subjects as $idx => $sub): ?>
                                            <tr>
                                                <td class="text-muted fw-semibold"><?= $idx + 1 ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($sub['subject_name']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                                </td>
                                                <td>
                                                    <span class="fw-semibold text-dark"><?= htmlspecialchars($sub['program_code']) ?></span>
                                                    <small class="text-muted d-block"><?= htmlspecialchars($sub['program_name']) ?></small>
                                                </td>
                                                <td class="text-muted">
                                                    <?= htmlspecialchars($sub['semester_name']) ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-secondary border"><?= (int)$sub['credit_hours'] ?> hrs</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">
                                                        <i class="bi bi-journal-text me-1 text-muted"></i><?= (int)$sub['assignment_count'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($sub['status'] === 'active'): ?>
                                                        <span class="badge bg-success-subtle text-success">
                                                            <i class="bi bi-check-circle me-1"></i>Active
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary-subtle text-secondary">
                                                            <?= ucfirst(htmlspecialchars($sub['status'])) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div><!-- /#pills-table -->

                </div><!-- /.tab-content -->

                <!-- Summary Footer -->
                <div class="mt-3 px-1">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Showing <strong><?= $totalCount ?></strong> subject<?= $totalCount !== 1 ? 's' : '' ?>
                        <?php if ($filterProgramId || $filterSemesterId): ?>
                            matching your current filters
                        <?php else: ?>
                            assigned to your account
                        <?php endif; ?>
                    </small>
                </div>
            <?php endif; ?>

        <?php endif; // end $teacherId check ?>

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
