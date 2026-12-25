<?php
declare(strict_types=1);

/** Cliente SMTP mínimo (AUTH LOGIN + STARTTLS/SSL). Si no hay SMTP configurado usa mail(). */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): ?string
    {
        $host = Settings::get('smtp_host');
        $from = Settings::get('mail_from') ?: Settings::get('smtp_user');
        if ($from === '') { return 'Falta configurar el correo remitente (Admin > Configuración).'; }
        $fromName = Settings::get('mail_from_name', 'cerca.');
        $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$from>",
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $payload = chunk_split(base64_encode($body));

        if ($host === '') {
            return @mail($to, $subjectEnc, $payload, implode("\r\n", $headers)) ? null : 'mail() falló (sin SMTP configurado).';
        }
        try {
            return self::smtp($host, (int) Settings::get('smtp_port', '587'), Settings::get('smtp_secure'),
                Settings::get('smtp_user'), Settings::get('smtp_pass'), $from, $to,
                implode("\r\n", $headers) . "\r\nTo: $to\r\nSubject: $subjectEnc\r\nDate: " . date('r'), $payload);
        } catch (Throwable $e) {
            return $e->getMessage();
        }
    }

    private static function smtp(string $host, int $port, string $secure, string $user, string $pass, string $from, string $to, string $headers, string $payload): ?string
    {
        $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!$fp) { return "SMTP: no conecta ($errstr)"; }
        stream_set_timeout($fp, 15);
        $read = static function () use ($fp): string {
            $out = '';
            while (($l = fgets($fp, 515)) !== false) { $out .= $l; if (($l[3] ?? ' ') === ' ') { break; } }
            return $out;
        };
        $cmd = static function (string $c, string $expect) use ($fp, $read): ?string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            return str_starts_with($r, $expect) ? null : 'SMTP: ' . trim($r);
        };
        $read();
        $steps = [['EHLO cerca.local', '250']];
        if ($err = $cmd('EHLO cerca.local', '250')) { return $err; }
        if ($secure === 'tls') {
            if ($err = $cmd('STARTTLS', '220')) { return $err; }
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { return 'SMTP: fallo TLS'; }
            if ($err = $cmd('EHLO cerca.local', '250')) { return $err; }
        }
        if ($user !== '') {
            if ($err = $cmd('AUTH LOGIN', '334')) { return $err; }
            if ($err = $cmd(base64_encode($user), '334')) { return $err; }
            if ($err = $cmd(base64_encode($pass), '235')) { return $err; }
        }
        foreach ([["MAIL FROM:<$from>", '250'], ["RCPT TO:<$to>", '25'], ['DATA', '354']] as [$c, $x]) {
            if ($err = $cmd($c, $x)) { return $err; }
        }
        if ($err = $cmd($headers . "\r\n\r\n" . $payload . "\r\n.", '250')) { return $err; }
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return null;
    }
}
