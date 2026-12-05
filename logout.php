<?php
/**
 * ============================================================
 * logout.php — Logout Handler
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * This file logs the user out by destroying their session
 * and then redirects them to the login page.
 *
 * HOW SESSIONS WORK:
 *  - When a user logs in, we store their info in $_SESSION.
 *  - $_SESSION data lives on the SERVER, not in the browser.
 *  - The browser only holds a session cookie with an ID.
 *  - To log out, we:
 *      1. Clear all session variables ($_SESSION = [])
 *      2. Destroy the session data on the server
 *      3. Delete the session cookie from the browser
 *      4. Redirect to login
 */

// Start (or resume) the session so we can clear it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Step 1: Clear all session variables stored in memory
$_SESSION = [];

// Step 2: Destroy the session cookie in the browser
// This deletes the PHPSESSID cookie so the session can't be resumed.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),      // Cookie name (usually PHPSESSID)
        '',                  // Empty value
        time() - 42000,      // Expire in the past = delete immediately
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Step 3: Destroy all session data stored on the server
session_destroy();

// Step 4: Redirect to the login page with a success message
// We start a new session just to pass the flash message
session_start();
$_SESSION['flash_success'] = 'You have been logged out successfully.';

// Send the user to login.php
header('Location: login.php');
exit(); // Always call exit() after a header redirect
?>
