<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\SMTP;

/**
 * Send HTML mail via the existing PHPMailer + SMTP_* env (Brevo) path.
 *
 * @param array{to:string,to_name?:string,subject:string,html:string,alt?:string,reply_to?:string,bcc?:string} $opts
 */
function catchjj_send_mail(array $opts): bool
{
    $to = trim((string) ($opts['to'] ?? ''));
    $subject = (string) ($opts['subject'] ?? '');
    $html = (string) ($opts['html'] ?? '');
    if ($to === '' || $subject === '' || $html === '') {
        return false;
    }

    $base = dirname(__DIR__);
    require_once $base . '/PHPMailer/src/Exception.php';
    require_once $base . '/PHPMailer/src/PHPMailer.php';
    require_once $base . '/PHPMailer/src/SMTP.php';

    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host = (string) (getenv('SMTP_HOST') ?: 'mail.stackmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = (string) (getenv('SMTP_USER') ?: '');
        $mail->Password = (string) (getenv('SMTP_PASS') ?: '');
        $secure = strtolower((string) (getenv('SMTP_SECURE') ?: 'ssl'));
        $mail->SMTPSecure = ($secure === 'tls')
            ? PHPMailer::ENCRYPTION_STARTTLS
            : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = (int) (getenv('SMTP_PORT') ?: 465);
        $from = (string) (getenv('SMTP_FROM') ?: 'info@catchjj.com');
        $mail->setFrom($from, 'Catch Jiu Jitsu');
        $reply = trim((string) ($opts['reply_to'] ?? 'info@catchjj.com'));
        if ($reply !== '') {
            $mail->addReplyTo($reply, 'Catch Jiu Jitsu');
        }
        $mail->addAddress($to, (string) ($opts['to_name'] ?? ''));
        $bcc = trim((string) ($opts['bcc'] ?? ''));
        if ($bcc !== '') {
            $mail->addBCC($bcc);
        }
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->Subject = $mail->encodeHeader($subject, 'UTF-8', 'B');
        $mail->Body = $html;
        $mail->AltBody = (string) ($opts['alt'] ?? strip_tags($html));
        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        error_log('catchjj_send_mail: ' . $mail->ErrorInfo);
        return false;
    }
}

function trial_public_base_url(): string
{
    $env = getenv('SITE_URL') ?: (defined('SITE_URL') ? (string) SITE_URL : '');
    if ($env !== '') {
        return rtrim($env, '/');
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'catchjj.com');
    $fwd = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $https = $fwd === 'https'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    return ($https ? 'https://' : 'http://') . $host;
}
