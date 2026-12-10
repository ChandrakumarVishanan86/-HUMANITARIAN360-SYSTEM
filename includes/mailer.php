<?php
/**
 * Email notifications through PHPMailer (bundled in includes/lib/PHPMailer).
 * SMTP details are stored in Settings > Email. If email is disabled the message
 * is only recorded in the email_log table (status "skipped").
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function log_email(string $to, string $subject, string $status, ?string $error = null): void
{
    try {
        q('INSERT INTO email_log (recipient, subject, status, error) VALUES (?,?,?,?)', [mb_substr($to, 0, 190), mb_substr($subject, 0, 200), $status, $error ? mb_substr($error, 0, 500) : null]);
    } catch (Throwable) {
    }
}

function build_mailer(): PHPMailer
{
    $m = new PHPMailer(true);
    $m->CharSet = 'UTF-8';
    $m->isSMTP();
    $m->Host       = (string) setting('smtp_host', 'localhost');
    $m->Port       = (int) setting('smtp_port', '587');
    $secure        = (string) setting('smtp_secure', 'tls');
    $m->SMTPSecure = $secure === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($secure === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
    $m->SMTPAutoTLS = $secure !== 'none';
    $user = (string) setting('smtp_user', '');
    $m->SMTPAuth = $user !== '';
    if ($m->SMTPAuth) {
        $m->Username = $user;
        $m->Password = (string) setting('smtp_pass', '');
    }
    $m->Timeout = 8;
    $m->setFrom((string) setting('mail_from', 'no-reply@localhost'), org_name());
    return $m;
}

/** Sends an HTML email. Returns true when sent. Never throws. */
function send_mail(string $to, string $subject, string $htmlBody, bool $force = false): bool
{
    if (!$force && setting('mail_enabled', '0') !== '1') {
        log_email($to, $subject, 'skipped', 'Email sending is disabled in Settings.');
        return false;
    }
    try {
        $m = build_mailer();
        $m->addAddress($to);
        $m->isHTML(true);
        $m->Subject = $subject;
        $wrap = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#0f172a">'
            . '<div style="background:#0f6fde;color:#fff;padding:14px 20px;border-radius:10px 10px 0 0;font-weight:700">' . e(org_name()) . '</div>'
            . '<div style="border:1px solid #e2e8f0;border-top:0;padding:20px;border-radius:0 0 10px 10px">' . $htmlBody . '</div></div>';
        $m->Body    = $wrap;
        $m->AltBody = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], "\n", $htmlBody))));
        $m->send();
        log_email($to, $subject, 'sent');
        return true;
    } catch (MailException | Throwable $ex) {
        log_email($to, $subject, 'failed', $ex->getMessage());
        error_log('Mail failed: ' . $ex->getMessage());
        return false;
    }
}
