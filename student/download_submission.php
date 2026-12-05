<?php
/**
 * ============================================================
 * download_submission.php — Secure Student Submission Download
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY CONTROLS:
 *  1. Requires authenticated student session (ROLE_STUDENT).
 *  2. Resolves the submission by ID and verifies student_id matches
 *     the logged-in student — prevents cross-student access.
 *  3. Verifies the file exists on disk.
 *  4. realpath() validation restricts files to uploads/submissions/ only.
 *  5. Extension whitelist enforced before streaming.
 *  6. Streams file with secure headers; never exposes real disk path.
 *
 * USAGE: student/download_submission.php?id=<submission_id>
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$userId       = getUserId();
$submissionId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($submissionId <= 0) {
    setFlash('error', 'Invalid submission ID.');
    redirect('submissions.php');
}

// ─── 1. Resolve Student's own students.id ─────────────────────
$studentId = null;
try {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        $studentId = (int)$row['id'];
    } else {
        setFlash('error', 'Student profile not found.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error resolving profile.');
    redirect('dashboard.php');
}

// ─── 2. Fetch Submission — Scoped to THIS Student ─────────────
$submission = null;
try {
    $stmt = $pdo->prepare("
        SELECT sub.id, sub.file_name, sub.file_path,
               sub.assignment_id, sub.status AS submission_status
        FROM submissions sub
        WHERE sub.id = ? AND sub.student_id = ?
        LIMIT 1
    ");
    $stmt->execute([$submissionId, $studentId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        setFlash('error', 'Submission not found or you do not have permission to download it.');
        redirect('submissions.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error fetching submission.');
    redirect('submissions.php');
}

// ─── 3. Path & Directory Traversal Security ───────────────────
$allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];

$cleanedRelative = str_replace(['../', '..\\'], '', $submission['file_path']);
$targetAbsPath   = __DIR__ . '/../' . $cleanedRelative;
$realFilePath    = realpath($targetAbsPath);
$allowedBaseDir  = realpath(__DIR__ . '/../uploads/submissions');

if ($realFilePath === false || !is_file($realFilePath)) {
    setFlash('error', 'Your submitted file could not be found on the server. It may have been replaced or removed.');
    redirect('view_assignment.php?id=' . (int)$submission['assignment_id']);
}

if ($allowedBaseDir === false || strpos($realFilePath, $allowedBaseDir) !== 0) {
    setFlash('error', 'Security violation: Unauthorized file path.');
    redirect('submissions.php');
}

$ext = strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExtensions, true)) {
    setFlash('error', 'Security error: File type not permitted for download.');
    redirect('submissions.php');
}

// ─── 4. MIME Type Map ─────────────────────────────────────────
$mimeTypes = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'txt'  => 'text/plain',
    'zip'  => 'application/zip',
];

$mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
if (function_exists('finfo_open')) {
    $finfo        = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = finfo_file($finfo, $realFilePath);
    finfo_close($finfo);
    if ($detectedMime && $detectedMime !== 'application/octet-stream') {
        $mimeType = $detectedMime;
    }
}

// ─── 5. Generate Clean Download Filename ──────────────────────
$displayName    = $submission['file_name']; // original name recorded at submission
$cleanBasename  = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', basename($displayName, '.' . $ext));
$cleanBasename  = trim(preg_replace('/_+/', '_', $cleanBasename), '_');
$downloadName   = 'Submission_' . $submissionId . '_' . $cleanBasename . '.' . $ext;

// ─── 6. Stream Securely ───────────────────────────────────────
if (ob_get_level()) {
    ob_end_clean();
}

$fileSize = filesize($realFilePath);

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0, private');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

$handle = fopen($realFilePath, 'rb');
if ($handle !== false) {
    while (!feof($handle)) {
        echo fread($handle, 8192);
        flush();
    }
    fclose($handle);
} else {
    readfile($realFilePath);
}

exit();
