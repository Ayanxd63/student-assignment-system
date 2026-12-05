<?php
/**
 * ============================================================
 * submissions.php — Submissions Monitoring (Admin View)
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);

require_once '../config/database.php';

$pageTitle = 'Submissions Overview';
$currentPage = 'submissions';

$submissions = [];
try {
    $stmt = $pdo->query("
        SELECT sub.*, a.title AS assignment_title, a.due_date,
               s.subject_name, p.program_code,
               u.full_name AS student_name, st.roll_number
        FROM submissions sub
        JOIN assignments a ON sub.assignment_id = a.id
        JOIN subjects s ON a.subject_id = s.id
        JOIN programs p ON s.program_id = p.id
        JOIN students st ON sub.student_id = st.id
        JOIN users u ON st.user_id = u.id
        ORDER BY sub.submitted_at DESC
    ");
    $submissions = $stmt->fetchAll();
} catch (PDOException $e) {
    // Continue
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
                        <li class="breadcrumb-item active">Submissions</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Student Submissions Log</h3>
                <small class="text-muted">Real-time repository of student assignment uploads and grading states</small>
            </div>
            <div>
                <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-cloud-arrow-up me-1 text-primary"></i>Total: <?= count($submissions) ?> Submissions
                </span>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">
                    <i class="bi bi-cloud-arrow-up text-primary"></i>
                    All Student Submissions (<?= count($submissions) ?>)
                </h6>
                <small class="text-muted">Government Degree College Totakan</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Student</th>
                            <th>Roll #</th>
                            <th>Assignment</th>
                            <th>Submitted On</th>
                            <th>Status</th>
                            <th>Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No submissions uploaded yet. Submissions will appear once students upload their work.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $idx => $sub): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $idx + 1 ?></td>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($sub['student_name']) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?= htmlspecialchars($sub['roll_number']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($sub['assignment_title']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($sub['program_code']) ?> &bull; <?= htmlspecialchars($sub['subject_name']) ?></small>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d M Y, h:i A', strtotime($sub['submitted_at'])) ?>
                                    </td>
                                    <td>
                                        <?php if ($sub['status'] === 'graded'): ?>
                                            <span class="badge bg-success-subtle text-success">Graded</span>
                                        <?php elseif ($sub['status'] === 'late'): ?>
                                            <span class="badge bg-danger-subtle text-danger">Late</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-subtle text-primary">Submitted</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= ($sub['marks'] !== null) ? htmlspecialchars($sub['marks']) : '<span class="text-muted">—</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <?php include 'includes/admin_footer.php'; ?>
</div>
