<?php
/**
 * ============================================================
 * admin_topbar.php — Admin Panel Header Bar
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 */

// Load notification count (requires DB connection already established)
$_adminUnread = 0;
$_adminRecentNotifs = [];
if (isLoggedIn() && isset($pdo)) {
    require_once __DIR__ . '/../../includes/notifications.php';
    $_adminUnread = countUnreadNotifications($pdo, getUserId());
    $_adminRecentNotifs = getRecentNotifications($pdo, getUserId(), 6);
}
?>
<header class="admin-topbar">

    <!-- Left: Mobile Toggle & College Branding -->
    <div class="d-flex align-items-center gap-3">
        <!-- Mobile Sidebar Toggle -->
        <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="topbar-college">
            <i class="bi bi-bank2 text-primary d-none d-sm-inline"></i>
            <div>
                <span class="d-block lh-1">Government Degree College Totakan</span>
                <small class="text-muted fw-normal" style="font-size: 0.75rem;">Student Assignment Submission System &bull; Admin Panel</small>
            </div>
        </div>
    </div>

    <!-- Right: Notification Bell + Profile -->
    <div class="d-flex align-items-center gap-3">
        <!-- View Public Site Link -->
        <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View Site</span>
        </a>

        <!-- ── Notification Bell ── -->
        <div class="dropdown">
            <button class="btn btn-sm btn-light border position-relative px-2 py-1"
                    type="button" id="notifDropdownBtn"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside"
                    aria-expanded="false" aria-label="Notifications">
                <i class="bi bi-bell-fill fs-6"></i>
                <?php if ($_adminUnread > 0): ?>
                <span id="notifBadge"
                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                      style="font-size:0.6rem; padding: 3px 5px;">
                    <?= $_adminUnread > 99 ? '99+' : $_adminUnread ?>
                </span>
                <?php else: ?>
                <span id="notifBadge"
                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                      style="font-size:0.6rem; padding:3px 5px; display:none;">0</span>
                <?php endif; ?>
            </button>

            <div class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-0"
                 style="width:360px; max-width:95vw;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light rounded-top">
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-bell me-1 text-primary"></i>Notifications
                        <?php if ($_adminUnread > 0): ?>
                            <span class="badge bg-danger ms-1"><?= $_adminUnread ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ($_adminUnread > 0): ?>
                    <button class="btn btn-link btn-sm p-0 text-primary text-decoration-none small"
                            id="topbarMarkAllRead">Mark all read</button>
                    <?php endif; ?>
                </div>

                <!-- Notification Items -->
                <div style="max-height: 320px; overflow-y: auto;" id="notifDropdownList">
                    <?php if (empty($_adminRecentNotifs)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-bell-slash text-muted fs-4"></i>
                            <p class="text-muted small mb-0 mt-2">No notifications yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($_adminRecentNotifs as $n): ?>
                        <div class="d-flex align-items-start gap-2 px-3 py-2 notif-item border-bottom
                                    <?= !$n['is_read'] ? 'bg-primary bg-opacity-10' : '' ?>"
                             style="transition: background 0.2s; cursor: pointer;"
                             data-id="<?= $n['id'] ?>"
                             data-read="<?= $n['is_read'] ?>">
                            <div class="flex-shrink-0 mt-1">
                                <i class="bi <?= getNotificationIcon($n['type']) ?> <?= getNotificationColor($n['type']) ?> fs-6"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="fw-semibold text-dark" style="font-size:0.82rem;">
                                        <?= htmlspecialchars(mb_substr($n['title'], 0, 45)) ?>
                                        <?= strlen($n['title']) > 45 ? '…' : '' ?>
                                    </span>
                                    <?php if (!$n['is_read']): ?>
                                        <span class="badge bg-primary ms-auto flex-shrink-0" style="font-size:0.58rem;">New</span>
                                    <?php endif; ?>
                                </div>
                                <p class="mb-0 text-muted" style="font-size:0.78rem; line-height:1.4; word-break:break-word;">
                                    <?= htmlspecialchars(mb_substr($n['message'], 0, 80)) ?>
                                    <?= strlen($n['message']) > 80 ? '…' : '' ?>
                                </p>
                                <small class="text-muted" style="font-size:0.72rem;">
                                    <?= timeAgo($n['created_at']) ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div class="px-3 py-2 border-top bg-light rounded-bottom text-center">
                    <a href="notifications.php" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-bell me-1"></i>View All Notifications
                    </a>
                </div>
            </div>
        </div>

        <!-- Admin Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm btn-light border d-flex align-items-center gap-2 dropdown-toggle py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="badge bg-danger text-uppercase px-2" style="font-size: 0.68rem;">Admin</span>
                <span class="fw-semibold text-dark d-none d-sm-inline">Welcome, <?= htmlspecialchars(getUserName()) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-bold text-dark"><?= htmlspecialchars(getUserName()) ?></div>
                    <small class="text-muted"><?= htmlspecialchars(getUserEmail()) ?></small>
                </li>
                <li><a class="dropdown-item py-2" href="dashboard.php"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</a></li>
                <li><a class="dropdown-item py-2" href="profile.php"><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</a></li>
                <li><a class="dropdown-item py-2" href="notifications.php"><i class="bi bi-bell me-2 text-primary"></i>Notifications</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2 text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
            </ul>
        </div>
    </div>

</header>

<script>
// AJAX mark-item-read on click in dropdown
document.querySelectorAll('.notif-item').forEach(function(item) {
    item.addEventListener('click', function() {
        var id   = this.dataset.id;
        var read = this.dataset.read;
        if (read == '0') {
            fetch('ajax/notifications_handler.php', {
                method : 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body   : 'action=mark_read&id=' + id
            }).then(r => r.json()).then(function(data) {
                if (data.success) updateBellBadge(data.unread);
            }).catch(console.error);
        }
    });
});

// Mark all read (topbar button)
var markAllBtn = document.getElementById('topbarMarkAllRead');
if (markAllBtn) {
    markAllBtn.addEventListener('click', function() {
        fetch('ajax/notifications_handler.php', {
            method : 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body   : 'action=mark_all_read'
        }).then(r => r.json()).then(function(data) {
            if (data.success) {
                updateBellBadge(0);
                document.querySelectorAll('.notif-item').forEach(function(el) {
                    el.classList.remove('bg-primary', 'bg-opacity-10');
                    var badge = el.querySelector('.badge.bg-primary');
                    if (badge) badge.remove();
                });
                markAllBtn.remove();
            }
        }).catch(console.error);
    });
}

function updateBellBadge(count) {
    var badge = document.getElementById('notifBadge');
    if (!badge) return;
    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.style.display = '';
    } else {
        badge.style.display = 'none';
    }
}
</script>
