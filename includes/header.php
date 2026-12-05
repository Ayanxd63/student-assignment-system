<?php
/**
 * ============================================================
 * header.php — HTML Head Section (reusable)
 * ============================================================
 * Project : Student Assignment Submission System
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This file outputs the <head> section of every HTML page.
 * Include it at the very TOP of every PHP page.
 *
 * Usage:
 *   $pageTitle = "Login";          // Set a page-specific title
 *   include '../includes/header.php';
 *
 * The variable $pageTitle can be set BEFORE including this file.
 * If not set, it defaults to "Student Assignment System".
 */

// If the page didn't set a title, use a default one.
$pageTitle = $pageTitle ?? 'Student Assignment System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Character encoding — required for all HTML5 pages -->
    <meta charset="UTF-8">

    <!-- Makes the page look good on mobile devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO description — helps search engines and browsers understand the page -->
    <meta name="description" content="Government Degree College Totakan — Student Assignment Submission System. Online platform for teachers and students.">

    <!-- Page title shown in the browser tab -->
    <title><?= htmlspecialchars($pageTitle ?? 'Student Assignment Submission System') ?> | GDC Totakan</title>

    <!-- ── Bootstrap 5 CSS (from CDN) ── -->
    <!-- Bootstrap gives us a responsive grid and ready-made UI components -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- ── Bootstrap Icons ── -->
    <!-- Free icon library that pairs perfectly with Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- ── Google Fonts: Inter ── -->
    <!-- Clean, professional font used by many modern applications -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- ── Custom Stylesheet ── -->
    <link href="<?= ($assetsPrefix ?? '') ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
