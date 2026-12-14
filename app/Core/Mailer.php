<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dependency-free SMTP mailer (SSL/STARTTLS, AUTH LOGIN) with PHP mail() fallback.
 * Hostinger: smtp.hostinger.com, port 465, encryption ssl.
 */
final class Mailer
{
    public static string $lastError = '';

    public static function send(string $to, string $subject, string $html, ?string $text = null, array $extraHeaders = []): bool
    {
        self::$lastError = '';
        if (!Security::validEmail($to)) {
            self::$lastError = 'Invalid recipient';
            return false;
        }
        $subject = self::clean($subject);
        $fromEmail = self::clean((string) setting('mail_from_email', env('MAIL_FROM', 'no-reply@ngohiring.org')));
        $fromName = self::clean((string) setting('mail_from_name', setting('site_name', 'NGO Hiring')));
        $text ??= plain_text($html);
        $boundary = 'b' . bin2hex(random_bytes(12));
        $headers = [
            'Date' => gmdate('D, d M Y H:i:s') . ' +0000',
            'From' => self::encodeName($fromName) . ' <' . $fromEmail . '>',
            'To' => '<' . $to . '>',
            'Subject' => self::encodeHeader($subject),
            'Message-ID' => '<' . bin2hex(random_bytes(10)) . '@' . (parse_url(base_url(), PHP_URL_HOST) ?: 'localhost') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
        ];
        foreach ($extraHeaders as $k => $v) {
            $headers[self::clean((string) $k)] = self::clean((string) $v);
        }
        $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text))
            . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--{$boundary}--\r\n";

        $provider = (string) setting('mail_provider', 'auto');
        if ($provider === 'resend' || ($provider === 'auto' && (string) setting('resend_api_key', '') !== '')) {
            return self::resend($fromName, $fromEmail, $to, $subject, $html, $text, $extraHeaders);
        }
        $host = $provider === 'phpmail' ? '' : (string) setting('smtp_host', env('SMTP_HOST', ''));
        if ($host === '') {
            if (env('MAIL_DRIVER', '') === 'log') {
                return self::logMail($to, $subject, $text);
            }
            $hdr = '';
            foreach ($headers as $k => $v) {
                if (!in_array($k, ['To', 'Subject'], true)) {
                    $hdr .= $k . ': ' . $v . "\r\n";
                }
            }
            $ok = @mail($to, $headers['Subject'], $body, rtrim($hdr), '-f' . $fromEmail);
            if (!$ok) {
                self::$lastError = 'PHP mail() failed. Configure SMTP in Settings.';
            }
            return $ok;
        }
        try {
            self::smtp($host, (int) setting('smtp_port', env('SMTP_PORT', '465')), (string) setting('smtp_encryption', 'ssl'),
                (string) setting('smtp_username', env('SMTP_USER', '')), (string) setting('smtp_password', env('SMTP_PASS', '')),
                $fromEmail, $to, $headers, $body);
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            error_log('SMTP error: ' . $e->getMessage());
            return false;
        }
    }

    private static function smtp(string $host, int $port, string $enc, string $user, string $pass, string $from, string $to, array $headers, string $body): void
    {
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: {$errstr}");
        }
        stream_set_timeout($fp, 20);
        $expect = static function ($fp, array $codes) {
            $resp = '';
            while (($line = fgets($fp, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            $code = (int) substr($resp, 0, 3);
            if (!in_array($code, $codes, true)) {
                throw new \RuntimeException('SMTP error: ' . trim($resp));
            }
            return $resp;
        };
        $cmd = static function ($fp, string $c) {
            fwrite($fp, $c . "\r\n");
        };
        $ehloHost = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
        $expect($fp, [220]);
        $cmd($fp, 'EHLO ' . $ehloHost);
        $expect($fp, [250]);
        if ($enc === 'tls') {
            $cmd($fp, 'STARTTLS');
            $expect($fp, [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new \RuntimeException('STARTTLS failed');
            }
            $cmd($fp, 'EHLO ' . $ehloHost);
            $expect($fp, [250]);
        }
        if ($user !== '') {
            $cmd($fp, 'AUTH LOGIN');
            $expect($fp, [334]);
            $cmd($fp, base64_encode($user));
            $expect($fp, [334]);
            $cmd($fp, base64_encode($pass));
            $expect($fp, [235]);
        }
        $cmd($fp, 'MAIL FROM:<' . $from . '>');
        $expect($fp, [250]);
        $cmd($fp, 'RCPT TO:<' . $to . '>');
        $expect($fp, [250, 251]);
        $cmd($fp, 'DATA');
        $expect($fp, [354]);
        $data = '';
        foreach ($headers as $k => $v) {
            $data .= $k . ': ' . $v . "\r\n";
        }
        $data .= "\r\n" . preg_replace('/^\./m', '..', $body);
        fwrite($fp, $data . "\r\n.\r\n");
        $expect($fp, [250]);
        $cmd($fp, 'QUIT');
        fclose($fp);
    }

    /** Send through the Resend HTTP API (https://resend.com). The sending domain must be verified in Resend. */
    private static function resend(string $fromName, string $fromEmail, string $to, string $subject, string $html, string $text, array $extraHeaders): bool
    {
        $key = trim((string) setting('resend_api_key', ''));
        if ($key === '') {
            self::$lastError = 'Resend API key is missing (Admin → Settings → Email).';
            return false;
        }
        $http = new Http();
        $http->respectRobots = false;
        $http->minIntervalMs = 0;
        $http->timeout = 20;
        $payload = ['from' => $fromName . ' <' . $fromEmail . '>', 'to' => [$to], 'subject' => $subject, 'html' => $html, 'text' => $text];
        $reply = (string) setting('mail_reply_to', '');
        if ($reply !== '' && Security::validEmail($reply)) {
            $payload['reply_to'] = $reply;
        }
        if ($extraHeaders) {
            $payload['headers'] = array_map('strval', $extraHeaders);
        }
        try {
            $res = $http->postJson('https://api.resend.com/emails', $payload, ['Authorization: Bearer ' . $key]);
        } catch (\Throwable $e) {
            self::$lastError = 'Resend: ' . $e->getMessage();
            error_log(self::$lastError);
            return false;
        }
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return true;
        }
        $msg = json_decode((string) $res['body'], true)['message'] ?? ('HTTP ' . $res['status']);
        self::$lastError = 'Resend: ' . $msg;
        error_log(self::$lastError);
        return false;
    }

    private static function logMail(string $to, string $subject, string $text): bool
    {
        file_put_contents(BASE_PATH . '/storage/logs/mail.log', '[' . gmdate('c') . "] To: {$to}\nSubject: {$subject}\n{$text}\n-----\n", FILE_APPEND | LOCK_EX);
        return true;
    }

    private static function clean(string $v): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $v));
    }

    private static function encodeHeader(string $v): string
    {
        return preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
    }

    private static function encodeName(string $v): string
    {
        return preg_match('/[^\x20-\x7E]/', $v) ? self::encodeHeader($v) : '"' . str_replace('"', '', $v) . '"';
    }

    /** Branded HTML email wrapper. */
    public static function template(string $title, string $innerHtml, ?string $footerHtml = null): string
    {
        $site = e((string) setting('site_name', 'NGO Hiring'));
        $logo = e(url('assets/img/logo-400.png'));
        $footer = $footerHtml ?? ('You are receiving this email from ' . $site . '.');
        return '<!doctype html><html><body style="margin:0;background:#f7f3ec;font-family:Segoe UI,Arial,sans-serif;color:#2b1a10">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #eadfce">'
            . '<tr><td style="padding:20px 28px;border-bottom:3px solid #c95a06"><img src="' . $logo . '" alt="' . $site . '" width="160" style="display:block"></td></tr>'
            . '<tr><td style="padding:28px"><h1 style="font-size:22px;margin:0 0 16px;color:#5a0718">' . e($title) . '</h1>' . $innerHtml . '</td></tr>'
            . '<tr><td style="padding:18px 28px;background:#fbf8f3;font-size:12px;color:#7a6a5c">' . $footer . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
