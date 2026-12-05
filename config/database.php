<?php
/**
 * ============================================================
 * database.php — Database Configuration & Connection
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 *
 * This file creates ONE reusable PDO database connection.
 * All other files include this file to communicate with MySQL.
 *
 * WHY PDO?
 *  - Prepared statements prevent SQL Injection attacks.
 *  - Native support for utf8mb4 encoding (supports all languages + emojis).
 *  - Object-oriented exception handling with secure error masking.
 */

// ─── Database Credentials ────────────────────────────────────
if (!defined('DB_HOST'))    define('DB_HOST', '127.0.0.1');            // IPv4 loopback for reliable Windows connectivity
if (!defined('DB_PORT'))    define('DB_PORT', 3306);                   // Standard MySQL port
if (!defined('DB_NAME'))    define('DB_NAME', 'student_assignment_system'); // Target database name
if (!defined('DB_USER'))    define('DB_USER', 'root');                 // Default XAMPP MySQL user
if (!defined('DB_PASS'))    define('DB_PASS', '');                     // Default XAMPP MySQL password
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');           // Full Unicode character set

// ─── PDO Configuration Options ───────────────────────────────
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Throw PDOException on query errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                   // Use native prepared statements
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
];

// ─── Establish Connection ────────────────────────────────────
$dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // If 127.0.0.1 connection fails, attempt fallback to localhost
    try {
        $dsnFallback = "mysql:host=localhost;dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsnFallback, DB_USER, DB_PASS, $options);
    } catch (PDOException $eFallback) {
        // Securely log technical error details to server log without exposing to browser
        error_log('Database connection error: ' . $eFallback->getMessage());
        
        // Show clean, safe message to the user
        die("<div style='font-family:sans-serif;max-width:600px;margin:50px auto;padding:25px;background:#ffffff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);border-left:5px solid #dc3545;'>
                <h3 style='color:#dc3545;margin-top:0;'>&#9888; Database Connection Failed</h3>
                <p style='color:#495057;'>Could not connect to the MySQL database server. Please verify:</p>
                <ul style='color:#495057;line-height:1.8;'>
                    <li>XAMPP MySQL is active (click <strong>Start</strong> in XAMPP Control Panel).</li>
                    <li>The database <strong>" . htmlspecialchars(DB_NAME) . "</strong> has been imported in phpMyAdmin.</li>
                </ul>
                <p style='color:#6c757d;font-size:0.88rem;margin-bottom:0;'>Technical diagnostics have been securely recorded.</p>
             </div>");
    }
}
?>
