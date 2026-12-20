<?php

declare(strict_types=1);

namespace Backend\Libs;

use PHPMailer\PHPMailer\PHPMailer;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site email handler.
 *
 * Supports native PHP mail() and PHPMailer over SMTP.
 *
 * Configuration:
 *   mail_type         php | smtp | phpmailer | pear
 *                     php uses native PHP mail().
 *                     smtp, phpmailer and pear use PHPMailer over SMTP.
 *   mail_smtp_host    SMTP server hostname (default: localhost)
 *   mail_smtp_port    SMTP server port (default: 25)
 *   mail_smtp_auth    Whether SMTP authentication is enabled
 *   mail_smtp_user    SMTP username
 *   mail_smtp_pass    SMTP password
 *   mail_smtp_ssl     Enable encryption (465 uses SMTPS; other ports use STARTTLS)
 *   SITEEMAIL         Default sender email address
 *   SITENAME          Optional sender display name
 *
 * Basic usage:
 *   $mail = new TTMail();
 *   $sent = $mail->send($email, $subject, $message);
 *
 * Template usage:
 *   $sent = $mail->sendTemplate(
 *       $email,
 *       $subject,
 *       'welcome',
 *       ['username' => 'Bob']
 *   );
 *
 * Error handling:
 *   if (!$sent) {
 *       $error = $mail->getError();
 *   }
 */
class TTMail
{
    // =========================================================================
    // 1. Properties
    // =========================================================================

    /** Selected sending method: php or phpmailer. */
    private string $type = 'php';

    /** SMTP connection settings (used only by PHPMailer). */
    private string $smtpHost = 'localhost';
    private int $smtpPort = 25;
    private bool $smtpAuth = false;
    private ?string $smtpUser = null;
    private ?string $smtpPass = null;
    private string $smtpSecure = '';

    /** Details from the most recent send attempt. */
    private string $lastError = '';
    private string $lastTransport = '';

    // =========================================================================
    // 2. Construction
    // =========================================================================

    /**
     * Read the mail configuration and prepare the selected transport.
     */
    public function __construct()
    {
        $mailType = strtolower((string) (CONFIG['mail_type'] ?? 'php'));

        // Native PHP mail() is the default. SMTP aliases use PHPMailer.
        if (in_array($mailType, ['smtp', 'phpmailer', 'pear'], true)) {
            require_once BASEROOT . '/Backend/Libs/PHPMailer/Exception.php';
            require_once BASEROOT . '/Backend/Libs/PHPMailer/PHPMailer.php';
            require_once BASEROOT . '/Backend/Libs/PHPMailer/SMTP.php';

            $this->type     = 'phpmailer';
            $this->smtpHost = (string) (CONFIG['mail_smtp_host'] ?? 'localhost');
            $this->smtpPort = (int) (CONFIG['mail_smtp_port'] ?? 25);
            $this->smtpAuth = !empty(CONFIG['mail_smtp_auth']);
            $this->smtpUser = isset(CONFIG['mail_smtp_user'])
                ? (string) CONFIG['mail_smtp_user']
                : null;
            $this->smtpPass = isset(CONFIG['mail_smtp_pass'])
                ? (string) CONFIG['mail_smtp_pass']
                : null;

            if (!empty(CONFIG['mail_smtp_ssl'])) {
                // Port 465 uses implicit TLS; other ports use STARTTLS
                $this->smtpSecure = ($this->smtpPort === 465)
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;
            }
        }
    }

    // =========================================================================
    // 3. Status and error accessors
    // =========================================================================

    /**
     * Return the error from the most recent failed operation.
     */
    public function getError(): string
    {
        return $this->lastError;
    }

    /**
     * Return the transport selected for the most recent send attempt.
     */
    public function getTransport(): string
    {
        return $this->lastTransport;
    }

    // =========================================================================
    // 4. Send
    // =========================================================================

    /**
     * Send an email using the configured transport.
     *
     * The message can contain plain text or HTML. HTML is detected
     * automatically by checking whether strip_tags() changes the message.
     *
     * @param string $to                   Recipient email address
     * @param string $subject              Email subject
     * @param string $message              Plain-text or HTML message body
     * @param string $additionalHeaders    Optional additional email headers
     * @param string $additionalParameters Additional native mail() parameters
     *
     * @return bool True when the selected transport accepts the message
     */
    public function send(
        string $to,
        string $subject,
        string $message,
        string $additionalHeaders = '',
        string $additionalParameters = ''
    ): bool {
        // Clear details from any previous send attempt
        $this->lastError = '';
        $this->lastTransport = $this->type;

        // Remove whitespace and line breaks from the recipient address
        $to = trim(str_replace(["\r", "\n"], '', $to));

        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $this->lastError = __('TTMail: Invalid recipient email address: %s', $to);
            return false;
        }

        // Use SITEEMAIL unless an explicit From header was supplied
        $from = (string) (CONFIG['SITEEMAIL'] ?? '');

        if (preg_match('/^From:\s*(.+)$/im', $additionalHeaders, $matches)) {
            $from = trim($matches[1]);
        }

        $from = str_replace(["\r", "\n"], '', $from);

        // Accept either a plain address or a display-name address
        if ($from === '' || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            if (
                preg_match('/<([^>]+)>/', $from, $matches)
                && filter_var(trim($matches[1]), FILTER_VALIDATE_EMAIL)
            ) {
                $from = trim($matches[1]);
            } else {
                $this->lastError = __('TTMail: Invalid From address: %s', $from);
                return false;
            }
        }

        // From is set separately by this class, so remove it from extra headers
        $cleanHeaders = trim(
            (string) preg_replace('/^From:\s*.*$/im', '', $additionalHeaders)
        );

        // Prevent newline characters from being added to the subject header
        $subject = str_replace(["\r", "\n"], '', $subject);

        if ($this->type === 'phpmailer') {
            return $this->sendViaPhpMailer(
                $to,
                $subject,
                $message,
                $from,
                $cleanHeaders
            );
        }

        return $this->sendViaNativePhp(
            $to,
            $subject,
            $message,
            $from,
            $cleanHeaders,
            $additionalParameters
        );
    }

    /**
     * Send an email through PHPMailer using SMTP.
     *
     * @return bool True when the SMTP server accepts the message
     */
    private function sendViaPhpMailer(
        string $to,
        string $subject,
        string $message,
        string $from,
        string $cleanHeaders
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->CharSet     = 'UTF-8';
            $mail->isSMTP();
            $mail->Host        = $this->smtpHost;
            $mail->Port        = $this->smtpPort;
            $mail->SMTPAuth    = $this->smtpAuth;
            $mail->SMTPAutoTLS = true;

            if ($this->smtpAuth) {
                $mail->Username = (string) $this->smtpUser;
                $mail->Password = (string) $this->smtpPass;
            }

            if ($this->smtpSecure !== '') {
                $mail->SMTPSecure = $this->smtpSecure;
            }

            $siteName = (string) (CONFIG['SITENAME'] ?? '');

            if ($siteName !== '') {
                $mail->setFrom($from, $siteName);
            } else {
                $mail->setFrom($from);
            }

            $mail->addAddress($to);
            $mail->Subject = $subject;

            // Set the message format and provide a plain-text alternative for HTML
            if ($message !== strip_tags($message)) {
                $mail->isHTML(true);
                $mail->Body = $message;
                $mail->AltBody = html_entity_decode(
                    strip_tags($message),
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );
            } else {
                $mail->isHTML(false);
                $mail->Body = $message;
            }

            // Add any caller-supplied headers other than From
            if ($cleanHeaders !== '') {
                $lines = preg_split('/\R/', $cleanHeaders) ?: [];

                foreach ($lines as $line) {
                    $line = trim($line);

                    if ($line === '' || !str_contains($line, ':')) {
                        continue;
                    }

                    [$key, $value] = explode(':', $line, 2);
                    $key = trim($key);
                    $value = trim($value);

                    if ($key !== '') {
                        $mail->addCustomHeader($key, $value);
                    }
                }
            }

            return $mail->send();
        } catch (\Throwable $e) {
            // Prefer PHPMailer’s SMTP error detail when it is available
            $this->lastError = $mail->ErrorInfo !== ''
                ? $mail->ErrorInfo
                : $e->getMessage();

            return false;
        }
    }

    /**
     * Send an email through PHP's native mail() function.
     *
     * The hosting server controls the actual outgoing mail transport.
     * PHP mail() returning true means the local mail system accepted the
     * message; it does not guarantee final delivery to the recipient.
     *
     * @return bool True when PHP mail() accepts the message
     */
    private function sendViaNativePhp(
        string $to,
        string $subject,
        string $message,
        string $from,
        string $cleanHeaders,
        string $additionalParameters
    ): bool {
        $isHtml = ($message !== strip_tags($message));

        $headers = [
            'From: ' . $from,
            'Return-Path: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: ' . ($isHtml ? 'text/html' : 'text/plain') . '; charset=UTF-8',
        ];

        if ($cleanHeaders !== '') {
            $headers[] = $cleanHeaders;
        }

        // Set the envelope sender unless the caller supplied mail() parameters
        if ($additionalParameters === '' && $from !== '') {
            $additionalParameters = '-f' . $from;
        }

        // Capture warnings generated by mail() so the caller can inspect them
        error_clear_last();
        $phpWarning = '';

        set_error_handler(
            static function (
                int $severity,
                string $message
            ) use (&$phpWarning): bool {
                $phpWarning = $message;
                return true;
            }
        );

        try {
            $result = mail(
                $to,
                $subject,
                $message,
                implode("\r\n", $headers),
                $additionalParameters
            );
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return false;
        } finally {
            restore_error_handler();
        }

        if (!$result) {
            $this->lastError = $phpWarning !== ''
                ? $phpWarning
                : 'PHP mail() returned false. Check the server mail configuration.';

            return false;
        }

        return true;
    }

    // =========================================================================
    // 5. Templates
    // =========================================================================

    /**
     * Load an email template and replace its %tokens%.
     *
     * Templates are searched in:
     *   page/email/text/{name}
     *   page/email/text/{name}.txt
     *   page/email/text/{name}.php
     *
     * The sitename and siteurl tokens are always provided. Values passed
     * in $vars can provide additional tokens or override the defaults.
     *
     * @param string                         $name Template filename, without extension
     * @param array<string, scalar|null>     $vars Replacement values
     *
     * @return string Rendered template, or an empty string when not found
     */
    public static function template(string $name, array $vars = []): string
    {
        $base = BASEROOT . '/page/email/text';
        $name = basename($name); // Prevent directory traversal
        $path = '';

        foreach ([$name, $name . '.txt', $name . '.php'] as $try) {
            $candidate = $base . '/' . $try;

            if (is_file($candidate) && is_readable($candidate)) {
                $path = $candidate;
                break;
            }
        }

        $body = $path !== '' ? (string) file_get_contents($path) : '';

        $siteUrl = '';

        if (defined('URLROOT')) {
            $siteUrl = rtrim((string) URLROOT, '/');
        }

        // Caller values take precedence over the standard template tokens
        $vars = array_merge([
            'sitename' => (string) (CONFIG['SITENAME'] ?? ''),
            'siteurl'  => $siteUrl,
        ], $vars);

        $search = [];
        $replace = [];

        foreach ($vars as $key => $value) {
            $search[] = '%' . $key . '%';
            $replace[] = (string) ($value ?? '');
        }

        return str_replace($search, $replace, $body);
    }

    /**
     * Wrap plain-text content in a simple HTML email layout.
     *
     * The supplied text is HTML-escaped before it is inserted into the layout.
     */
    public static function style(string $plain): string
    {
        $safe = nl2br(
            htmlspecialchars($plain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        );

        $name = htmlspecialchars(
            (string) (CONFIG['SITENAME'] ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
             . '<meta name="viewport" content="width=device-width,initial-scale=1">'
             . '<title>' . $name . '</title></head>'
             . '<body style="margin:0;padding:0;background:#0d0d0d;color:#c9c9c9;'
             . 'font-family:system-ui,Segoe UI,Arial,sans-serif;font-size:15px;line-height:1.5;">'
             . '<div style="max-width:560px;margin:24px auto;padding:20px;background:#1a1a1a;'
             . 'border:1px solid #2a2a2a;border-radius:8px;">'
             . '<div style="font-size:13px;color:#888;margin-bottom:12px;">' . $name . '</div>'
             . '<div style="color:#e5e5e5;">' . $safe . '</div>'
             . '<div style="margin-top:20px;font-size:12px;color:#666;">'
             . __('Please do not reply to this message.')
             . '</div>'
             . '</div></body></html>';
    }

    /**
     * Load a template, optionally wrap it in the standard HTML layout,
     * and send the resulting email.
     *
     * @param string                     $to           Recipient email address
     * @param string                     $subject      Email subject
     * @param string                     $templateName Template filename
     * @param array<string, scalar|null> $vars         Template replacement values
     * @param bool                       $styled       Whether to apply the HTML wrapper
     *
     * @return bool True when the selected transport accepts the message
     */
    public function sendTemplate(
        string $to,
        string $subject,
        string $templateName,
        array $vars = [],
        bool $styled = true
    ): bool {
        $body = self::template($templateName, $vars);

        if ($body === '') {
            $this->lastError = 'Email template missing or empty: ' . $templateName;
            $this->lastTransport = $this->type;
            return false;
        }

        if ($styled) {
            $body = self::style($body);
        }

        return $this->send($to, $subject, $body);
    }
}