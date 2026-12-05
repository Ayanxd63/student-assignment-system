<?php
/**
 * ============================================================
 * notifications.php — Notification Helper Functions
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * Step    : 13 — Notification System
 * ============================================================
 *
 * Include this file AFTER config/database.php wherever
 * notification functions are needed.
 *
 * Functions:
 *   createNotification($pdo, $userId, $title, $message, $type, $relatedId, $link)
 *   countUnreadNotifications($pdo, $userId)
 *   getRecentNotifications($pdo, $userId, $limit)
 *   markNotificationRead($pdo, $notifId, $userId)
 *   markAllNotificationsRead($pdo, $userId)
 *   deleteNotification($pdo, $notifId, $userId)
 *   getNotificationIcon($type)
 *   getNotificationColor($type)
 */

/**
 * Create a new notification for a user.
 *
 * @param PDO    $pdo
 * @param int    $userId    Recipient user id (users.id)
 * @param string $title     Short headline (max 160 chars)
 * @param string $message   Full notification body
 * @param string $type      One of: assignment_new, assignment_due,
 *                          submission_received, grade_released, system, info
 * @param int|null $relatedId  Optional related row id
 * @param string|null $link  Optional URL for click-through
 * @return bool  true on success, false on failure
 */
function createNotification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    string $type = 'info',
    ?int $relatedId = null,
    ?string $link = null
): bool {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications
                (user_id, title, message, type, related_id, link)
            VALUES
                (:user_id, :title, :message, :type, :related_id, :link)
        ");
        return $stmt->execute([
            ':user_id'    => $userId,
            ':title'      => mb_substr($title, 0, 160),
            ':message'    => $message,
            ':type'       => $type,
            ':related_id' => $relatedId,
            ':link'       => $link,
        ]);
    } catch (PDOException $e) {
        // Fail silently — notifications should never break the main flow
        error_log('createNotification error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Count unread notifications for a user.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return int
 */
function countUnreadNotifications(PDO $pdo, int $userId): int {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM notifications
            WHERE user_id = :uid AND is_read = 0
        ");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Fetch recent notifications for a user (for dropdown preview).
 *
 * @param PDO $pdo
 * @param int $userId
 * @param int $limit   Max rows to return
 * @return array
 */
function getRecentNotifications(PDO $pdo, int $userId, int $limit = 8): array {
    try {
        $stmt = $pdo->prepare("
            SELECT id, title, message, type, related_id, link, is_read, created_at
            FROM notifications
            WHERE user_id = :uid
            ORDER BY created_at DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Mark one notification as read (only if it belongs to the user).
 *
 * @param PDO $pdo
 * @param int $notifId
 * @param int $userId
 * @return bool
 */
function markNotificationRead(PDO $pdo, int $notifId, int $userId): bool {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications SET is_read = 1
            WHERE id = :id AND user_id = :uid
        ");
        return $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Mark ALL notifications of a user as read.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return bool
 */
function markAllNotificationsRead(PDO $pdo, int $userId): bool {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications SET is_read = 1
            WHERE user_id = :uid AND is_read = 0
        ");
        return $stmt->execute([':uid' => $userId]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Delete a single notification (only if it belongs to the user).
 *
 * @param PDO $pdo
 * @param int $notifId
 * @param int $userId
 * @return bool
 */
function deleteNotification(PDO $pdo, int $notifId, int $userId): bool {
    try {
        $stmt = $pdo->prepare("
            DELETE FROM notifications
            WHERE id = :id AND user_id = :uid
        ");
        return $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Return Bootstrap Icon class for a notification type.
 *
 * @param string $type
 * @return string
 */
function getNotificationIcon(string $type): string {
    return match($type) {
        'assignment_new'       => 'bi-journal-plus',
        'assignment_due'       => 'bi-alarm-fill',
        'submission_received'  => 'bi-cloud-check-fill',
        'grade_released'       => 'bi-award-fill',
        'system'               => 'bi-gear-fill',
        default                => 'bi-bell-fill',
    };
}

/**
 * Return Bootstrap text-color class for a notification type.
 *
 * @param string $type
 * @return string
 */
function getNotificationColor(string $type): string {
    return match($type) {
        'assignment_new'       => 'text-primary',
        'assignment_due'       => 'text-warning',
        'submission_received'  => 'text-success',
        'grade_released'       => 'text-info',
        'system'               => 'text-secondary',
        default                => 'text-muted',
    };
}

/**
 * Return a human-friendly label for a notification type.
 *
 * @param string $type
 * @return string
 */
function getNotificationTypeLabel(string $type): string {
    return match($type) {
        'assignment_new'       => 'New Assignment',
        'assignment_due'       => 'Deadline Reminder',
        'submission_received'  => 'Submission Received',
        'grade_released'       => 'Grade Released',
        'system'               => 'System Notice',
        default                => 'Notification',
    };
}

/**
 * Format a notification timestamp as a relative human string.
 * e.g. "Just now", "5 minutes ago", "2 hours ago", "3 days ago"
 *
 * @param string $datetime  MySQL DATETIME string
 * @return string
 */
function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->y > 0) return $diff->y . ' year'  . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day'   . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour'  . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute'. ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
