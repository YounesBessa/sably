<?php
/**
 * E-mails (account validation, password reset, CV notification).
 *
 * If an SMTP account is defined in wp-config.php, wp_mail() is routed through it:
 *
 *   define('SABLY_SMTP_HOST', 'smtp.example.com');
 *   define('SABLY_SMTP_PORT', 465);
 *   define('SABLY_SMTP_SECURE', 'ssl');
 *   define('SABLY_SMTP_USER', 'no-reply@example.com');
 *   define('SABLY_SMTP_PASS', 'change-me');
 *
 * Without it, wp_mail() uses the server's default mailer. When WP_DEBUG is on, every
 * e-mail is also written to the PHP error log, so the links can be used in development.
 * Never commit real credentials (wp-config.php is not part of this repository).
 *
 * @package sably
 */

function sably_configure_smtp($mailer): void
{
    if (!defined('SABLY_SMTP_HOST')) {
        return;
    }
    $mailer->isSMTP();
    $mailer->Host       = SABLY_SMTP_HOST;
    $mailer->Port       = defined('SABLY_SMTP_PORT') ? (int) SABLY_SMTP_PORT : 465;
    $mailer->SMTPSecure = defined('SABLY_SMTP_SECURE') ? SABLY_SMTP_SECURE : 'ssl';
    if (defined('SABLY_SMTP_USER')) {
        $mailer->SMTPAuth = true;
        $mailer->Username = SABLY_SMTP_USER;
        $mailer->Password = defined('SABLY_SMTP_PASS') ? SABLY_SMTP_PASS : '';
        $mailer->setFrom(SABLY_SMTP_USER, 'Sably', false);
    }
}
add_action('phpmailer_init', 'sably_configure_smtp');

/**
 * Sends an HTML e-mail. Returns false (and logs the error) instead of printing it.
 */
function sably_mail(string $to, string $subject, string $html): bool
{
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("[sably mail] to=$to subject=$subject\n" . $html);
    }
    $sent = wp_mail($to, $subject, $html, ['Content-Type: text/html; charset=UTF-8']);
    if (!$sent) {
        error_log("[sably mail] could not send \"$subject\" to $to");
    }
    return $sent;
}
