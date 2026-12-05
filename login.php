<?php
/**
 * ============================================================
 * login.php — Login Page
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This page handles user authentication with CSRF protection,
 * PDO prepared statements, and bcrypt password verification.
 */

// Load auth helpers (starts session if needed)
require_once 'includes/auth.php';

// If the user is already logged in, redirect them to their respective dashboard
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === ROLE_ADMIN) {
        redirect('admin/dashboard.php');
    } elseif ($role === ROLE_TEACHER) {
        redirect('teacher/dashboard.php');
    } elseif ($role === ROLE_STUDENT) {
        redirect('student/dashboard.php');
    } else {
        redirect('index.php');
    }
}

// Handle Login Form Submission
$loginError = '';
$loginIdentity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    // 1. CSRF token check
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($submittedToken)) {
        $loginError = 'Security token expired or invalid. Please refresh the page and try again.';
    } else {
        require_once 'config/database.php';
        $loginIdentity = trim($_POST['login_identity'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($loginIdentity) || empty($password)) {
            $loginError = 'Please enter both your email address (or username) and password.';
        } else {
            try {
                // Find user by email (case-insensitive) or full_name
                $emailSearch = strtolower($loginIdentity);
                $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? OR full_name = ? LIMIT 1");
                $stmt->execute([$emailSearch, $loginIdentity]);
                $user = $stmt->fetch();

                // Verify password hash
                if ($user && password_verify($password, $user['password'])) {
                    // Check account status
                    if ($user['status'] !== 'active') {
                        $loginError = 'Your account status is currently "' . htmlspecialchars($user['status']) . '". Please contact an administrator.';
                    } else {
                        // Password correct & account active — regenerate session ID to prevent session fixation
                        session_regenerate_id(true);
                        $_SESSION['user_id']   = (int)$user['id'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['email']     = $user['email'];
                        $_SESSION['role']      = $user['role'];

                        // Set flash welcome message for the dashboard
                        setFlash('success', 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!');

                        // Role-based redirection to the appropriate portal
                        if ($user['role'] === ROLE_ADMIN) {
                            redirect('admin/dashboard.php');
                        } elseif ($user['role'] === ROLE_TEACHER) {
                            redirect('teacher/dashboard.php');
                        } elseif ($user['role'] === ROLE_STUDENT) {
                            redirect('student/dashboard.php');
                        } else {
                            redirect('index.php');
                        }
                    }
                } else {
                    // Generic error message prevents username/email enumeration
                    $loginError = 'Invalid email/username or password.';
                }
            } catch (PDOException $e) {
                $loginError = 'Database error during sign in. Please try again.';
                error_log('Login PDO error: ' . $e->getMessage());
            }
        }
    }
}

// Retrieve any flash messages passed from registration or logout
$flashSuccess = getFlash('success');
$flashError   = getFlash('error');

// Set the browser tab title
$pageTitle = 'Login';

// Generate CSRF token for the form
$csrfToken = csrf_token();

// Include the reusable HTML head section
include 'includes/header.php';

// Include the navigation bar
include 'includes/navbar.php';
?>

<!-- ── LOGIN FORM ────────────────────────────────────────────── -->
<main>
    <div class="auth-wrapper">
        <div class="auth-card">

            <!-- Card Header with College Branding -->
            <div class="auth-header">
                <div class="auth-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <span class="badge bg-primary-subtle text-primary px-3 py-1 rounded-pill mb-2 fw-semibold">
                    GDC Totakan
                </span>
                <h2>Sign In</h2>
                <p class="auth-subtitle">Student Assignment Submission System</p>
            </div>

            <!-- ─ Flash / Error Messages ─ -->
            <?php if (!empty($loginError)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= htmlspecialchars($loginError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashError)): ?>
                <div class="alert alert-danger alert-dismissible fade show auto-dismiss" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= htmlspecialchars($flashError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashSuccess)): ?>
                <div class="alert alert-success alert-dismissible fade show auto-dismiss" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($flashSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- ─ Login Form ─ -->
            <form action="login.php" method="post" novalidate>

                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <!-- Email / Username Field -->
                <div class="mb-3">
                    <label for="login_identity" class="form-label">
                        Email Address or Username
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person-fill"></i>
                        </span>
                        <input type="text"
                                class="form-control"
                                id="login_identity"
                                name="login_identity"
                                placeholder="e.g. you@gdctotakan.edu.pk or Full Name"
                                value="<?= htmlspecialchars($loginIdentity) ?>"
                                autocomplete="username"
                                required>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="mb-3">
                    <label for="password" class="form-label">
                        Password
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required>
                        <!-- Toggle show/hide password -->
                        <button class="btn btn-outline-secondary"
                                type="button"
                                data-toggle="password"
                                data-target="#password"
                                aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me + Forgot Password row -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                               id="rememberMe" name="remember_me">
                        <label class="form-check-label" for="rememberMe"
                               style="font-size:.88rem;">
                            Remember me
                        </label>
                    </div>
                    <span class="text-muted" style="font-size:.85rem;">
                        <i class="bi bi-shield-lock me-1"></i>Secure Portal
                    </span>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="login_submit" class="btn btn-primary btn-auth">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>

            </form>

            <!-- Link to Register -->
            <div class="form-divider">or</div>
            <div class="text-center">
                <p class="mb-0" style="font-size:.9rem;">
                    Don't have an account?
                    <a href="register.php" class="fw-semibold text-primary">Create one here</a>
                </p>
            </div>

        </div><!-- /.auth-card -->
    </div><!-- /.auth-wrapper -->
</main>

<?php
// Load the reusable footer
include 'includes/footer.php';
?>
