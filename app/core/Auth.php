<?php
/**
 * Fuerzalia - Autenticación.
 *
 * Guarda en la sesión únicamente el ID del usuario; los datos se releen
 * de la base de datos en cada petición para que un cambio (o una baja)
 * tenga efecto inmediato.
 */

declare(strict_types=1);

final class Auth
{
    private const SESSION_KEY = 'user_id';

    /** Marca de la contraseña con la que se abrió esta sesión. */
    private const PASSWORD_STAMP_KEY = 'pwd_stamp';

    /** Caché en memoria para no consultar la BD varias veces por petición. */
    private static ?array $cachedUser = null;

    /** ¿Hay sesión iniciada? */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** ID del usuario autenticado, o null. */
    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id'];
    }

    /**
     * Datos del usuario autenticado, o null.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }

        $id = Session::get(self::SESSION_KEY);

        if (!is_int($id) && !ctype_digit((string) $id)) {
            return null;
        }

        $user = User::find((int) $id);

        // Si la cuenta ya no existe o está desactivada, se cierra la sesión.
        if ($user === null || (int) $user['is_active'] !== 1) {
            self::logout();

            return null;
        }

        // Probar sin cuenta: una cuenta de invitado caducada deja de valer
        // aunque el cron todavía no haya pasado a borrarla.
        if (GuestAccountService::isExpired($user)) {
            self::logout();

            return null;
        }

        // Si la contraseña ha cambiado desde que se abrió esta sesión,
        // la sesión deja de valer. Es lo que hace que cambiar la
        // contraseña expulse de verdad a los demás dispositivos.
        if ((string) Session::get(self::PASSWORD_STAMP_KEY, '') !== (string) ($user['password_changed_at'] ?? '')) {
            self::logout();

            return null;
        }

        self::$cachedUser = $user;

        return $user;
    }

    /**
     * Sincroniza la sesión actual con la contraseña recién cambiada.
     * Se llama después de que el propio usuario cambie su contraseña,
     * para no echarle a él también.
     */
    public static function refreshPasswordStamp(int $userId): void
    {
        $user = User::find($userId);

        Session::set(self::PASSWORD_STAMP_KEY, (string) ($user['password_changed_at'] ?? ''));
        self::$cachedUser = null;
    }

    /**
     * Intenta iniciar sesión. Devuelve un mensaje de error o null si todo va bien.
     */
    public static function attempt(string $email, string $password): ?string
    {
        $email = mb_strtolower(trim($email));

        // 1. Freno de fuerza bruta.
        if (self::isLockedOut($email)) {
            $minutes = (int) config('security.lockout_minutes', 15);

            return "Demasiados intentos fallidos. Vuelve a probar en {$minutes} minutos.";
        }

        // 2. Contraseñas con byte nulo: fuera antes de tocar nada.
        //    password_hash() con bcrypt lanza ValueError si la cadena
        //    contiene un \0, y eso daría un 500 solo cuando el email no
        //    existe: justo el oráculo de enumeración que queremos evitar.
        //    Rechazándolas aquí, la respuesta es idéntica en todos los casos.
        if (str_contains($password, "\0")) {
            self::recordAttempt($email, false);
            Audit::log(null, null, 'login_failed', 'user', null, ['email' => $email]);

            return 'El email o la contraseña no son correctos.';
        }

        $user = User::findByEmail($email);

        // 3. Comprobación de la contraseña.
        //    Si el usuario no existe hay que tardar lo mismo que si existiera,
        //    o el tiempo de respuesta delata qué correos están registrados.
        //    Un hash inventado NO sirve: password_verify() lo rechaza al
        //    instante sin ejecutar bcrypt. Por eso, cuando no hay usuario,
        //    calculamos un hash real y descartamos el resultado.
        if ($user === null) {
            password_hash($password, PASSWORD_DEFAULT);
            $valid = false;
        } else {
            $valid = password_verify($password, (string) $user['password_hash']);
        }

        if ($user === null || !$valid) {
            self::recordAttempt($email, false);
            Audit::log($user === null ? null : (int) $user['id'], null, 'login_failed', 'user', null, ['email' => $email]);

            return 'El email o la contraseña no son correctos.';
        }

        if ((int) $user['is_active'] !== 1) {
            self::recordAttempt($email, false);
            Audit::log((int) $user['id'], null, 'login_failed', 'user', (int) $user['id'], ['motivo' => 'cuenta desactivada']);

            return 'Esta cuenta está desactivada.';
        }

        // 4. Rehash si el coste de bcrypt ha cambiado.
        //    Se usa rehashPassword(), que NO toca password_changed_at:
        //    la contraseña es la misma, así que no hay motivo para cerrar
        //    las sesiones del usuario en sus otros dispositivos.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::rehashPassword((int) $user['id'], $password);
        }

        self::login((int) $user['id']);
        self::recordAttempt($email, true);
        Audit::log((int) $user['id'], (int) $user['id'], 'login_success', 'user', (int) $user['id']);

        return null;
    }

    /** Marca al usuario como autenticado. */
    public static function login(int $userId): void
    {
        // Sesión nueva para evitar la fijación de sesión.
        Session::regenerate();
        Session::set(self::SESSION_KEY, $userId);
        self::$cachedUser = null;

        // Guardamos con qué contraseña se abrió esta sesión.
        $user = User::find($userId);
        Session::set(self::PASSWORD_STAMP_KEY, (string) ($user['password_changed_at'] ?? ''));

        User::touchLastLogin($userId);
    }

    /** Cierra la sesión por completo. */
    public static function logout(): void
    {
        self::$cachedUser = null;
        Csrf::reset();
        Session::destroy();
    }

    // -----------------------------------------------------------------
    // Control de intentos de acceso
    // -----------------------------------------------------------------

    /** Registra un intento de login, correcto o no. */
    public static function recordAttempt(string $email, bool $successful): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        Database::query(
            'INSERT INTO login_attempts (email, ip, successful) VALUES (?, ?, ?)',
            [
                mb_substr($email, 0, 190),
                is_string($ip) ? mb_substr($ip, 0, 45) : null,
                $successful ? 1 : 0,
            ]
        );

        // Al acertar, se limpia el historial de ese correo.
        if ($successful) {
            Database::query('DELETE FROM login_attempts WHERE email = ? AND successful = 0', [$email]);
        }

        // Limpieza periódica de registros antiguos (1 de cada 50 peticiones).
        if (random_int(1, 50) === 1) {
            Database::query('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 7 DAY)');
        }
    }

    /**
     * ¿Se ha superado el número de intentos permitidos?
     *
     * Se mira por email Y por IP. Solo por email permitiría dos abusos:
     * dejar fuera a alguien a propósito fallando cinco veces con su
     * correo, y probar una contraseña común contra miles de cuentas
     * distintas sin disparar ningún freno.
     */
    public static function isLockedOut(string $email): bool
    {
        $max     = (int) config('security.max_login_attempts', 5);
        $minutes = (int) config('security.lockout_minutes', 15);

        // $minutes procede de config/config.php y se fuerza a entero:
        // nunca hay datos del usuario dentro del SQL.
        $byEmail = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND successful = 0
               AND created_at > (NOW() - INTERVAL ' . $minutes . ' MINUTE)',
            [$email]
        );

        if ($byEmail >= $max) {
            return true;
        }

        $ip = mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

        if ($ip === '') {
            return false;
        }

        // Umbral más alto por IP: detrás de una puede haber varias personas.
        $byIp = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip = ? AND successful = 0
               AND created_at > (NOW() - INTERVAL ' . $minutes . ' MINUTE)',
            [$ip]
        );

        return $byIp >= ($max * 6);
    }
}
