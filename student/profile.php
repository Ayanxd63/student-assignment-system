<?php
/**
 * ============================================================
 * profile.php — Student Academic Profile & Personal Settings
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY & PERMISSIONS:
 *  - Enforces requireRole(ROLE_STUDENT).
 *  - Resolves profile via authenticated user session (getUserId()).
 *  - Students may ONLY update their Full Name and Phone number.
 *  - Academic fields (Roll Number, Program, Semester, Admission Year,
 *    Role, Account Status) are strictly IMMUTABLE and cannot be altered.
 *  - Uses PDO prepared statements and CSRF token protection.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$pageTitle   = 'My Profile';
$currentPage = 'profile';

$userId = getUserId();
$errors = [];

// ─── Fetch Current Student Data ──────────────────────────────
$studentData = null;
try {
    $stmt = $pdo->prepare("
        SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.role, u.status AS user_status, u.created_at AS account_created,
               s.id AS student_id, s.roll_number, s.admission_year, s.status AS student_status,
               p.id AS program_id, p.program_name, p.program_code,
               sem.id AS semester_id, sem.semester_name, sem.semester_number
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN programs p ON s.program_id = p.id
        LEFT JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentData = $stmt->fetch();

    if (!$studentData) {
        setFlash('error', 'Student profile record could not be loaded.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error: ' . $e->getMessage());
    redirect('dashboard.php');
}

$studentRollNo = $studentData['roll_number'] ?? '';

// ─── Handle Profile Update Form Submission ────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    // 1. Verify CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Security validation failed (invalid CSRF token). Please try again.';
    }

    // 2. Retrieve & Sanitize Editable Fields Only
    $fullName = trim($_POST['full_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');

    // 3. Validation
    if (empty($fullName)) {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }

    if (!empty($phone) && mb_strlen($phone) > 20) {
        $errors[] = 'Phone number cannot exceed 20 characters.';
    }

    // 4. Update Database (ONLY users table full_name and phone)
    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, updated_at = NOW() 
                WHERE id = ? AND role = 'student'
            ");
            $phoneVal = !empty($phone) ? $phone : null;
            $updateStmt->execute([$fullName, $phoneVal, $userId]);

            // Synchronize active session user name
            $_SESSION['full_name'] = $fullName;

            setFlash('success', 'Your personal profile has been successfully updated.');
            redirect('profile.php');
        } catch (PDOException $e) {
            $errors[] = 'Failed to update profile: ' . $e->getMessage();
        }
    }
}

// Include layout headers
include 'includes/student_header.php';
include 'includes/student_sidebar.php';
?>

<!-- ── Main Content Area ──────────────────────────────────────── -->
<div class="admin-main">

    <?php include 'includes/student_topbar.php'; ?>

    <main class="admin-content p-3 p-md-4">

        <!-- Breadcrumb / Header Title -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-person-badge text-emerald me-2"></i>My Student Profile
                </h4>
                <p class="text-muted small mb-0">
                    View your academic enrolment details and manage your personal contact information.
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Profile</li>
                </ol>
            </nav>
        </div>

        <!-- Flash Messages -->
        <?php if ($flashSuccess = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><?= htmlspecialchars($flashSuccess) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashError = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><?= htmlspecialchars($flashError) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    <strong>Please correct the following errors:</strong>
                </div>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- Left Column: Student Summary Card -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 text-center p-4">
                    <div class="mx-auto mb-3">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold bg-emerald shadow"
                             style="width: 88px; height: 88px; font-size: 2.2rem; margin: 0 auto;">
                            <?= strtoupper(substr($studentData['full_name'], 0, 1)) ?>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($studentData['full_name']) ?></h5>
                    <div class="text-muted small mb-2"><?= htmlspecialchars($studentData['email']) ?></div>

                    <div class="d-flex justify-content-center gap-2 mb-3">
                        <span class="badge bg-emerald text-white px-3 py-1">
                            <i class="bi bi-mortarboard me-1"></i>Student
                        </span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 text-capitalize">
                            <?= htmlspecialchars($studentData['student_status'] ?? 'Active') ?>
                        </span>
                    </div>

                    <hr class="my-3 text-muted">

                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">College:</span>
                            <span class="fw-semibold text-dark text-end">GDC Totakan</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Roll Number:</span>
                            <span class="fw-bold text-emerald"><?= htmlspecialchars($studentData['roll_number'] ?? 'N/A') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Degree Program:</span>
                            <span class="fw-semibold text-dark text-end"><?= htmlspecialchars($studentData['program_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Current Semester:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($studentData['semester_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Admission Year:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($studentData['admission_year'] ?? 'N/A') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Enrolled Since:</span>
                            <span class="text-muted"><?= date('M d, Y', strtotime($studentData['account_created'])) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Administrative Notice Box -->
                <div class="notice-card mt-3">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-shield-lock-fill text-emerald fs-4"></i>
                        <div class="small">
                            <strong class="d-block text-dark mb-1">Academic Records Protection</strong>
                            To protect college accreditation and grading integrity, changes to your <strong>Roll Number</strong>,
                            <strong>Program</strong>, or <strong>Semester</strong> must be processed directly through the college administration office.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Profile Form -->
            <div class="col-lg-8">

                <!-- Editable Personal Information Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-person-lines-fill text-emerald fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark">Personal Information</h5>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="profile.php" class="needs-validation">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                            <div class="row g-3">
                                <!-- Full Name (Editable) -->
                                <div class="col-md-6">
                                    <label for="fullName" class="form-label fw-semibold text-dark">
                                        Full Name <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">
                                            <i class="bi bi-person"></i>
                                        </span>
                                        <input type="text"
                                               class="form-control"
                                               id="fullName"
                                               name="full_name"
                                               value="<?= htmlspecialchars($_POST['full_name'] ?? $studentData['full_name']) ?>"
                                               required
                                               minlength="3"
                                               maxlength="100">
                                    </div>
                                    <div class="form-text">Your official name as registered with the college.</div>
                                </div>

                                <!-- Phone Number (Editable) -->
                                <div class="col-md-6">
                                    <label for="phone" class="form-label fw-semibold text-dark">
                                        Phone Number
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">
                                            <i class="bi bi-telephone"></i>
                                        </span>
                                        <input type="text"
                                               class="form-control"
                                               id="phone"
                                               name="phone"
                                               value="<?= htmlspecialchars($_POST['phone'] ?? ($studentData['phone'] ?? '')) ?>"
                                               placeholder="e.g. 0300-1234567"
                                               maxlength="20">
                                    </div>
                                    <div class="form-text">Active contact number for urgent academic alerts.</div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" name="update_profile" class="btn btn-success px-4 d-inline-flex align-items-center gap-2" style="background:#059669; border-color:#059669;">
                                    <i class="bi bi-check2-circle fs-5"></i>
                                    <span>Save Profile Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Academic Credentials & Institution Enrollment (Read-Only) -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-mortarboard-fill text-emerald fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark">Academic &amp; Institutional Record</h5>
                        </div>
                        <span class="badge bg-light text-muted border">
                            <i class="bi bi-lock-fill me-1"></i>Protected By Admin
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3">

                            <!-- Roll Number (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    College Roll Number
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-card-text"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control"
                                           value="<?= htmlspecialchars($studentData['roll_number'] ?? 'N/A') ?>"
                                           readonly>
                                </div>
                                <div class="form-text text-muted">Assigned uniquely upon college registration.</div>
                            </div>

                            <!-- Login Email (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    Institutional Email
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input type="email"
                                           class="form-control"
                                           value="<?= htmlspecialchars($studentData['email']) ?>"
                                           readonly>
                                </div>
                                <div class="form-text text-muted">Used for authentication and notifications.</div>
                            </div>

                            <!-- Degree Program (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    Enrolled Program
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-book"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control"
                                           value="<?= htmlspecialchars($studentData['program_name'] ?? 'N/A') ?> (<?= htmlspecialchars($studentData['program_code'] ?? '') ?>)"
                                           readonly>
                                </div>
                            </div>

                            <!-- Current Semester (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    Current Semester
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-calendar3"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control"
                                           value="<?= htmlspecialchars($studentData['semester_name'] ?? 'N/A') ?>"
                                           readonly>
                                </div>
                            </div>

                            <!-- Admission Year (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    Admission Year / Batch
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-clock-history"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control"
                                           value="<?= htmlspecialchars($studentData['admission_year'] ?? 'N/A') ?>"
                                           readonly>
                                </div>
                            </div>

                            <!-- Account Status (Locked) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">
                                    Enrollment Status
                                    <i class="bi bi-lock text-muted ms-1" title="Protected field"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">
                                        <i class="bi bi-patch-check"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control text-capitalize"
                                           value="<?= htmlspecialchars($studentData['student_status'] ?? 'Active') ?>"
                                           readonly>
                                </div>
                            </div>

                        </div><!-- /.row -->
                    </div>
                </div>

            </div><!-- /.col-lg-8 -->

        </div><!-- /.row -->

    </main>

<?php include 'includes/student_footer.php'; ?>
