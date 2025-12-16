<?php
/**
 * Cron script: Send email reminders for trainings
 * 
 * Run this script via cron every 15 minutes:
 * * /15 * * * * php /path/to/tymujCt/cron/send_reminders.php >> /path/to/logs/reminders.log 2>&1
 * 
 * Or on Windows Task Scheduler:
 * php.exe "D:\xampp\htdocs\tymujCt\cron\send_reminders.php"
 */

// Prevent running from web browser
if (php_sapi_name() !== 'cli') {
    die("This script can only be run from command line.\n");
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting reminder check...\n";

try {
    $db = getDB();
    
    // Calculate time window for reminders
    $hoursBeforeStr = REMINDER_HOURS_BEFORE . ' hours';
    $windowMinutesStr = REMINDER_WINDOW_MINUTES . ' minutes';
    
    $windowStart = date('Y-m-d H:i:s', strtotime('+' . $hoursBeforeStr));
    $windowEnd = date('Y-m-d H:i:s', strtotime('+' . $hoursBeforeStr . ' +' . $windowMinutesStr));
    
    echo "Checking trainings between $windowStart and $windowEnd\n";
    
    // Get trainings in the reminder window that are active
    $stmt = $db->prepare("
        SELECT 
            t.id,
            t.start_datetime,
            t.end_datetime,
            t.location,
            t.note,
            a.name AS activity_name
        FROM trainings t
        JOIN activities a ON t.activity_id = a.id
        WHERE t.status = 'active'
          AND t.start_datetime >= ?
          AND t.start_datetime < ?
        ORDER BY t.start_datetime
    ");
    $stmt->execute([$windowStart, $windowEnd]);
    $trainings = $stmt->fetchAll();
    
    echo "Found " . count($trainings) . " trainings in reminder window\n";
    
    $totalSent = 0;
    $totalSkipped = 0;
    
    foreach ($trainings as $training) {
        echo "\nProcessing training #{$training['id']}: {$training['activity_name']} at {$training['start_datetime']}\n";
        
        // Get all active users who haven't set their attendance
        $stmt = $db->prepare("
            SELECT 
                u.id,
                u.nickname,
                u.full_name,
                u.email
            FROM users u
            LEFT JOIN attendance att ON att.user_id = u.id AND att.training_id = ?
            WHERE u.is_active = 1
              AND u.email IS NOT NULL
              AND u.email != ''
              AND (att.id IS NULL OR att.status IS NULL)
        ");
        $stmt->execute([$training['id']]);
        $usersToRemind = $stmt->fetchAll();
        
        echo "Found " . count($usersToRemind) . " users to remind\n";
        
        foreach ($usersToRemind as $user) {
            // Check if reminder was already sent to this user for this training
            $stmt = $db->prepare("
                SELECT id
                FROM reminder_log
                WHERE training_id = ? 
                  AND user_id = ? 
                  AND reminder_type = ?
            ");
            $reminderType = REMINDER_HOURS_BEFORE . 'h_before';
            $stmt->execute([$training['id'], $user['id'], $reminderType]);
            
            if ($stmt->fetch()) {
                echo "  - Skipping {$user['email']} (already sent)\n";
                $totalSkipped++;
                continue;
            }
            
            // Send email
            echo "  - Sending to {$user['email']}... ";
            
            $sent = sendReminderEmail(
                $user['email'],
                $user['nickname'] ?: $user['full_name'],
                $training
            );
            
            if ($sent) {
                echo "OK\n";
                
                // Log the reminder
                $stmt = $db->prepare("
                    INSERT INTO reminder_log (training_id, user_id, reminder_type)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$training['id'], $user['id'], $reminderType]);
                
                $totalSent++;
            } else {
                echo "FAILED\n";
            }
            
            // Small delay to avoid overwhelming mail server
            usleep(100000); // 0.1 second
        }
    }
    
    echo "\n";
    echo "==============================================\n";
    echo "Summary:\n";
    echo "  Reminders sent: $totalSent\n";
    echo "  Reminders skipped: $totalSkipped\n";
    echo "==============================================\n";
    echo "[" . date('Y-m-d H:i:s') . "] Reminder check completed\n\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

exit(0);
