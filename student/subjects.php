<?php
/**
 * ============================================================
 * subjects.php — Student Enrolled Subjects
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SCOPE & PERMISSIONS:
 *  - Enforces requireRole(ROLE_STUDENT).
 *  - Queries ONLY subjects belonging to the student's enrolled
 *    Program and Current Semester.
 *  - Cross-program and cross-semester subjects are strictly excluded.
 *  - Dynamically joins programs, semesters, teachers, and users.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$pageTitle   = 'My Subjects';
$currentPage = 'subjects';

$userId = getUserId();

// ─── Resolve Student Program & Semester ───────────────────────
$studentProfile = null;
$studentId      = null;
$programId      = null;
$semesterId     = null;
$studentRollNo  = '';

try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.roll_number, s.program_id, s.semester_id,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number
        FROM users u
        JOIN students s ON u.id = s.user_id
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentProfile = $stmt->fetch();

    if ($studentProfile) {
        $studentId     = (int)$studentProfile['student_id'];
        $programId     = (int)$studentProfile['program_id'];
        $semesterId    = (int)$studentProfile['semester_id'];
        $studentRollNo = $studentProfile['roll_number'] ?? '';
    } else {
        setFlash('error', 'Student enrollment profile could not be found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Error resolving enrollment: ' . $e->getMessage());
    redirect('dashboard.php');
}

// ─── Fetch Enrolled Subjects for Program + Semester ───────────
$subjects = [];
$totalCreditHours = 0;
$activeCount = 0;
$assignedFacultyCount = 0;

try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.subject_name, s.subject_code, s.credit_hours, s.status AS subject_status,
               p.program_name, p.program_code,
               sem.semester_name, sem.semester_number,
               u.full_name AS teacher_name, u.email AS teacher_email,
               t.employee_id AS teacher_emp_id, t.department AS teacher_dept
        FROM subjects s
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        LEFT JOIN teachers t ON s.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE s.program_id = ? AND s.semester_id = ?
        ORDER BY s.subject_code ASC
    ");
    $stmt->execute([$programId, $semesterId]);
    $subjects = $stmt->fetchAll();

    foreach ($subjects as $sub) {
        $totalCreditHours += (int)$sub['credit_hours'];
        if ($sub['subject_status'] === 'active') {
            $activeCount++;
        }
        if (!empty($sub['teacher_name'])) {
            $assignedFacultyCount++;
        }
    }
} catch (PDOException $e) {
    setFlash('error', 'Error retrieving subjects: ' . $e->getMessage());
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
                    <i class="bi bi-book text-emerald me-2"></i>My Enrolled Subjects
                </h4>
                <p class="text-muted small mb-0">
                    Courses registered for <strong><?= htmlspecialchars($studentProfile['program_name']) ?></strong> &bull;
                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($studentProfile['semester_name']) ?></span>
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My Subjects</li>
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

        <!-- ── Summary Stat Cards ────────────────────────────────── -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Subjects</span>
                        <div class="stat-icon emerald">
                            <i class="bi bi-book-half fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-dark mb-1">
                        <?= count($subjects) ?>
                    </div>
                    <div class="text-muted small">Registered this semester</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Credit Hours</span>
                        <div class="stat-icon sky">
                            <i class="bi bi-award fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-primary mb-1">
                        <?= $totalCreditHours ?>
                    </div>
                    <div class="text-muted small">Course credit load</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Active Status</span>
                        <div class="stat-icon teal">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-success mb-1">
                        <?= $activeCount ?>
                    </div>
                    <div class="text-muted small">Courses currently active</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="student-stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Faculty Assigned</span>
                        <div class="stat-icon amber">
                            <i class="bi bi-person-video3 fs-5"></i>
                        </div>
                    </div>
                    <div class="stat-value fs-2 fw-bold text-warning mb-1">
                        <?= $assignedFacultyCount ?> / <?= count($subjects) ?>
                    </div>
                    <div class="text-muted small">Instructors appointed</div>
                </div>
            </div>
        </div>

        <!-- ── View Switcher & Search Bar ────────────────────────── -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center justify-content-between">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   id="subjectSearchInput"
                                   class="form-control border-start-0 ps-0"
                                   placeholder="Filter by subject code or name..."
                                   aria-label="Filter subjects">
                        </div>
                    </div>
                    <div class="col-md-auto d-flex align-items-center gap-2">
                        <span class="text-muted small fw-semibold d-none d-sm-inline">View Mode:</span>
                        <div class="btn-group" role="group" aria-label="View toggle">
                            <button type="button" class="btn btn-sm btn-outline-secondary active" id="btnViewCards" title="Card View">
                                <i class="bi bi-grid-fill me-1"></i>Cards
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnViewTable" title="Table View">
                                <i class="bi bi-table me-1"></i>Table
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($subjects)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-journal-x"></i>
                </div>
                <h5 class="fw-bold text-dark">No Subjects Enrolled</h5>
                <p class="text-muted small mb-0">
                    There are no subjects registered for your program (<strong><?= htmlspecialchars($studentProfile['program_code']) ?></strong>)
                    in <strong><?= htmlspecialchars($studentProfile['semester_name']) ?></strong>.
                    Please contact the academic coordinator at Government Degree College Totakan.
                </p>
            </div>
        <?php else: ?>

            <!-- ── 1. Card Grid View (Default) ───────────────────────── -->
            <div id="cardsViewContainer">
                <div class="row g-4" id="subjectCardsRow">
                    <?php foreach ($subjects as $sub): ?>
                        <div class="col-md-6 col-xl-4 subject-card-item"
                             data-code="<?= strtolower(htmlspecialchars($sub['subject_code'])) ?>"
                             data-name="<?= strtolower(htmlspecialchars($sub['subject_name'])) ?>">
                            <div class="subject-card">
                                <div class="card-header-accent d-flex justify-content-between align-items-center">
                                    <span class="badge bg-white text-dark border fw-bold fs-6">
                                        <?= htmlspecialchars($sub['subject_code']) ?>
                                    </span>
                                    <span class="badge bg-emerald text-white rounded-pill px-3 py-1">
                                        <?= (int)$sub['credit_hours'] ?> Credit Hours
                                    </span>
                                </div>

                                <div class="card-body">
                                    <h5 class="fw-bold text-dark mb-2">
                                        <?= htmlspecialchars($sub['subject_name']) ?>
                                    </h5>

                                    <div class="small text-muted mb-3">
                                        <i class="bi bi-mortarboard text-secondary me-1"></i>
                                        <?= htmlspecialchars($sub['program_name']) ?> &bull; <?= htmlspecialchars($sub['semester_name']) ?>
                                    </div>

                                    <div class="p-3 bg-light rounded-2 border">
                                        <div class="small fw-semibold text-muted text-uppercase mb-1" style="font-size:0.7rem;">Course Instructor</div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-white border text-primary d-flex align-items-center justify-content-center fw-bold"
                                                 style="width: 32px; height: 32px; font-size: 0.8rem;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                            <div>
                                                <?php if (!empty($sub['teacher_name'])): ?>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($sub['teacher_name']) ?></div>
                                                    <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($sub['teacher_dept'] ?? 'Faculty') ?></div>
                                                <?php else: ?>
                                                    <div class="text-muted small fst-italic">Faculty Not Yet Assigned</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-footer d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($sub['subject_status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle-fill me-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">
                                                Inactive
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="assignments.php?subject_id=<?= (int)$sub['id'] ?>" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                                        <span>View Assignments</span>
                                        <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ── 2. Table View (Hidden by default) ─────────────────── -->
            <div id="tableViewContainer" class="d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="subjectsTable">
                            <thead class="table-light small text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">Code</th>
                                    <th>Subject Name</th>
                                    <th>Program &amp; Semester</th>
                                    <th>Credit Hours</th>
                                    <th>Assigned Instructor</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Assignments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subjects as $sub): ?>
                                    <tr class="subject-table-row"
                                        data-code="<?= strtolower(htmlspecialchars($sub['subject_code'])) ?>"
                                        data-name="<?= strtolower(htmlspecialchars($sub['subject_name'])) ?>">
                                        <td class="ps-4">
                                            <span class="badge bg-light text-dark border fw-bold">
                                                <?= htmlspecialchars($sub['subject_code']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($sub['subject_name']) ?></span>
                                        </td>
                                        <td>
                                            <div class="small text-dark fw-semibold"><?= htmlspecialchars($sub['program_code']) ?></div>
                                            <div class="small text-muted"><?= htmlspecialchars($sub['semester_name']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border px-2 py-1">
                                                <?= (int)$sub['credit_hours'] ?> Hrs
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($sub['teacher_name'])): ?>
                                                <div class="small fw-semibold text-dark">
                                                    <i class="bi bi-person me-1"></i><?= htmlspecialchars($sub['teacher_name']) ?>
                                                </div>
                                                <div class="text-muted" style="font-size:0.75rem;">
                                                    <?= htmlspecialchars($sub['teacher_email'] ?? '') ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small fst-italic">Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($sub['subject_status'] === 'active'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="assignments.php?subject_id=<?= (int)$sub['id'] ?>" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-journal-text me-1"></i>Tasks
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>

<?php include 'includes/student_footer.php'; ?>

<!-- Client-side View Mode Toggle & Fast Filter JS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnCards = document.getElementById('btnViewCards');
    const btnTable = document.getElementById('btnViewTable');
    const cardsContainer = document.getElementById('cardsViewContainer');
    const tableContainer = document.getElementById('tableViewContainer');
    const searchInput = document.getElementById('subjectSearchInput');

    if (btnCards && btnTable && cardsContainer && tableContainer) {
        btnCards.addEventListener('click', function() {
            btnCards.classList.add('active');
            btnTable.classList.remove('active');
            cardsContainer.classList.remove('d-none');
            tableContainer.classList.add('d-none');
        });

        btnTable.addEventListener('click', function() {
            btnTable.classList.add('active');
            btnCards.classList.remove('active');
            tableContainer.classList.remove('d-none');
            cardsContainer.classList.add('d-none');
        });
    }

    // Micro-interaction: Filter as student types
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = searchInput.value.toLowerCase().trim();

            // Filter card items
            document.querySelectorAll('.subject-card-item').forEach(function(item) {
                const code = item.getAttribute('data-code') || '';
                const name = item.getAttribute('data-name') || '';
                if (code.includes(query) || name.includes(query)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });

            // Filter table rows
            document.querySelectorAll('.subject-table-row').forEach(function(row) {
                const code = row.getAttribute('data-code') || '';
                const name = row.getAttribute('data-name') || '';
                if (code.includes(query) || name.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>
