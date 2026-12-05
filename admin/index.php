<?php
/**
 * admin/index.php — Forward to Dashboard
 */
require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);
redirect('dashboard.php');
