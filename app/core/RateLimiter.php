<?php
/**
 * Fuerzalia - Límite de peticiones por IP y por ruta (sección "infraestructura").
 *
 * Complementa a Auth::isLockedOut() (que ya frena la fuerza bruta contra
 * el login por email+IP): esto es un freno más general, por IP, para
 * rutas que no dependen de una cuenta (registro, recuperar contraseña,
 * perfiles públicos y la API JSON).
 *
 * Guarda una fila por intento en `rate_limits` (bucket = clave libre,
 * por ejemplo "login:ip:1.2.3.4") y cuenta cuántas hay en la ventana de
 * tiempo. Es la misma idea que login_attempts, pero genérica para
 * cualquier ruta.
 */

declare(strict_types=1);

final class RateLimiter
{
    /**
     * ¿Se ha superado el máximo de intentos en la ventana? No registra
     * nada por sí sola: solo consulta.
     */
    public static function tooManyAttempts(string $bucket, int $max, int $windowSeconds): bool
    {
        $windowSeconds = max(1, $windowSeconds);

        $count = (int) Database::value(
            'SELECT COUNT(*) FROM rate_limits
             WHERE bucket = ? AND created_at > (NOW() - INTERVAL ' . $windowSeconds . ' SECOND)',
            [$bucket]
        );

        return $count >= max(1, $max);
    }

    /** Registra un intento más en el bucket. */
    public static function hit(string $bucket): void
    {
        Database::query('INSERT INTO rate_limits (bucket) VALUES (?)', [mb_substr($bucket, 0, 190)]);

        // Limpieza periódica de registros antiguos (1 de cada 50 peticiones).
        if (random_int(1, 50) === 1) {
            Database::query('DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        }
    }

    /**
     * Comprueba y registra en un solo paso. Devuelve true si la petición
     * PUEDE seguir (y ya ha quedado registrada), false si hay que
     * responder 429 (en ese caso NO se registra otra vez: ya hay
     * suficientes filas para calcular el Retry-After).
     */
    public static function attempt(string $bucket, int $max, int $windowSeconds): bool
    {
        if (self::tooManyAttempts($bucket, $max, $windowSeconds)) {
            return false;
        }

        self::hit($bucket);

        return true;
    }

    /** Segundos que quedan hasta que el intento más antiguo de la ventana caduque. */
    public static function retryAfterSeconds(string $bucket, int $windowSeconds): int
    {
        $windowSeconds = max(1, $windowSeconds);

        $oldest = Database::value(
            'SELECT MIN(created_at) FROM rate_limits
             WHERE bucket = ? AND created_at > (NOW() - INTERVAL ' . $windowSeconds . ' SECOND)',
            [$bucket]
        );

        if ($oldest === null) {
            return $windowSeconds;
        }

        $elapsed = time() - (int) strtotime((string) $oldest);

        return max(1, $windowSeconds - $elapsed);
    }

    /** Clave de bucket a partir de la IP del visitante y un prefijo (la ruta o la acción). */
    public static function ipBucket(string $prefix): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');

        return $prefix . ':ip:' . mb_substr($ip, 0, 45);
    }
}
