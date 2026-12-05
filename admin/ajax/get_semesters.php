<?php
/**
 * ============================================================
 * get_semesters.php — AJAX API Endpoint
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Purpose : Dynamically return active semesters for a selected program
 * ============================================================
 */

require_once '../../includes/auth.php';

// Strict Role Authorization: Only Admin can access
if (!isLoggedIn() || !hasRole(ROLE_ADMIN)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

require_once '../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$programId = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
$includeInactive = isset($_GET['all']) && $_GET['all'] === '1';

if ($programId <= 0) {
    echo json_encode([
        'success'   => true,
        'semesters' => []
    ]);
    exit;
}

try {
    if ($includeInactive) {
        $stmt = $pdo->prepare("
            SELECT id, semester_name, semester_number, status
            FROM semesters
            WHERE program_id = ?
            ORDER BY semester_number ASC
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT id, semester_name, semester_number, status
            FROM semesters
            WHERE program_id = ? AND status = 'active'
            ORDER BY semester_number ASC
        ");
    }
    
    $stmt->execute([$programId]);
    $semesters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'   => true,
        'program_id'=> $programId,
        'semesters' => $semesters
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
