<?php
/**
 * ============================================================
 * upload_helper.php — Secure File Upload Handler
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 */

// Max file size: 10 Megabytes
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);

// Allowed extensions whitelist (lowercase only)
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip']);

// Allowed MIME types
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain',
    'application/zip',
    'application/x-zip-compressed',
    'application/octet-stream', // Some browsers send octet-stream for zip/docx
]);

/**
 * Validates and saves an uploaded assignment attachment.
 *
 * @param array $file $_FILES['attachment'] array
 * @param string &$error Error message output
 * @return string|null Relative file path on success, null on failure/no file
 */
function handleAssignmentAttachment(array $file, ?string &$error): ?string {
    $error = null;

    // Check if a file was actually uploaded
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Optional upload, nothing uploaded
    }

    // Check PHP upload error codes
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $error = 'The uploaded file exceeds the server size limit (max 10MB).';
            return null;
        case UPLOAD_ERR_PARTIAL:
            $error = 'The file was only partially uploaded. Please try again.';
            return null;
        default:
            $error = 'An error occurred during file upload (code ' . (int)$file['error'] . ').';
            return null;
    }

    // Check file size
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'File size exceeds maximum allowed limit of 10MB.';
        return null;
    }

    if ($file['size'] === 0) {
        $error = 'The uploaded file is empty.';
        return null;
    }

    // Extract & sanitize extension
    $origName = basename($file['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    if (empty($ext) || !in_array($ext, ALLOWED_EXTENSIONS, true)) {
        $error = 'Invalid file type. Allowed formats: ' . strtoupper(implode(', ', ALLOWED_EXTENSIONS));
        return null;
    }

    // Extra check: block double-extension tricks (e.g. shell.php.pdf)
    if (preg_match('/\.(php|phtml|php3|php4|php5|php7|phps|phar|inc|exe|sh|bat|cmd|js)\./i', $origName)) {
        $error = 'Dangerous file naming pattern detected. Upload rejected.';
        return null;
    }

    // Check MIME type using finfo if available
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($mimeType && !in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
            // Also allow text/plain for text files
            if (!($ext === 'txt' && strpos($mimeType, 'text/') === 0)) {
                $error = "MIME type verification failed ({$mimeType}). Please upload a valid document or archive.";
                return null;
            }
        }
    }

    // Prepare target directory
    $uploadDir = __DIR__ . '/../../uploads/assignments/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique safe filename
    $safeName = 'asg_' . bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $safeName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $error = 'Failed to save the uploaded file on the server. Please check directory permissions.';
        return null;
    }

    // Return relative path for database storage
    return 'uploads/assignments/' . $safeName;
}

/**
 * Safely deletes an assignment attachment file from disk.
 *
 * @param string|null $relativePath Relative path stored in DB
 * @return bool True if deleted or didn't exist, false if deletion failed
 */
function deleteAttachmentFile(?string $relativePath): bool {
    if (empty($relativePath)) {
        return true;
    }

    // Prevent directory traversal
    $cleanRelative = str_replace(['../', '..\\'], '', $relativePath);
    $absolutePath = __DIR__ . '/../../' . $cleanRelative;

    if (file_exists($absolutePath) && is_file($absolutePath)) {
        return @unlink($absolutePath);
    }

    return true;
}

/**
 * Returns a human-friendly file size.
 */
function formatFileSize(int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Returns a suitable Bootstrap icon class for a file extension.
 */
function getFileIcon(string $filename): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    switch ($ext) {
        case 'pdf':
            return 'bi-file-earmark-pdf-fill text-danger';
        case 'doc':
        case 'docx':
            return 'bi-file-earmark-word-fill text-primary';
        case 'ppt':
        case 'pptx':
            return 'bi-file-earmark-ppt-fill text-warning';
        case 'zip':
            return 'bi-file-earmark-zip-fill text-info';
        case 'txt':
            return 'bi-file-earmark-text-fill text-secondary';
        default:
            return 'bi-file-earmark-arrow-down-fill text-primary';
    }
}
