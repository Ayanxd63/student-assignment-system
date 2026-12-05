<?php
/**
 * ============================================================
 * navbar.php — Navigation Bar (reusable)
 * ============================================================
 * Project : Student Assignment Submission System
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This file outputs the top navigation bar shown on every page.
 * It must be included AFTER header.php.
 *
 * The navbar automatically changes based on login status:
 *  - Logged out → shows Login & Register buttons
 *  - Logged in  → shows user name, role badge, and Logout link
 *
 * Usage:
 *   include '../includes/navbar.php';
 */

// Load the auth helpers so we can check login status.
// require_once prevents the file from being included more than once.
require_once __DIR__ . '/auth.php';
?>

<!-- ── Bootstrap Navbar ─────────────────────────────────────── -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container">

        <!-- Brand / Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php">
            <i class="bi bi-mortarboard-fill fs-3 text-warning"></i>
            <div>
                <span class="d-block lh-1">GDC Totakan</span>
                <small class="d-block fw-normal text-white-50" style="font-size: 0.72rem; letter-spacing: 0.5px;">Assignment System</small>
            </div>
        </a>

        <!-- Hamburger button — shown on small screens (mobile) -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Collapsible nav links -->
        <div class="collapse navbar-collapse" id="mainNavbar">

            <!-- Left side links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-house-door-fill me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#programs">
                        <i class="bi bi-book-half me-1"></i>Academic Programs
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#features">
                        <i class="bi bi-stars me-1"></i>Features
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#team">
                        <i class="bi bi-people-fill me-1"></i>Team
                    </a>
                </li>

                <?php if (isLoggedIn()): ?>
                    <!-- Links shown only when the user is logged in -->
                    <?php if (getUserRole() === ROLE_ADMIN): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>Admin Panel
                            </a>
                        </li>
                    <?php elseif (getUserRole() === ROLE_TEACHER): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="teacher/dashboard.php">
                                <i class="bi bi-easel2-fill me-1"></i>Teacher Panel
                            </a>
                        </li>
                    <?php elseif (getUserRole() === ROLE_STUDENT): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="student/dashboard.php">
                                <i class="bi bi-person-workspace me-1"></i>My Dashboard
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <!-- Right side: Auth buttons OR user info -->
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">

                <?php if (isLoggedIn()): ?>
                    <!-- ── Logged-In State ── -->
                    <li class="nav-item">
                        <span class="badge role-badge-<?= htmlspecialchars(getUserRole()) ?> text-uppercase px-3 py-2">
                            <i class="bi bi-person-fill me-1"></i>
                            <?= htmlspecialchars(getUserRole()) ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="navbar-text text-white fw-semibold">
                            <?= htmlspecialchars(getUserName()) ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </a>
                    </li>

                <?php else: ?>
                    <!-- ── Logged-Out State ── -->
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm fw-semibold px-3 text-dark" href="register.php">
                            <i class="bi bi-person-plus-fill me-1"></i>Create Account
                        </a>
                    </li>
                <?php endif; ?>

            </ul>
        </div><!-- /.navbar-collapse -->
    </div><!-- /.container -->
</nav>
