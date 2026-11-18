<?php
/**
 * Fuerzalia - Envío de correo.
 *
 * Tres modos, configurables en config/config.php > mail.driver:
 *   'mail' -> función mail() de PHP. Funciona sin configurar nada, pero en
 *             hosting compartido acaba en spam con frecuencia.
 *   'smtp' -> SMTP autenticado contra el buzón de tu dominio (recomendado).
 *             No necesita PHPMailer: hablamos el protocolo directamente.
 *   'log'  -> no envía nada, escribe el correo en /logs. Útil para probar.
 */

declare(strict_types=1);

final class MailService
{
    /** Último error del envío, para mostrarlo o registrarlo. */
    private static string $lastError = '';

    public static function lastError(): string
    {
        return self::$lastError;
    }

    /**
     * Envía un correo en HTML (con alternativa en texto plano).
     */
    public static function send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        self::$lastError = '';

        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            self::$lastError = 'Dirección de destino no válida.';

            return false;
        }

        if ($textBody === '') {
            $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody)));
        }

        $driver = (string) config('mail.driver', 'mail');

        $ok = match ($driver) {
            'smtp'  => self::sendSmtp($to, $subject, $htmlBody, $textBody),
            'log'   => self::sendToLog($to, $subject, $htmlBody),
            default => self::sendMailFunction($to, $subject, $htmlBody, $textBody),
        };

        if (!$ok) {
            Logger::error('Fallo al enviar correo', [
                'driver' => $driver,
                'to'     => $to,
                'error'  => self::$lastError,
            ]);
        }

        return $ok;
    }

    // -----------------------------------------------------------------
    // Driver: mail()
    // -----------------------------------------------------------------
    private static function sendMailFunction(string $to, string $subject, string $html, string $text): bool
    {
        $boundary = 'ft_' . bin2hex(random_bytes(12));
        $from     = (string) config('mail.from_email', 'no-reply@localhost');
        $fromName = (string) config('mail.from_name', 'Fuerzalia');

        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: Fuerzalia',
        ]);

        $body = self::multipartBody($boundary, $text, $html);

        // El quinto parámetro fija el remitente real del sobre (mejora la entregabilidad).
        $sent = @mail(
            $to,
            self::encodeHeader($subject),
            $body,
            $headers,
            '-f' . $from
        );

        if (!$sent) {
            self::$lastError = 'La función mail() devolvió false. Revisa el hosting.';
        }

        return $sent;
    }

    // -----------------------------------------------------------------
    // Driver: log
    // -----------------------------------------------------------------
    private static function sendToLog(string $to, string $subject, string $html): bool
    {
        @file_put_contents(
            LOGS_PATH . '/mail-' . date('Y-m-d') . '.log',
            sprintf("=== %s ===\nPara: %s\nAsunto: %s\n\n%s\n\n", date('H:i:s'), $to, $subject, $html),
            FILE_APPEND | LOCK_EX
        );

        return true;
    }

    // -----------------------------------------------------------------
    // Driver: SMTP
    // -----------------------------------------------------------------
    private static function sendSmtp(string $to, string $subject, string $html, string $text): bool
    {
        $host       = (string) config('mail.smtp.host', '');
        $port       = (int) config('mail.smtp.port', 465);
        $encryption = (string) config('mail.smtp.encryption', 'ssl');
        $username   = (string) config('mail.smtp.username', '');
        $password   = (string) config('mail.smtp.password', '');
        $timeout    = (int) config('mail.smtp.timeout', 15);
        $from       = (string) config('mail.from_email', $username);
        $fromName   = (string) config('mail.from_name', 'Fuerzalia');

        if ($host === '' || $username === '') {
            self::$lastError = 'Faltan datos de SMTP en config.php.';

            return false;
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errNo, $errStr, $timeout);

        if ($socket === false) {
            self::$lastError = "No se pudo conectar a {$remote}: {$errStr}";

            return false;
        }

        stream_set_timeout($socket, $timeout);

        try {
            self::expect($socket, '220');

            $domain = (string) (parse_url((string) config('app.url', 'localhost'), PHP_URL_HOST) ?: 'localhost');
            self::command($socket, 'EHLO ' . $domain, '250');

            // STARTTLS para el puerto 587.
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', '220');

                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('No se pudo activar TLS.');
                }

                self::command($socket, 'EHLO ' . $domain, '250');
            }

            // Autenticación.
            self::command($socket, 'AUTH LOGIN', '334');
            self::command($socket, base64_encode($username), '334');
            self::command($socket, base64_encode($password), '235');

            // Sobre.
            self::command($socket, 'MAIL FROM:<' . $from . '>', '250');
            self::command($socket, 'RCPT TO:<' . $to . '>', '250');
            self::command($socket, 'DATA', '354');

            $boundary = 'ft_' . bin2hex(random_bytes(12));

            $message = implode("\r\n", [
                'Date: ' . date('r'),
                'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . self::encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                '',
                self::multipartBody($boundary, $text, $html),
            ]);

            // Un punto solo al principio de línea marca el fin del mensaje: hay que escaparlo.
            $message = preg_replace('/^\./m', '..', $message) ?? $message;

            self::command($socket, $message . "\r\n.", '250');
            self::command($socket, 'QUIT', '221');

            fclose($socket);

            return true;
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            @fclose($socket);

            return false;
        }
    }

    /** Envía una orden SMTP y comprueba el código de respuesta esperado. */
    private static function command(mixed $socket, string $command, string $expected): void
    {
        fwrite($socket, $command . "\r\n");
        self::expect($socket, $expected);
    }

    /** Lee la respuesta del servidor y verifica su código. */
    private static function expect(mixed $socket, string $expected): void
    {
        $response = '';

        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;

            // En respuestas multilínea, la última tiene un espacio en la 4ª posición.
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if (!str_starts_with(trim($response), $expected)) {
            throw new RuntimeException('Respuesta SMTP inesperada: ' . trim($response));
        }
    }

    // -----------------------------------------------------------------
    // Utilidades
    // -----------------------------------------------------------------

    /** Cuerpo multipart con versión en texto y versión HTML. */
    private static function multipartBody(string $boundary, string $text, string $html): string
    {
        return implode("\r\n", [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($text)),
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($html)),
            '--' . $boundary . '--',
            '',
        ]);
    }

    /** Codifica cabeceras con acentos según RFC 2047. */
    private static function encodeHeader(string $value): string
    {
        // Quitamos saltos de línea: es la defensa contra la inyección de cabeceras.
        $value = str_replace(["\r", "\n"], '', $value);

        return preg_match('/[^\x20-\x7E]/', $value) === 1
            ? '=?UTF-8?B?' . base64_encode($value) . '?='
            : $value;
    }

    /**
     * Plantilla HTML común de los correos de Fuerzalia.
     */
    public static function layout(string $title, string $bodyHtml): string
    {
        $appName = e((string) config('app.name', 'Fuerzalia'));

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
            . '<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#1f2933;">'
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">'
            . '<h1 style="margin:0 0 8px;font-size:20px;color:#c2410c;">' . $appName . '</h1>'
            . '<h2 style="margin:0 0 16px;font-size:17px;">' . e($title) . '</h2>'
            . $bodyHtml
            . '<hr style="border:none;border-top:1px solid #e4e7eb;margin:24px 0;">'
            . '<p style="font-size:12px;color:#7b8794;margin:0;">Este mensaje se ha enviado automáticamente desde ' . $appName . '. No respondas a este correo.</p>'
            . '</div></body></html>';
    }
}
