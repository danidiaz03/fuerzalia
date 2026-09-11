<?php
/**
 * Fuerzalia - Tokens personales de la API de salud.
 *
 * Sirven para que Atajos de iOS o Health Auto Export puedan mandar datos
 * sin iniciar sesión. Del token solo se guarda el SHA-256: si alguien se
 * llevara la base de datos no se llevaría ningún token usable, igual que
 * pasa con las contraseñas. El valor completo se enseña UNA sola vez.
 *
 * No se usa password_hash() a propósito: aquí el secreto lo generamos
 * nosotros con 32 bytes aleatorios (no es una contraseña que alguien
 * pueda adivinar), y necesitamos poder BUSCAR por el hash en un índice
 * único. Con bcrypt habría que probar fila a fila en cada petición.
 */

declare(strict_types=1);

final class ApiToken extends Model
{
    protected static string $table = 'api_tokens';

    /** Prefijo visible del token, para reconocerlo de un vistazo. */
    public const PREFIX = 'ft_';

    /** Peticiones por hora y token. */
    public const RATE_LIMIT_PER_HOUR = 120;

    /** Tokens activos como mucho por persona. */
    public const MAX_ACTIVE = 10;

    /**
     * Crea un token y devuelve el valor EN CLARO junto con su fila.
     * Es la única vez que ese valor existe fuera del móvil de la persona.
     *
     * @return array{token:string, id:int}
     */
    public static function issue(int $userId, string $name): array
    {
        $token = self::PREFIX . bin2hex(random_bytes(32));

        $id = Database::insert('api_tokens', [
            'user_id'    => $userId,
            'name'       => mb_substr(trim($name), 0, 60) ?: 'Token',
            'token_hash' => self::hash($token),
        ]);

        return ['token' => $token, 'id' => $id];
    }

    /** Hash con el que se guarda y se busca un token. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Busca el token activo que corresponde a ese valor, o null.
     *
     * @return array<string, mixed>|null
     */
    public static function findActive(string $token): ?array
    {
        $token = trim($token);

        if ($token === '') {
            return null;
        }

        return Database::fetch(
            'SELECT * FROM api_tokens WHERE token_hash = ? AND revoked_at IS NULL LIMIT 1',
            [self::hash($token)]
        );
    }

    /**
     * Tokens de una persona, con los revocados al final.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listFor(int $userId): array
    {
        return Database::fetchAll(
            'SELECT id, name, last_used_at, created_at, revoked_at
               FROM api_tokens WHERE user_id = ?
              ORDER BY revoked_at IS NOT NULL ASC, created_at DESC',
            [$userId]
        );
    }

    /** Cuántos tokens activos tiene. */
    public static function activeCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL',
            [$userId]
        );
    }

    /** Revoca un token propio. Devuelve false si no era suyo o ya estaba revocado. */
    public static function revoke(int $id, int $userId): bool
    {
        return Database::query(
            'UPDATE api_tokens SET revoked_at = NOW() WHERE id = ? AND user_id = ? AND revoked_at IS NULL',
            [$id, $userId]
        )->rowCount() > 0;
    }

    /**
     * Anota una petición y dice si se ha pasado del límite por hora.
     *
     * La ventana es sencilla a propósito: la primera petición abre una
     * hora y las siguientes suman. Cuando la hora caduca, el contador
     * vuelve a empezar. Sin tablas extra ni cron.
     *
     * @return array{allowed:bool, remaining:int}
     */
    public static function registerUse(int $id): array
    {
        $row = self::find($id);

        if ($row === null) {
            return ['allowed' => false, 'remaining' => 0];
        }

        $startedAt = $row['window_started_at'] === null ? null : strtotime((string) $row['window_started_at']);
        $expired   = $startedAt === null || $startedAt === false || (time() - $startedAt) >= 3600;

        if ($expired) {
            Database::query(
                'UPDATE api_tokens SET window_started_at = NOW(), window_count = 1, last_used_at = NOW() WHERE id = ?',
                [$id]
            );

            return ['allowed' => true, 'remaining' => self::RATE_LIMIT_PER_HOUR - 1];
        }

        $count = (int) $row['window_count'];

        if ($count >= self::RATE_LIMIT_PER_HOUR) {
            return ['allowed' => false, 'remaining' => 0];
        }

        Database::query(
            'UPDATE api_tokens SET window_count = window_count + 1, last_used_at = NOW() WHERE id = ?',
            [$id]
        );

        return ['allowed' => true, 'remaining' => self::RATE_LIMIT_PER_HOUR - ($count + 1)];
    }

    /**
     * Comprueba un token de principio a fin: que venga, que exista, que
     * no esté revocado y que no se haya pasado del límite por hora.
     *
     * Devuelve el resultado en vez de cortar la petición, para que se
     * pueda probar sin levantar un servidor. Quien la llama (el trait
     * ApiTokenAuth) es el que decide qué hacer con el código.
     *
     * @return array{ok:bool, status:int, error:string, token:array<string, mixed>|null, remaining:int}
     */
    public static function check(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [
                'ok'        => false,
                'status'    => 401,
                'error'     => 'Falta la cabecera Authorization: Bearer <token>.',
                'token'     => null,
                'remaining' => 0,
            ];
        }

        $token = self::findActive($value);

        if ($token === null) {
            // Mismo mensaje para «no existe» y «revocado»: no hace falta
            // contarle a quien prueba tokens cuáles llegaron a existir.
            return [
                'ok'        => false,
                'status'    => 401,
                'error'     => 'Token no válido o revocado.',
                'token'     => null,
                'remaining' => 0,
            ];
        }

        $use = self::registerUse((int) $token['id']);

        if (!$use['allowed']) {
            return [
                'ok'        => false,
                'status'    => 429,
                'error'     => 'Has superado el límite de ' . self::RATE_LIMIT_PER_HOUR . ' peticiones por hora. Inténtalo más tarde.',
                'token'     => $token,
                'remaining' => 0,
            ];
        }

        return [
            'ok'        => true,
            'status'    => 200,
            'error'     => '',
            'token'     => $token,
            'remaining' => $use['remaining'],
        ];
    }

    /**
     * Segundos que faltan para que se reinicie la ventana del límite.
     * Es lo que va en la cabecera Retry-After de un 429.
     */
    public static function secondsUntilReset(array $token): int
    {
        $startedAt = $token['window_started_at'] === null ? null : strtotime((string) $token['window_started_at']);

        if ($startedAt === null || $startedAt === false) {
            return 0;
        }

        return max(1, 3600 - (time() - $startedAt));
    }
}
