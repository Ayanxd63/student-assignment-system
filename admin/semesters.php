<?php
/**
 * ============================================================
 * semesters.php — Semester Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'Manage Semesters';
$currentPage = 'semesters';

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('semesters.php');
    }

    // 1. ADD SEMESTER
    if ($action === 'add') {
        $name      = trim($_POST['semester_name'] ?? '');
        $number    = (int)($_POST['semester_number'] ?? 0);
        $programId = (int)($_POST['program_id'] ?? 0);
        $status    = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if (empty($name) || $number <= 0 || $programId <= 0) {
            setFlash('error', 'Please provide a valid semester name, number (e.g. 1-12), and select a program.');
        } else {
            try {
                // Verify program exists
                $checkProg = $pdo->prepare("SELECT id, program_name, program_code FROM programs WHERE id = ?");
                $checkProg->execute([$programId]);
                $prog = $checkProg->fetch();

                if (!$prog) {
                    setFlash('error', 'The selected academic program does not exist.');
                } else {
                    // Check if this program already has this semester number
                    $check = $pdo->prepare("SELECT id FROM semesters WHERE program_id = ? AND semester_number = ?");
                    $check->execute([$programId, $number]);

                    if ($check->fetch()) {
                        setFlash('error', "Semester #{$number} already exists for {$prog['program_name']}. Each semester number must be unique per program.");
                    } else {
                        $insert = $pdo->prepare("INSERT INTO semesters (semester_name, semester_number, program_id, status) VALUES (?, ?, ?, ?)");
                        $insert->execute([$name, $number, $programId, $status]);
                        setFlash('success', "Semester '{$name}' (Sem #{$number}) added to {$prog['program_code']} successfully.");
                    }
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error creating semester: ' . $e->getMessage());
            }
        }
        redirect('semesters.php' . ($programId ? '?program=' . $programId : ''));
    }

    // 2. EDIT SEMESTER
    if ($action === 'edit') {
        $id        = (int)($_POST['semester_id'] ?? 0);
        $name      = trim($_POST['semester_name'] ?? '');
        $number    = (int)($_POST['semester_number'] ?? 0);
        $programId = (int)($_POST['program_id'] ?? 0);
        $status    = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($id <= 0 || empty($name) || $number <= 0 || $programId <= 0) {
            setFlash('error', 'Please provide complete and valid semester details.');
        } else {
            try {
                // Verify program exists
                $checkProg = $pdo->prepare("SELECT id, program_name, program_code FROM programs WHERE id = ?");
                $checkProg->execute([$programId]);
                $prog = $checkProg->fetch();

                if (!$prog) {
                    setFlash('error', 'The selected program does not exist.');
                } else {
                    // Check for uniqueness excluding current id
                    $check = $pdo->prepare("SELECT id FROM semesters WHERE program_id = ? AND semester_number = ? AND id != ?");
                    $check->execute([$programId, $number, $id]);

                    if ($check->fetch()) {
                        setFlash('error', "Another semester in {$prog['program_code']} already has semester number {$number}.");
                    } else {
                        $update = $pdo->prepare("UPDATE semesters SET semester_name = ?, semester_number = ?, program_id = ?, status = ? WHERE id = ?");
                        $update->execute([$name, $number, $programId, $status, $id]);
                        setFlash('success', "Semester '{$name}' updated successfully.");
                    }
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating semester: ' . $e->getMessage());
            }
        }
        redirect('semesters.php' . ($programId ? '?program=' . $programId : ''));
    }

    // 3. TOGGLE STATUS
    if ($action === 'toggle_status') {
        $id = (int)($_POST['semester_id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("SELECT semester_name, status, program_id FROM semesters WHERE id = ?");
                $stmt->execute([$id]);
                $sem = $stmt->fetch();

                if ($sem) {
                    $newStatus = ($sem['status'] === 'active') ? 'inactive' : 'active';
                    $update = $pdo->prepare("UPDATE semesters SET status = ? WHERE id = ?");
                    $update->execute([$newStatus, $id]);
                    setFlash('success', "Semester '{$sem['semester_name']}' status changed to {$newStatus}.");
                    redirect('semesters.php?program=' . (int)$sem['program_id']);
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating semester status: ' . $e->getMessage());
            }
        }
        redirect('semesters.php');
    }
}

// ─── Fetch Programs for Filter & Modals ───────────────────────
$allPrograms = [];
try {
    $stmt = $pdo->query("SELECT id, program_name, program_code, status FROM programs ORDER BY program_name ASC");
    $allPrograms = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlash('error', 'Error fetching programs: ' . $e->getMessage());
}

// ─── Filter & Search Parameters ───────────────────────────────
$filterProgramId = isset($_GET['program']) ? (int)$_GET['program'] : 0;
$filterStatus    = trim($_GET['status'] ?? '');
$search          = trim($_GET['search'] ?? '');

// ─── Fetch Semesters with Valid SQL Ordering ─────────────────
$semesters = [];
try {
    $sql = "
        SELECT s.*, p.program_name, p.program_code,
               COUNT(DISTINCT sub.id) AS total_subjects,
               COUNT(DISTINCT st.id) AS total_students
        FROM semesters s
        JOIN programs p ON s.program_id = p.id
        LEFT JOIN subjects sub ON s.id = sub.semester_id
        LEFT JOIN students st ON s.id = st.semester_id
        WHERE 1=1
    ";

    $params = [];
    if ($filterProgramId > 0) {
        $sql .= " AND s.program_id = ? ";
        $params[] = $filterProgramId;
    }

    if (!empty($filterStatus) && in_array($filterStatus, ['active', 'inactive'])) {
        $sql .= " AND s.status = ? ";
        $params[] = $filterStatus;
    }

    if (!empty($search)) {
        $sql .= " AND (s.semester_name LIKE ? OR p.program_name LIKE ? OR p.program_code LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    $sql .= "
        GROUP BY s.id
        ORDER BY p.program_name ASC, s.semester_number ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $semesters = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching semesters: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">Semesters</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Semester Management</h3>
                <small class="text-muted">Link academic semesters directly to undergraduate programs (BS, AD, ADS)</small>
            </div>
            <div>
                <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addSemesterModal">
                    <i class="bi bi-plus-lg me-1"></i>Add New Semester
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
            <form action="semesters.php" method="get" class="row g-2 align-items-center">
                <div class="col-md-4 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search semester or program..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <select name="program" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Academic Programs</option>
                        <?php foreach ($allPrograms as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= ($filterProgramId === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['program_name']) ?> (<?= htmlspecialchars($p['program_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($filterStatus === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <?php if ($filterProgramId > 0 || !empty($filterStatus) || !empty($search)): ?>
                        <a href="semesters.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Semesters Table Card -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h6 class="admin-card-title mb-0">
                    <i class="bi bi-calendar3 text-primary me-2"></i>
                    Semesters Catalog (<?= count($semesters) ?>)
                </h6>
                <small class="text-muted">Configured in Database</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Semester Name</th>
                            <th>Order</th>
                            <th>Program</th>
                            <th>Subjects</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th class="text-end" style="min-width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($semesters)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No semesters found matching your criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($semesters as $index => $sem): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($sem['semester_name']) ?></div>
                                        <small class="text-muted">Added: <?= date('d M Y', strtotime($sem['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark border">
                                            Sem #<?= (int)$sem['semester_number'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">
                                            <?= htmlspecialchars($sem['program_code']) ?>
                                        </span>
                                        <small class="text-muted d-block"><?= htmlspecialchars($sem['program_name']) ?></small>
                                    </td>
                                    <td>
                                        <a href="subjects.php?program=<?= (int)$sem['program_id'] ?>&semester=<?= (int)$sem['id'] ?>" class="badge bg-light text-dark border text-decoration-none">
                                            <?= (int)$sem['total_subjects'] ?> Subjects <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="students.php?program=<?= (int)$sem['program_id'] ?>&semester=<?= (int)$sem['id'] ?>" class="badge bg-light text-dark border text-decoration-none">
                                            <?= (int)$sem['total_students'] ?> Students <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($sem['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Modal Button -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#viewSemesterModal<?= (int)$sem['id'] ?>"
                                                title="View Semester Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Edit Button -->
                                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editSemesterModal<?= (int)$sem['id'] ?>"
                                                title="Edit Semester">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <!-- Status Toggle Form -->
                                        <form action="semesters.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Toggle status for <?= htmlspecialchars($sem['semester_name']) ?> (<?= htmlspecialchars($sem['program_code']) ?>)?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="semester_id" value="<?= (int)$sem['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <?php if ($sem['status'] === 'active'): ?>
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

                                <!-- View Semester Modal -->
                                <div class="modal fade" id="viewSemesterModal<?= (int)$sem['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-calendar3 me-2 text-primary"></i>
                                                    <?= htmlspecialchars($sem['semester_name']) ?>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="list-group list-group-flush border rounded mb-3">
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Academic Program</span>
                                                        <span class="fw-bold text-dark"><?= htmlspecialchars($sem['program_name']) ?> (<?= htmlspecialchars($sem['program_code']) ?>)</span>
                                                    </div>
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Semester Sequence Order</span>
                                                        <span class="badge bg-secondary text-white">#<?= (int)$sem['semester_number'] ?></span>
                                                    </div>
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Status</span>
                                                        <span>
                                                            <?php if ($sem['status'] === 'active'): ?>
                                                                <span class="badge bg-success-subtle text-success">Active</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                                            <?php endif; ?>
                                                        </span>
                                                    </div>
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Associated Subjects</span>
                                                        <span class="fw-bold"><?= (int)$sem['total_subjects'] ?> Courses</span>
                                                    </div>
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Enrolled Students</span>
                                                        <span class="fw-bold"><?= (int)$sem['total_students'] ?> Students</span>
                                                    </div>
                                                    <div class="list-group-item d-flex justify-content-between">
                                                        <span class="text-muted">Date Created</span>
                                                        <span class="text-dark small"><?= date('F d, Y \a\t h:i A', strtotime($sem['created_at'])) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <a href="subjects.php?program=<?= (int)$sem['program_id'] ?>&semester=<?= (int)$sem['id'] ?>" class="btn btn-primary">
                                                    <i class="bi bi-journal-bookmark me-1"></i>View Subjects
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Semester Modal -->
                                <div class="modal fade" id="editSemesterModal<?= (int)$sem['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="semesters.php" method="post">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="semester_id" value="<?= (int)$sem['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Semester
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Belongs to Program <span class="text-danger">*</span></label>
                                                        <select class="form-select" name="program_id" required>
                                                            <?php foreach ($allPrograms as $p): ?>
                                                                <option value="<?= (int)$p['id'] ?>" <?= ((int)$sem['program_id'] === (int)$p['id']) ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($p['program_name']) ?> (<?= htmlspecialchars($p['program_code']) ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Semester Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="semester_name"
                                                               value="<?= htmlspecialchars($sem['semester_name']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Semester Order Number <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control" name="semester_number" min="1" max="12"
                                                               value="<?= (int)$sem['semester_number'] ?>" required>
                                                        <div class="form-text">e.g. 1 for 1st Semester, 2 for 2nd Semester. Must be unique per program.</div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Status</label>
                                                        <select class="form-select" name="status">
                                                            <option value="active" <?= ($sem['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                                            <option value="inactive" <?= ($sem['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                                        </select>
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

        <!-- Add Semester Modal -->
        <div class="modal fade" id="addSemesterModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="semesters.php" method="post">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">
                                <i class="bi bi-calendar-plus me-2 text-primary"></i>Add New Semester
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Academic Program <span class="text-danger">*</span></label>
                                <select class="form-select" name="program_id" required>
                                    <option value="" disabled selected>— Select Academic Program —</option>
                                    <?php foreach ($allPrograms as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>" <?= ($filterProgramId === (int)$p['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['program_name']) ?> (<?= htmlspecialchars($p['program_code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Semester Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="semester_name" placeholder="e.g. 1st Semester" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Semester Order Number <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="semester_number" min="1" max="12" placeholder="1" required>
                                <div class="form-text">Numerical sequence (e.g. 1 to 8 for BS, 1 to 4 for AD/ADS).</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Status</label>
                                <select class="form-select" name="status">
                                    <option value="active" selected>Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Create Semester</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
