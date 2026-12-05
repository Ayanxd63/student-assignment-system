<?php
/**
 * ============================================================
 * auth.php — Authentication Helper Functions
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * This file contains helper functions for managing user sessions.
 * Include this file in any page that needs login/logout logic.
 *
 * NOTE: Full authentication logic (DB check, login, register)
 *       will be added in a later development phase.
 */

// Start a PHP session if one isn't already running.
// Sessions let us remember who is logged in across pages.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Constants for User Roles ────────────────────────────────
// Using constants avoids typos when checking roles.
define('ROLE_ADMIN',   'admin');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');

// ─── Helper Functions ────────────────────────────────────────

/**
 * Resolve login page URL whether called from root or subdirectories
 */
function getLoginUrl(): string {
    if (file_exists(__DIR__ . '/../login.php')) {
        // If current script is in admin/ or another subfolder
        $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($scriptPath, '/admin/') !== false || strpos($scriptPath, '/teacher/') !== false || strpos($scriptPath, '/student/') !== false) {
            return '../login.php';
        }
    }
    return 'login.php';
}

/**
 * Resolve home page URL whether called from root or subdirectories
 */
function getHomeUrl(): string {
    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($scriptPath, '/admin/') !== false || strpos($scriptPath, '/teacher/') !== false || strpos($scriptPath, '/student/') !== false) {
        return '../index.php';
    }
    return 'index.php';
}

/**
 * isLoggedIn()
 * Returns TRUE if a user is currently logged in, FALSE otherwise.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * getUserId()
 * Returns the primary key id of the logged-in user.
 */
function getUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * getUserRole()
 * Returns the role of the logged-in user ('admin', 'teacher', 'student').
 * Returns NULL if nobody is logged in.
 */
function getUserRole(): ?string {
    return $_SESSION['role'] ?? null;
}

/**
 * getUserName()
 * Returns the full name of the logged-in user.
 * Returns 'Guest' if nobody is logged in.
 */
function getUserName(): string {
    return $_SESSION['full_name'] ?? 'Guest';
}

/**
 * getUserEmail()
 * Returns the email of the logged-in user.
 */
function getUserEmail(): string {
    return $_SESSION['email'] ?? '';
}

/**
 * requireLogin()
 * Redirects the user to login.php if they are NOT logged in.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . getLoginUrl());
        exit();
    }
}

/**
 * requireRole($role)
 * Redirects user if they don't have the required role.
 *
 * @param string $role — The required role constant
 */
function requireRole(string $role): void {
    requireLogin(); // First, make sure user is logged in
    if (getUserRole() !== $role) {
        header('Location: ' . getHomeUrl());
        exit();
    }
}

/**
 * redirect($url)
 * A simple helper to redirect the browser to a new URL and stop the script.
 *
 * @param string $url — The URL to redirect to
 */
function redirect(string $url): void {
    header("Location: $url");
    exit();
}

/**
 * csrf_token()
 * Generates and returns a CSRF token for the session.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * verify_csrf_token($token)
 * Verifies a submitted CSRF token against the session.
 */
function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * setFlash($type, $message)
 * Sets a flash message in session ('success', 'error', 'info', 'warning').
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * getFlash($type)
 * Retrieves and clears a flash message.
 */
function getFlash(string $type): ?string {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

/**
 * hasFlash($type)
 * Checks if a flash message exists.
 */
function hasFlash(string $type): bool {
    return isset($_SESSION['flash_' . $type]);
}
?>
