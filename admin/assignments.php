<?php
/**
 * ============================================================
 * assignments.php — Assignments Overview (Admin View)
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 *
 * SCOPE & PERMISSIONS:
 *  - Enforces requireRole(ROLE_ADMIN).
 *  - Comprehensive administrative oversight of assignments across
 *    all academic programs, semesters, and instructors.
 *  - Server-side search, filtering by program, subject, and status.
 *  - Server-side pagination with query parameter preservation.
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle   = 'Assignments Overview';
$currentPage = 'assignments';

// ─── Filter & Search Variables ───────────────────────────────
$search        = trim($_GET['search'] ?? '');
$filterProgram = (int)($_GET['program'] ?? 0);
$filterSubject = (int)($_GET['subject'] ?? 0);
$filterStatus  = trim($_GET['status'] ?? '');

// ─── Fetch Programs & Subjects for Filter Dropdowns ──────────
$allPrograms = [];
$allSubjects = [];
try {
    $stmtP = $pdo->query("SELECT id, program_name, program_code FROM programs ORDER BY program_name ASC");
    $allPrograms = $stmtP->fetchAll();

    $stmtS = $pdo->query("SELECT id, subject_name, subject_code, program_id FROM subjects ORDER BY subject_name ASC");
    $allSubjects = $stmtS->fetchAll();
} catch (PDOException $e) {
    // Continue
}

// ─── Pagination Setup ─────────────────────────────────────────
$perPage          = 15;
$currentPg        = get_page();
$assignments      = [];
$totalAssignments = 0;
$totalPages       = 1;

try {
    $baseJoins = "
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        LEFT JOIN teachers t ON a.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
    ";

    $whereClauses = [];
    $params       = [];

    if (!empty($search)) {
        $whereClauses[] = "(a.title LIKE ? OR a.description LIKE ? OR s.subject_name LIKE ? OR s.subject_code LIKE ? OR u.full_name LIKE ?)";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filterProgram > 0) {
        $whereClauses[] = "s.program_id = ?";
        $params[] = $filterProgram;
    }

    if ($filterSubject > 0) {
        $whereClauses[] = "a.subject_id = ?";
        $params[] = $filterSubject;
    }

    $validStatuses = ['active', 'inactive', 'archived', 'closed', 'draft'];
    if (!empty($filterStatus) && in_array($filterStatus, $validStatuses, true)) {
        $whereClauses[] = "a.status = ?";
        $params[] = $filterStatus;
    }

    $whereSQL = !empty($whereClauses) ? " WHERE " . implode(' AND ', $whereClauses) : "";

    // Count for pagination
    $countSql = "SELECT COUNT(DISTINCT a.id) {$baseJoins} {$whereSQL}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalAssignments = (int)$countStmt->fetchColumn();

    $totalPages = $totalAssignments > 0 ? (int)ceil($totalAssignments / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    // Paginated Data Query
    $dataSql = "
        SELECT a.id, a.title, a.description, a.attachment, a.assigned_date, a.due_date,
               a.total_marks, a.status, a.created_at,
               s.subject_name, s.subject_code,
               p.program_name, p.program_code,
               sem.semester_name,
               u.full_name AS teacher_name,
               (SELECT COUNT(sub.id) FROM submissions sub WHERE sub.assignment_id = a.id) AS submission_count
        {$baseJoins}
        {$whereSQL}
        GROUP BY a.id
        ORDER BY a.created_at DESC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
    ";

    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($params);
    $assignments = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error querying assignments: ' . $e->getMessage());
}

include 'includes/admin_header.php';
include 'includes/admin_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/admin_topbar.php'; ?>

    <main class="admin-body">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                        <li class="breadcrumb-item active">Assignments</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Assignments Overview</h3>
                <small class="text-muted">Monitor assignment coursework posted across departments and semesters</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-journal-text me-1 text-primary"></i>Total: <?= $totalAssignments ?> Assignments
                </span>
            </div>
        </div>

        <div class="alert alert-light border shadow-sm d-flex align-items-center mb-4 rounded-3">
            <i class="bi bi-info-circle-fill text-primary fs-3 me-3"></i>
            <div>
                <strong class="d-block">Faculty Coursework Control:</strong>
                <span class="small text-muted">
                    Assignments are authored and graded by designated subject teachers in their respective portal.
                    Administrators have system-wide oversight of all assignments, deadlines, and submissions.
                </span>
            </div>
        </div>

        <!-- ── Search & Filter Toolbar ───────────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <form action="assignments.php" method="GET" class="row g-2 align-items-center">
                <!-- Search Input -->
                <div class="col-lg-4 col-md-12">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search title, teacher, or subject..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <!-- Program Filter -->
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <select name="program" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Programs</option>
                        <?php foreach ($allPrograms as $prog): ?>
                            <option value="<?= (int)$prog['id'] ?>" <?= ($filterProgram === (int)$prog['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prog['program_code']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Subject Filter -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <select name="subject" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Subjects</option>
                        <?php foreach ($allSubjects as $subItem): ?>
                            <?php if ($filterProgram > 0 && (int)$subItem['program_id'] !== $filterProgram) continue; ?>
                            <option value="<?= (int)$subItem['id'] ?>" <?= ($filterSubject === (int)$subItem['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subItem['subject_code']) ?> &bull; <?= htmlspecialchars($subItem['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active"   <?= ($filterStatus === 'active')   ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        <option value="archived" <?= ($filterStatus === 'archived') ? 'selected' : '' ?>>Archived</option>
                        <option value="closed"   <?= ($filterStatus === 'closed')   ? 'selected' : '' ?>>Closed</option>
                        <option value="draft"    <?= ($filterStatus === 'draft')    ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="col-lg-1 col-md-2 col-sm-6 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill" title="Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    <?php if (!empty($search) || $filterProgram > 0 || $filterSubject > 0 || !empty($filterStatus)): ?>
                        <a href="assignments.php" class="btn btn-sm btn-outline-secondary" title="Clear Filters">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- ── Assignments Table Card ────────────────────────────────── -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h6 class="admin-card-title mb-0">
                    <i class="bi bi-journal-check text-primary me-2"></i>
                    All Posted Coursework (<?= $totalAssignments ?>)
                </h6>
                <small class="text-muted">Government Degree College Totakan</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>Assignment Title</th>
                            <th>Subject &amp; Program</th>
                            <th>Teacher</th>
                            <th>Assigned Date</th>
                            <th>Due Date</th>
                            <th>Total Marks</th>
                            <th>Submissions</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignments)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <?php if (!empty($search) || $filterProgram > 0 || $filterSubject > 0 || !empty($filterStatus)): ?>
                                        No assignments match your search or filter criteria.
                                    <?php else: ?>
                                        No assignments posted yet. Assignments will appear here once teachers create them.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $idx => $a):
                                $dueTs     = strtotime($a['due_date']);
                                $nowTs     = time();
                                $isOverdue = ($a['status'] === 'active' && $dueTs < $nowTs);
                            ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= ($currentPg - 1) * $perPage + $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($a['title']) ?></div>
                                        <?php if (!empty($a['description'])): ?>
                                            <small class="text-muted d-block text-truncate" style="max-width: 250px;">
                                                <?= htmlspecialchars(mb_strimwidth($a['description'], 0, 50, '...')) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary me-1">
                                            <?= htmlspecialchars($a['program_code']) ?>
                                        </span>
                                        <span class="badge bg-light text-dark border me-1">
                                            <?= htmlspecialchars($a['semester_name']) ?>
                                        </span>
                                        <div class="small fw-semibold text-dark mt-1">
                                            <?= htmlspecialchars($a['subject_name']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-person me-1 text-secondary"></i><?= htmlspecialchars($a['teacher_name'] ?? 'Faculty') ?>
                                        </div>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d M Y', strtotime($a['assigned_date'])) ?>
                                    </td>
                                    <td>
                                        <div class="small <?= $isOverdue ? 'text-danger fw-semibold' : 'text-dark' ?>">
                                            <?= date('d M Y, h:i A', $dueTs) ?>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-primary">
                                        <?= (int)$a['total_marks'] ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= (int)$a['submission_count'] ?> Files
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger text-white">Overdue</span>
                                        <?php elseif ($a['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success">Active</span>
                                        <?php elseif ($a['status'] === 'inactive'): ?>
                                            <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                        <?php elseif ($a['status'] === 'archived'): ?>
                                            <span class="badge bg-info-subtle text-info">Archived</span>
                                        <?php elseif ($a['status'] === 'draft'): ?>
                                            <span class="badge bg-warning-subtle text-warning">Draft</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger">Closed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Pagination ────────────────────────────────────────────── -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalAssignments) ?> of <?= $totalAssignments ?> assignments
            </small>
            <?= render_pagination($currentPg, $totalPages, [
                'search'  => $search,
                'program' => $filterProgram,
                'subject' => $filterSubject,
                'status'  => $filterStatus,
            ]) ?>
        </div>
        <?php endif; ?>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
