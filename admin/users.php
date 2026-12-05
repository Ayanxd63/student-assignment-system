<?php
/**
 * ============================================================
 * users.php — System User Account Management
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'User Management';
$currentPage = 'users';

$currentLoggedInUserId = getUserId();

// ─── Handle POST Actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired or invalid. Please try again.');
        redirect('users.php');
    }

    // Toggle User Status (Activate / Deactivate)
    if ($action === 'toggle_status') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);

        // Security check: Administrator cannot deactivate their own active account!
        if ($targetUserId === $currentLoggedInUserId) {
            setFlash('error', 'Security Alert: You cannot deactivate your own logged-in administrator account.');
            redirect('users.php');
        }

        if ($targetUserId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT id, full_name, role, status FROM users WHERE id = ?");
                $stmt->execute([$targetUserId]);
                $user = $stmt->fetch();

                if ($user) {
                    $newStatus = ($user['status'] === 'active') ? 'inactive' : 'active';
                    $update = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $update->execute([$newStatus, $targetUserId]);

                    // Also synchronize role tables if teacher or student
                    if ($user['role'] === 'teacher') {
                        $pdo->prepare("UPDATE teachers SET status = ? WHERE user_id = ?")->execute([$newStatus, $targetUserId]);
                    } elseif ($user['role'] === 'student') {
                        $pdo->prepare("UPDATE students SET status = ? WHERE user_id = ?")->execute([$newStatus, $targetUserId]);
                    }

                    setFlash('success', "Account for '{$user['full_name']}' is now {$newStatus}.");
                }
            } catch (PDOException $e) {
                setFlash('error', 'Database error updating user status: ' . $e->getMessage());
            }
        }
        redirect('users.php');
    }
}

// ─── Search & Role Filtering ─────────────────────────────────
$search     = trim($_GET['search'] ?? '');
$filterRole = trim($_GET['role'] ?? '');
$filterStat = trim($_GET['status'] ?? '');

$users = [];
try {
    $sql = "SELECT id, full_name, email, phone, role, status, created_at FROM users WHERE 1=1 ";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?) ";
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if (!empty($filterRole) && in_array($filterRole, ['admin', 'teacher', 'student'])) {
        $sql .= " AND role = ? ";
        $params[] = $filterRole;
    }

    if (!empty($filterStat) && in_array($filterStat, ['active', 'inactive', 'suspended'])) {
        $sql .= " AND status = ? ";
        $params[] = $filterStat;
    }

    $sql .= " ORDER BY FIELD(role, 'admin', 'teacher', 'student'), full_name ASC ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'Error fetching user directory: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">Users</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">System User Accounts</h3>
                <small class="text-muted">Master user management for Administrators, Teachers, and Students</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-shield-lock me-1 text-primary"></i>Total Accounts: <?= count($users) ?>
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
            <form action="users.php" method="get" class="row g-2 align-items-center">
                <div class="col-md-5 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search by full name, email, phone..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-3 col-sm-3">
                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        <option value="admin" <?= ($filterRole === 'admin') ? 'selected' : '' ?>>Administrators</option>
                        <option value="teacher" <?= ($filterRole === 'teacher') ? 'selected' : '' ?>>Teachers</option>
                        <option value="student" <?= ($filterRole === 'student') ? 'selected' : '' ?>>Students</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($filterStat === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($filterStat === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <?php if (!empty($search) || !empty($filterRole) || !empty($filterStat)): ?>
                        <a href="users.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Users Table Card -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">
                    <i class="bi bi-people text-primary"></i>
                    All Registered Accounts (<?= count($users) ?>)
                </h6>
                <small class="text-muted">Master Authentication Directory</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Registered Date</th>
                            <th class="text-end" style="min-width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No user accounts found matching your query.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $index => $u): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                            <span><?= htmlspecialchars($u['full_name']) ?></span>
                                            <?php if ((int)$u['id'] === $currentLoggedInUserId): ?>
                                                <span class="badge bg-secondary-subtle text-dark" style="font-size: 0.68rem;">You</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($u['phone'])): ?>
                                            <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($u['phone']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-monospace small">
                                        <?= htmlspecialchars($u['email']) ?>
                                    </td>
                                    <td>
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <span class="badge bg-danger text-uppercase px-2 py-1">
                                                <i class="bi bi-shield-fill me-1"></i>Admin
                                            </span>
                                        <?php elseif ($u['role'] === 'teacher'): ?>
                                            <span class="badge bg-purple text-white text-uppercase px-2 py-1" style="background:#7c3aed;">
                                                <i class="bi bi-easel2-fill me-1"></i>Teacher
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-subtle text-primary text-uppercase px-2 py-1">
                                                <i class="bi bi-person-workspace me-1"></i>Student
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($u['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i>Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d M Y, h:i A', strtotime($u['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- View Details Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#userModal<?= (int)$u['id'] ?>"
                                                title="View User Details">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <?php if ((int)$u['id'] !== $currentLoggedInUserId): ?>
                                            <!-- Status Toggle Form -->
                                            <form action="users.php" method="post" class="d-inline"
                                                  onsubmit="return confirm('Change status for user <?= htmlspecialchars($u['full_name']) ?>?');">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                <?php if ($u['status'] === 'active'): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Account">
                                                        <i class="bi bi-pause-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                                                        <i class="bi bi-play-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border py-1 px-2" title="Cannot deactivate current session">
                                                Active
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- User Details Modal -->
                                <div class="modal fade" id="userModal<?= (int)$u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="bi bi-person-lines-fill text-primary me-2"></i>Account Details
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="text-center mb-3">
                                                    <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold mb-2"
                                                         style="width: 60px; height: 60px; font-size: 1.5rem;">
                                                        <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                                    </div>
                                                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($u['full_name']) ?></h5>
                                                    <span class="badge bg-secondary-subtle text-dark text-uppercase mt-1"><?= htmlspecialchars($u['role']) ?></span>
                                                </div>

                                                <ul class="list-group list-group-flush small">
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">User ID:</span>
                                                        <span class="fw-semibold font-monospace">#<?= (int)$u['id'] ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Email Address:</span>
                                                        <span class="fw-semibold font-monospace"><?= htmlspecialchars($u['email']) ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Phone Number:</span>
                                                        <span class="fw-semibold"><?= htmlspecialchars($u['phone'] ?? 'None recorded') ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Account Role:</span>
                                                        <span class="fw-semibold text-uppercase"><?= htmlspecialchars($u['role']) ?></span>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Account Status:</span>
                                                        <?php if ($u['status'] === 'active'): ?>
                                                            <span class="badge bg-success-subtle text-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($u['status']) ?></span>
                                                        <?php endif; ?>
                                                    </li>
                                                    <li class="list-group-item d-flex justify-content-between px-0">
                                                        <span class="text-muted">Created Timestamp:</span>
                                                        <span class="fw-semibold"><?= date('F d, Y h:i:s A', strtotime($u['created_at'])) ?></span>
                                                    </li>
                                                </ul>

                                                <div class="alert alert-light border small text-muted mt-3 mb-0">
                                                    <i class="bi bi-shield-check me-1 text-primary"></i>
                                                    Role modifications are restricted by system policy to preserve administrator and academic integrity.
                                                </div>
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

    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
