<?php
/**
 * ============================================================
 * footer.php — Page Footer (reusable)
 * ============================================================
 * Project : Student Assignment Submission System
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This file outputs the footer and closing HTML tags.
 * Include it at the very BOTTOM of every PHP page, just before </body>.
 *
 * Usage:
 *   include '../includes/footer.php';
 */
?>

<!-- ── Footer ───────────────────────────────────────────────── -->
<footer class="footer mt-auto py-4 bg-dark text-white">
    <div class="container">
        <div class="row align-items-center g-4">

            <!-- Left: Branding -->
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-mortarboard-fill text-warning fs-4"></i>
                    <span class="fw-bold fs-5 text-white">GDC Totakan</span>
                </div>
                <p class="text-white-50 small mb-1">
                    Student Assignment Submission System
                </p>
                <small class="text-secondary">
                    Government Degree College Totakan
                </small>
            </div>

            <!-- Centre: Quick Links -->
            <div class="col-md-4 mb-3 mb-md-0 text-md-center">
                <h6 class="text-uppercase text-secondary small mb-2 fw-semibold">Quick Navigation</h6>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-1">
                    <li><a href="index.php" class="footer-link">Home</a></li>
                    <li><a href="index.php#programs" class="footer-link">Academic Programs</a></li>
                    <li><a href="login.php" class="footer-link">Sign In</a></li>
                    <li><a href="register.php" class="footer-link">Create Account</a></li>
                </ul>
            </div>

            <!-- Right: Team info & Administrators -->
            <div class="col-md-4 text-md-end">
                <h6 class="text-uppercase text-secondary small mb-2 fw-semibold">Project Team / Administrators</h6>
                <div class="text-white-50 small">
                    1. <strong>Ibad Ullah</strong><br>
                    2. <strong>Muhammad Ilyas</strong><br>
                    3. <strong>Haroon Rashid</strong>
                </div>
                <small class="text-secondary d-block mt-1">Final Year Project &mdash; <?= date('Y') ?></small>
            </div>

        </div><!-- /.row -->

        <hr class="border-secondary mt-4 mb-3">

        <!-- Bottom bar: copyright -->
        <div class="text-center">
            <small class="text-secondary">
                &copy; <?= date('Y') ?> Government Degree College Totakan &mdash; Student Assignment Submission System. All rights reserved.
            </small>
        </div>

    </div><!-- /.container -->
</footer>

<!-- ── Bootstrap 5 JS Bundle (includes Popper) ── -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmJvRVi82LzPJGqRsNORb2VfnMnp"
        crossorigin="anonymous"></script>

<!-- ── Custom JavaScript ── -->
<script src="<?= ($assetsPrefix ?? '') ?>assets/js/script.js"></script>

</body>
</html>
