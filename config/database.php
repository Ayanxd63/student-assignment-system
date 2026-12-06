<?php
// Database connection for the Student Assignment Submission System.
//
// Every page in the project includes this file. It opens one shared
// MySQL connection ($pdo) that the whole system uses. Change the
// settings below if the database moves to another server.

// --- Settings ---
// These are the default XAMPP values. On a live server, use a
// proper username and password instead of root with no password.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'student_assignment_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- How we connect ---
// PDO with prepared statements keeps our queries safe from SQL injection.
// If something goes wrong, PDO throws an error instead of failing silently.
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // Throw errors as exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Results come back as arrays
    PDO::ATTR_EMULATE_PREPARES => false,             // Use real prepared statements
];

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        $options
    );
} catch (PDOException $e) {
    // On some Windows setups '127.0.0.1' fails but 'localhost' works,
    // so we try that once before giving up.
    try {
        $pdo = new PDO(
            "mysql:host=localhost;dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
            DB_USER,
            DB_PASS,
            $options
        );
    } catch (PDOException $e2) {
        // Write the real error to the server log only - never show it on screen.
        error_log('Database connection failed: ' . $e2->getMessage());

        // A short, plain message for the user.
        die('<h3>Database Connection Failed</h3>'
            . '<p>Could not connect to MySQL. Please check that MySQL is running in XAMPP '
            . 'and the database "' . htmlspecialchars(DB_NAME) . '" has been imported.</p>');
    }
}
