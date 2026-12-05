<?php
/**
 * ============================================================
 * deadline_reminder.php — Deadline Reminder Notification Script
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * Step    : 13 — Notification System
 * ============================================================
 *
 * PURPOSE:
 *   Sends "assignment deadline approaching" notifications to eligible
 *   students. Runs ONCE per scheduled invocation — does NOT re-notify
 *   students who already have a reminder for the same assignment.
 *
 * CONFIGURATION:
 *   $reminderHours  — How many hours before the deadline to notify.
 *                     Default: 24 hours.
 *
 * HOW TO RUN MANUALLY (XAMPP):
 *   Open a terminal and run:
 *     php C:\xampp\htdocs\student-assignment-system\deadline_reminder.php
 *
 * SCHEDULING WITH WINDOWS TASK SCHEDULER:
 *   1. Open Task Scheduler (taskschd.msc).
 *   2. Click "Create Basic Task" → give it a name (e.g. "SASS Deadline Reminders").
 *   3. Trigger: Daily, at a fixed time (e.g. 07:00 AM).
 *   4. Action: "Start a Program".
 *      Program/script : C:\xampp\php\php.exe
 *      Arguments      : C:\xampp\htdocs\student-assignment-system\deadline_reminder.php
 *   5. Finish. The task will run daily and send reminders automatically.
 *
 * DUPLICATE PREVENTION:
 *   Before inserting, the script checks whether a notification of type
 *   'assignment_due' already exists for the same user_id + related_id
 *   (assignment id). This prevents duplicate reminders even if the
 *   script is accidentally run twice.
 *
 * SECURITY:
 *   This script should be run from the command line only, NOT via a
 *   web browser. To block browser access, check SAPI:
 *   ============================================================
 */

// ─── Block Browser Access ──────────────────────────────────────
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo "403 Forbidden: This script must be run from the command line.\n";
    exit(1);
}

// ─── Configuration ─────────────────────────────────────────────
// How many hours before the deadline to send the reminder.
// Change this value as needed (e.g., 48 for 2 days).
define('REMINDER_HOURS_BEFORE', 24);

// ─── Bootstrap ─────────────────────────────────────────────────
// Resolve the project root regardless of where the script is called from.
$projectRoot = __DIR__;
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/includes/notifications.php';

// ─── Calculate the Reminder Window ─────────────────────────────
// We want assignments whose due_date falls within the next N hours.
// Window: [NOW + (N-1)h, NOW + Nh] so we catch assignments entering
// the window since the last scheduled run.
// For simplicity we use [NOW, NOW + REMINDER_HOURS_BEFORE] and rely
// on the duplicate-check to skip already-notified students.
$windowStart = date('Y-m-d H:i:s');                                            // now
$windowEnd   = date('Y-m-d H:i:s', strtotime('+' . REMINDER_HOURS_BEFORE . ' hours'));

echo "[" . date('Y-m-d H:i:s') . "] Deadline Reminder Script started.\n";
echo "  Reminder window : {$windowStart} → {$windowEnd}\n";
echo "  Reminder horizon: " . REMINDER_HOURS_BEFORE . " hours before deadline\n\n";

// ─── Find Eligible Assignments ─────────────────────────────────
// Active assignments whose due_date is within the reminder window.
try {
    $aStmt = $pdo->prepare("
        SELECT a.id         AS assignment_id,
               a.title      AS assignment_title,
               a.due_date,
               sub.id       AS subject_id,
               sub.subject_name,
               sub.program_id,
               sub.semester_id
        FROM   assignments a
        JOIN   subjects    sub ON a.subject_id = sub.id
        WHERE  a.status  = 'active'
          AND  a.due_date BETWEEN :win_start AND :win_end
        ORDER  BY a.due_date ASC
    ");
    $aStmt->execute([
        ':win_start' => $windowStart,
        ':win_end'   => $windowEnd,
    ]);
    $assignments = $aStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "ERROR fetching assignments: " . $e->getMessage() . "\n";
    exit(1);
}

if (empty($assignments)) {
    echo "No assignments have deadlines within the next " . REMINDER_HOURS_BEFORE . " hours. Nothing to do.\n";
    exit(0);
}

echo "Found " . count($assignments) . " assignment(s) in the reminder window.\n\n";

$totalSent    = 0;
$totalSkipped = 0;

// ─── Process Each Assignment ────────────────────────────────────
foreach ($assignments as $a) {
    $assignmentId   = (int)$a['assignment_id'];
    $assignmentTitle = $a['assignment_title'];
    $dueDate        = $a['due_date'];
    $programId      = (int)$a['program_id'];
    $semesterId     = (int)$a['semester_id'];
    $dueFormatted   = date('d M Y, g:i A', strtotime($dueDate));

    echo "Assignment #{$assignmentId}: \"{$assignmentTitle}\" (due {$dueFormatted})\n";

    // Find eligible students (active, correct program + semester,
    // who have not yet received a due-reminder for this assignment).
    try {
        $sStmt = $pdo->prepare("
            SELECT u.id    AS user_id,
                   u.full_name
            FROM   students s
            JOIN   users    u ON u.id = s.user_id
            WHERE  s.program_id  = :pid
              AND  s.semester_id = :sid
              AND  s.status      = 'active'
              AND  u.status      = 'active'
              -- Duplicate prevention: skip if reminder already sent
              AND  u.id NOT IN (
                       SELECT n.user_id
                       FROM   notifications n
                       WHERE  n.type       = 'assignment_due'
                         AND  n.related_id = :aid
                   )
        ");
        $sStmt->execute([
            ':pid' => $programId,
            ':sid' => $semesterId,
            ':aid' => $assignmentId,
        ]);
        $students = $sStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "  ERROR fetching students: " . $e->getMessage() . "\n";
        continue;
    }

    if (empty($students)) {
        echo "  → No new reminders needed (all eligible students already notified).\n";
        $totalSkipped++;
        continue;
    }

    $sent = 0;
    foreach ($students as $student) {
        $ok = createNotification(
            $pdo,
            (int)$student['user_id'],
            "Deadline Approaching: {$assignmentTitle}",
            "Reminder: The deadline for \"{$assignmentTitle}\""
                . " ({$a['subject_name']}) is approaching."
                . " Due: {$dueFormatted}. Please submit your work on time.",
            'assignment_due',
            $assignmentId,
            'assignments.php'
        );
        if ($ok) {
            $sent++;
        }
    }

    echo "  → Sent {$sent} reminder(s) to {$sent} student(s).\n";
    $totalSent += $sent;
}

echo "\n[" . date('Y-m-d H:i:s') . "] Done.\n";
echo "  Total reminders sent   : {$totalSent}\n";
echo "  Assignments already done: {$totalSkipped}\n";
exit(0);
