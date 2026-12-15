<?php

require_once dirname(__DIR__, 2) . '/PHPMailer/src/Exception.php';
require_once dirname(__DIR__, 2) . '/PHPMailer/src/PHPMailer.php';
require_once dirname(__DIR__, 2) . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/translations.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Send the daily brief email via PHPMailer (existing SMTP setup).
 */
function sendDailyBrief(string $html, string $subjectDate, string $recipient, string $lang = 'en'): void
{
    $strings = dailyBriefStrings($lang);
    $mail = new PHPMailer(true);

    try {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host = (getenv('SMTP_HOST') ?: 'mail.stackmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = (getenv('SMTP_USER') ?: '');
        $mail->Password = (getenv('SMTP_PASS') ?: '');
        $mail->SMTPSecure = ((getenv('SMTP_SECURE') ?: 'ssl') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS);
        $mail->Port = (int)(getenv('SMTP_PORT') ?: 465);

        $mail->setFrom((getenv('SMTP_FROM') ?: 'info@catchjj.com'), 'Catch Jiu Jitsu');
        $mail->addReplyTo('info@catchjj.com', 'Catch Jiu Jitsu Info');
        $mail->addAddress($recipient);

        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->Subject = $strings['subject'] . ' — ' . $subjectDate;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));

        $mail->send();
    } catch (Exception $e) {
        throw new RuntimeException('Email could not be sent to ' . $recipient . ': ' . $mail->ErrorInfo);
    }
}

/**
 * Send both English and Traditional Chinese daily brief emails.
 *
 * @return array<int, array{lang: string, recipient: string}>
 */
function sendDailyBriefEmails(string $htmlEn, string $htmlZh, string $subjectDateEn, string $subjectDateZh): array
{
    sendDailyBrief($htmlEn, $subjectDateEn, 'info@catchjiujitsu.com', 'en');
    sendDailyBrief($htmlZh, $subjectDateZh, 'sweet19931521@gmail.com', 'zh');

    return [
        ['lang' => 'en', 'recipient' => 'info@catchjiujitsu.com'],
        ['lang' => 'zh', 'recipient' => 'sweet19931521@gmail.com'],
    ];
}
