<?php
/**
 * ============================================================
 * teachers.php — Teacher Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';
require_once '../includes/pagination.php';

$pageTitle = 'Manage Teachers';
$currentPage = 'teachers';

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('teachers.php');
    }

    // Toggle Teacher Status (Active / Inactive)
    if ($action === 'toggle_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT full_name, status FROM users WHERE id = ? AND role = 'teacher'");
                $stmt->execute([$userId]);
                $teacher = $stmt->fetch();

                if ($teacher) {
                    $newStatus = ($teacher['status'] === 'active') ? 'inactive' : 'active';

                    // Update user status
                    $stmtUser = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmtUser->execute([$newStatus, $userId]);

                    // Update teacher profile status if row exists
                    $stmtTeach = $pdo->prepare("UPDATE teachers SET status = ? WHERE user_id = ?");
                    $stmtTeach->execute([$newStatus, $userId]);

                    setFlash('success', "Teacher '{$teacher['full_name']}' is now {$newStatus}.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating teacher status: ' . $e->getMessage());
            }
        }
        redirect('teachers.php');
    }
}

// ─── Search & Filter Handling ────────────────────────────────
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

// ─── Pagination ──────────────────────────────────────────────
$perPage       = 15;
$currentPg     = get_page();
$teachers      = [];
$totalTeachers = 0;
$totalPages    = 1;

try {
    $baseWhere = " WHERE u.role = 'teacher'";
    $params    = [];

    if (!empty($search)) {
        $baseWhere .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR t.employee_id LIKE ? OR t.department LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if (!empty($statusFilter) && in_array($statusFilter, ['active', 'inactive', 'suspended'])) {
        $baseWhere .= " AND u.status = ? ";
        $params[] = $statusFilter;
    }

    $baseJoins = "
        FROM users u
        JOIN teachers t ON u.id = t.user_id
    ";

    $countSql  = "SELECT COUNT(DISTINCT u.id) {$baseJoins} {$baseWhere}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalTeachers = (int)$countStmt->fetchColumn();

    $totalPages = $totalTeachers > 0 ? (int)ceil($totalTeachers / $perPage) : 1;
    $currentPg  = max(1, min($currentPg, $totalPages));
    $offset     = ($currentPg - 1) * $perPage;

    $dataSql = "
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.status AS user_status, u.created_at,
               t.id AS teacher_id, t.employee_id, t.department, t.status AS teacher_status,
               COUNT(DISTINCT s.id) AS assigned_subjects,
               COUNT(DISTINCT a.id) AS total_assignments
        {$baseJoins}
        LEFT JOIN subjects s ON t.id = s.teacher_id
        LEFT JOIN assignments a ON t.id = a.teacher_id
        {$baseWhere}
        GROUP BY u.id
        ORDER BY u.full_name ASC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
    ";
    $dataStmt = $pdo->prepare($dataSql);
    $dataStmt->execute($params);
    $teachers = $dataStmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching teachers: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">Teachers</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Teacher Faculty Management</h3>
                <small class="text-muted">Manage instructors, view profile information, and control teaching status</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-person-check me-1 text-primary"></i>Total: <?= $totalTeachers ?> Faculty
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

        <!-- Search & Filter Card -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
            <form action="teachers.php" method="get" class="row g-2 align-items-center">
                <div class="col-md-5 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search by name, email, employee ID..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-3 col-sm-4">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($statusFilter === 'active') ? 'selected' : '' ?>>Active Only</option>
                        <option value="inactive" <?= ($statusFilter === 'inactive') ? 'selected' : '' ?>>Inactive Only</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Search</button>
                    <?php if (!empty($search) || !empty($statusFilter)): ?>
                        <a href="teachers.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Teachers Table Card -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">
                    <i class="bi bi-easel2 text-primary"></i>
                    Registered College Teachers (<?= $totalTeachers ?> total)
                </h6>
                <small class="text-muted">Government Degree College Totakan</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Teacher</th>
                            <th>Employee ID</th>
                            <th>Department</th>
                            <th>Assigned Subjects</th>
                            <th>Status</th>
                            <th>Joined Date</th>
                            <th class="text-end" style="min-width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No teachers found matching your search criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $idx => $t): ?>
                                <?php $rowNum = ($currentPg - 1) * $perPage + $idx + 1; ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $rowNum ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-purple text-white d-flex align-items-center justify-content-center fw-bold"
                                                 style="width: 38px; height: 38px; background: #7c3aed; font-size: 0.85rem;">
                                                <?= strtoupper(substr($t['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($t['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($t['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?= htmlspecialchars($t['employee_id'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary">
                                            <?= htmlspecialchars($t['department'] ?? 'General') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= (int)$t['assigned_subjects'] ?> Subjects
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($t['user_status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d M Y', strtotime($t['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#teacherModal<?= (int)$t['user_id'] ?>"
                                                title="View Teacher Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <!-- Toggle Status -->
                                        <form action="teachers.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Change status for teacher <?= htmlspecialchars($t['full_name']) ?>?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$t['user_id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <?php if ($t['user_status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Teacher">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Teacher">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Teacher Details Modal -->
                                <div class="modal fade" id="teacherModal<?= (int)$t['user_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-person-badge text-primary me-2"></i>Teacher Profile
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="text-center mb-3">
                                                    <div class="rounded-circle text-white d-inline-flex align-items-center justify-content-center fw-bold mb-2"
                                                         style="width: 60px; height: 60px; background: #7c3aed; font-size: 1.5rem;">
                                                        <?= strtoupper(substr($t['full_name'], 0, 1)) ?>
                                                    </div>
                                                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($t['full_name']) ?></h5>
                                                    <small class="text-muted">Faculty &bull; Government Degree College Totakan</small>
                                                </div>

                                                <ul class="list-group list-group-flush small">
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Employee ID:</span>
                                                        <span class="fw-semibold font-monospace"><?= htmlspecialchars($t['employee_id'] ?? 'N/A') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Email Address:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($t['email']) ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Phone Number:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($t['phone'] ?? 'Not provided') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Department:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($t['department'] ?? 'General') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Assigned Subjects:</span>
                                                        <span class="fw-semibold"><?= (int)$t['assigned_subjects'] ?> Subjects</span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Created Assignments:</span>
                                                        <span class="fw-semibold"><?= (int)$t['total_assignments'] ?> Assignments</span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Account Status:</span>
                                                        <?php if ($t['user_status'] === 'active'): ?>
                                                            <span class="badge bg-success-subtle text-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                                        <?php endif; ?>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Registration Date:</span>
                                                        <span class="fw-semibold"><?= date('F d, Y h:i A', strtotime($t['created_at'])) ?></span>
                                                    </li>
                                                </ul>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                            </div>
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
                Showing <?= ($currentPg - 1) * $perPage + 1 ?>–<?= min($currentPg * $perPage, $totalTeachers) ?> of <?= $totalTeachers ?> teachers
            </small>
            <?= render_pagination($currentPg, $totalPages, ['search' => $search, 'status' => $statusFilter]) ?>
        </div>
        <?php endif; ?>

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
