<?php
/**
 * ============================================================
 * index.php — Student Portal Entry Redirect
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 */
require_once '../includes/auth.php';
requireRole(ROLE_STUDENT);
redirect('dashboard.php');
