<?php
/**
 * Email/Mailer functions
 * Default uses PHP mail() function
 * Can be extended to use PHPMailer for SMTP
 */

require_once __DIR__ . '/../config.php';

/**
 * Send email using PHP mail() or SMTP
 */
function sendEmail($to, $subject, $body, $isHTML = true) {
    if (MAIL_USE_SMTP) {
        return sendEmailSMTP($to, $subject, $body, $isHTML);
    } else {
        return sendEmailPHP($to, $subject, $body, $isHTML);
    }
}

/**
 * Send email using PHP mail() function
 */
function sendEmailPHP($to, $subject, $body, $isHTML = true) {
    $headers = [];
    $headers[] = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>';
    $headers[] = 'Reply-To: ' . MAIL_FROM_EMAIL;
    $headers[] = 'X-Mailer: PHP/' . phpversion();
    
    if ($isHTML) {
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=utf-8';
    }
    
    // Set return-path using -f parameter (required for webhosting)
    $additionalParams = '-f' . MAIL_FROM_EMAIL;
    
    $success = mail($to, $subject, $body, implode("\r\n", $headers), $additionalParams);
    
    if (!$success) {
        error_log("Failed to send email to: $to, subject: $subject");
    }
    
    return $success;
}

/**
 * Send email using SMTP (PHPMailer)
 * To use this, install PHPMailer: composer require phpmailer/phpmailer
 * Then uncomment and configure below
 */
function sendEmailSMTP($to, $subject, $body, $isHTML = true) {
    /*
    // Uncomment this block when PHPMailer is installed
    
    require_once __DIR__ . '/../vendor/autoload.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Recipients
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        
        if ($isHTML) {
            $mail->AltBody = strip_tags($body);
        }
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Failed to send email via SMTP: {$mail->ErrorInfo}");
        return false;
    }
    */
    
    error_log("SMTP is not configured. Please install PHPMailer and configure SMTP settings.");
    return false;
}

/**
 * Send activation email after registration
 */
function sendActivationEmail($userEmail, $userName, $activationLink) {
    $subject = "Aktivace účtu - " . APP_NAME;
    
    $body = "
    <html>
    <head>
        <meta charset='utf-8'>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6;'>
        <h2>Vítejte v aplikaci " . APP_NAME . ", " . htmlspecialchars($userName) . "!</h2>
        
        <p>Děkujeme za registraci. Pro aktivaci vašeho účtu klikněte na tlačítko níže:</p>
        
        <p style='margin: 30px 0;'>
            <a href='" . htmlspecialchars($activationLink) . "' 
               style='background: #28a745; color: white; padding: 12px 30px; text-decoration: none; 
                      border-radius: 5px; display: inline-block; font-weight: bold;'>
                Aktivovat účet
            </a>
        </p>
        
        <p>Nebo zkopírujte tento odkaz do prohlížeče:</p>
        <p style='background: #f4f4f4; padding: 10px; border-radius: 5px; word-break: break-all;'>
            " . htmlspecialchars($activationLink) . "
        </p>
        
        <p><small>Pokud jste se neregistrovali, tento email ignorujte.</small></p>
        
        <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
        <p style='font-size: 12px; color: #666;'>
            " . APP_NAME . " - " . BASE_URL . "
        </p>
    </body>
    </html>
    ";
    
    return sendEmail($userEmail, $subject, $body, true);
}

/**
 * Send email notification when admin activates user account
 */
function sendAccountActivatedEmail($userEmail, $userName) {
    $subject = "Váš účet byl aktivován - " . APP_NAME;
    
    $body = "
    <html>
    <head>
        <meta charset='utf-8'>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6;'>
        <h2>Ahoj " . htmlspecialchars($userName) . ",</h2>
        
        <p>Skvělá zpráva! Váš účet v aplikaci " . APP_NAME . " byl aktivován administrátorem.</p>
        
        <p>Nyní se můžete přihlásit a začít používat aplikaci:</p>
        
        <p style='margin: 30px 0;'>
            <a href='" . BASE_URL . "/login.php' 
               style='background: #007bff; color: white; padding: 12px 30px; text-decoration: none; 
                      border-radius: 5px; display: inline-block; font-weight: bold;'>
                Přihlásit se
            </a>
        </p>
        
        <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
        <p style='font-size: 12px; color: #666;'>
            " . APP_NAME . " - " . BASE_URL . "
        </p>
    </body>
    </html>
    ";
    
    return sendEmail($userEmail, $subject, $body, true);
}

/**
 * Send reminder email for training
 */
function sendReminderEmail($userEmail, $userName, $trainingData) {
    $subject = "Připomínka: Trénink " . htmlspecialchars($trainingData['activity_name']);
    
    $startDate = new DateTime($trainingData['start_datetime']);
    $endDate = new DateTime($trainingData['end_datetime']);
    
    $body = "
    <html>
    <head>
        <meta charset='utf-8'>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6;'>
        <h2>Ahoj " . htmlspecialchars($userName) . ",</h2>
        
        <p>Připomínáme ti nadcházející trénink:</p>
        
        <div style='background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <strong>Aktivita:</strong> " . htmlspecialchars($trainingData['activity_name']) . "<br>
            <strong>Datum:</strong> " . $startDate->format('d.m.Y') . "<br>
            <strong>Čas:</strong> " . $startDate->format('H:i') . " - " . $endDate->format('H:i') . "<br>";
    
    if (!empty($trainingData['location'])) {
        $body .= "<strong>Místo:</strong> " . htmlspecialchars($trainingData['location']) . "<br>";
    }
    
    if (!empty($trainingData['note'])) {
        $body .= "<strong>Poznámka:</strong> " . htmlspecialchars($trainingData['note']) . "<br>";
    }
    
    $body .= "
        </div>
        
        <p>Prosím, <strong>potvrď svou účast</strong> v aplikaci:</p>
        <p><a href='" . BASE_URL . "/trainings.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Otevřít aplikaci</a></p>
        
        <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
        <p style='font-size: 12px; color: #666;'>
            Tento email byl odeslán automaticky. Neodpovídejte na něj.<br>
            " . APP_NAME . " - " . BASE_URL . "
        </p>
    </body>
    </html>
    ";
    
    return sendEmail($userEmail, $subject, $body, true);
}
