<?php
/**
 * ============================================================
 * settings.php — College & System Configuration
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'System Settings';
$currentPage = 'settings';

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
                        <li class="breadcrumb-item active">Settings</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">System &amp; College Configuration</h3>
                <small class="text-muted">Environment settings, college identity, and institutional parameters</small>
            </div>
        </div>

        <div class="row g-4">
            <!-- College Information -->
            <div class="col-lg-6">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-bank2 text-primary"></i>
                            Institution Profile
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">College Name</label>
                            <input type="text" class="form-control bg-light" value="Government Degree College Totakan" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">System Title</label>
                            <input type="text" class="form-control bg-light" value="Student Assignment Submission System" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-semibold">Designated Project Administrators</label>
                            <ul class="list-group list-group-flush border rounded-3 p-2 small">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>1. <strong>Ibad Ullah</strong></span>
                                    <span class="badge bg-danger">Administrator</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>2. <strong>Muhammad Ilyas</strong></span>
                                    <span class="badge bg-danger">Administrator</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>3. <strong>Haroon Rashid</strong></span>
                                    <span class="badge bg-danger">Administrator</span>
                                </li>
                            </ul>
                        </div>
                        <div class="mb-0">
                            <label class="form-label text-muted small fw-semibold">Supported Degree Streams</label>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-primary">BS Computer Science</span>
                                <span class="badge bg-secondary">BS Urdu</span>
                                <span class="badge bg-info text-white">BS Mathematics</span>
                                <span class="badge bg-success">Associate Degree (AD)</span>
                                <span class="badge bg-warning text-dark">Associate Degree in Science (ADS)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Environment & Server Parameters -->
            <div class="col-lg-6">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-hdd-network text-primary"></i>
                            Server &amp; Environment
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Database Engine:</span>
                                <span class="fw-semibold">MySQL via PDO (Prepared Statements)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Database Name:</span>
                                <span class="fw-semibold font-monospace"><?= DB_NAME ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Database Host:</span>
                                <span class="fw-semibold font-monospace"><?= DB_HOST ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Character Collation:</span>
                                <span class="fw-semibold font-monospace"><?= DB_CHARSET ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Security Architecture:</span>
                                <span class="badge bg-success-subtle text-success">CSRF + Password Hashing (bcrypt)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Assignment Upload Directory:</span>
                                <span class="font-monospace">uploads/assignments/</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
