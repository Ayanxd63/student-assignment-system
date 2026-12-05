<?php
/**
 * ============================================================
 * profile.php — Teacher Profile
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY:
 *  - requireRole(ROLE_TEACHER) — teacher-only page.
 *  - Data is always fetched using getUserId() — only the
 *    logged-in teacher can see or edit their own profile.
 *  - Role, user ID, and employee ID are NOT editable.
 *  - CSRF token is used for form POST protection.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$pageTitle   = 'My Profile';
$currentPage = 'profile';

$currentUserId = getUserId();
$teacherData   = null;
$errors        = [];
$successMsg    = '';

// ─── Handle Profile Edit POST ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        setFlash('error', 'Security token expired. Please refresh the page and try again.');
        redirect('profile.php');
    }

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone']    ?? '');

        // Server-side validation
        if (empty($fullName)) {
            $errors[] = 'Full name is required.';
        } elseif (strlen($fullName) < 3 || strlen($fullName) > 100) {
            $errors[] = 'Full name must be between 3 and 100 characters.';
        }

        if (!empty($phone) && !preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number (7–20 characters, digits only).';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?, phone = ?, updated_at = NOW()
                    WHERE id = ? AND role = 'teacher'
                ");
                $stmt->execute([$fullName, ($phone !== '' ? $phone : null), $currentUserId]);

                // Update session name so topbar reflects the change immediately
                $_SESSION['full_name'] = $fullName;

                setFlash('success', 'Profile updated successfully.');
                redirect('profile.php');
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// ─── Fetch Teacher Profile from DB ───────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at, u.updated_at,
               t.id          AS teacher_id,
               t.employee_id,
               t.department,
               t.status      AS teacher_status
        FROM users u
        LEFT JOIN teachers t ON u.id = t.user_id
        WHERE u.id = ?
          AND u.role = 'teacher'
        LIMIT 1
    ");
    $stmt->execute([$currentUserId]);
    $teacherData = $stmt->fetch();
} catch (PDOException $e) {
    setFlash('error', 'Error loading profile: ' . $e->getMessage());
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
                        <li class="breadcrumb-item active">My Profile</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">My Profile</h3>
                <small class="text-muted">View and update your personal information</small>
            </div>
        </div>

        <!-- Validation Errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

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

        <?php if ($teacherData): ?>
        <div class="row g-4">

            <!-- Left: Profile Card -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 text-center p-4 bg-white h-100">
                    <div class="teacher-profile-avatar mx-auto">
                        <?= strtoupper(substr($teacherData['full_name'], 0, 1)) ?>
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($teacherData['full_name']) ?></h5>
                    <div class="teacher-role-badge">Faculty Member</div>
                    <p class="text-muted small mb-3">Government Degree College Totakan</p>

                    <div class="text-start">
                        <!-- Email -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-envelope"></i></div>
                            <div>
                                <div class="pi-label">Email</div>
                                <div class="pi-value"><?= htmlspecialchars($teacherData['email']) ?></div>
                            </div>
                        </div>
                        <!-- Phone -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-telephone"></i></div>
                            <div>
                                <div class="pi-label">Phone</div>
                                <div class="pi-value"><?= htmlspecialchars($teacherData['phone'] ?? 'Not provided') ?></div>
                            </div>
                        </div>
                        <!-- Employee ID -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-person-badge"></i></div>
                            <div>
                                <div class="pi-label">Employee ID</div>
                                <div class="pi-value fw-bold font-monospace">
                                    <?= htmlspecialchars($teacherData['employee_id'] ?? 'N/A') ?>
                                </div>
                            </div>
                        </div>
                        <!-- Department -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-building"></i></div>
                            <div>
                                <div class="pi-label">Department</div>
                                <div class="pi-value"><?= htmlspecialchars($teacherData['department'] ?? 'General') ?></div>
                            </div>
                        </div>
                        <!-- Account Status -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-shield-check"></i></div>
                            <div>
                                <div class="pi-label">Account Status</div>
                                <div class="pi-value">
                                    <?php if ($teacherData['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            <?= ucfirst(htmlspecialchars($teacherData['status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <!-- Member Since -->
                        <div class="profile-info-row">
                            <div class="pi-icon"><i class="bi bi-calendar-check"></i></div>
                            <div>
                                <div class="pi-label">Member Since</div>
                                <div class="pi-value"><?= date('d F Y', strtotime($teacherData['created_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Editable Details + Read-only Security Info -->
            <div class="col-lg-8">

                <!-- Editable Profile Form -->
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="admin-card-title">
                            <i class="bi bi-pencil-square" style="color:#7c3aed;"></i>
                            Edit Profile Information
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="profile.php" id="profileEditForm">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                            <div class="row g-3">
                                <!-- Editable: Full Name -->
                                <div class="col-sm-6">
                                    <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="full_name" name="full_name" class="form-control"
                                           value="<?= htmlspecialchars($teacherData['full_name']) ?>"
                                           maxlength="100" required>
                                    <div class="form-text">Your official name as registered with the college.</div>
                                </div>

                                <!-- Editable: Phone -->
                                <div class="col-sm-6">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control"
                                           value="<?= htmlspecialchars($teacherData['phone'] ?? '') ?>"
                                           maxlength="20" placeholder="e.g. 0300-1234567">
                                    <div class="form-text">Optional. Used for administrative contact.</div>
                                </div>

                                <!-- READ-ONLY: Email -->
                                <div class="col-sm-6">
                                    <label class="form-label text-muted">Email Address <small class="ms-1 badge bg-secondary-subtle text-secondary">Read-only</small></label>
                                    <input type="text" class="form-control bg-light text-muted"
                                           value="<?= htmlspecialchars($teacherData['email']) ?>" readonly>
                                    <div class="form-text">Contact admin to change your login email.</div>
                                </div>

                                <!-- READ-ONLY: Employee ID -->
                                <div class="col-sm-6">
                                    <label class="form-label text-muted">Employee ID <small class="ms-1 badge bg-secondary-subtle text-secondary">Read-only</small></label>
                                    <input type="text" class="form-control bg-light font-monospace fw-bold text-muted"
                                           value="<?= htmlspecialchars($teacherData['employee_id'] ?? 'N/A') ?>" readonly>
                                    <div class="form-text">Assigned by administration. Contact admin to change.</div>
                                </div>

                                <!-- READ-ONLY: Role -->
                                <div class="col-sm-6">
                                    <label class="form-label text-muted">System Role <small class="ms-1 badge bg-secondary-subtle text-secondary">Read-only</small></label>
                                    <input type="text" class="form-control bg-light text-capitalize fw-bold text-muted"
                                           value="<?= htmlspecialchars($teacherData['role']) ?>" readonly>
                                </div>

                                <!-- READ-ONLY: Status -->
                                <div class="col-sm-6">
                                    <label class="form-label text-muted">Account Status <small class="ms-1 badge bg-secondary-subtle text-secondary">Read-only</small></label>
                                    <input type="text" class="form-control bg-light text-capitalize text-muted"
                                           value="<?= htmlspecialchars($teacherData['status']) ?>" readonly>
                                </div>
                            </div>

                            <div class="alert alert-light border small text-muted mt-4 mb-3">
                                <i class="bi bi-info-circle text-primary me-2"></i>
                                Only your <strong>Full Name</strong> and <strong>Phone</strong> can be edited directly.
                                For changes to your email, employee ID, or role, please contact the system administrator.
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Save Changes
                                </button>
                                <a href="profile.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Read-only Security Info Card -->
                <div class="card border-0 shadow-sm rounded-3 bg-white">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock-fill" style="color:#7c3aed;"></i>
                            Account Security Information
                        </h6>
                        <div class="row g-3 small text-muted">
                            <div class="col-sm-6">
                                <span class="d-block fw-semibold text-dark mb-1">Account Created</span>
                                <?= date('d F Y, h:i A', strtotime($teacherData['created_at'])) ?>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block fw-semibold text-dark mb-1">Last Updated</span>
                                <?= date('d F Y, h:i A', strtotime($teacherData['updated_at'])) ?>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block fw-semibold text-dark mb-1">User ID</span>
                                <span class="font-monospace">#<?= (int)$teacherData['id'] ?></span>
                            </div>
                            <div class="col-sm-6">
                                <span class="d-block fw-semibold text-dark mb-1">Teacher Record ID</span>
                                <span class="font-monospace">#<?= (int)$teacherData['teacher_id'] ?></span>
                            </div>
                        </div>
                        <hr class="my-3">
                        <p class="small text-muted mb-0">
                            <i class="bi bi-lock-fill text-warning me-1"></i>
                            Your password, role, and system identifiers are managed by the system administrator.
                            To request a password change, please contact the admin office.
                        </p>
                    </div>
                </div>

            </div>
        </div><!-- /.row -->

        <?php else: ?>
            <!-- Teacher record not found -->
            <div class="teacher-empty-state">
                <div class="empty-icon mx-auto">
                    <i class="bi bi-person-x"></i>
                </div>
                <h5>Profile Not Found</h5>
                <p>Your teacher profile could not be loaded. This may mean your teacher record has not been created yet. Please contact the administrator.</p>
                <a href="dashboard.php" class="btn btn-outline-secondary mt-3">
                    <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
        <?php endif; ?>

    </main>

    <?php include 'includes/teacher_footer.php'; ?>

</div><!-- /.admin-main -->
