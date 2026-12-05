<?php
/**
 * ============================================================
 * download_assignment.php — Secure Student Assignment Download
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * SECURITY CONTROLS:
 *  1. Requires authenticated student session (ROLE_STUDENT).
 *  2. Resolves student's enrolled Program and Current Semester.
 *  3. Verifies assignment exists, is active, and strictly belongs
 *     to a subject in the student's enrolled Program + Semester.
 *  4. Validates that the attachment file exists on disk.
 *  5. Canonical realpath validation prevents directory traversal
 *     and restricts downloads strictly to uploads/assignments/.
 *  6. Whitelists permitted file extensions (pdf, doc, docx, ppt, pptx, txt, zip).
 *  7. Streams file with secure HTTP headers; prevents path disclosure.
 */

require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);

require_once '../config/database.php';

$userId = getUserId();
$assignmentId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignmentId <= 0) {
    setFlash('error', 'Invalid assignment ID requested for download.');
    redirect('assignments.php');
}

// ─── 1. Resolve Student Academic Enrollment ───────────────────
$studentProfile = null;
try {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.program_id, s.semester_id,
               p.program_code, sem.semester_number
        FROM users u
        JOIN students s ON u.id = s.user_id
        JOIN programs p ON s.program_id = p.id
        JOIN semesters sem ON s.semester_id = sem.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $studentProfile = $stmt->fetch();

    if (!$studentProfile) {
        setFlash('error', 'Student enrollment profile could not be found.');
        redirect('assignments.php');
    }
} catch (PDOException $e) {
    setFlash('error', 'Database error verifying enrollment.');
    redirect('assignments.php');
}

$programId  = (int)$studentProfile['program_id'];
$semesterId = (int)$studentProfile['semester_id'];

// ─── 2. Query Assignment & Enforce Program/Semester Scoping ───
$assignment = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.attachment, a.status AS assignment_status,
               s.id AS subject_id, s.subject_code, s.subject_name,
               s.program_id, s.semester_id
        FROM assignments a
        JOIN subjects s ON a.subject_id = s.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$assignmentId]);
    $assignment = $stmt->fetch();

    if (!$assignment) {
        setFlash('error', 'Assignment not found or does not exist.');
        redirect('assignments.php');
    }

    // STRICT PERMISSION CHECK: Program and Semester Match
    if ((int)$assignment['program_id'] !== $programId || (int)$assignment['semester_id'] !== $semesterId) {
        setFlash('error', 'Access Denied: You do not have permission to download attachments for this course.');
        redirect('assignments.php');
    }

    // Must be an active assignment
    if ($assignment['assignment_status'] !== 'active') {
        setFlash('error', 'This assignment is not currently active.');
        redirect('assignments.php');
    }

    // Check if attachment exists in record
    if (empty($assignment['attachment'])) {
        setFlash('error', 'No reference attachment is attached to this assignment.');
        redirect('view_assignment.php?id=' . $assignmentId);
    }

} catch (PDOException $e) {
    setFlash('error', 'Database error during assignment retrieval.');
    redirect('assignments.php');
}

// ─── 3. Path Traversal & Whitelist Security Checks ─────────────
$allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];

// Strip directory traversal patterns from stored path
$cleanedRelative = str_replace(['../', '..\\'], '', $assignment['attachment']);
$targetAbsolutePath = __DIR__ . '/../' . $cleanedRelative;

// Resolve canonical real path
$realFilePath = realpath($targetAbsolutePath);
$allowedBaseDir = realpath(__DIR__ . '/../uploads/assignments');

// Verify file existence
if ($realFilePath === false || !is_file($realFilePath)) {
    setFlash('error', 'The requested assignment attachment file could not be found on the server.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

// Verify target file is strictly inside the uploads/assignments/ directory
if ($allowedBaseDir === false || strpos($realFilePath, $allowedBaseDir) !== 0) {
    setFlash('error', 'Security violation: Unauthorized file path requested.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

// Verify extension against strict whitelist
$ext = strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExtensions, true)) {
    setFlash('error', 'Security error: The requested file type is not permitted for download.');
    redirect('view_assignment.php?id=' . $assignmentId);
}

// ─── 4. MIME Type & Clean Filename Preparation ────────────────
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
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = finfo_file($finfo, $realFilePath);
    finfo_close($finfo);
    if ($detectedMime && $detectedMime !== 'application/octet-stream') {
        $mimeType = $detectedMime;
    }
}

// Generate clean, descriptive download filename for the student
$cleanSubjectCode = preg_replace('/[^A-Za-z0-9_\-]/', '_', $assignment['subject_code']);
$cleanTitle       = preg_replace('/[^A-Za-z0-9_\-]/', '_', mb_substr($assignment['title'], 0, 40));
$cleanTitle       = trim(preg_replace('/_+/', '_', $cleanTitle), '_');
$downloadFilename = "{$cleanSubjectCode}_Assignment_{$assignmentId}_{$cleanTitle}.{$ext}";

// ─── 5. Stream File Securely with HTTP Headers ────────────────
// Discard any previous buffer output to avoid corrupted binary downloads
if (ob_get_level()) {
    ob_end_clean();
}

$fileSize = filesize($realFilePath);

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0, private');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

// Read and stream file in chunks for memory safety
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
