<?php
/**
 * Fuerzalia - Registro de errores en /logs.
 *
 * Escribe un archivo por día: logs/app-2026-09-09.log
 */

declare(strict_types=1);

final class Logger
{
    /** Prioridad numérica de cada nivel. */
    private const LEVELS = [
        'debug'   => 10,
        'info'    => 20,
        'warning' => 30,
        'error'   => 40,
    ];

    /** @param array<string, mixed> $context */
    public static function debug(string $message, array $context = []): void
    {
        self::write('debug', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    /**
     * Vuelca una línea en el archivo del día si el nivel lo permite.
     *
     * @param array<string, mixed> $context
     */
    private static function write(string $level, string $message, array $context = []): void
    {
        if (!config('log.enabled', true)) {
            return;
        }

        $minLevel = self::LEVELS[(string) config('log.level', 'warning')] ?? 30;

        if ((self::LEVELS[$level] ?? 0) < $minLevel) {
            return;
        }

        if (!is_dir(LOGS_PATH)) {
            @mkdir(LOGS_PATH, 0755, true);
        }

        // No dejamos que un fallo al escribir el log tumbe la aplicación.
        try {
            $line = sprintf(
                "[%s] %s: %s%s | user=%s ip=%s%s",
                date('Y-m-d H:i:s'),
                strtoupper($level),
                // Una entrada = una línea. Si el mensaje trae saltos de línea
                // (por ejemplo, texto enviado por el usuario) podría falsificar
                // registros enteros, así que los neutralizamos.
                self::oneLine($message),
                $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
                (string) (Session::get('user_id') ?? '-'),
                (string) ($_SERVER['REMOTE_ADDR'] ?? '-'),
                PHP_EOL
            );

            @file_put_contents(
                LOGS_PATH . '/app-' . date('Y-m-d') . '.log',
                $line,
                FILE_APPEND | LOCK_EX
            );
        } catch (Throwable) {
            // Silencio deliberado: el log es auxiliar, nunca crítico.
        }
    }

    /**
     * Deja el texto en una sola línea y sin caracteres de control,
     * y lo recorta para que un mensaje enorme no llene el disco.
     */
    private static function oneLine(string $text): string
    {
        $clean = preg_replace('/[\r\n]+/', ' ⏎ ', $text) ?? $text;
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean) ?? $clean;

        return mb_substr($clean, 0, 2000);
    }
}
