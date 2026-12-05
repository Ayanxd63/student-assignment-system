<?php
/**
 * ============================================================
 * notifications.php — Admin Notifications Page
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * Step    : 13 — Notification System
 * ============================================================
 */

require_once '../includes/auth.php';
requireRole(ROLE_ADMIN);
require_once '../config/database.php';
require_once '../includes/notifications.php';

$pageTitle   = 'Notifications';
$currentPage = 'notifications';

$userId = getUserId();

// ─── Handle Form Actions (non-AJAX fallback) ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token invalid. Please try again.');
    } else {
        $act = $_POST['form_action'] ?? '';
        if ($act === 'mark_all_read') {
            markAllNotificationsRead($pdo, $userId);
            setFlash('success', 'All notifications marked as read.');
        } elseif ($act === 'mark_read' && !empty($_POST['notif_id'])) {
            markNotificationRead($pdo, (int)$_POST['notif_id'], $userId);
            setFlash('success', 'Notification marked as read.');
        } elseif ($act === 'delete' && !empty($_POST['notif_id'])) {
            deleteNotification($pdo, (int)$_POST['notif_id'], $userId);
            setFlash('success', 'Notification deleted.');
        }
    }
    header('Location: notifications.php');
    exit;
}

// ─── Pagination ───────────────────────────────────────────────
$perPage     = 15;
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPageNum - 1) * $perPage;

// ─── Filter ──────────────────────────────────────────────────
$filterRead = $_GET['read'] ?? 'all';  // all | unread | read

$whereClause = 'WHERE user_id = :uid';
$params      = [':uid' => $userId];
if ($filterRead === 'unread') {
    $whereClause .= ' AND is_read = 0';
} elseif ($filterRead === 'read') {
    $whereClause .= ' AND is_read = 1';
}

// ─── Count Total ─────────────────────────────────────────────
$totalNotifs = 0;
$unreadCount = countUnreadNotifications($pdo, $userId);
try {
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications $whereClause");
    $cStmt->execute($params);
    $totalNotifs = (int)$cStmt->fetchColumn();
} catch (PDOException $e) { /* ignore */ }

$totalPages = max(1, (int)ceil($totalNotifs / $perPage));
$currentPageNum = min($currentPageNum, $totalPages);

// ─── Fetch Notifications ──────────────────────────────────────
$notifications = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, title, message, type, related_id, link, is_read, created_at
        FROM notifications
        $whereClause
        ORDER BY created_at DESC
        LIMIT :lim OFFSET :off
    ");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_INT);
    }
    $stmt->bindValue(':lim', $perPage,  PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
    $stmt->execute();
    $notifications = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlash('error', 'Could not load notifications: ' . $e->getMessage());
}

require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
?>

<?php include 'includes/admin_topbar.php'; ?>

<!-- ── Page Content ─────────────────────────────────────────── -->
<main class="admin-main">
<div class="container-fluid px-4 py-4">

    <!-- Page Header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-bell-fill text-primary"></i>
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger" style="font-size:0.75rem;"><?= $unreadCount ?> Unread</span>
                <?php endif; ?>
            </h1>
            <p class="text-muted mb-0 small">Your in-app notifications &mdash; <?= $totalNotifs ?> total</p>
        </div>
        <?php if ($unreadCount > 0): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="csrf_token"   value="<?= csrf_token() ?>">
            <input type="hidden" name="form_action"  value="mark_all_read">
            <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-check2-all me-1"></i>Mark All Read
            </button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Flash Messages -->
    <?php if ($msg = getFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($msg = getFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <ul class="nav nav-pills gap-2">
                <?php
                $tabs = ['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'];
                foreach ($tabs as $val => $label):
                    $active = ($filterRead === $val) ? 'active' : '';
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $active ?>" href="?read=<?= $val ?>">
                        <?= $label ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Notification List -->
        <div class="card-body p-0">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-bell-slash fs-1 text-muted"></i>
                    <p class="mt-3 text-muted fw-semibold">No notifications found</p>
                    <p class="text-muted small">
                        <?= $filterRead === 'unread' ? 'You\'re all caught up!' : 'Nothing to show here.' ?>
                    </p>
                </div>
            <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($notifications as $n): ?>
                <li class="list-group-item list-group-item-action px-4 py-3 notification-item <?= $n['is_read'] ? '' : 'unread-notif' ?>"
                    data-id="<?= $n['id'] ?>"
                    id="notif-row-<?= $n['id'] ?>">
                    <div class="d-flex align-items-start gap-3">

                        <!-- Icon -->
                        <div class="notif-icon-wrap flex-shrink-0 rounded-circle d-flex align-items-center justify-content-center"
                             style="width:42px; height:42px; background: rgba(var(--bs-primary-rgb),0.1);">
                            <i class="bi <?= getNotificationIcon($n['type']) ?> <?= getNotificationColor($n['type']) ?> fs-5"></i>
                        </div>

                        <!-- Body -->
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="fw-semibold <?= $n['is_read'] ? 'text-muted' : 'text-dark' ?>"
                                      style="font-size:0.93rem;">
                                    <?= htmlspecialchars($n['title']) ?>
                                </span>
                                <?php if (!$n['is_read']): ?>
                                    <span class="badge bg-primary" style="font-size:0.65rem;">New</span>
                                <?php endif; ?>
                                <span class="badge bg-light text-secondary border" style="font-size:0.65rem;">
                                    <?= getNotificationTypeLabel($n['type']) ?>
                                </span>
                            </div>
                            <p class="mb-1 text-muted" style="font-size:0.875rem; line-height:1.5;">
                                <?= nl2br(htmlspecialchars($n['message'])) ?>
                            </p>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i><?= timeAgo($n['created_at']) ?>
                                    &mdash; <?= date('d M Y, g:i A', strtotime($n['created_at'])) ?>
                                </small>
                                <?php if (!empty($n['link'])): ?>
                                    <a href="<?= htmlspecialchars($n['link']) ?>" class="small text-primary text-decoration-none">
                                        <i class="bi bi-arrow-right-circle me-1"></i>View Details
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <?php if (!$n['is_read']): ?>
                            <form method="POST" class="d-inline form-mark-read">
                                <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                                <input type="hidden" name="form_action" value="mark_read">
                                <input type="hidden" name="notif_id"   value="<?= $n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success btn-mark-read"
                                        data-id="<?= $n['id'] ?>"
                                        title="Mark as read">
                                    <i class="bi bi-check2"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete this notification?')">
                                <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="notif_id"   value="<?= $n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top py-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <small class="text-muted">
                    Page <?= $currentPageNum ?> of <?= $totalPages ?>
                    &mdash; <?= $totalNotifs ?> notifications
                </small>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $currentPageNum <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?read=<?= $filterRead ?>&page=<?= $currentPageNum - 1 ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || abs($p - $currentPageNum) <= 2): ?>
                            <li class="page-item <?= $p === $currentPageNum ? 'active' : '' ?>">
                                <a class="page-link" href="?read=<?= $filterRead ?>&page=<?= $p ?>"><?= $p ?></a>
                            </li>
                            <?php elseif (abs($p - $currentPageNum) === 3): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <li class="page-item <?= $currentPageNum >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?read=<?= $filterRead ?>&page=<?= $currentPageNum + 1 ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</main>

<style>
.unread-notif { background-color: #f0f7ff; border-left: 3px solid var(--bs-primary); }
.notification-item { transition: background 0.2s; }
.notification-item:hover { background-color: #f8f9fa; }
</style>

<script>
// AJAX mark-as-read
document.querySelectorAll('.btn-mark-read').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        var id  = this.dataset.id;
        var row = document.getElementById('notif-row-' + id);
        fetch('ajax/notifications_handler.php', {
            method : 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body   : 'action=mark_read&id=' + id
        })
        .then(r => r.json())
        .then(function(data) {
            if (data.success) {
                if (row) row.classList.remove('unread-notif');
                var form = btn.closest('form');
                if (form) form.remove();
                else btn.remove();
                updateBellBadge(data.unread);
            } else {
                btn.closest('form').submit();
            }
        })
        .catch(function() {
            btn.closest('form').submit();
        });
    });
});

function updateBellBadge(count) {
    var badge = document.getElementById('notifBadge');
    if (!badge) return;
    if (count > 0) {
        badge.textContent = count;
        badge.style.display = '';
    } else {
        badge.style.display = 'none';
    }
}
</script>

<?php require_once 'includes/admin_footer.php'; ?>
