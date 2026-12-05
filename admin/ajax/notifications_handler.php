<?php
/**
 * ============================================================
 * notifications_handler.php — AJAX Notification Actions
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * Step    : 13 — Notification System
 * ============================================================
 *
 * Handles AJAX POST requests for notification actions.
 * Returns JSON responses.
 *
 * Actions (POST field "action"):
 *   mark_read      — mark one notification as read  (requires: id)
 *   mark_all_read  — mark all notifications as read
 *   delete         — delete one notification         (requires: id)
 *   get_count      — return unread count (for polling)
 */

header('Content-Type: application/json');

require_once '../../includes/auth.php';
require_once '../../config/database.php';
require_once '../../includes/notifications.php';

// Must be logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = getUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'mark_read':
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            echo json_encode(['success' => false, 'message' => 'Invalid id']);
            exit;
        }
        $ok = markNotificationRead($pdo, $id, $userId);
        echo json_encode([
            'success' => $ok,
            'unread'  => countUnreadNotifications($pdo, $userId),
        ]);
        break;

    case 'mark_all_read':
        $ok = markAllNotificationsRead($pdo, $userId);
        echo json_encode([
            'success' => $ok,
            'unread'  => 0,
        ]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            echo json_encode(['success' => false, 'message' => 'Invalid id']);
            exit;
        }
        $ok = deleteNotification($pdo, $id, $userId);
        echo json_encode([
            'success' => $ok,
            'unread'  => countUnreadNotifications($pdo, $userId),
        ]);
        break;

    case 'get_count':
        echo json_encode([
            'success' => true,
            'unread'  => countUnreadNotifications($pdo, $userId),
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
