<?php
/**
 * ============================================================
 * index.php — Landing Page (Home)
 * ============================================================
 * Project : Student Assignment Submission System
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This is the first page users see when they visit the site.
 * It explains what the system does and links to Login/Register.
 *
 * NOTE: No database queries are needed on this page yet.
 *       This is a static informational landing page.
 */

// Load authentication helpers before output so sessions start cleanly
require_once 'includes/auth.php';

// Set the page title — header.php will use this variable
$pageTitle = 'Welcome';

// Load the reusable header (HTML <head>, opening <body>)
include 'includes/header.php';

// Load the reusable navigation bar
include 'includes/navbar.php';
?>

<!-- ── HERO SECTION ──────────────────────────────────────────── -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">

            <!-- Left Column: Text Content -->
            <div class="col-lg-7">

                <!-- College Eyebrow Badge -->
                <div class="hero-badge">
                    <i class="bi bi-bank2"></i>
                    Government Degree College Totakan
                </div>

                <!-- Main heading -->
                <h1 class="hero-title mb-3">
                    Student Assignment<br>
                    <span class="highlight">Submission System</span>
                </h1>

                <!-- Subheading -->
                <p class="hero-subtitle mb-4">
                    A centralized academic platform connecting teachers and students across multiple departments.
                    Publish assignments, track deadlines, upload coursework, and receive grading &amp; feedback online.
                </p>

                <!-- Call-to-Action buttons -->
                <div class="d-flex flex-wrap gap-3">
                    <a href="register.php" class="btn btn-warning btn-lg fw-bold px-4 text-dark shadow-sm">
                        <i class="bi bi-person-plus-fill me-2"></i>Create Account
                    </a>
                    <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </a>
                    <a href="#programs" class="btn btn-link text-white text-decoration-none px-3 align-self-center">
                        <i class="bi bi-arrow-down-circle me-1"></i>Explore Programs
                    </a>
                </div>

                <!-- Team attribution -->
                <p class="mt-4 mb-0" style="opacity:.8; font-size:.85rem;">
                    <i class="bi bi-shield-check me-1 text-warning"></i>
                    Final Year Project &mdash; <strong>Ibad Ullah &bull; Muhammad Ilyas &bull; Haroon Rashid</strong>
                </p>

            </div><!-- /.col -->

            <!-- Right Column: Academic System Overview Card -->
            <div class="col-lg-5">
                <div class="hero-illustration">
                    <i class="bi bi-mortarboard-fill"></i>
                    <h5 class="fw-bold mb-1">GDC Totakan Portal</h5>
                    <p style="opacity:.85; font-size:.9rem;">
                        Supporting BS, AD &amp; ADS Programs
                    </p>

                    <!-- Mini stats -->
                    <div class="stat-row">
                        <div class="stat-item">
                            <span class="stat-num">5</span>
                            <span class="stat-label">Programs</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">3</span>
                            <span class="stat-label">User Roles</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">8</span>
                            <span class="stat-label">BS Semesters</span>
                        </div>
                    </div>
                </div>
            </div><!-- /.col -->

        </div><!-- /.row -->
    </div><!-- /.container -->
</section>


<!-- ── ACADEMIC PROGRAMS & DEPARTMENTS SECTION ───────────────── -->
<section id="programs" class="section-pad bg-white">
    <div class="container">

        <!-- Section Heading -->
        <div class="text-center mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold text-uppercase"
                style="letter-spacing:1px; font-size: 0.8rem;">
                Academic Structure
            </span>
            <h2 class="section-title mt-2">Programs &amp; Departments</h2>
            <p class="section-subtitle mt-2">
                The assignment submission system supports diverse academic departments and semester programs at
                Government Degree College Totakan.
            </p>
        </div>

        <div class="row g-4">

            <!-- Program 1: BS Computer Science -->
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center hover-lift"
                    style="border-top: 4px solid #2563eb !important;">
                    <div class="feature-icon blue mb-3">
                        <i class="bi bi-laptop"></i>
                    </div>
                    <h5 class="fw-bold">BS Computer Science</h5>
                    <span class="badge bg-primary mb-2 align-self-center">8 Semesters (1st – 8th)</span>
                    <p class="text-muted small">
                        Programming, web technologies, software engineering, databases, and advanced computer science
                        coursework submissions.
                    </p>
                </div>
            </div>

            <!-- Program 2: BS Urdu -->
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center hover-lift"
                    style="border-top: 4px solid #7c3aed !important;">
                    <div class="feature-icon purple mb-3">
                        <i class="bi bi-translate"></i>
                    </div>
                    <h5 class="fw-bold">BS Urdu</h5>
                    <span class="badge bg-secondary mb-2 align-self-center">8 Semesters (1st – 8th)</span>
                    <p class="text-muted small">
                        Classical and modern Urdu literature, linguistics, literary critique, and assignment essay
                        submissions.
                    </p>
                </div>
            </div>

            <!-- Program 3: BS Mathematics -->
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center hover-lift"
                    style="border-top: 4px solid #0891b2 !important;">
                    <div class="feature-icon cyan mb-3">
                        <i class="bi bi-calculator"></i>
                    </div>
                    <h5 class="fw-bold">BS Mathematics</h5>
                    <span class="badge bg-info text-white mb-2 align-self-center">8 Semesters (1st – 8th)</span>
                    <p class="text-muted small">
                        Calculus, algebra, numerical methods, differential equations, and problem set assignment
                        submissions.
                    </p>
                </div>
            </div>

            <!-- Program 4: AD (Associate Degree) -->
            <div class="col-md-6 col-lg-6 fade-in-up">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center hover-lift"
                    style="border-top: 4px solid #16a34a !important;">
                    <div class="feature-icon green mb-3">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h5 class="fw-bold">Associate Degree (AD)</h5>
                    <span class="badge bg-success mb-2 align-self-center">Configurable Semesters</span>
                    <p class="text-muted small">
                        Associate Degree programs with customizable semester durations and subject mappings configured
                        dynamically by administrators.
                    </p>
                </div>
            </div>

            <!-- Program 5: ADS (Associate Degree in Science) -->
            <div class="col-md-6 col-lg-6 fade-in-up">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 text-center hover-lift"
                    style="border-top: 4px solid #d97706 !important;">
                    <div class="feature-icon bg-warning-subtle text-warning mb-3">
                        <i class="bi bi-radioactive"></i>
                    </div>
                    <h5 class="fw-bold">Associate Degree in Science (ADS)</h5>
                    <span class="badge bg-warning text-dark mb-2 align-self-center">Configurable Semesters</span>
                    <p class="text-muted small">
                        Two-year science track programs with teacher assignments, practical submissions, and
                        administrator-managed subject lists.
                    </p>
                </div>
            </div>

        </div><!-- /.row -->

        <div class="alert alert-info mt-4 d-flex align-items-center rounded-3">
            <i class="bi bi-info-circle-fill fs-4 me-3"></i>
            <div>
                <strong>Dynamic Academic Management:</strong>
                Subjects are dynamically mapped to Programs, Semesters, and Teachers by the Administrators and are not
                hardcoded.
            </div>
        </div>

    </div><!-- /.container -->
</section>


<!-- ── FEATURES SECTION ──────────────────────────────────────── -->
<section id="features" class="section-pad" style="background:#f8fafc;">
    <div class="container">

        <!-- Section heading -->
        <div class="text-center mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold text-uppercase"
                style="letter-spacing:1px; font-size: 0.8rem;">
                Platform Capabilities
            </span>
            <h2 class="section-title mt-2">Key Features</h2>
            <p class="section-subtitle mt-2">
                Everything college teachers and students need to streamline assignment workflow.
            </p>
        </div>

        <!-- 4 feature cards -->
        <div class="row g-4">

            <div class="col-sm-6 col-lg-3 fade-in-up">
                <div class="feature-card">
                    <div class="feature-icon blue">
                        <i class="bi bi-plus-circle-fill"></i>
                    </div>
                    <h5>Create Assignments</h5>
                    <p>Teachers can create assignments with titles, detailed instructions, deadlines, and file criteria.
                    </p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3 fade-in-up">
                <div class="feature-card">
                    <div class="feature-icon purple">
                        <i class="bi bi-cloud-upload-fill"></i>
                    </div>
                    <h5>Online Submission</h5>
                    <p>Students can upload their coursework files securely before the scheduled deadline expires.</p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3 fade-in-up">
                <div class="feature-card">
                    <div class="feature-icon cyan">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <h5>Marks &amp; Feedback</h5>
                    <p>Teachers review submissions, allocate marks, and provide constructive written feedback.</p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3 fade-in-up">
                <div class="feature-card">
                    <div class="feature-icon green">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5>Deadline Tracking</h5>
                    <p>Clear visibility on submission status, active deadlines, and upcoming academic cut-offs.</p>
                </div>
            </div>

        </div><!-- /.row -->
    </div><!-- /.container -->
</section>


<!-- ── WHO USES IT? SECTION ──────────────────────────────────── -->
<section class="section-pad bg-white">
    <div class="container">

        <div class="text-center mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold text-uppercase"
                style="letter-spacing:1px; font-size: 0.8rem;">
                Role-Based Architecture
            </span>
            <h2 class="section-title mt-2">Three System Roles</h2>
            <p class="section-subtitle mt-2">
                Tailored interfaces and permissions for each category of college users.
            </p>
        </div>

        <div class="row g-4 justify-content-center">

            <!-- Admin Role Card -->
            <div class="col-md-4 col-sm-6 fade-in-up">
                <div class="role-card admin h-100">
                    <i class="bi bi-shield-lock-fill"></i>
                    <h5>1. Administrator</h5>
                    <p>
                        Manages programs, semesters, dynamic subjects, teacher assignments, registered students, and
                        system configuration.
                    </p>
                </div>
            </div>

            <!-- Teacher Role Card -->
            <div class="col-md-4 col-sm-6 fade-in-up">
                <div class="role-card teacher h-100">
                    <i class="bi bi-easel2-fill"></i>
                    <h5>2. Teacher</h5>
                    <p>
                        Views assigned subjects, creates assignments with deadlines, downloads student submissions,
                        grades, and provides feedback.
                    </p>
                </div>
            </div>

            <!-- Student Role Card -->
            <div class="col-md-4 col-sm-6 fade-in-up">
                <div class="role-card student h-100">
                    <i class="bi bi-person-workspace"></i>
                    <h5>3. Student</h5>
                    <p>
                        Enrolls in program/semester, views course subjects &amp; assignments, downloads instructions,
                        submits work, and checks marks.
                    </p>
                </div>
            </div>

        </div><!-- /.row -->
    </div><!-- /.container -->
</section>


<!-- ── HOW IT WORKS SECTION ──────────────────────────────────── -->
<section class="section-pad" style="background:#f8fafc;">
    <div class="container">

        <div class="text-center mb-5">
            <h2 class="section-title">How The System Works</h2>
            <p class="section-subtitle mt-2">
                A simple three-step academic workflow from assignment creation to grading.
            </p>
        </div>

        <div class="row g-4 align-items-center">

            <!-- Step 1 -->
            <div class="col-md-4 text-center fade-in-up">
                <div class="d-flex justify-content-center mb-3">
                    <div class="step-number" style="width:56px;height:56px;font-size:1.4rem;">1</div>
                </div>
                <h5 class="fw-bold mb-2">Register &amp; Authenticate</h5>
                <p class="text-muted">Students and teachers create accounts and access their personalized academic
                    dashboard.</p>
            </div>

            <!-- Step 2 -->
            <div class="col-md-4 text-center fade-in-up">
                <div class="d-flex justify-content-center mb-3">
                    <div class="step-number" style="width:56px;height:56px;font-size:1.4rem;">2</div>
                </div>
                <h5 class="fw-bold mb-2">Post &amp; View Assignments</h5>
                <p class="text-muted">Teachers publish assignments for their assigned subjects. Students view active
                    coursework and deadlines.</p>
            </div>

            <!-- Step 3 -->
            <div class="col-md-4 text-center fade-in-up">
                <div class="d-flex justify-content-center mb-3">
                    <div class="step-number" style="width:56px;height:56px;font-size:1.4rem;">3</div>
                </div>
                <h5 class="fw-bold mb-2">Submit &amp; Receive Marks</h5>
                <p class="text-muted">Students upload work before cut-off. Teachers evaluate, assign scores, and provide
                    return feedback.</p>
            </div>

        </div><!-- /.row -->
    </div><!-- /.container -->
</section>


<!-- ── PROJECT TEAM & ADMINISTRATORS SECTION ─────────────────── -->
<section id="team" class="section-pad bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold text-uppercase"
                style="letter-spacing:1px; font-size: 0.8rem;">
                Project Team &amp; Administrators
            </span>
            <h2 class="section-title mt-2">Government Degree College Totakan</h2>
            <p class="section-subtitle mt-2">
                Final Year Project developed by the administrative and engineering team.
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-md-4 col-sm-6 text-center fade-in-up">
                <div class="p-4 border rounded-4 bg-light h-100 shadow-sm">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3"
                        style="width: 70px; height: 70px; font-size: 1.8rem;">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Ibad Ullah</h5>
                    <span class="badge bg-primary-subtle text-primary mb-2">Administrator / Team Member</span>
                    <p class="text-muted small mb-0">Government Degree College Totakan</p>
                </div>
            </div>

            <div class="col-md-4 col-sm-6 text-center fade-in-up">
                <div class="p-4 border rounded-4 bg-light h-100 shadow-sm">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3"
                        style="width: 70px; height: 70px; font-size: 1.8rem;">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Muhammad Ilyas</h5>
                    <span class="badge bg-primary-subtle text-primary mb-2">Administrator / Team Member</span>
                    <p class="text-muted small mb-0">Government Degree College Totakan</p>
                </div>
            </div>

            <div class="col-md-4 col-sm-6 text-center fade-in-up">
                <div class="p-4 border rounded-4 bg-light h-100 shadow-sm">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3"
                        style="width: 70px; height: 70px; font-size: 1.8rem;">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Haroon Rashid</h5>
                    <span class="badge bg-primary-subtle text-primary mb-2">Administrator / Team Member</span>
                    <p class="text-muted small mb-0">Government Degree College Totakan</p>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ── CTA (Call To Action) BANNER ───────────────────────────── -->
<section class="py-5" style="background: linear-gradient(135deg, #1e40af, #7c3aed);">
    <div class="container text-center text-white">
        <h2 class="fw-bold mb-2" style="font-size:1.8rem;">Ready to get started?</h2>
        <p class="mb-4" style="opacity:.85;">
            Join the Government Degree College Totakan assignment submission portal.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="register.php" class="btn btn-warning btn-lg fw-bold px-5 text-dark shadow-sm">
                <i class="bi bi-person-plus-fill me-2"></i>Create Account
            </a>
            <a href="login.php" class="btn btn-outline-light btn-lg px-5">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </a>
        </div>
    </div>
</section>


<?php
// Load the reusable footer (Bootstrap JS, closing tags)
include 'includes/footer.php';
?>