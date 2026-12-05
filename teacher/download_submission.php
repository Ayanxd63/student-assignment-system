<?php
/**
 * ============================================================
 * download_submission.php — Secure Teacher Submission Download
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY CONTROLS:
 *  1. Requires authenticated teacher session (ROLE_TEACHER).
 *  2. Resolves teacher's own teachers.id from users.id.
 *  3. Verifies the submission belongs to one of THIS teacher's assignments.
 *     (JOIN on assignments.teacher_id = $teacherId — prevents cross-teacher access.)
 *  4. realpath() validation restricts downloads to uploads/submissions/ only.
 *  5. Extension whitelist enforced before streaming.
 *  6. Never exposes internal file path to the client.
 *
 * USAGE: teacher/download_submission.php?id=<submission_id>
 */

require_once '../includes/auth.php';
requireRole(ROLE_TEACHER);

require_once '../config/database.php';

$userId       = getUserId();
$submissionId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($submissionId <= 0) {
    setFlash('error', 'Invalid submission ID.');
    redirect('submissions.php');
}

// ─── 1. Resolve teachers.id ───────────────────────────────────
$teacherId = null;
try {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        $teacherId = (int)$row['id'];
    } else {
        setFlash('error', 'Teacher profile not found. Contact the administrator.');
        redirect('dashboard.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error resolving teacher profile.');
    redirect('dashboard.php');
}

// ─── 2. Fetch Submission — Scoped to THIS Teacher's Assignments
$submission = null;
try {
    $stmt = $pdo->prepare("
        SELECT sub.id, sub.file_name, sub.file_path,
               sub.assignment_id, sub.student_id,
               sub.status AS submission_status,
               u.full_name   AS student_name,
               st.roll_number,
               a.title AS assignment_title
        FROM submissions sub
        JOIN assignments a ON sub.assignment_id = a.id
        JOIN students st   ON sub.student_id = st.id
        JOIN users u       ON st.user_id = u.id
        WHERE sub.id = ? AND a.teacher_id = ?
        LIMIT 1
    ");
    $stmt->execute([$submissionId, $teacherId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        setFlash('error', 'Submission not found or you do not have permission to access it.');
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
    setFlash('error', 'The student\'s submitted file could not be found on the server.');
    redirect('submissions.php');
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

// ─── 5. Descriptive Download Filename ─────────────────────────
// Format: StudentRollNo_SubmissionTitle.ext
$safeRoll  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $submission['roll_number']);
$safeTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', mb_substr($submission['assignment_title'], 0, 35));
$safeTitle = trim(preg_replace('/_+/', '_', $safeTitle), '_');
$downloadName = $safeRoll . '_' . $safeTitle . '_Submission.' . $ext;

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
