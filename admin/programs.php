<?php
/**
 * ============================================================
 * programs.php — Academic Program Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'Manage Programs';
$currentPage = 'programs';

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('programs.php');
    }

    // 1. ADD PROGRAM
    if ($action === 'add') {
        $name   = trim($_POST['program_name'] ?? '');
        $code   = strtoupper(trim($_POST['program_code'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if (empty($name) || empty($code)) {
            setFlash('error', 'Program name and program code are required.');
        } else {
            try {
                // Check if code or name already exists
                $stmt = $pdo->prepare("SELECT id, program_name, program_code FROM programs WHERE program_code = ? OR LOWER(program_name) = LOWER(?)");
                $stmt->execute([$code, $name]);
                $existing = $stmt->fetch();

                if ($existing) {
                    if (strtoupper($existing['program_code']) === $code) {
                        setFlash('error', "Program code '{$code}' already exists. Please choose a unique code.");
                    } else {
                        setFlash('error', "A program with the name '{$name}' already exists.");
                    }
                } else {
                    $insert = $pdo->prepare("INSERT INTO programs (program_name, program_code, status) VALUES (?, ?, ?)");
                    $insert->execute([$name, $code, $status]);
                    setFlash('success', "Program '{$name}' ({$code}) created successfully.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error adding program: ' . $e->getMessage());
            }
        }
        redirect('programs.php');
    }

    // 2. EDIT PROGRAM
    if ($action === 'edit') {
        $id     = (int)($_POST['program_id'] ?? 0);
        $name   = trim($_POST['program_name'] ?? '');
        $code   = strtoupper(trim($_POST['program_code'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($id <= 0 || empty($name) || empty($code)) {
            setFlash('error', 'Invalid program details provided.');
        } else {
            try {
                // Check unique code or name excluding current id
                $stmt = $pdo->prepare("SELECT id, program_name, program_code FROM programs WHERE (program_code = ? OR LOWER(program_name) = LOWER(?)) AND id != ?");
                $stmt->execute([$code, $name, $id]);
                $existing = $stmt->fetch();

                if ($existing) {
                    if (strtoupper($existing['program_code']) === $code) {
                        setFlash('error', "Another program with code '{$code}' already exists.");
                    } else {
                        setFlash('error', "Another program with the name '{$name}' already exists.");
                    }
                } else {
                    $update = $pdo->prepare("UPDATE programs SET program_name = ?, program_code = ?, status = ? WHERE id = ?");
                    $update->execute([$name, $code, $status, $id]);
                    setFlash('success', "Program '{$name}' updated successfully.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating program: ' . $e->getMessage());
            }
        }
        redirect('programs.php');
    }

    // 3. TOGGLE STATUS
    if ($action === 'toggle_status') {
        $id = (int)($_POST['program_id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("SELECT program_name, program_code, status FROM programs WHERE id = ?");
                $stmt->execute([$id]);
                $prog = $stmt->fetch();

                if ($prog) {
                    $newStatus = ($prog['status'] === 'active') ? 'inactive' : 'active';
                    $update = $pdo->prepare("UPDATE programs SET status = ? WHERE id = ?");
                    $update->execute([$newStatus, $id]);
                    setFlash('success', "Program '{$prog['program_name']}' ({$prog['program_code']}) is now {$newStatus}.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating program status: ' . $e->getMessage());
            }
        }
        redirect('programs.php');
    }
}

// ─── Search & Status Filter Parameters ───────────────────────
$search       = trim($_GET['search'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

// ─── Fetch Programs with Aggregate Counts ─────────────────────
$programs = [];
try {
    $sql = "
        SELECT p.*,
               COUNT(DISTINCT s.id) AS total_semesters,
               COUNT(DISTINCT st.id) AS total_students,
               COUNT(DISTINCT sub.id) AS total_subjects
        FROM programs p
        LEFT JOIN semesters s ON p.id = s.program_id
        LEFT JOIN students st ON p.id = st.program_id
        LEFT JOIN subjects sub ON p.id = sub.program_id
        WHERE 1=1
    ";

    $params = [];
    if (!empty($search)) {
        $sql .= " AND (p.program_name LIKE ? OR p.program_code LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
    }

    if (!empty($filterStatus) && in_array($filterStatus, ['active', 'inactive'])) {
        $sql .= " AND p.status = ? ";
        $params[] = $filterStatus;
    }

    $sql .= " GROUP BY p.id ORDER BY p.id ASC ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $programs = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching programs: ' . $e->getMessage());
}

// ─── Pre-fetch semesters for all programs (for View Details modal) ────
$programSemesters = [];
try {
    $semStmt = $pdo->query("SELECT id, program_id, semester_name, semester_number, status FROM semesters ORDER BY program_id ASC, semester_number ASC");
    while ($row = $semStmt->fetch()) {
        $programSemesters[$row['program_id']][] = $row;
    }
} catch (PDOException $e) {
    // Continue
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
                        <li class="breadcrumb-item active">Programs</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Academic Programs</h3>
                <small class="text-muted">Manage undergraduate degrees and associate diplomas offered at GDC Totakan</small>
            </div>
            <div>
                <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addProgramModal">
                    <i class="bi bi-plus-lg me-1"></i>Add New Program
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
            <form action="programs.php" method="get" class="row g-2 align-items-center">
                <div class="col-md-5 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search by program name or code (e.g. Computer Science, BSCS)..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($filterStatus === 'active') ? 'selected' : '' ?>>Active Only</option>
                        <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : '' ?>>Inactive Only</option>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <?php if (!empty($search) || !empty($filterStatus)): ?>
                        <a href="programs.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Programs Table Card -->
        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h6 class="admin-card-title mb-0">
                    <i class="bi bi-mortarboard text-primary me-2"></i>
                    All Academic Programs (<?= count($programs) ?>)
                </h6>
                <small class="text-muted">Government Degree College Totakan</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Program Name</th>
                            <th>Code</th>
                            <th>Semesters</th>
                            <th>Subjects</th>
                            <th>Enrolled</th>
                            <th>Status</th>
                            <th class="text-end" style="min-width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($programs)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-mortarboard fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No academic programs found matching your search.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($programs as $index => $prog): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($prog['program_name']) ?></div>
                                        <small class="text-muted">Added: <?= date('d M Y', strtotime($prog['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">
                                            <?= htmlspecialchars($prog['program_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="semesters.php?program=<?= (int)$prog['id'] ?>" class="badge bg-light text-dark border text-decoration-none" title="View semesters for this program">
                                            <?= (int)$prog['total_semesters'] ?> Semesters <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="subjects.php?program=<?= (int)$prog['id'] ?>" class="badge bg-light text-dark border text-decoration-none" title="View subjects for this program">
                                            <?= (int)$prog['total_subjects'] ?> Subjects <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="students.php?program=<?= (int)$prog['id'] ?>" class="badge bg-light text-dark border text-decoration-none" title="View enrolled students">
                                            <?= (int)$prog['total_students'] ?> Students <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($prog['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i>Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Button -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#viewProgramModal<?= (int)$prog['id'] ?>"
                                                title="View Program Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Edit Button -->
                                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editProgramModal<?= (int)$prog['id'] ?>"
                                                title="Edit Program">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <!-- Status Toggle Form with Confirmation -->
                                        <form action="programs.php" method="post" class="d-inline"
                                              onsubmit="return confirm('<?= ($prog['status'] === 'active') ? 'Deactivating this program will hide it from new subject and student registrations. Academic history will be preserved. Proceed?' : 'Are you sure you want to activate this program?' ?>');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="program_id" value="<?= (int)$prog['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <?php if ($prog['status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Program">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Program">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>

                                <!-- View Program Details Modal -->
                                <div class="modal fade" id="viewProgramModal<?= (int)$prog['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-mortarboard-fill me-2 text-primary"></i>
                                                    <?= htmlspecialchars($prog['program_name']) ?> (<?= htmlspecialchars($prog['program_code']) ?>)
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="row g-3 mb-4">
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Program Code</div>
                                                            <div class="fs-5 fw-bold text-primary"><?= htmlspecialchars($prog['program_code']) ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Status</div>
                                                            <div class="fs-6 mt-1">
                                                                <?php if ($prog['status'] === 'active'): ?>
                                                                    <span class="badge bg-success-subtle text-success">Active</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Semesters</div>
                                                            <div class="fs-5 fw-bold text-dark"><?= (int)$prog['total_semesters'] ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3 col-6">
                                                        <div class="p-3 bg-light rounded text-center">
                                                            <div class="text-muted small">Enrolled Students</div>
                                                            <div class="fs-5 fw-bold text-dark"><?= (int)$prog['total_students'] ?></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <h6 class="fw-bold mb-2">Configured Semesters</h6>
                                                <?php $curSems = $programSemesters[$prog['id']] ?? []; ?>
                                                <?php if (empty($curSems)): ?>
                                                    <div class="alert alert-light border small text-muted">
                                                        No semesters configured for this program yet. 
                                                        <a href="semesters.php?program=<?= (int)$prog['id'] ?>" class="text-primary fw-semibold">Add Semesters</a>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="table-responsive border rounded mb-3">
                                                        <table class="table table-sm table-striped mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>Semester Name</th>
                                                                    <th>Order Number</th>
                                                                    <th>Status</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($curSems as $idxS => $sRow): ?>
                                                                    <tr>
                                                                        <td><?= $idxS + 1 ?></td>
                                                                        <td class="fw-semibold"><?= htmlspecialchars($sRow['semester_name']) ?></td>
                                                                        <td>Semester #<?= (int)$sRow['semester_number'] ?></td>
                                                                        <td>
                                                                            <?php if ($sRow['status'] === 'active'): ?>
                                                                                <span class="badge bg-success-subtle text-success">Active</span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="small text-muted">
                                                    <strong>Record Created:</strong> <?= date('F d, Y \a\t h:i A', strtotime($prog['created_at'])) ?>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <a href="semesters.php?program=<?= (int)$prog['id'] ?>" class="btn btn-primary">
                                                    <i class="bi bi-calendar3 me-1"></i>Manage Semesters
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Program Modal -->
                                <div class="modal fade" id="editProgramModal<?= (int)$prog['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="programs.php" method="post">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="program_id" value="<?= (int)$prog['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Program
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Program Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="program_name"
                                                               value="<?= htmlspecialchars($prog['program_name']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Program Code <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control text-uppercase" name="program_code"
                                                               value="<?= htmlspecialchars($prog['program_code']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Status</label>
                                                        <select class="form-select" name="status">
                                                            <option value="active" <?= ($prog['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                                            <option value="inactive" <?= ($prog['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                                        </select>
                                                        <div class="form-text">Deactivating hides the program from new registrations without deleting historical records.</div>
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

        <!-- Add Program Modal -->
        <div class="modal fade" id="addProgramModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="programs.php" method="post">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">
                                <i class="bi bi-mortarboard-fill me-2 text-primary"></i>Add Academic Program
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Program Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="program_name" placeholder="e.g. BS Computer Science" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Program Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="program_code" placeholder="e.g. BSCS" required>
                                <div class="form-text">Must be unique (e.g. BSCS, BSURDU, BSMATH, AD, ADS).</div>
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
                            <button type="submit" class="btn btn-primary">Create Program</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
