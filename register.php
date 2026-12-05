<?php
/**
 * ============================================================
 * register.php — Registration Page
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * Handles student and teacher registration with:
 *  1. CSRF token validation.
 *  2. Whitelist validation (only 'student' and 'teacher').
 *  3. Email, roll number, and employee ID uniqueness checks.
 *  4. Password hashing with bcrypt (cost 12).
 *  5. Relational integrity with atomic database transactions.
 *  6. Full escaping against XSS.
 */

// Load auth helpers (starts session if needed)
require_once 'includes/auth.php';

// If already logged in, redirect to home
if (isLoggedIn()) {
    redirect('index.php');
}

// Load database connection
require_once 'config/database.php';

// Fetch active programs and semesters for the dynamic dropdowns
$programs = [];
$semesters = [];
try {
    $pStmt = $pdo->query("SELECT id, program_name, program_code FROM programs WHERE status = 'active' ORDER BY id ASC");
    $programs = $pStmt->fetchAll();

    $sStmt = $pdo->query("SELECT id, semester_name, semester_number, program_id FROM semesters WHERE status = 'active' ORDER BY program_id, semester_number ASC");
    $semesters = $sStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching programs/semesters: " . $e->getMessage());
}

// ─── Handle Registration POST ──────────────────────────────────
$errors            = [];
$formFullName      = '';
$formEmail         = '';
$formPhone         = '';
$formRole          = '';
$formRollNumber    = '';
$formProgramId     = '';
$formSemesterId    = '';
$formAdmissionYear = date('Y');
$formEmployeeId    = '';
$formDepartment    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_submit'])) {

    // 1. CSRF Check
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $errors[] = 'Security token expired or invalid. Please refresh the page and try again.';
    } else {
        // 2. Collect & sanitize inputs
        $formFullName      = trim($_POST['full_name'] ?? '');
        $formEmail         = strtolower(trim($_POST['email'] ?? ''));
        $formPhone         = trim($_POST['phone'] ?? '');
        $formRole          = trim($_POST['role'] ?? '');
        $formRollNumber    = strtoupper(trim($_POST['roll_number'] ?? ''));
        $formProgramId     = trim($_POST['program_id'] ?? '');
        $formSemesterId    = trim($_POST['semester_id'] ?? '');
        $formAdmissionYear = trim($_POST['admission_year'] ?? date('Y'));
        $formEmployeeId    = strtoupper(trim($_POST['employee_id'] ?? ''));
        $formDepartment    = trim($_POST['department'] ?? '');
        $password          = $_POST['password'] ?? '';
        $confirmPass       = $_POST['confirm_password'] ?? '';
        $agreeTerms        = isset($_POST['agree_terms']);

        // 3. Common Validations
        if (empty($formFullName)) {
            $errors[] = 'Full name is required.';
        } elseif (strlen($formFullName) < 3 || strlen($formFullName) > 100) {
            $errors[] = 'Full name must be between 3 and 100 characters.';
        }

        if (empty($formEmail)) {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($formEmail) > 150) {
            $errors[] = 'Email address must not exceed 150 characters.';
        }

        if (!empty($formPhone) && !preg_match('/^[0-9+\-\s\(\)]{7,20}$/', $formPhone)) {
            $errors[] = 'Phone number format is invalid.';
        }

        // Role whitelist — Administrators can NEVER be created through public registration
        $allowedRoles = ['student', 'teacher'];
        if (empty($formRole) || !in_array($formRole, $allowedRoles, true)) {
            $errors[] = 'Please select a valid role (Student or Teacher). Administrator accounts cannot be self-registered.';
        }

        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif (strlen($password) > 72) {
            $errors[] = 'Password must not exceed 72 characters.';
        }

        if ($password !== $confirmPass) {
            $errors[] = 'Passwords do not match. Please re-enter your password.';
        }

        if (!$agreeTerms) {
            $errors[] = 'You must agree to the Terms of Use to create an account.';
        }

        // 4. Role-Specific Validations
        if ($formRole === 'student') {
            if (empty($formRollNumber)) {
                $errors[] = 'Roll number is required for students.';
            } elseif (strlen($formRollNumber) < 3 || strlen($formRollNumber) > 30) {
                $errors[] = 'Roll number must be between 3 and 30 characters.';
            }

            if (empty($formProgramId) || !ctype_digit((string)$formProgramId)) {
                $errors[] = 'Please select a valid academic program.';
            }

            if (empty($formSemesterId) || !ctype_digit((string)$formSemesterId)) {
                $errors[] = 'Please select a valid semester.';
            }

            $currentYear = (int)date('Y');
            $admYearInt  = (int)$formAdmissionYear;
            if (empty($formAdmissionYear) || $admYearInt < 2000 || $admYearInt > ($currentYear + 1)) {
                $errors[] = 'Please enter a valid admission year (e.g. ' . $currentYear . ').';
            }

            // Verify program and semester exist and match each other
            if (empty($errors)) {
                try {
                    $valStmt = $pdo->prepare("SELECT id FROM semesters WHERE id = ? AND program_id = ? AND status = 'active' LIMIT 1");
                    $valStmt->execute([$formSemesterId, $formProgramId]);
                    if (!$valStmt->fetch()) {
                        $errors[] = 'The selected semester does not belong to the selected program.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error verifying academic program.';
                    error_log('Academic verification error: ' . $e->getMessage());
                }
            }

            // Check duplicate roll number
            if (empty($errors)) {
                try {
                    $rollStmt = $pdo->prepare("SELECT id FROM students WHERE roll_number = ? LIMIT 1");
                    $rollStmt->execute([$formRollNumber]);
                    if ($rollStmt->fetch()) {
                        $errors[] = 'A student with roll number "' . htmlspecialchars($formRollNumber) . '" is already registered.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error checking roll number.';
                    error_log('Roll number check error: ' . $e->getMessage());
                }
            }

        } elseif ($formRole === 'teacher') {
            if (empty($formEmployeeId)) {
                $errors[] = 'Employee ID is required for teachers.';
            } elseif (strlen($formEmployeeId) < 3 || strlen($formEmployeeId) > 30) {
                $errors[] = 'Employee ID must be between 3 and 30 characters.';
            }

            if (!empty($formDepartment) && strlen($formDepartment) > 120) {
                $errors[] = 'Department name must not exceed 120 characters.';
            }

            // Check duplicate employee ID
            if (empty($errors)) {
                try {
                    $empStmt = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ? LIMIT 1");
                    $empStmt->execute([$formEmployeeId]);
                    if ($empStmt->fetch()) {
                        $errors[] = 'A teacher with employee ID "' . htmlspecialchars($formEmployeeId) . '" is already registered.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error checking employee ID.';
                    error_log('Employee ID check error: ' . $e->getMessage());
                }
            }
        }

        // 5. Check email uniqueness in users table
        if (empty($errors)) {
            try {
                $emailStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1");
                $emailStmt->execute([$formEmail]);
                if ($emailStmt->fetch()) {
                    $errors[] = 'An account with this email address already exists. Please use a different email or sign in.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error checking email address.';
                error_log('Register email check error: ' . $e->getMessage());
            }
        }

        // 6. Database Transaction Insertion
        if (empty($errors)) {
            try {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $phoneVal       = !empty($formPhone) ? $formPhone : null;

                // Begin atomic transaction
                $pdo->beginTransaction();

                // Step A: Insert master account into users
                $userStmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, phone, password, role, status)
                    VALUES (?, ?, ?, ?, ?, 'active')
                ");
                $userStmt->execute([$formFullName, $formEmail, $phoneVal, $hashedPassword, $formRole]);
                $newUserId = (int)$pdo->lastInsertId();

                // Step B: Insert into role-specific profile table
                if ($formRole === 'student') {
                    $studentStmt = $pdo->prepare("
                        INSERT INTO students (user_id, roll_number, program_id, semester_id, admission_year, status)
                        VALUES (?, ?, ?, ?, ?, 'active')
                    ");
                    $studentStmt->execute([
                        $newUserId,
                        $formRollNumber,
                        (int)$formProgramId,
                        (int)$formSemesterId,
                        (int)$formAdmissionYear
                    ]);
                } elseif ($formRole === 'teacher') {
                    $deptVal = !empty($formDepartment) ? $formDepartment : null;
                    $teacherStmt = $pdo->prepare("
                        INSERT INTO teachers (user_id, employee_id, department, status)
                        VALUES (?, ?, ?, 'active')
                    ");
                    $teacherStmt->execute([
                        $newUserId,
                        $formEmployeeId,
                        $deptVal
                    ]);
                }

                // Commit transaction if all queries succeed
                $pdo->commit();

                // Regenerate session ID for security
                session_regenerate_id(true);

                // Set flash success message and redirect to login
                setFlash('success', 'Account created successfully! You can now sign in with your email and password.');
                redirect('login.php');

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Registration transaction error: ' . $e->getMessage());

                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    $errors[] = 'A user with these details already exists. Please check your email, roll number, or employee ID.';
                } else {
                    $errors[] = 'Registration failed due to a server error. Please try again.';
                }
            }
        }
    }
}

// Generate CSRF token for the form
$csrfToken = csrf_token();

// Set the browser tab title
$pageTitle = 'Register';

// Include the reusable HTML head
include 'includes/header.php';

// Include the navigation bar
include 'includes/navbar.php';
?>

<!-- ── REGISTRATION FORM ──────────────────────────────────────── -->
<main>
    <div class="auth-wrapper py-5">
        <div class="auth-card wide">

            <!-- Card Header with College Branding -->
            <div class="auth-header">
                <div class="auth-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <span class="badge bg-primary-subtle text-primary px-3 py-1 rounded-pill mb-2 fw-semibold">
                    GDC Totakan
                </span>
                <h2>Create Account</h2>
                <p class="auth-subtitle">Student Assignment Submission System</p>
            </div>

            <!-- ─ Validation Errors ─ -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Please fix the following:</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- ─ Registration Form ─ -->
            <form action="register.php" method="post" id="registerForm" novalidate>

                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="row g-3">

                    <!-- Full Name -->
                    <div class="col-md-6 mb-2">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                            <input type="text"
                                   class="form-control"
                                   id="full_name"
                                   name="full_name"
                                   placeholder="e.g. Ibad Ullah"
                                   value="<?= htmlspecialchars($formFullName) ?>"
                                   autocomplete="name"
                                   required>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="col-md-6 mb-2">
                        <label for="reg_email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                            <input type="email"
                                   class="form-control"
                                   id="reg_email"
                                   name="email"
                                   placeholder="you@gdctotakan.edu.pk"
                                   value="<?= htmlspecialchars($formEmail) ?>"
                                   autocomplete="email"
                                   required>
                        </div>
                    </div>

                    <!-- Phone Number -->
                    <div class="col-md-6 mb-2">
                        <label for="phone" class="form-label">Phone Number <span class="text-muted">(optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone-fill"></i></span>
                            <input type="tel"
                                   class="form-control"
                                   id="phone"
                                   name="phone"
                                   placeholder="e.g. 0300-1234567"
                                   value="<?= htmlspecialchars($formPhone) ?>"
                                   autocomplete="tel">
                        </div>
                    </div>

                    <!-- Role Selection -->
                    <div class="col-md-6 mb-2">
                        <label for="role" class="form-label">Register As <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-people-fill"></i></span>
                            <select class="form-select" id="role" name="role" required>
                                <option value="" disabled <?= empty($formRole) ? 'selected' : '' ?>>— Select Role —</option>
                                <option value="student" <?= $formRole === 'student' ? 'selected' : '' ?>>Student</option>
                                <option value="teacher" <?= $formRole === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                            </select>
                        </div>
                    </div>

                </div><!-- /.row -->

                <!-- ── STUDENT-SPECIFIC FIELDS ───────────────────────── -->
                <div id="studentFields" class="p-3 my-3 bg-light rounded-3 border" style="<?= $formRole === 'student' ? '' : 'display:none;' ?>">
                    <h6 class="fw-bold text-primary mb-3"><i class="bi bi-mortarboard me-2"></i>Academic Information</h6>
                    <div class="row g-3">

                        <!-- Roll Number -->
                        <div class="col-md-6">
                            <label for="roll_number" class="form-label">Roll Number <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="roll_number"
                                   name="roll_number"
                                   placeholder="e.g. CS-2024-001"
                                   value="<?= htmlspecialchars($formRollNumber) ?>">
                            <small class="text-muted">Unique college roll number.</small>
                        </div>

                        <!-- Admission Year -->
                        <div class="col-md-6">
                            <label for="admission_year" class="form-label">Admission Year <span class="text-danger">*</span></label>
                            <input type="number"
                                   class="form-control"
                                   id="admission_year"
                                   name="admission_year"
                                   min="2000"
                                   max="<?= (int)date('Y') + 1 ?>"
                                   value="<?= htmlspecialchars($formAdmissionYear) ?>">
                        </div>

                        <!-- Program -->
                        <div class="col-md-6">
                            <label for="program_id" class="form-label">Academic Program <span class="text-danger">*</span></label>
                            <select class="form-select" id="program_id" name="program_id">
                                <option value="" disabled <?= empty($formProgramId) ? 'selected' : '' ?>>— Select Program —</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?= (int)$prog['id'] ?>" <?= (string)$formProgramId === (string)$prog['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($prog['program_name']) ?> (<?= htmlspecialchars($prog['program_code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Semester (dynamically filtered by program) -->
                        <div class="col-md-6">
                            <label for="semester_id" class="form-label">Semester <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester_id" name="semester_id">
                                <option value="" disabled <?= empty($formSemesterId) ? 'selected' : '' ?>>— Select Semester —</option>
                                <?php foreach ($semesters as $sem): ?>
                                    <option value="<?= (int)$sem['id'] ?>"
                                            data-program-id="<?= (int)$sem['program_id'] ?>"
                                            <?= (string)$formSemesterId === (string)$sem['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sem['semester_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- ── TEACHER-SPECIFIC FIELDS ───────────────────────── -->
                <div id="teacherFields" class="p-3 my-3 bg-light rounded-3 border" style="<?= $formRole === 'teacher' ? '' : 'display:none;' ?>">
                    <h6 class="fw-bold text-success mb-3"><i class="bi bi-briefcase me-2"></i>Faculty Information</h6>
                    <div class="row g-3">

                        <!-- Employee ID -->
                        <div class="col-md-6">
                            <label for="employee_id" class="form-label">Employee ID <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="employee_id"
                                   name="employee_id"
                                   placeholder="e.g. EMP-T105"
                                   value="<?= htmlspecialchars($formEmployeeId) ?>">
                            <small class="text-muted">Assigned staff/faculty identifier.</small>
                        </div>

                        <!-- Department -->
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <input type="text"
                                   class="form-control"
                                   id="department"
                                   name="department"
                                   placeholder="e.g. Computer Science"
                                   value="<?= htmlspecialchars($formDepartment) ?>">
                        </div>

                    </div>
                </div>

                <!-- Password and Confirm Password -->
                <div class="row g-3 my-2">
                    <div class="col-md-6">
                        <label for="reg_password" class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password"
                                   class="form-control"
                                   id="reg_password"
                                   name="password"
                                   placeholder="Minimum 8 characters"
                                   autocomplete="new-password"
                                   required
                                   minlength="8">
                            <button class="btn btn-outline-secondary"
                                    type="button"
                                    data-toggle="password"
                                    data-target="#reg_password"
                                    aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password"
                                   class="form-control"
                                   id="confirm_password"
                                   name="confirm_password"
                                   placeholder="Re-enter your password"
                                   autocomplete="new-password"
                                   required>
                            <button class="btn btn-outline-secondary"
                                    type="button"
                                    data-toggle="password"
                                    data-target="#confirm_password"
                                    aria-label="Show confirm password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Terms Checkbox -->
                <div class="form-check my-3">
                    <input class="form-check-input" type="checkbox"
                           id="agreeTerms" name="agree_terms"
                           <?= !empty($formRole) ? 'checked' : '' ?>
                           required>
                    <label class="form-check-label" for="agreeTerms" style="font-size:.88rem;">
                        I agree to the
                        <a href="#" class="text-primary fw-semibold">Terms of Use</a>
                        and
                        <a href="#" class="text-primary fw-semibold">Academic Code of Conduct</a>.
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="register_submit" class="btn btn-primary btn-auth w-100 py-2">
                    <i class="bi bi-person-plus-fill me-2"></i>Create My Account
                </button>

            </form>

            <!-- Link back to login -->
            <div class="form-divider">or</div>
            <div class="text-center">
                <p class="mb-0" style="font-size:.9rem;">
                    Already have an account?
                    <a href="login.php" class="fw-semibold text-primary">Sign in here</a>
                </p>
            </div>

        </div><!-- /.auth-card -->
    </div><!-- /.auth-wrapper -->
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    const studentFields = document.getElementById('studentFields');
    const teacherFields = document.getElementById('teacherFields');
    const programSelect = document.getElementById('program_id');
    const semesterSelect = document.getElementById('semester_id');

    // Store all semester options initially
    const semesterOptions = Array.from(semesterSelect.options);

    function toggleRoleFields() {
        const role = roleSelect.value;
        if (role === 'student') {
            studentFields.style.display = 'block';
            teacherFields.style.display = 'none';
        } else if (role === 'teacher') {
            studentFields.style.display = 'none';
            teacherFields.style.display = 'block';
        } else {
            studentFields.style.display = 'none';
            teacherFields.style.display = 'none';
        }
    }

    function filterSemesters() {
        const selectedProgId = programSelect.value;
        const currentSemValue = semesterSelect.value;

        // Clear current options except placeholder
        semesterSelect.innerHTML = '<option value="" disabled selected>— Select Semester —</option>';

        semesterOptions.forEach(opt => {
            if (opt.value && opt.getAttribute('data-program-id') === selectedProgId) {
                const newOpt = opt.cloneNode(true);
                if (newOpt.value === currentSemValue) {
                    newOpt.selected = true;
                }
                semesterSelect.appendChild(newOpt);
            }
        });
    }

    roleSelect.addEventListener('change', toggleRoleFields);
    programSelect.addEventListener('change', filterSemesters);

    // Initial triggers on page load (in case of re-population after error)
    toggleRoleFields();
    if (programSelect.value) {
        filterSemesters();
    }
});
</script>

<?php
// Load the reusable footer
include 'includes/footer.php';
?>
