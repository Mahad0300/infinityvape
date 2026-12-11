<?php
namespace App\Core;

class Mailer
{
    private static function logError(string $msg): void
    {
        error_log($msg);
        $logDir = (defined('ROOT_PATH') ? ROOT_PATH : dirname(dirname(__DIR__))) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        @file_put_contents($logDir . '/mail.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL, FILE_APPEND);
    }

    /**
     * Send an HTML email via SMTP (supports SSL port 465 & TLS port 587)
     */
    public static function send(string $toEmail, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $host = trim((string)env('MAIL_HOST', ''));
        $port = (int)env('MAIL_PORT', 465);
        $encryption = strtolower(trim((string)env('MAIL_ENCRYPTION', 'ssl')));
        $username = trim((string)env('MAIL_USERNAME', ''));
        $password = (string)env('MAIL_PASSWORD', '');
        $fromAddress = trim((string)env('MAIL_FROM_ADDRESS', $username));
        $fromName = trim((string)env('MAIL_FROM_NAME', 'Infinity Vape Shop'));

        if ($host === '' || $username === '' || $password === '' || $fromAddress === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::logError('Mailer::send skipped: missing SMTP configuration or invalid recipient.');
            return false;
        }

        if ($textBody === '') {
            $textBody = trim(preg_replace('/\s+/', ' ', strip_tags($htmlBody)));
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$fp) {
            self::logError("Mailer SMTP connect error ({$remote}): {$errstr} ({$errno})");
            return false;
        }

        stream_set_timeout($fp, 15);

        $readResponse = static function () use ($fp): array {
            $lines = '';
            $code = 0;
            while (($line = fgets($fp, 515)) !== false) {
                $lines .= $line;
                if (preg_match('/^(\d{3})\s/', $line, $m)) {
                    $code = (int)$m[1];
                    break;
                }
            }
            return [$code, $lines];
        };

        $sendCommand = static function (string $cmd, array $expectedCodes) use ($fp, $readResponse): bool {
            fwrite($fp, $cmd . "\r\n");
            [$code, $resp] = $readResponse();
            if (!in_array($code, $expectedCodes, true)) {
                self::logError("Mailer SMTP command failed [{$cmd}] -> ({$code}) {$resp}");
                return false;
            }
            return true;
        };

        try {
            [$greetCode, $greetResp] = $readResponse();
            if ($greetCode !== 220) {
                self::logError("Mailer SMTP greeting failed: ({$greetCode}) {$greetResp}");
                fclose($fp);
                return false;
            }

            $ehloHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', explode(':', $ehloHost)[0]) ?: 'localhost';

            if (!$sendCommand("EHLO {$ehloHost}", [250])) {
                fclose($fp);
                return false;
            }

            if ($encryption === 'tls') {
                if (!$sendCommand('STARTTLS', [220])) {
                    fclose($fp);
                    return false;
                }
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    self::logError('Mailer SMTP STARTTLS crypto negotiation failed.');
                    fclose($fp);
                    return false;
                }
                if (!$sendCommand("EHLO {$ehloHost}", [250])) {
                    fclose($fp);
                    return false;
                }
            }

            if (!$sendCommand('AUTH LOGIN', [334])) {
                fclose($fp);
                return false;
            }
            if (!$sendCommand(base64_encode($username), [334])) {
                fclose($fp);
                return false;
            }
            if (!$sendCommand(base64_encode($password), [235])) {
                fclose($fp);
                return false;
            }

            if (!$sendCommand("MAIL FROM:<{$fromAddress}>", [250])) {
                fclose($fp);
                return false;
            }
            if (!$sendCommand("RCPT TO:<{$toEmail}>", [250, 251])) {
                fclose($fp);
                return false;
            }
            if (!$sendCommand('DATA', [354])) {
                fclose($fp);
                return false;
            }

            $boundary = 'bnd_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName = str_replace(["\r", "\n", '"'], '', $fromName);
            $domain = substr(strrchr($fromAddress, '@') ?: '@infinityvapeshop.com', 1);
            $msgId = '<' . bin2hex(random_bytes(8)) . '@' . $domain . '>';

            $headers = [
                'Date: ' . date('r'),
                "Message-ID: {$msgId}",
                "From: \"{$safeFromName}\" <{$fromAddress}>",
                "Reply-To: <{$fromAddress}>",
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            ];

            $body  = "--{$boundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($textBody)) . "\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $body .= "--{$boundary}--\r\n";

            $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            // Dot-stuff lines beginning with a period per RFC 5321
            $rawMessage = preg_replace('/^\./m', '..', $rawMessage);

            fwrite($fp, $rawMessage . "\r\n.\r\n");
            [$dataCode, $dataResp] = $readResponse();
            if ($dataCode !== 250) {
                self::logError("Mailer SMTP DATA rejected: ({$dataCode}) {$dataResp}");
                fclose($fp);
                return false;
            }

            fwrite($fp, "QUIT\r\n");
            fclose($fp);
            return true;
        } catch (\Throwable $e) {
            self::logError('Mailer::send exception: ' . $e->getMessage());
            if (is_resource($fp)) {
                @fclose($fp);
            }
            return false;
        }
    }

    /**
     * Send Welcome Email to a new newsletter subscriber
     */
    public static function sendWelcomeNewsletter(string $toEmail): bool
    {
        $siteName = 'Infinity Vape Shop';
        $siteUrl = function_exists('url') ? url() : 'https://infinityvapeshop.com/';
        $subject = "Welcome to {$siteName} Newsletter!";

        $html = '
        <div style="font-family: Arial, Helvetica, sans-serif; background:#f8fafc; padding:32px 16px; color:#0f172a;">
          <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
            <div style="background:#082142; padding:24px; text-align:center;">
              <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.3px;">Infinity Vape Shop</h1>
            </div>
            <div style="padding:28px 24px;">
              <h2 style="margin:0 0 12px; font-size:20px; color:#082142;">Thanks for subscribing!</h2>
              <p style="margin:0 0 16px; font-size:15px; line-height:1.6; color:#334155;">
                You are now on the list for exclusive deals, new product drops, restock alerts, and vaping news from <strong>Infinity Vape Shop</strong>.
              </p>
              <p style="margin:0; font-size:12px; color:#64748b; line-height:1.5;">
                WARNING: Products sold on Infinity Vape Shop may contain nicotine. Nicotine is an addictive chemical. Must be 21+ to purchase.
              </p>
            </div>
          </div>
        </div>';

        $text = "Thanks for subscribing to Infinity Vape Shop! You'll now receive exclusive deals, new product alerts, and restock updates. Visit us at {$siteUrl}";

        return self::send($toEmail, $subject, $html, $text);
    }
}
