<?php
/**
 * ============================================================
 * assignments.php — My Assignments (Teacher Management View)
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * CRITICAL SECURITY:
 *  - requireRole(ROLE_TEACHER) strictly restricts to teachers.
 *  - All queries are scoped to a.teacher_id = $teacherId.
 *  - URL parameters cannot be manipulated to access other teachers' data.
 *  - Delete protection: Assignments with submissions cannot be deleted;
 *    they are archived instead.
 *  - CSRF protection on all POST actions.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';
require_once '../includes/pagination.php';
require_once 'includes/upload_helper.php';

$pageTitle   = 'My Assignments';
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
}

// ─── Handle POST Actions (Status Change & Deletion) ───────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $teacherId) {
    $action    = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    $asgId     = (int)($_POST['assignment_id'] ?? 0);

    if (!verify_csrf_token($csrfToken)) {
        setFlash('error', 'Security token expired. Please try again.');
        redirect('assignments.php');
    }

    if ($asgId > 0) {
        // OWNERSHIP CHECK: Ensure assignment belongs to this teacher
        try {
            $checkStmt = $pdo->prepare("
                SELECT a.id, a.title, a.attachment, a.status,
                       (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.id) AS sub_count
                FROM assignments a
                WHERE a.id = ? AND a.teacher_id = ?
                LIMIT 1
            ");
            $checkStmt->execute([$asgId, $teacherId]);
            $targetAsg = $checkStmt->fetch();

            if (!$targetAsg) {
                setFlash('error', 'Assignment not found or access denied.');
                redirect('assignments.php');
            }

            $subCount = (int)$targetAsg['sub_count'];

            // 1. DELETE ACTION
            if ($action === 'delete') {
                if ($subCount > 0) {
                    // Safe archival instead of deletion if submissions exist!
                    $updateStmt = $pdo->prepare("UPDATE assignments SET status = 'archived', updated_at = NOW() WHERE id = ? AND teacher_id = ?");
                    $updateStmt->execute([$asgId, $teacherId]);
                    setFlash('warning', "Assignment '{$targetAsg['title']}' has {$subCount} student submission(s) and cannot be permanently deleted. It has been moved to 'Archived' instead.");
                } else {
                    // 0 submissions: safe to permanently delete
                    if (!empty($targetAsg['attachment'])) {
                        deleteAttachmentFile($targetAsg['attachment']);
                    }
                    $delStmt = $pdo->prepare("DELETE FROM assignments WHERE id = ? AND teacher_id = ?");
                    $delStmt->execute([$asgId, $teacherId]);
                    setFlash('success', "Assignment '{$targetAsg['title']}' deleted successfully.");
                }
            }

            // 2. STATUS TOGGLE (Active, Inactive, Archived)
            elseif ($action === 'set_status') {
                $newStatus = trim($_POST['new_status'] ?? '');
                $allowed = ['active', 'inactive', 'archived', 'draft', 'closed'];

                if (in_array($newStatus, $allowed, true)) {
                    $updateStmt = $pdo->prepare("UPDATE assignments SET status = ?, updated_at = NOW() WHERE id = ? AND teacher_id = ?");
                    $updateStmt->execute([$newStatus, $asgId, $teacherId]);
                    setFlash('success', "Assignment '{$targetAsg['title']}' status updated to '" . ucfirst($newStatus) . "'.");
                } else {
                    setFlash('error', 'Invalid status requested.');
                }
            }

        } catch (PDOException $e) {
            setFlash('error', 'Database operation failed: ' . $e->getMessage());
        }
    }

    redirect('assignments.php');
}

// ─── Filter & Search Parameters ───────────────────────────────
$search         = trim($_GET['search'] ?? '');
$filterSubject  = (int)($_GET['subject_id'] ?? 0);
$filterStatus   = trim($_GET['status'] ?? '');
$filterDate     = trim($_GET['deadline'] ?? '');

// ─── Fetch Teacher's Assigned Subjects for Dropdown Filter ────
$teacherSubjects = [];
if ($teacherId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id, s.subject_name, s.subject_code, p.program_code
            FROM subjects s
            JOIN programs p ON s.program_id = p.id
            WHERE s.teacher_id = ?
            ORDER BY s.subject_name ASC
        ");
        $stmt->execute([$teacherId]);
        $teacherSubjects = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Continue
    }
}

// ─── Fetch Assignments (Filtered & Scoped to this teacher) ────
$assignments   = [];
$totalFiltered = 0;
$perPage       = 15;
$currentPg     = get_page();
$totalPages    = 1;

$stats = [
    'total'    => 0,
    'active'   => 0,
    'due_soon' => 0,
    'overdue'  => 0,
    'inactive' => 0,
    'archived' => 0,
    'closed'   => 0,
    'draft'    => 0,
];

if ($teacherId) {
    try {
        // Compute overall status & deadline counts for this teacher (unfiltered)
        $statStmt = $pdo->prepare("
            SELECT status, COUNT(*) AS count
            FROM assignments
            WHERE teacher_id = ?
            GROUP BY status
        ");
        $statStmt->execute([$teacherId]);
        foreach ($statStmt->fetchAll() as $c) {
            $stats['total'] += (int)$c['count'];
            if (isset($stats[$c['status']])) {
                $stats[$c['status']] = (int)$c['count'];
            }
        }

        // Active assignments: count due (today), due_soon (<=48h) and overdue
        $dueStmt = $pdo->prepare("
            SELECT COUNT(*) FROM assignments
            WHERE teacher_id = ? AND status = 'active'
              AND due_date >= NOW() AND DATE(due_date) = CURDATE()
        ");
        $dueStmt->execute([$teacherId]);
        $stats['due'] = (int)$dueStmt->fetchColumn();

        $dueSoonStmt = $pdo->prepare("
            SELECT COUNT(*) FROM assignments
            WHERE teacher_id = ? AND status = 'active'
              AND due_date >= NOW() AND due_date <= DATE_ADD(NOW(), INTERVAL 48 HOUR)
        ");
        $dueSoonStmt->execute([$teacherId]);
        $stats['due_soon'] = (int)$dueSoonStmt->fetchColumn();

        $overdueStmt = $pdo->prepare("
            SELECT COUNT(*) FROM assignments
            WHERE teacher_id = ? AND status = 'active' AND due_date < NOW()
        ");
        $overdueStmt->execute([$teacherId]);
        $stats['overdue'] = (int)$overdueStmt->fetchColumn();

        // Build filtered query
        $whereClauses = ['a.teacher_id = ?'];
        $params       = [$teacherId];

        if (!empty($search)) {
            $whereClauses[] = '(a.title LIKE ? OR a.description LIKE ? OR s.subject_name LIKE ? OR s.subject_code LIKE ?)';
            $searchTerm = "%{$search}%";
            $params[]   = $searchTerm;
            $params[]   = $searchTerm;
            $params[]   = $searchTerm;
            $params[]   = $searchTerm;
        }

        if ($filterSubject > 0) {
            $whereClauses[] = 'a.subject_id = ?';
            $params[]       = $filterSubject;
        }

        // Status & Deadline filters
        if ($filterStatus === 'due' || $filterDate === 'due') {
            $whereClauses[] = "a.status = 'active' AND a.due_date >= NOW() AND DATE(a.due_date) = CURDATE()";
        } elseif ($filterStatus === 'due_soon' || $filterDate === 'due_soon') {
            $whereClauses[] = "a.status = 'active' AND a.due_date >= NOW() AND a.due_date <= DATE_ADD(NOW(), INTERVAL 48 HOUR)";
        } elseif ($filterStatus === 'overdue' || $filterDate === 'overdue') {
            $whereClauses[] = "a.status = 'active' AND a.due_date < NOW()";
        } elseif ($filterDate === 'upcoming') {
            $whereClauses[] = "a.status = 'active' AND a.due_date > DATE_ADD(NOW(), INTERVAL 48 HOUR)";
        } elseif (!empty($filterStatus) && in_array($filterStatus, ['active', 'inactive', 'archived', 'draft', 'closed'], true)) {
            $whereClauses[] = 'a.status = ?';
            $params[]       = $filterStatus;
        }

        $whereSQL = implode(' AND ', $whereClauses);

        // Count for pagination
        $countSql = "
            SELECT COUNT(DISTINCT a.id)
            FROM assignments a
            JOIN subjects s      ON a.subject_id  = s.id
            JOIN programs p      ON s.program_id  = p.id
            JOIN semesters sem   ON s.semester_id = sem.id
            WHERE {$whereSQL}
        ";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalFiltered = (int)$countStmt->fetchColumn();

        $totalPages = $totalFiltered > 0 ? (int)ceil($totalFiltered / $perPage) : 1;
        $currentPg  = max(1, min($currentPg, $totalPages));
        $offset     = ($currentPg - 1) * $perPage;

        $dataSql = "
            SELECT a.id, a.title, a.description, a.attachment,
                   a.assigned_date, a.due_date, a.total_marks,
                   a.status, a.created_at, a.updated_at,
                   s.subject_name, s.subject_code,
                   p.program_code, p.program_name,
                   sem.semester_name,
                   COUNT(sub.id) AS submission_count
            FROM assignments a
            JOIN subjects s      ON a.subject_id  = s.id
            JOIN programs p      ON s.program_id  = p.id
            JOIN semesters sem   ON s.semester_id = sem.id
            LEFT JOIN submissions sub ON a.id = sub.assignment_id
            WHERE {$whereSQL}
            GROUP BY a.id
            ORDER BY a.created_at DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";
        $stmt = $pdo->prepare($dataSql);
        $stmt->execute($params);
        $assignments = $stmt->fetchAll();

    } catch (PDOException $e) {
        setFlash('error', 'Error fetching assignments: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">My Assignments</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">My Assignments</h3>
                <small class="text-muted">Create, organize, and monitor academic tasks for your courses</small>
            </div>
            <div>
                <a href="create_assignment.php" class="btn btn-primary d-inline-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-plus-circle"></i>
                    <span>Create Assignment</span>
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($msg = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($msg = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($msg = getFlash('warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i><?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!$teacherId): ?>
            <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning"></i>
                <div>
                    <strong>Teacher Profile Missing</strong><br>
                    <span class="small">Your teacher account is not yet configured. Please contact the administrator.</span>
                </div>
            </div>
        <?php else: ?>

            <!-- Status Overview Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-dark"><?= $stats['total'] ?></div>
                        <small class="text-muted fw-semibold">Total Tasks</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-success"><?= $stats['active'] ?></div>
                        <small class="text-muted fw-semibold">Active</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-warning"><?= $stats['due'] ?? 0 ?></div>
                        <small class="text-muted fw-semibold">Due Today</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-info"><?= $stats['due_soon'] ?></div>
                        <small class="text-muted fw-semibold">Due Soon</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-danger"><?= $stats['overdue'] ?></div>
                        <small class="text-muted fw-semibold">Overdue</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-secondary"><?= $stats['inactive'] ?></div>
                        <small class="text-muted fw-semibold">Inactive</small>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <div class="card border-0 shadow-sm text-center p-3 bg-white">
                        <div class="fs-4 fw-bold text-dark"><?= $stats['archived'] ?></div>
                        <small class="text-muted fw-semibold">Archived</small>
                    </div>
                </div>
            </div>

            <!-- Search & Filter Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
                <form action="assignments.php" method="GET" class="row g-2 align-items-center">
                    <!-- Search Input -->
                    <div class="col-lg-4 col-md-12 col-sm-12">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control"
                                   placeholder="Search by title, description, or subject code..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <!-- Subject Filter -->
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All My Subjects</option>
                            <?php foreach ($teacherSubjects as $ts): ?>
                                <option value="<?= (int)$ts['id'] ?>" <?= ($filterSubject === (int)$ts['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ts['subject_code']) ?> — <?= htmlspecialchars($ts['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div class="col-lg-2 col-md-3 col-sm-6">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="active" <?= ($filterStatus === 'active') ? 'selected' : '' ?>>Active</option>
                            <option value="due" <?= ($filterStatus === 'due') ? 'selected' : '' ?>>Due (Today)</option>
                            <option value="due_soon" <?= ($filterStatus === 'due_soon') ? 'selected' : '' ?>>Due Soon (≤ 48h)</option>
                            <option value="overdue" <?= ($filterStatus === 'overdue') ? 'selected' : '' ?>>Overdue</option>
                            <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                            <option value="archived" <?= ($filterStatus === 'archived') ? 'selected' : '' ?>>Archived</option>
                            <option value="closed" <?= ($filterStatus === 'closed') ? 'selected' : '' ?>>Closed</option>
                            <option value="draft" <?= ($filterStatus === 'draft') ? 'selected' : '' ?>>Drafts</option>
                        </select>
                    </div>

                    <!-- Date/Deadline Filter -->
                    <div class="col-lg-2 col-md-3 col-sm-6">
                        <select name="deadline" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Deadlines</option>
                            <option value="due" <?= ($filterDate === 'due') ? 'selected' : '' ?>>Due (Today)</option>
                            <option value="due_soon" <?= ($filterDate === 'due_soon') ? 'selected' : '' ?>>Due Soon (≤ 48h)</option>
                            <option value="overdue" <?= ($filterDate === 'overdue') ? 'selected' : '' ?>>Overdue</option>
                            <option value="upcoming" <?= ($filterDate === 'upcoming') ? 'selected' : '' ?>>Upcoming (> 48h)</option>
                        </select>
                    </div>

                    <!-- Filter Buttons -->
                    <div class="col-lg-1 col-md-2 col-sm-6 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary flex-fill" title="Apply Filters">
                            <i class="bi bi-funnel"></i>
                        </button>
                        <?php if (!empty($search) || $filterSubject > 0 || !empty($filterStatus) || !empty($filterDate)): ?>
                            <a href="assignments.php" class="btn btn-sm btn-outline-secondary" title="Clear Filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Assignments Table Card -->
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h6 class="admin-card-title mb-0">
                        <i class="bi bi-journal-check" style="color:#7c3aed;"></i>
                        Assignments List (<?= $totalFiltered ?>)
                    </h6>
                    <small class="text-muted">Government Degree College Totakan</small>
                </div>

                <?php if (empty($assignments)): ?>
                    <div class="teacher-empty-state">
                        <div class="empty-icon mx-auto">
                            <i class="bi bi-journal-plus"></i>
                        </div>
                        <?php if (!empty($search) || $filterSubject > 0 || !empty($filterStatus)): ?>
                            <h5>No Assignments Match Your Search</h5>
                            <p>Try adjusting your search keywords or clearing active filters to see all assignments.</p>
                            <a href="assignments.php" class="btn btn-sm btn-outline-secondary mt-2">
                                <i class="bi bi-x-circle me-1"></i>Clear All Filters
                            </a>
                        <?php else: ?>
                            <h5>No Assignments Created Yet</h5>
                            <p>You haven't posted any assignments yet. Click the button below to publish your first assignment for your students.</p>
                            <a href="create_assignment.php" class="btn btn-sm text-white mt-3" style="background:#7c3aed;">
                                <i class="bi bi-plus-circle me-1"></i>Create First Assignment
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:36px;">#</th>
                                    <th>Assignment Title</th>
                                    <th>Subject</th>
                                    <th>Program</th>
                                    <th>Semester</th>
                                    <th>Assigned Date</th>
                                    <th>Due Date</th>
                                    <th>Total Marks</th>
                                    <th class="text-center">Attachment</th>
                                    <th>Status</th>
                                    <th class="text-end" style="min-width:130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $idx => $a): ?>
                                    <tr>
                                        <td class="text-muted fw-semibold"><?= ($currentPg - 1) * $perPage + $idx + 1 ?></td>

                                        <!-- Title -->
                                        <td>
                                            <a href="view_assignment.php?id=<?= (int)$a['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= htmlspecialchars($a['title']) ?>
                                            </a>
                                            <small class="text-muted d-block text-truncate" style="max-width: 220px;">
                                                <?= htmlspecialchars(mb_strimwidth($a['description'], 0, 50, '...')) ?>
                                            </small>
                                        </td>

                                        <!-- Subject -->
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($a['subject_name']) ?></div>
                                            <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($a['subject_code']) ?></span>
                                        </td>

                                        <!-- Program -->
                                        <td>
                                            <span class="badge bg-purple-subtle text-purple border" style="background:#f5f3ff; color:#7c3aed;">
                                                <?= htmlspecialchars($a['program_code']) ?>
                                            </span>
                                        </td>

                                        <!-- Semester -->
                                        <td class="text-muted">
                                            <?= htmlspecialchars($a['semester_name']) ?>
                                        </td>

                                        <!-- Assigned Date -->
                                        <td class="text-muted">
                                            <?= date('d M Y', strtotime($a['assigned_date'])) ?>
                                        </td>

                                        <!-- Due Date -->
                                        <td>
                                            <?php
                                            $dueTs  = strtotime($a['due_date']);
                                            $isPast = $dueTs < time();
                                            $dueCls = $isPast && $a['status'] === 'active' ? 'text-danger fw-semibold' : 'text-dark';
                                            ?>
                                            <span class="<?= $dueCls ?>">
                                                <?= date('d M Y', $dueTs) ?>
                                            </span>
                                            <small class="text-muted d-block"><?= date('h:i A', $dueTs) ?></small>
                                        </td>

                                        <!-- Total Marks -->
                                        <td class="fw-bold text-primary">
                                            <?= (int)$a['total_marks'] ?>
                                        </td>

                                        <!-- Attachment -->
                                        <td class="text-center">
                                            <?php if (!empty($a['attachment']) && file_exists(__DIR__ . '/../../' . $a['attachment'])): ?>
                                                <a href="../<?= htmlspecialchars($a['attachment']) ?>" target="_blank"
                                                    class="btn btn-sm btn-light border py-0 px-2" title="Download: <?= htmlspecialchars(basename($a['attachment'])) ?>" download>
                                                    <i class="bi <?= getFileIcon($a['attachment']) ?> fs-6"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Status -->
                                        <td>
                                            <?php
                                            $nowTs      = time();
                                            $dueTs      = strtotime($a['due_date']);
                                            $isOverdue  = ($a['status'] === 'active' && $dueTs < $nowTs);
                                            $isDueToday = ($a['status'] === 'active' && !$isOverdue && date('Y-m-d', $dueTs) === date('Y-m-d', $nowTs));
                                            $isDueSoon  = ($a['status'] === 'active' && !$isOverdue && !$isDueToday && ($dueTs - $nowTs) <= 86400 * 2);
                                            ?>
                                            <?php if ($isOverdue): ?>
                                                <span class="badge bg-danger text-white">
                                                    <i class="bi bi-clock-history me-1"></i>Overdue
                                                </span>
                                            <?php elseif ($isDueToday): ?>
                                                <span class="badge bg-warning text-dark border">
                                                    <i class="bi bi-exclamation-circle-fill me-1"></i>Due
                                                </span>
                                            <?php elseif ($isDueSoon): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border">
                                                    <i class="bi bi-alarm-fill me-1"></i>Due Soon
                                                </span>
                                            <?php elseif ($a['status'] === 'active'): ?>
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="bi bi-circle-fill me-1" style="font-size:0.45rem;"></i>Active
                                                </span>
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

                                        <!-- Actions -->
                                        <td class="text-end">
                                            <!-- View Button -->
                                            <a href="view_assignment.php?id=<?= (int)$a['id'] ?>"
                                               class="btn btn-sm btn-outline-info me-1" title="View Assignment">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <!-- Edit Button -->
                                            <a href="edit_assignment.php?id=<?= (int)$a['id'] ?>"
                                               class="btn btn-sm btn-outline-secondary me-1" title="Edit Assignment">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <!-- Delete / Deactivate Modal Trigger -->
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal<?= (int)$a['id'] ?>"
                                                    title="Delete or Deactivate Assignment">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Delete / Deactivate Modal -->
                                    <div class="modal fade" id="deleteModal<?= (int)$a['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                                                        Manage Assignment Status
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4 text-start">
                                                    <h6 class="fw-bold text-dark"><?= htmlspecialchars($a['title']) ?></h6>
                                                    <p class="text-muted small mb-3">
                                                        Course: <?= htmlspecialchars($a['subject_name']) ?> (<?= htmlspecialchars($a['subject_code']) ?>)
                                                    </p>

                                                    <?php if ((int)$a['submission_count'] > 0): ?>
                                                        <div class="alert alert-warning small d-flex align-items-center gap-2 mb-3">
                                                            <i class="bi bi-shield-exclamation fs-4"></i>
                                                            <div>
                                                                <strong>Cannot Delete Permanently:</strong>
                                                                This assignment has <strong><?= (int)$a['submission_count'] ?></strong> student submission(s).
                                                                To protect academic integrity, you can <strong>Deactivate</strong> or <strong>Archive</strong> this assignment instead.
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-column gap-2">
                                                            <form action="assignments.php" method="POST">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                                <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                                                                <input type="hidden" name="action" value="set_status">
                                                                <input type="hidden" name="new_status" value="archived">
                                                                <button type="submit" class="btn btn-outline-info w-100 text-start">
                                                                    <i class="bi bi-archive me-2"></i>Archive Assignment (Close for submissions)
                                                                </button>
                                                            </form>

                                                            <form action="assignments.php" method="POST">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                                <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                                                                <input type="hidden" name="action" value="set_status">
                                                                <input type="hidden" name="new_status" value="inactive">
                                                                <button type="submit" class="btn btn-outline-secondary w-100 text-start">
                                                                    <i class="bi bi-eye-slash me-2"></i>Deactivate Assignment (Hide from students)
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php else: ?>
                                                        <p class="small text-muted mb-4">
                                                            This assignment has no student submissions. You can choose to archive, deactivate, or permanently delete it.
                                                        </p>
                                                        <div class="d-flex flex-column gap-2">
                                                            <form action="assignments.php" method="POST">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                                <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                                                                <input type="hidden" name="action" value="delete">
                                                                <button type="submit" class="btn btn-danger w-100 text-start"
                                                                        onclick="return confirm('Are you completely sure you want to permanently delete this assignment?');">
                                                                    <i class="bi bi-trash me-2"></i>Permanently Delete Assignment
                                                                </button>
                                                            </form>
                                                            <form action="assignments.php" method="POST">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                                <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                                                                <input type="hidden" name="action" value="set_status">
                                                                <input type="hidden" name="new_status" value="archived">
                                                                <button type="submit" class="btn btn-outline-secondary w-100 text-start">
                                                                    <i class="bi bi-archive me-2"></i>Archive Instead (Safer)
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer bg-light py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div><!-- /.modal -->

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="p-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                            <small class="text-muted">
                                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalFiltered) ?> of <?= $totalFiltered ?> assignments
                            </small>
                            <?= render_pagination($currentPg, $totalPages, [
                                'search'     => $search,
                                'subject_id' => $filterSubject,
                                'status'     => $filterStatus,
                                'deadline'   => $filterDate,
                            ]) ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div><!-- /.admin-card -->

        <?php endif; ?>

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
