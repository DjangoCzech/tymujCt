<?php
/**
 * ICS Calendar export for training
 * GET /calendar.php?training_id=123
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

startSecureSession();
requireLogin();

$trainingId = $_GET['training_id'] ?? null;

if (!$trainingId) {
    http_response_code(400);
    die('Chybí ID tréninku');
}

try {
    $db = getDB();
    
    // Get training details
    $stmt = $db->prepare("
        SELECT 
            t.id,
            t.start_datetime,
            t.end_datetime,
            t.location,
            t.note,
            t.status,
            a.name AS activity_name
        FROM trainings t
        JOIN activities a ON t.activity_id = a.id
        WHERE t.id = ?
    ");
    $stmt->execute([$trainingId]);
    $training = $stmt->fetch();
    
    if (!$training) {
        http_response_code(404);
        die('Trénink nebyl nalezen');
    }
    
    // Convert to DateTime objects
    $startDate = new DateTime($training['start_datetime'], new DateTimeZone('Europe/Prague'));
    $endDate = new DateTime($training['end_datetime'], new DateTimeZone('Europe/Prague'));
    
    // Generate unique ID for this event
    $uid = 'training-' . $training['id'] . '@' . $_SERVER['HTTP_HOST'];
    
    // Build ICS content
    $ics = [];
    $ics[] = 'BEGIN:VCALENDAR';
    $ics[] = 'VERSION:2.0';
    $ics[] = 'PRODID:-//' . APP_NAME . '//NONSGML v1.0//EN';
    $ics[] = 'CALSCALE:GREGORIAN';
    $ics[] = 'METHOD:PUBLISH';
    $ics[] = 'X-WR-CALNAME:' . APP_NAME;
    $ics[] = 'X-WR-TIMEZONE:Europe/Prague';
    
    // VTIMEZONE for Europe/Prague
    $ics[] = 'BEGIN:VTIMEZONE';
    $ics[] = 'TZID:Europe/Prague';
    $ics[] = 'BEGIN:DAYLIGHT';
    $ics[] = 'TZOFFSETFROM:+0100';
    $ics[] = 'TZOFFSETTO:+0200';
    $ics[] = 'TZNAME:CEST';
    $ics[] = 'DTSTART:19700329T020000';
    $ics[] = 'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU';
    $ics[] = 'END:DAYLIGHT';
    $ics[] = 'BEGIN:STANDARD';
    $ics[] = 'TZOFFSETFROM:+0200';
    $ics[] = 'TZOFFSETTO:+0100';
    $ics[] = 'TZNAME:CET';
    $ics[] = 'DTSTART:19701025T030000';
    $ics[] = 'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU';
    $ics[] = 'END:STANDARD';
    $ics[] = 'END:VTIMEZONE';
    
    // VEVENT
    $ics[] = 'BEGIN:VEVENT';
    $ics[] = 'UID:' . $uid;
    $ics[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
    $ics[] = 'DTSTART;TZID=Europe/Prague:' . $startDate->format('Ymd\THis');
    $ics[] = 'DTEND;TZID=Europe/Prague:' . $endDate->format('Ymd\THis');
    $ics[] = 'SUMMARY:' . escapeICSString('Trénink - ' . $training['activity_name']);
    
    // Description
    $description = 'Trénink: ' . $training['activity_name'];
    if ($training['note']) {
        $description .= "\n\n" . $training['note'];
    }
    $ics[] = 'DESCRIPTION:' . escapeICSString($description);
    
    // Location
    if ($training['location']) {
        $ics[] = 'LOCATION:' . escapeICSString($training['location']);
    }
    
    // Status
    if ($training['status'] === 'cancelled') {
        $ics[] = 'STATUS:CANCELLED';
    } else {
        $ics[] = 'STATUS:CONFIRMED';
    }
    
    $ics[] = 'SEQUENCE:0';
    $ics[] = 'END:VEVENT';
    $ics[] = 'END:VCALENDAR';
    
    // Send headers
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="training-' . $training['id'] . '.ics"');
    
    // Output ICS
    echo implode("\r\n", $ics);
    
} catch (Exception $e) {
    error_log("Error generating ICS: " . $e->getMessage());
    http_response_code(500);
    die('Chyba při generování kalendáře');
}

/**
 * Escape string for ICS format
 */
function escapeICSString($string) {
    $string = str_replace('\\', '\\\\', $string);
    $string = str_replace(',', '\\,', $string);
    $string = str_replace(';', '\\;', $string);
    $string = str_replace("\n", '\\n', $string);
    return $string;
}
