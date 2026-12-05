<?php
/**
 * ============================================================
 * profile.php — Administrator Profile
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'Administrator Profile';
$currentPage = 'profile';

$currentUserId = getUserId();
$adminUser = null;

try {
    $stmt = $pdo->prepare("SELECT id, full_name, email, phone, role, status, created_at, updated_at FROM users WHERE id = ?");
    $stmt->execute([$currentUserId]);
    $adminUser = $stmt->fetch();
} catch (PDOException $e) {
    setFlash('error', 'Error loading administrator profile: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">Profile</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Administrator Profile</h3>
                <small class="text-muted">Account information and administrative permissions</small>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 text-center p-4 bg-white h-100">
                    <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center fw-bold mx-auto mb-3 shadow"
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <?= strtoupper(substr($adminUser['full_name'] ?? getUserName(), 0, 1)) ?>
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($adminUser['full_name'] ?? getUserName()) ?></h5>
                    <span class="badge bg-danger text-uppercase px-3 py-1 mb-3 align-self-center">System Administrator</span>
                    <p class="text-muted small mb-0">Government Degree College Totakan</p>
                    <hr class="my-3">
                    <div class="text-start small">
                        <div class="text-muted mb-1"><i class="bi bi-envelope me-2 text-primary"></i><?= htmlspecialchars($adminUser['email'] ?? getUserEmail()) ?></div>
                        <div class="text-muted mb-1"><i class="bi bi-shield-check me-2 text-success"></i>Full Admin Rights</div>
                        <div class="text-muted"><i class="bi bi-clock me-2 text-info"></i>Active Session</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-person-lines-fill text-primary"></i>
                            Account Details
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Full Name</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($adminUser['full_name'] ?? getUserName()) ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Email Address</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($adminUser['email'] ?? getUserEmail()) ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Contact Phone</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($adminUser['phone'] ?? 'None recorded') ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Assigned System Role</label>
                                <input type="text" class="form-control bg-light text-uppercase fw-bold text-danger" value="<?= htmlspecialchars($adminUser['role'] ?? 'admin') ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Account Status</label>
                                <input type="text" class="form-control bg-light text-capitalize" value="<?= htmlspecialchars($adminUser['status'] ?? 'active') ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Created Date</label>
                                <input type="text" class="form-control bg-light" value="<?= date('d F Y, h:i A', strtotime($adminUser['created_at'] ?? 'now')) ?>" readonly>
                            </div>
                        </div>

                        <div class="alert alert-light border small text-muted mt-4 mb-0">
                            <i class="bi bi-shield-lock-fill text-primary me-2"></i>
                            <strong>FYP Administrator Notice:</strong> All three administrators (Ibad Ullah, Muhammad Ilyas, and Haroon Rashid) share full institutional management privileges across the system.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
