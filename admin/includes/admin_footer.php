<?php
/**
 * ============================================================
 * admin_footer.php — Reusable Footer for Admin Panel
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */
?>
        <!-- Admin Footer -->
        <footer class="bg-white border-top py-3 px-4 text-muted small mt-auto">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div>
                    &copy; <?= date('Y') ?> <strong>Government Degree College Totakan</strong>. Student Assignment Submission System.
                </div>
                <div>
                    Administrators: <strong>Ibad Ullah &bull; Muhammad Ilyas &bull; Haroon Rashid</strong>
                </div>
            </div>
        </footer>

    </div><!-- /.admin-main -->
</div><!-- /.admin-layout -->

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmJvRVi82LzPJGqRsNORb2VfnMnp"
        crossorigin="anonymous"></script>

<!-- Admin Interactions JS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn && sidebar && backdrop) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });

        backdrop.addEventListener('click', function() {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // Auto-dismiss alerts with .auto-dismiss class
    document.querySelectorAll('.alert.auto-dismiss').forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 4000);
    });
});
</script>
</body>
</html>
