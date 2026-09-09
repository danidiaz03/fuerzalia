<?php
/**
 * Fuerzalia - Tokens de recuperación de contraseña.
 *
 * En la base de datos solo se guarda el HASH del token. El token en claro
 * viaja únicamente en el email; si alguien accediera a la BD no podría
 * usarlo para robar cuentas.
 */

declare(strict_types=1);

final class PasswordReset extends Model
{
    protected static string $table = 'password_resets';

    /**
     * Crea un token nuevo e invalida los anteriores del mismo usuario.
     *
     * @return string el token EN CLARO, para enviarlo por email
     */
    public static function createFor(int $userId): string
    {
        // Invalidamos los pendientes: solo un enlace válido a la vez.
        Database::query(
            'UPDATE password_resets SET used_at = NOW()
             WHERE user_id = ? AND used_at IS NULL',
            [$userId]
        );

        $token   = bin2hex(random_bytes(32));
        $minutes = (int) config('security.reset_token_ttl', 60);

        Database::insert('password_resets', [
            'token_hash' => self::hash($token),
            'user_id'    => $userId,
            'expires_at' => date('Y-m-d H:i:s', time() + ($minutes * 60)),
            'request_ip' => mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
        ]);

        return $token;
    }

    /**
     * Busca un token válido (existente, no usado y no caducado).
     *
     * @return array<string, mixed>|null
     */
    public static function findValid(string $token): ?array
    {
        if ($token === '' || !ctype_xdigit($token)) {
            return null;
        }

        return Database::fetch(
            'SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1',
            [self::hash($token)]
        );
    }

    /** Marca el token como consumido. */
    public static function markUsed(int $id): void
    {
        Database::update('password_resets', ['used_at' => date('Y-m-d H:i:s')], ['id' => $id]);
    }

    /**
     * ¿Se han pedido ya demasiados enlaces?
     *
     * Sin este freno, el formulario de recuperación sería una forma
     * cómoda de bombardear el buzón de alguien (y de quemar la cuota de
     * correo del hosting). Se mira por cuenta y por IP.
     */
    public static function tooManyRequests(int $userId): bool
    {
        $max = max(1, (int) config('security.reset_max_per_hour', 3));

        $forUser = (int) Database::value(
            'SELECT COUNT(*) FROM password_resets
             WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)',
            [$userId]
        );

        if ($forUser >= $max) {
            return true;
        }

        $ip = mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

        if ($ip === '') {
            return false;
        }

        // Desde una misma IP permitimos algo más: puede ser una oficina.
        $forIp = (int) Database::value(
            'SELECT COUNT(*) FROM password_resets
             WHERE request_ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)',
            [$ip]
        );

        return $forIp >= ($max * 3);
    }

    /** Borra los tokens caducados (mantenimiento). */
    public static function purgeExpired(): void
    {
        Database::query('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 7 DAY)');
    }

    /**
     * Hash del token. Usamos SHA-256 con la contraseña de la BD como clave:
     * es rápido (el token ya tiene 256 bits de entropía) y no reversible.
     */
    private static function hash(string $token): string
    {
        return hash_hmac('sha256', $token, (string) config('db.pass', 'fuerzalia'));
    }
}
