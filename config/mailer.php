<?php
declare(strict_types=1);

/**
 * Minimal SMTP mailer for PanipatHub registration notifications.
 * Configure SMTP_* values in the private .env file. Never commit real credentials.
 */
function panipathub_send_email(string $to, string $subject, string $html, string $text = ''): bool {
    global $env;
    $host = trim($env['SMTP_HOST'] ?? '');
    $port = (int)($env['SMTP_PORT'] ?? 587);
    $user = (string)($env['SMTP_USERNAME'] ?? '');
    $pass = (string)($env['SMTP_PASSWORD'] ?? '');
    $encryption = strtolower((string)($env['SMTP_ENCRYPTION'] ?? 'tls'));
    $from = trim($env['SMTP_FROM_EMAIL'] ?? $user);
    $fromName = trim($env['SMTP_FROM_NAME'] ?? 'PanipatHub.in');
    if ($host === '' || $from === '' || $port < 1 || $port > 65535) {
        error_log('PanipatHub email not sent: SMTP settings are incomplete.');
        return false;
    }
    $timeout = 15;
    $target = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($target, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        error_log("PanipatHub SMTP connection failed: {$errno} {$errstr}");
        return false;
    }
    stream_set_timeout($socket, $timeout);
    $read = static function() use ($socket): string {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) break;
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        return $response;
    };
    $cmd = static function(string $command, array $expected) use ($socket, $read): bool {
        fwrite($socket, $command . "\r\n");
        $response = $read();
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            error_log('PanipatHub SMTP command failed with response code '.$code);
            return false;
        }
        return true;
    };
    $ok = false;
    try {
        $greeting = $read();
        if ((int)substr($greeting,0,3) !== 220) throw new RuntimeException('SMTP greeting failed');
        $helo = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        if (!$cmd('EHLO '.$helo, [250])) throw new RuntimeException('EHLO failed');
        if ($encryption === 'tls') {
            if (!$cmd('STARTTLS', [220])) throw new RuntimeException('STARTTLS failed');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS negotiation failed');
            if (!$cmd('EHLO '.$helo, [250])) throw new RuntimeException('EHLO after TLS failed');
        } elseif (!in_array($encryption, ['ssl','none'], true)) {
            throw new RuntimeException('Unsupported SMTP encryption setting');
        }
        if ($user !== '') {
            if (!$cmd('AUTH LOGIN', [334])) throw new RuntimeException('SMTP auth start failed');
            if (!$cmd(base64_encode($user), [334])) throw new RuntimeException('SMTP username rejected');
            if (!$cmd(base64_encode($pass), [235])) throw new RuntimeException('SMTP password rejected');
        }
        if (!$cmd('MAIL FROM:<'.$from.'>', [250])) throw new RuntimeException('MAIL FROM failed');
        if (!$cmd('RCPT TO:<'.$to.'>', [250,251])) throw new RuntimeException('RCPT TO failed');
        if (!$cmd('DATA', [354])) throw new RuntimeException('DATA failed');
        $plain = $text !== '' ? $text : trim(strip_tags(str_replace(['<br>','<br/>','</p>'], "\n", $html)));
        $encodedSubject = '=?UTF-8?B?'.base64_encode($subject).'?=';
        $headers = [
            'From: =?UTF-8?B?'.base64_encode($fromName).'?= <'.$from.'>',
            'To: <'.$to.'>',
            'Subject: '.$encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="phub_'.bin2hex(random_bytes(8)).'"',
            'Date: '.date(DATE_RFC2822)
        ];
        $boundary = substr($headers[4], strpos($headers[4], '"')+1, -1);
        $body = '--'.$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$plain."\r\n";
        $body .= '--'.$boundary."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$html."\r\n";
        $body .= '--'.$boundary."--\r\n";
        $message = implode("\r\n",$headers)."\r\n\r\n".$body;
        $message = preg_replace('/(?m)^\./', '..', $message);
        fwrite($socket, $message."\r\n.\r\n");
        $response = $read();
        if ((int)substr($response,0,3) !== 250) throw new RuntimeException('SMTP server did not accept message');
        $cmd('QUIT', [221]);
        $ok = true;
    } catch (Throwable $e) {
        error_log('PanipatHub SMTP delivery error: '.$e->getMessage());
    }
    fclose($socket);
    return $ok;
}
