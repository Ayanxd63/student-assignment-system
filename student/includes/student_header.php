<?php
/**
 * ============================================================
 * student_header.php — Reusable HTML Head for Student Panel
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : Ibad Ullah, Muhammad Ilyas, Haroon Rashid
 * ============================================================
 */
$pageTitle = $pageTitle ?? 'Student Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Student Portal — GDC Totakan</title>
    <meta name="description" content="Government Degree College Totakan — Student Portal for viewing subjects, assignments, and tracking academic submissions.">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Shared Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">

    <!-- Student Panel Specific Styles -->
    <link href="../assets/css/student.css" rel="stylesheet">
</head>
<body>
<div class="admin-layout">
