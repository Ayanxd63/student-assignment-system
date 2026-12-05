<?php
/**
 * ============================================================
 * students.php — Student Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle = 'Manage Students';
$currentPage = 'students';

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('students.php');
    }

    // Toggle Student Status
    if ($action === 'toggle_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT full_name, status FROM users WHERE id = ? AND role = 'student'");
                $stmt->execute([$userId]);
                $student = $stmt->fetch();

                if ($student) {
                    $newStatus = ($student['status'] === 'active') ? 'inactive' : 'active';

                    // Update user status
                    $stmtUser = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmtUser->execute([$newStatus, $userId]);

                    // Also update student profile status if present
                    $stmtStud = $pdo->prepare("UPDATE students SET status = ? WHERE user_id = ?");
                    $stmtStud->execute([$newStatus, $userId]);

                    setFlash('success', "Student '{$student['full_name']}' is now {$newStatus}.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating student status: ' . $e->getMessage());
            }
        }
        redirect('students.php');
    }

    // Enroll Student (create students profile row for a user with role=student)
    if ($action === 'enroll_student') {
        $userId        = (int)($_POST['user_id'] ?? 0);
        $programId     = (int)($_POST['program_id'] ?? 0);
        $semesterId    = (int)($_POST['semester_id'] ?? 0);
        $rollNumber    = strtoupper(trim($_POST['roll_number'] ?? ''));
        $admissionYear = (int)($_POST['admission_year'] ?? date('Y'));

        if ($userId <= 0 || $programId <= 0 || $semesterId <= 0 || empty($rollNumber)) {
            setFlash('error', 'All enrollment fields (Program, Semester, Roll Number) are required.');
            redirect('students.php');
        }

        // Validate admission year
        $currentYear = (int)date('Y');
        if ($admissionYear < 2000 || $admissionYear > $currentYear + 1) {
            setFlash('error', 'Admission year is invalid.');
            redirect('students.php');
        }

        try {
            // Verify the user exists and is a student
            $stmtU = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'student' LIMIT 1");
            $stmtU->execute([$userId]);
            $userRow = $stmtU->fetch();

            if (!$userRow) {
                setFlash('error', 'Student user not found.');
                redirect('students.php');
            }

            // Check if already enrolled
            $stmtCheck = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
            $stmtCheck->execute([$userId]);
            $existingEnroll = $stmtCheck->fetch();

            if ($existingEnroll) {
                // Update existing enrollment
                $stmtE = $pdo->prepare("
                    UPDATE students
                    SET program_id = ?, semester_id = ?, roll_number = ?, admission_year = ?, status = 'active'
                    WHERE user_id = ?
                ");
                $stmtE->execute([$programId, $semesterId, $rollNumber, $admissionYear, $userId]);
                setFlash('success', "Enrollment updated for '{$userRow['full_name']}'.");
            } else {
                // Insert new enrollment
                $stmtE = $pdo->prepare("
                    INSERT INTO students (user_id, roll_number, program_id, semester_id, admission_year, status)
                    VALUES (?, ?, ?, ?, ?, 'active')
                ");
                $stmtE->execute([$userId, $rollNumber, $programId, $semesterId, $admissionYear]);
                setFlash('success', "'{$userRow['full_name']}' has been enrolled successfully.");
            }
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                setFlash('error', 'Roll number already exists. Please use a unique roll number.');
            } else {
                setFlash('error', 'Enrollment error: ' . $e->getMessage());
            }
        }
        redirect('students.php');
    }
}

// ─── Filter & Search Variables ───────────────────────────────
$search          = trim($_GET['search'] ?? '');
$filterProgram   = (int)($_GET['program'] ?? 0);
$filterSemester  = (int)($_GET['semester'] ?? 0);
$filterStatus    = trim($_GET['status'] ?? '');

// Fetch Programs & Semesters for Dropdown Filters
$allPrograms = [];
$allSemesters = [];
try {
    $stmtP = $pdo->query("SELECT id, program_name, program_code FROM programs ORDER BY program_name ASC");
    $allPrograms = $stmtP->fetchAll();

    $stmtS = $pdo->query("SELECT id, semester_name, semester_number, program_id FROM semesters ORDER BY semester_number ASC");
    $allSemesters = $stmtS->fetchAll();
} catch (PDOException $e) {
    // Continue
}

// ─── Pagination ──────────────────────────────────────────────
$perPage    = 15;
$currentPg  = get_page();
$students   = [];
$totalStudents = 0;
$totalPages    = 1;

try {
    $baseWhere = " WHERE u.role = 'student'";
    $params    = [];

    if (!empty($search)) {
        $baseWhere .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR s.roll_number LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filterProgram > 0) {
        $baseWhere .= " AND s.program_id = ? ";
        $params[] = $filterProgram;
    }

    if ($filterSemester > 0) {
        $baseWhere .= " AND s.semester_id = ? ";
        $params[] = $filterSemester;
    }

    if (!empty($filterStatus) && in_array($filterStatus, ['active', 'inactive', 'suspended', 'graduated'])) {
        $baseWhere .= " AND u.status = ? ";
        $params[] = $filterStatus;
    }

    $baseJoins = "
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN programs p ON s.program_id = p.id
        LEFT JOIN semesters sem ON s.semester_id = sem.id
    ";

    $countSql = "SELECT COUNT(DISTINCT u.id) {$baseJoins} {$baseWhere}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalStudents = (int)$countStmt->fetchColumn();

    $totalPages = $totalStudents > 0 ? (int)ceil($totalStudents / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    $dataSql = "
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.status AS user_status, u.created_at,
               s.id AS student_id, s.roll_number, s.admission_year, s.status AS student_status,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number,
               COUNT(sub.id) AS total_submissions
        {$baseJoins}
        LEFT JOIN submissions sub ON s.id = sub.student_id
        {$baseWhere}
        GROUP BY u.id
        ORDER BY u.full_name ASC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
    ";
    $dataStmt = $pdo->prepare($dataSql);
    $dataStmt->execute($params);
    $students = $dataStmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching student records: ' . $e->getMessage());
}

include 'includes/admin_header.php';
include 'includes/admin_sidebar.php';
?>

<div class="admin-main">
    <?php include 'includes/admin_topbar.php'; ?>

    <main class="admin-body">

        <!-- Page Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                        <li class="breadcrumb-item active">Students</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Student Enrollment &amp; Records</h3>
                <small class="text-muted">Manage college student accounts, department assignments, and enrollment status</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-people-fill me-1 text-primary"></i>Total: <?= $totalStudents ?> Students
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

        <!-- Search & Advanced Filter Card -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <form action="students.php" method="get" class="row g-2 align-items-center">
                <div class="col-md-3 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search name, email, roll #..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <select name="program" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Programs</option>
                        <?php foreach ($allPrograms as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= ($filterProgram === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['program_code']) ?> — <?= htmlspecialchars($p['program_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <select name="semester" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Semesters</option>
                        <?php foreach ($allSemesters as $sem): ?>
                            <?php if ($filterProgram === 0 || $filterProgram === (int)$sem['program_id']): ?>
                                <option value="<?= (int)$sem['id'] ?>" <?= ($filterSemester === (int)$sem['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sem['semester_name']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($filterStatus === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        <option value="graduated" <?= ($filterStatus === 'graduated') ? 'selected' : '' ?>>Graduated</option>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <?php if (!empty($search) || $filterProgram > 0 || $filterSemester > 0 || !empty($filterStatus)): ?>
                        <a href="students.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Students Table Card -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">
                    <i class="bi bi-person-workspace text-primary"></i>
                    Student Directory (<?= $totalStudents ?> total)
                </h6>
                <small class="text-muted">Page <?= $currentPg ?> of <?= $totalPages ?> &mdash; Government Degree College Totakan</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Program</th>
                            <th>Semester</th>
                            <th>Year</th>
                            <th>Status</th>
                            <th class="text-end" style="min-width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No students found matching your search and filter criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $idx => $st): ?>
                                <?php $rowNum = ($currentPg - 1) * $perPage + $idx + 1; ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $rowNum ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold"
                                                 style="width: 38px; height: 38px; font-size: 0.85rem;">
                                                <?= strtoupper(substr($st['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($st['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($st['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?= htmlspecialchars($st['roll_number'] ?? 'Pending') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary">
                                            <?= htmlspecialchars($st['program_code'] ?? 'Unassigned') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark">
                                            <?= htmlspecialchars($st['semester_name'] ?? 'Unassigned') ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= htmlspecialchars($st['admission_year'] ?? '—') ?>
                                    </td>
                                    <td>
                                        <?php if ($st['user_status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">Active</span>
                                        <?php elseif ($st['user_status'] === 'graduated'): ?>
                                            <span class="badge bg-info-subtle text-info px-2 py-1">Graduated</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#studentModal<?= (int)$st['user_id'] ?>"
                                                title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <?php if (empty($st['student_id'])): ?>
                                        <!-- Enroll Student (no profile yet) -->
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#enrollModal<?= (int)$st['user_id'] ?>"
                                                title="Enroll Student">
                                            <i class="bi bi-person-plus"></i>
                                        </button>
                                        <?php else: ?>
                                        <!-- Re-enroll / Edit enrollment -->
                                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#enrollModal<?= (int)$st['user_id'] ?>"
                                                title="Edit Enrollment">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <?php endif; ?>

                                        <!-- Toggle Status -->
                                        <form action="students.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Change status for student <?= htmlspecialchars(addslashes($st['full_name'])) ?>?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$st['user_id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <?php if ($st['user_status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Student Details Modal -->
                                <div class="modal fade" id="studentModal<?= (int)$st['user_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-person-workspace text-primary me-2"></i>Student Details
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="text-center mb-3">
                                                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold mb-2"
                                                         style="width: 60px; height: 60px; font-size: 1.5rem;">
                                                        <?= strtoupper(substr($st['full_name'], 0, 1)) ?>
                                                    </div>
                                                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($st['full_name']) ?></h5>
                                                    <small class="text-muted">Student &bull; Government Degree College Totakan</small>
                                                </div>

                                                <ul class="list-group list-group-flush small">
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Roll Number:</span>
                                                        <span class="fw-semibold font-monospace"><?= htmlspecialchars($st['roll_number'] ?? 'Not Assigned') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Email:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($st['email']) ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Phone:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($st['phone'] ?? 'Not provided') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Degree Program:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($st['program_name'] ?? 'Not selected') ?> (<?= htmlspecialchars($st['program_code'] ?? '—') ?>)</span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Current Semester:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($st['semester_name'] ?? 'Not selected') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Admission Year:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($st['admission_year'] ?? '—') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Uploaded Submissions:</span>
                                                        <span class="fw-semibold"><?= (int)$st['total_submissions'] ?> Coursework</span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Status:</span>
                                                        <?php if ($st['user_status'] === 'active'): ?>
                                                            <span class="badge bg-success-subtle text-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($st['user_status']) ?></span>
                                                        <?php endif; ?>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Registered Since:</span>
                                                        <span class="fw-semibold"><?= date('F d, Y h:i A', strtotime($st['created_at'])) ?></span>
                                                    </li>
                                                </ul>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Enrollment Modal -->
                                <div class="modal fade" id="enrollModal<?= (int)$st['user_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-person-plus me-2"></i>
                                                    <?= empty($st['student_id']) ? 'Enroll Student' : 'Update Enrollment' ?>: <?= htmlspecialchars($st['full_name']) ?>
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="students.php" method="post">
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="enroll_student">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="user_id" value="<?= (int)$st['user_id'] ?>">

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Roll Number <span class="text-danger">*</span></label>
                                                        <input type="text" name="roll_number" class="form-control"
                                                               placeholder="e.g. CS-2024-001"
                                                               value="<?= htmlspecialchars($st['roll_number'] ?? '') ?>"
                                                               required maxlength="30">
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Program <span class="text-danger">*</span></label>
                                                        <select name="program_id" id="enrollProgram<?= (int)$st['user_id'] ?>" class="form-select" required
                                                                onchange="filterEnrollSemesters(this, <?= (int)$st['user_id'] ?>)">
                                                            <option value="">— Select Program —</option>
                                                            <?php foreach ($allPrograms as $prog): ?>
                                                                <option value="<?= (int)$prog['id'] ?>"
                                                                    <?= ((int)($st['program_id'] ?? 0) === (int)$prog['id']) ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($prog['program_code']) ?> — <?= htmlspecialchars($prog['program_name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                                                        <select name="semester_id" id="enrollSemester<?= (int)$st['user_id'] ?>" class="form-select" required>
                                                            <option value="">— Select Semester —</option>
                                                            <?php foreach ($allSemesters as $sem): ?>
                                                                <option value="<?= (int)$sem['id'] ?>"
                                                                        data-program="<?= (int)$sem['program_id'] ?>"
                                                                    <?= ((int)($st['semester_id'] ?? 0) === (int)$sem['id']) ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($sem['semester_name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Admission Year <span class="text-danger">*</span></label>
                                                        <input type="number" name="admission_year" class="form-control"
                                                               min="2000" max="<?= (int)date('Y') + 1 ?>"
                                                               value="<?= (int)($st['admission_year'] ?? date('Y')) ?>"
                                                               required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        <?= empty($st['student_id']) ? 'Enroll' : 'Update' ?>
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalStudents) ?> of <?= $totalStudents ?> students
            </small>
            <?= render_pagination($currentPg, $totalPages, ['search' => $search, 'program' => $filterProgram, 'semester' => $filterSemester, 'status' => $filterStatus]) ?>
        </div>
        <?php endif; ?>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
