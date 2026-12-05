<?php
/**
 * ============================================================
 * index.php — Teacher Panel Entry Point
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 * Redirects to the teacher dashboard.
 * Security check is handled inside dashboard.php via requireRole().
 */
header('Location: dashboard.php');
exit();
