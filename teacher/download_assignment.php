<?php
/**
 * ============================================================
 * download_assignment.php — Secure Teacher Assignment Download
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * Provides authenticated, ownership-verified attachment downloads
 * for faculty members without exposing raw filesystem paths.
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$userId = getUserId();
$assignmentId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment ID requested for download.');
    redirect('assignments.php');
}

// ─── 1. Resolve Teacher ID ───────────────────────────────────
$teacherId = null;
try {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $teacherId = $stmt->fetchColumn();

    if (!$teacherId) {
        setFlash('error', 'Teacher profile could not be loaded.');
        redirect('assignments.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error verifying faculty record.');
    redirect('assignments.php');
}

// ─── 2. Query Assignment & Enforce Ownership ──────────────────
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.attachment, a.teacher_id,
               s.subject_code
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId]);
    $assignment = $stmt->fetch();

    if (!$assignment) {
        setFlash('error', 'Assignment not found.');
        redirect('assignments.php');
    }

    // Ownership check: must belong to the logged-in teacher
    if ((int)$assignment['teacher_id'] !== (int)$teacherId) {
        setFlash('error', 'Unauthorized access: You can only download attachments for your own assignments.');
        redirect('assignments.php');
    }

    if (empty($assignment['attachment'])) {
        setFlash('error', 'No attachment exists for this assignment.');
        redirect('view_assignment.php?id=' . $assignmentId);
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error retrieving assignment.');
    redirect('assignments.php');
}

// ─── 3. Path Traversal & Existence Checks ──────────────────────
$cleanedRelative = str_replace(['../', '..\\'], '', $assignment['attachment']);
$targetAbsolutePath = __DIR__ . '/../' . $cleanedRelative;
$realFilePath = realpath($targetAbsolutePath);
$allowedBaseDir = realpath(__DIR__ . '/../uploads/assignments');

if ($realFilePath === false || !is_file($realFilePath)) {
    setFlash('error', 'Attachment file not found on server.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

if ($allowedBaseDir === false || strpos($realFilePath, $allowedBaseDir) !== 0) {
    setFlash('error', 'Security violation: Unauthorized path.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

$ext = strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION));
$cleanTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', mb_substr($assignment['title'], 0, 40));
$cleanTitle = trim(preg_replace('/_+/', '_', $cleanTitle), '_');
$downloadFilename = "Teacher_{$assignment['subject_code']}_Asg_{$assignmentId}_{$cleanTitle}.{$ext}";

if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0, private');
header('Pragma: public');
header('Content-Length: ' . filesize($realFilePath));

readfile($realFilePath);
exit();
