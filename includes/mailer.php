<?php
/**
 * MAZOOQ Tea - Lightweight Pure-PHP SMTP & Mailer Helper
 */
require_once __DIR__ . '/config.php';

function send_mazooq_email(string $toEmail, string $toName, string $subject, string $htmlBody): array {
    $host = trim(get_setting('smtp_host', ''));
    $port = (int)get_setting('smtp_port', '587');
    $user = trim(get_setting('smtp_user', ''));
    $pass = trim(get_setting('smtp_pass', ''));
    $fromEmail = trim(get_setting('smtp_from_email', get_setting('store_email', 'support@mazooqtea.com')));
    $fromName = trim(get_setting('store_name', 'MAZOOQ Tea'));

    // If SMTP is configured, send via authenticated SMTP socket
    if ($host !== '' && $user !== '' && $pass !== '') {
        try {
            $remote = ($port === 465 ? 'ssl://' : '') . $host;
            $sock = @stream_socket_client("$remote:$port", $errno, $errstr, 10);
            if (!$sock) {
                return ['sent' => false, 'mode' => 'smtp', 'error' => "SMTP connect failed: $errstr"];
            }
            $read = function() use ($sock) {
                $out = '';
                while ($line = fgets($sock, 515)) {
                    $out .= $line;
                    if (substr($line, 3, 1) === ' ') break;
                }
                return $out;
            };
            $cmd = function(string $c) use ($sock, $read) {
                fwrite($sock, $c . "\r\n");
                return $read();
            };

            $read(); // greeting
            $cmd('EHLO localhost');
            if ($port === 587) {
                $cmd('STARTTLS');
                @stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $cmd('EHLO localhost');
            }
            $cmd('AUTH LOGIN');
            $cmd(base64_encode($user));
            $authRes = $cmd(base64_encode($pass));
            if (strpos($authRes, '235') !== 0) {
                fclose($sock);
                return ['sent' => false, 'mode' => 'smtp', 'error' => 'SMTP authentication failed'];
            }
            $cmd("MAIL FROM:<$fromEmail>");
            $cmd("RCPT TO:<$toEmail>");
            $cmd('DATA');
            $headers = "From: $fromName <$fromEmail>\r\n"
                     . "To: $toName <$toEmail>\r\n"
                     . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                     . "MIME-Version: 1.0\r\n"
                     . "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            fwrite($sock, $headers . $htmlBody . "\r\n.\r\n");
            $dataRes = $read();
            $cmd('QUIT');
            fclose($sock);
            if (strpos($dataRes, '250') === 0) {
                return ['sent' => true, 'mode' => 'smtp', 'error' => ''];
            }
            return ['sent' => false, 'mode' => 'smtp', 'error' => 'SMTP rejected message'];
        } catch (Throwable $e) {
            return ['sent' => false, 'mode' => 'smtp', 'error' => $e->getMessage()];
        }
    }

    return ['sent' => false, 'mode' => 'unconfigured', 'error' => 'SMTP credentials not configured in Admin Settings'];
}
