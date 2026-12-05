<?php
/**
 * ============================================================
 * subjects.php — Academic Subject Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle = 'Manage Subjects';
$currentPage = 'subjects';

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('subjects.php');
    }

    // 1. ADD SUBJECT
    if ($action === 'add') {
        $name        = trim($_POST['subject_name'] ?? '');
        $code        = strtoupper(trim($_POST['subject_code'] ?? ''));
        $programId   = (int)($_POST['program_id'] ?? 0);
        $semesterId  = (int)($_POST['semester_id'] ?? 0);
        $creditHours = (int)($_POST['credit_hours'] ?? 3);
        $teacherId   = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        $status      = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        // Validation Checks
        if (empty($name) || empty($code) || $programId <= 0 || $semesterId <= 0) {
            setFlash('error', 'Subject Name, Subject Code, Program, and Semester are all required.');
        } elseif ($creditHours < 1 || $creditHours > 6) {
            setFlash('error', 'Credit hours must be a valid number between 1 and 6.');
        } else {
            try {
                // Verify Program exists and is active
                $checkProg = $pdo->prepare("SELECT id, program_name, program_code, status FROM programs WHERE id = ?");
                $checkProg->execute([$programId]);
                $prog = $checkProg->fetch();

                if (!$prog) {
                    setFlash('error', 'The selected academic program does not exist.');
                } elseif ($prog['status'] !== 'active') {
                    setFlash('error', 'Cannot assign subjects to an inactive academic program.');
                } else {
                    // Verify Semester exists, is active, and belongs to the selected program
                    $checkSem = $pdo->prepare("SELECT id, semester_name, status, program_id FROM semesters WHERE id = ?");
                    $checkSem->execute([$semesterId]);
                    $sem = $checkSem->fetch();

                    if (!$sem || (int)$sem['program_id'] !== $programId) {
                        setFlash('error', 'The selected semester does not belong to the chosen academic program.');
                    } elseif ($sem['status'] !== 'active') {
                        setFlash('error', 'Cannot assign subjects to an inactive semester.');
                    } else {
                        // Verify Teacher (if selected)
                        $validTeacher = true;
                        if ($teacherId !== null) {
                            $checkTeacher = $pdo->prepare("
                                SELECT t.id, t.status, u.role, u.status AS user_status
                                FROM teachers t
                                JOIN users u ON t.user_id = u.id
                                WHERE t.id = ?
                            ");
                            $checkTeacher->execute([$teacherId]);
                            $teacherRow = $checkTeacher->fetch();

                            if (!$teacherRow || $teacherRow['role'] !== 'teacher' || $teacherRow['status'] !== 'active' || $teacherRow['user_status'] !== 'active') {
                                $validTeacher = false;
                                setFlash('error', 'The selected faculty member is not an active registered teacher.');
                            }
                        }

                        if ($validTeacher) {
                            // Check for duplicate subject code in this program and semester
                            $checkCode = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? AND program_id = ? AND semester_id = ?");
                            $checkCode->execute([$code, $programId, $semesterId]);

                            if ($checkCode->fetch()) {
                                setFlash('error', "Subject code '{$code}' already exists in {$prog['program_code']} {$sem['semester_name']}.");
                            } else {
                                $insert = $pdo->prepare("
                                    INSERT INTO subjects (subject_name, subject_code, program_id, semester_id, teacher_id, credit_hours, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?)
                                ");
                                $insert->execute([$name, $code, $programId, $semesterId, $teacherId, $creditHours, $status]);
                                setFlash('success', "Subject '{$name}' ({$code}) created and added to {$prog['program_code']} successfully.");
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error creating subject: ' . $e->getMessage());
            }
        }
        redirect('subjects.php' . ($programId ? '?program=' . $programId : ''));
    }

    // 2. EDIT SUBJECT
    if ($action === 'edit') {
        $id          = (int)($_POST['subject_id'] ?? 0);
        $name        = trim($_POST['subject_name'] ?? '');
        $code        = strtoupper(trim($_POST['subject_code'] ?? ''));
        $programId   = (int)($_POST['program_id'] ?? 0);
        $semesterId  = (int)($_POST['semester_id'] ?? 0);
        $creditHours = (int)($_POST['credit_hours'] ?? 3);
        $teacherId   = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        $status      = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($id <= 0 || empty($name) || empty($code) || $programId <= 0 || $semesterId <= 0) {
            setFlash('error', 'Please provide complete and valid subject details.');
        } elseif ($creditHours < 1 || $creditHours > 6) {
            setFlash('error', 'Credit hours must be between 1 and 6.');
        } else {
            try {
                // Verify subject exists
                $stmtSub = $pdo->prepare("SELECT id FROM subjects WHERE id = ?");
                $stmtSub->execute([$id]);
                if (!$stmtSub->fetch()) {
                    setFlash('error', 'Subject record not found.');
                } else {
                    // Check Program
                    $checkProg = $pdo->prepare("SELECT id, program_name, program_code FROM programs WHERE id = ?");
                    $checkProg->execute([$programId]);
                    $prog = $checkProg->fetch();

                    if (!$prog) {
                        setFlash('error', 'Selected academic program does not exist.');
                    } else {
                        // Check Semester belongs to Program
                        $checkSem = $pdo->prepare("SELECT id, semester_name, program_id FROM semesters WHERE id = ?");
                        $checkSem->execute([$semesterId]);
                        $sem = $checkSem->fetch();

                        if (!$sem || (int)$sem['program_id'] !== $programId) {
                            setFlash('error', 'The selected semester does not belong to the selected academic program.');
                        } else {
                            // Check Teacher if set
                            $validTeacher = true;
                            if ($teacherId !== null) {
                                $checkTeacher = $pdo->prepare("
                                    SELECT t.id, t.status, u.role, u.status AS user_status
                                    FROM teachers t
                                    JOIN users u ON t.user_id = u.id
                                    WHERE t.id = ?
                                ");
                                $checkTeacher->execute([$teacherId]);
                                $teacherRow = $checkTeacher->fetch();

                                if (!$teacherRow || $teacherRow['role'] !== 'teacher' || $teacherRow['status'] !== 'active' || $teacherRow['user_status'] !== 'active') {
                                    $validTeacher = false;
                                    setFlash('error', 'Selected faculty member is not an active registered teacher.');
                                }
                            }

                            if ($validTeacher) {
                                // Check duplicate code excluding current subject
                                $checkCode = $pdo->prepare("
                                    SELECT id FROM subjects
                                    WHERE subject_code = ? AND program_id = ? AND semester_id = ? AND id != ?
                                ");
                                $checkCode->execute([$code, $programId, $semesterId, $id]);

                                if ($checkCode->fetch()) {
                                    setFlash('error', "Another subject in this semester already uses code '{$code}'.");
                                } else {
                                    $update = $pdo->prepare("
                                        UPDATE subjects
                                        SET subject_name = ?, subject_code = ?, program_id = ?, semester_id = ?,
                                            teacher_id = ?, credit_hours = ?, status = ?
                                        WHERE id = ?
                                    ");
                                    $update->execute([$name, $code, $programId, $semesterId, $teacherId, $creditHours, $status, $id]);
                                    setFlash('success', "Subject '{$name}' ({$code}) updated successfully.");
                                }
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating subject: ' . $e->getMessage());
            }
        }
        redirect('subjects.php' . ($programId ? '?program=' . $programId : ''));
    }

    // 3. TOGGLE STATUS
    if ($action === 'toggle_status') {
        $id = (int)($_POST['subject_id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("SELECT subject_name, subject_code, status, program_id FROM subjects WHERE id = ?");
                $stmt->execute([$id]);
                $sub = $stmt->fetch();

                if ($sub) {
                    $newStatus = ($sub['status'] === 'active') ? 'inactive' : 'active';
                    $update = $pdo->prepare("UPDATE subjects SET status = ? WHERE id = ?");
                    $update->execute([$newStatus, $id]);
                    setFlash('success', "Subject '{$sub['subject_name']}' ({$sub['subject_code']}) is now {$newStatus}.");
                    redirect('subjects.php?program=' . (int)$sub['program_id']);
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating subject status: ' . $e->getMessage());
            }
        }
        redirect('subjects.php');
    }
}

// ─── Filter & Search Parameters ───────────────────────────────
$search         = trim($_GET['search'] ?? '');
$filterProgram  = (int)($_GET['program'] ?? 0);
$filterSemester = (int)($_GET['semester'] ?? 0);
$filterTeacher  = (int)($_GET['teacher'] ?? 0);
$filterStatus   = trim($_GET['status'] ?? '');

// ─── Fetch Programs, Semesters, and Active Teachers ───────────
$programs  = [];
$semesters = [];
$teachers  = [];

try {
    // 1. Programs
    $stmtP = $pdo->query("SELECT id, program_name, program_code, status FROM programs ORDER BY program_name ASC");
    $programs = $stmtP->fetchAll();

    // 2. Semesters (grouped by program)
    $stmtS = $pdo->query("SELECT id, program_id, semester_name, semester_number, status FROM semesters ORDER BY program_id ASC, semester_number ASC");
    $semesters = $stmtS->fetchAll();

    // 3. Active Faculty Members (Teachers table JOIN Users table)
    $stmtT = $pdo->query("
        SELECT t.id AS teacher_id, t.employee_id, t.department, u.full_name, u.email
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE u.role = 'teacher' AND t.status = 'active' AND u.status = 'active'
        ORDER BY u.full_name ASC
    ");
    $teachers = $stmtT->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error loading form prerequisites: ' . $e->getMessage());
}

// ─── Pagination Setup ─────────────────────────────────────────
$perPage       = 15;
$currentPg     = get_page();
$subjects      = [];
$totalSubjects = 0;
$totalPages    = 1;

try {
    $baseJoins = "
        FROM subjects s
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        LEFT JOIN teachers t ON s.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
    ";

    $whereSQL = " WHERE 1=1 ";
    $params = [];

    if (!empty($search)) {
        $whereSQL .= " AND (s.subject_name LIKE ? OR s.subject_code LIKE ? OR u.full_name LIKE ? OR t.employee_id LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if ($filterProgram > 0) {
        $whereSQL .= " AND s.program_id = ? ";
        $params[] = $filterProgram;
    }

    if ($filterSemester > 0) {
        $whereSQL .= " AND s.semester_id = ? ";
        $params[] = $filterSemester;
    }

    if ($filterTeacher > 0) {
        $whereSQL .= " AND s.teacher_id = ? ";
        $params[] = $filterTeacher;
    } elseif (isset($_GET['teacher']) && $_GET['teacher'] === 'unassigned') {
        $whereSQL .= " AND s.teacher_id IS NULL ";
    }

    if (!empty($filterStatus) && in_array($filterStatus, ['active', 'inactive'])) {
        $whereSQL .= " AND s.status = ? ";
        $params[] = $filterStatus;
    }

    // Count for pagination
    $countSql = "SELECT COUNT(s.id) {$baseJoins} {$whereSQL}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalSubjects = (int)$countStmt->fetchColumn();

    $totalPages = $totalSubjects > 0 ? (int)ceil($totalSubjects / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    $sql = "
        SELECT s.id, s.subject_name, s.subject_code, s.credit_hours, s.status, s.created_at, s.updated_at,
               s.program_id, s.semester_id, s.teacher_id,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number,
               u.full_name AS teacher_name, u.email AS teacher_email, u.phone AS teacher_phone,
               t.employee_id, t.department
        {$baseJoins}
        {$whereSQL}
        ORDER BY p.program_name ASC, sem.semester_number ASC, s.subject_name ASC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subjects = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching subject catalog: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">Subjects</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Subject &amp; Course Management</h3>
                <small class="text-muted">Manage academic subjects, assign faculty, and map curriculum to semesters</small>
            </div>
            <div>
                <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                    <i class="bi bi-plus-lg me-1"></i>Add New Subject
                </button>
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

        <!-- Search & Filter Card -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <form action="subjects.php" method="get" class="row g-2 align-items-center">
                <div class="col-lg-3 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search subject title, code, teacher..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <select name="program" id="filter_program" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Programs</option>
                        <?php foreach ($programs as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= ($filterProgram === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['program_code']) ?> — <?= htmlspecialchars($p['program_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="semester" id="filter_semester" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Semesters</option>
                        <?php foreach ($semesters as $sem): ?>
                            <?php if ($filterProgram === 0 || $filterProgram === (int)$sem['program_id']): ?>
                                <option value="<?= (int)$sem['id'] ?>" <?= ($filterSemester === (int)$sem['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sem['semester_name']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="teacher" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Teachers</option>
                        <option value="unassigned" <?= (isset($_GET['teacher']) && $_GET['teacher'] === 'unassigned') ? 'selected' : '' ?>>— Unassigned Only —</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= (int)$t['teacher_id'] ?>" <?= ($filterTeacher === (int)$t['teacher_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['full_name']) ?> (<?= htmlspecialchars($t['employee_id']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($filterStatus === 'active') ? 'selected' : '' ?>>Active Only</option>
                        <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive Only</option>
                    </select>
                </div>

                <div class="col-lg-1 col-auto">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-funnel"></i>
                    </button>
                </div>
            </form>

            <?php if (!empty($search) || $filterProgram > 0 || $filterSemester > 0 || $filterTeacher > 0 || !empty($filterStatus) || (isset($_GET['teacher']) && $_GET['teacher'] === 'unassigned')): ?>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                    <small class="text-muted">Filters active</small>
                    <a href="subjects.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        <i class="bi bi-x-circle me-1"></i>Clear All Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Subjects Table Card -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h6 class="admin-card-title mb-0">
                    <i class="bi bi-journal-bookmark text-primary me-2"></i>
                    Academic Subjects (<?= $totalSubjects ?>)
                </h6>
                <small class="text-muted">Government Degree College Totakan</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>Subject</th>
                            <th>Code</th>
                            <th>Program</th>
                            <th>Semester</th>
                            <th>Teacher</th>
                            <th>Credits</th>
                            <th>Status</th>
                            <th class="text-end" style="min-width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No subjects currently configured matching your search/filter criteria.
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                                            <i class="bi bi-plus-lg me-1"></i>Add First Subject
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $idx => $sub): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= ($currentPg - 1) * $perPage + $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($sub['subject_name']) ?></div>
                                        <small class="text-muted">Added: <?= date('d M Y', strtotime($sub['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            <?= htmlspecialchars($sub['subject_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">
                                            <?= htmlspecialchars($sub['program_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark border px-2 py-1">
                                            <?= htmlspecialchars($sub['semester_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($sub['teacher_name'])): ?>
                                            <div class="d-flex align-items-center gap-1">
                                                <i class="bi bi-person-check-fill text-success"></i>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($sub['teacher_name']) ?></span>
                                            </div>
                                            <small class="text-muted d-block"><?= htmlspecialchars($sub['employee_id'] ?? '') ?> • <?= htmlspecialchars($sub['department'] ?? 'Faculty') ?></small>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis px-2 py-1">
                                                <i class="bi bi-person-x me-1"></i>Unassigned
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border">
                                            <?= (int)$sub['credit_hours'] ?> Cr.
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($sub['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Button -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#viewSubjectModal<?= (int)$sub['id'] ?>"
                                                title="View Subject Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Edit Subject Button -->
                                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editSubjectModal<?= (int)$sub['id'] ?>"
                                                title="Edit Subject">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <!-- Toggle Status Form -->
                                        <form action="subjects.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to <?= ($sub['status'] === 'active') ? 'deactivate' : 'activate' ?> subject <?= htmlspecialchars($sub['subject_code']) ?> (<?= htmlspecialchars($sub['subject_name']) ?>)?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <?php if ($sub['status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Subject">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Subject">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>

                                <!-- View Subject Details Modal -->
                                <div class="modal fade" id="viewSubjectModal<?= (int)$sub['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-journal-check me-2 text-primary"></i>
                                                    <?= htmlspecialchars($sub['subject_name']) ?> (<?= htmlspecialchars($sub['subject_code']) ?>)
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="row g-3 mb-4">
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Course Code</div>
                                                            <div class="fs-5 fw-bold text-primary"><?= htmlspecialchars($sub['subject_code']) ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Credit Hours</div>
                                                            <div class="fs-5 fw-bold text-dark"><?= (int)$sub['credit_hours'] ?> Hours</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Program</div>
                                                            <div class="fs-5 fw-bold text-dark"><?= htmlspecialchars($sub['program_code']) ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Status</div>
                                                            <div class="fs-6 mt-1">
                                                                <?php if ($sub['status'] === 'active'): ?>
                                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="card border-0 bg-light p-3 rounded-3 mb-3">
                                                    <h6 class="fw-bold mb-3"><i class="bi bi-person-badge text-primary me-2"></i>Assigned Instructor / Teacher</h6>
                                                    <?php if (!empty($sub['teacher_name'])): ?>
                                                        <div class="row g-2">
                                                            <div class="col-md-6">
                                                                <span class="text-muted small d-block">Full Name:</span>
                                                                <strong class="text-dark"><?= htmlspecialchars($sub['teacher_name']) ?></strong>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <span class="text-muted small d-block">Employee ID:</span>
                                                                <span class="badge bg-white text-dark border"><?= htmlspecialchars($sub['employee_id'] ?? 'N/A') ?></span>
                                                            </div>
                                                            <div class="col-md-6 mt-2">
                                                                <span class="text-muted small d-block">Email Address:</span>
                                                                <a href="mailto:<?= htmlspecialchars($sub['teacher_email'] ?? '') ?>" class="text-decoration-none">
                                                                    <?= htmlspecialchars($sub['teacher_email'] ?? 'N/A') ?>
                                                                </a>
                                                            </div>
                                                            <div class="col-md-6 mt-2">
                                                                <span class="text-muted small d-block">Department:</span>
                                                                <span><?= htmlspecialchars($sub['department'] ?? 'General Faculty') ?></span>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="text-warning-emphasis fst-italic">
                                                            <i class="bi bi-exclamation-circle me-1"></i>No teacher is currently assigned to this subject.
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="small text-muted">
                                                    <strong>Mapped Semester:</strong> <?= htmlspecialchars($sub['semester_name']) ?> (Order #<?= (int)$sub['semester_number'] ?>)<br>
                                                    <strong>Created Date:</strong> <?= date('F d, Y \a\t h:i A', strtotime($sub['created_at'])) ?><br>
                                                    <strong>Last Updated:</strong> <?= date('F d, Y \a\t h:i A', strtotime($sub['updated_at'])) ?>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="button" class="btn btn-primary"
                                                        data-bs-dismiss="modal"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editSubjectModal<?= (int)$sub['id'] ?>">
                                                    <i class="bi bi-pencil-square me-1"></i>Edit Subject
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Subject Modal -->
                                <div class="modal fade" id="editSubjectModal<?= (int)$sub['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content border-0 shadow">
                                            <form action="subjects.php" method="post">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Subject
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="row g-3">
                                                        <div class="col-md-8">
                                                            <label class="form-label fw-semibold">Subject Title <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="subject_name"
                                                                   value="<?= htmlspecialchars($sub['subject_name']) ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold">Course Code <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control text-uppercase" name="subject_code"
                                                                   value="<?= htmlspecialchars($sub['subject_code']) ?>" required>
                                                        </div>

                                                        <!-- Program Selector -->
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Academic Program <span class="text-danger">*</span></label>
                                                            <select class="form-select edit-program-select" name="program_id"
                                                                    data-target-sem="#edit_semester_<?= (int)$sub['id'] ?>" required>
                                                                <?php foreach ($programs as $p): ?>
                                                                    <option value="<?= (int)$p['id'] ?>" <?= ((int)$sub['program_id'] === (int)$p['id']) ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($p['program_code']) ?> — <?= htmlspecialchars($p['program_name']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <!-- Semester Selector (Dynamic) -->
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                                                            <select class="form-select" name="semester_id" id="edit_semester_<?= (int)$sub['id'] ?>" required>
                                                                <?php foreach ($semesters as $sem): ?>
                                                                    <?php if ((int)$sub['program_id'] === (int)$sem['program_id']): ?>
                                                                        <option value="<?= (int)$sem['id'] ?>" <?= ((int)$sub['semester_id'] === (int)$sem['id']) ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($sem['semester_name']) ?>
                                                                        </option>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <!-- Teacher Selector -->
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Assign Teacher</label>
                                                            <select class="form-select" name="teacher_id">
                                                                <option value="">— None (Unassigned) —</option>
                                                                <?php foreach ($teachers as $t): ?>
                                                                    <option value="<?= (int)$t['teacher_id'] ?>" <?= ((int)$sub['teacher_id'] === (int)$t['teacher_id']) ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($t['full_name']) ?> (<?= htmlspecialchars($t['employee_id']) ?> - <?= htmlspecialchars($t['department'] ?? 'Faculty') ?>)
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <div class="form-text">Only active registered faculty members can be assigned.</div>
                                                        </div>

                                                        <!-- Credit Hours -->
                                                        <div class="col-md-3 col-6">
                                                            <label class="form-label fw-semibold">Credit Hours <span class="text-danger">*</span></label>
                                                            <input type="number" class="form-control" name="credit_hours" min="1" max="6"
                                                                   value="<?= (int)$sub['credit_hours'] ?>" required>
                                                        </div>

                                                        <!-- Status -->
                                                        <div class="col-md-3 col-6">
                                                            <label class="form-label fw-semibold">Status</label>
                                                            <select class="form-select" name="status">
                                                                <option value="active" <?= ($sub['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                                                <option value="inactive" <?= ($sub['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Save Changes</button>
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
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalSubjects) ?> of <?= $totalSubjects ?> subjects
            </small>
            <?= render_pagination($currentPg, $totalPages, [
                'search'   => $search,
                'program'  => $filterProgram,
                'semester' => $filterSemester,
                'teacher'  => ($filterTeacher > 0 ? $filterTeacher : ($_GET['teacher'] ?? '')),
                'status'   => $filterStatus,
            ]) ?>
        </div>
        <?php endif; ?>

        <!-- Add Subject Modal -->
        <div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow">
                    <form action="subjects.php" method="post" id="addSubjectForm">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">
                                <i class="bi bi-book-half me-2 text-primary"></i>Add Academic Subject
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold">Subject Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="subject_name"
                                           placeholder="e.g. Object Oriented Programming" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Course Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control text-uppercase" name="subject_code"
                                           placeholder="e.g. CS-301" required>
                                    <div class="form-text">e.g. CS-101, UR-201, MTH-301</div>
                                </div>

                                <!-- Program Selector -->
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Academic Program <span class="text-danger">*</span></label>
                                    <select class="form-select" name="program_id" id="add_program_id" required>
                                        <option value="" disabled selected>— Select Program —</option>
                                        <?php foreach ($programs as $p): ?>
                                            <option value="<?= (int)$p['id'] ?>" <?= ($filterProgram === (int)$p['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['program_code']) ?> — <?= htmlspecialchars($p['program_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Semester Selector (Populated dynamically) -->
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                                    <select class="form-select" name="semester_id" id="add_semester_id" required>
                                        <option value="" disabled selected>— Select Program First —</option>
                                        <?php foreach ($semesters as $sem): ?>
                                            <option value="<?= (int)$sem['id'] ?>" data-program="<?= (int)$sem['program_id'] ?>" style="display: none;">
                                                <?= htmlspecialchars($sem['semester_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Teacher Selector -->
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Assign Teacher (Faculty Member)</label>
                                    <select class="form-select" name="teacher_id">
                                        <option value="">— None (Assign Later) —</option>
                                        <?php foreach ($teachers as $t): ?>
                                            <option value="<?= (int)$t['teacher_id'] ?>">
                                                <?= htmlspecialchars($t['full_name']) ?> (<?= htmlspecialchars($t['employee_id']) ?> - <?= htmlspecialchars($t['department'] ?? 'Faculty') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Only active registered teachers appear in this list.</div>
                                </div>

                                <!-- Credit Hours -->
                                <div class="col-md-3 col-6">
                                    <label class="form-label fw-semibold">Credit Hours <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="credit_hours" min="1" max="6" value="3" required>
                                </div>

                                <!-- Status -->
                                <div class="col-md-3 col-6">
                                    <label class="form-label fw-semibold">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="active" selected>Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Create Subject</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>

<!-- Dynamic Program → Semester Dropdown Controller Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // All semesters data from database
    const allSemesters = <?= json_encode($semesters) ?>;

    /**
     * Helper to populate a semester select element based on chosen program
     */
    function populateSemesters(programId, semesterSelectEl, preselectedId = null) {
        if (!semesterSelectEl) return;
        
        semesterSelectEl.innerHTML = '<option value="" disabled>— Loading Semesters… —</option>';

        // Attempt AJAX fetch from the dynamic API endpoint
        fetch('ajax/get_semesters.php?program_id=' + encodeURIComponent(programId))
            .then(res => res.json())
            .then(data => {
                semesterSelectEl.innerHTML = '';
                if (data.success && Array.isArray(data.semesters) && data.semesters.length > 0) {
                    semesterSelectEl.innerHTML = '<option value="" disabled ' + (!preselectedId ? 'selected' : '') + '>— Select Semester —</option>';
                    data.semesters.forEach(sem => {
                        const opt = document.createElement('option');
                        opt.value = sem.id;
                        opt.textContent = sem.semester_name + ' (Semester #' + sem.semester_number + ')';
                        if (preselectedId && parseInt(preselectedId) === parseInt(sem.id)) {
                            opt.selected = true;
                        }
                        semesterSelectEl.appendChild(opt);
                    });
                } else {
                    semesterSelectEl.innerHTML = '<option value="" disabled selected>— No active semesters for this program —</option>';
                }
            })
            .catch(err => {
                // Graceful fallback to client-side embedded database list
                console.warn('AJAX load failed, falling back to embedded database list:', err);
                semesterSelectEl.innerHTML = '';
                const filtered = allSemesters.filter(s => parseInt(s.program_id) === parseInt(programId));
                if (filtered.length > 0) {
                    semesterSelectEl.innerHTML = '<option value="" disabled ' + (!preselectedId ? 'selected' : '') + '>— Select Semester —</option>';
                    filtered.forEach(sem => {
                        const opt = document.createElement('option');
                        opt.value = sem.id;
                        opt.textContent = sem.semester_name;
                        if (preselectedId && parseInt(preselectedId) === parseInt(sem.id)) {
                            opt.selected = true;
                        }
                        semesterSelectEl.appendChild(opt);
                    });
                } else {
                    semesterSelectEl.innerHTML = '<option value="" disabled selected>— No semesters found —</option>';
                }
            });
    }

    // 1. Add Subject Modal handler
    const addProgSelect = document.getElementById('add_program_id');
    const addSemSelect  = document.getElementById('add_semester_id');

    if (addProgSelect && addSemSelect) {
        addProgSelect.addEventListener('change', function() {
            populateSemesters(this.value, addSemSelect);
        });

        // Initialize if already selected (e.g. from active filter)
        if (addProgSelect.value) {
            populateSemesters(addProgSelect.value, addSemSelect);
        }
    }

    // 2. Edit Subject Modals handler
    const editProgSelects = document.querySelectorAll('.edit-program-select');
    editProgSelects.forEach(selectEl => {
        selectEl.addEventListener('change', function() {
            const targetSelector = this.getAttribute('data-target-sem');
            const targetSemEl = document.querySelector(targetSelector);
            if (targetSemEl) {
                populateSemesters(this.value, targetSemEl);
            }
        });
    });
});
</script>
