<?php
/**
 * Copy this file to config/mail.php and set your real SMTP credentials.
 * Do not commit config/mail.php or share SMTP passwords publicly.
 */
define('SMERT_BASE_URL', 'https://smert.site/'); // no trailing slash

// Install PHPMailer in the project root with Composer (see README).
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function smert_send_email($toEmail, $toName, $subject, $htmlBody, $textBody)
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'krhealimbaro24@gmail.com';
    $mail->Password = 'mzutnaacqxahtjuk';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom('no-reply@your-domain.example', 'SMERT Password Recovery');
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $htmlBody;
    $mail->AltBody = $textBody;
    $mail->send();
}
