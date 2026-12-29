<?php
/**
 * Fuerzalia - Gestión de la sesión PHP con cookies endurecidas.
 */

declare(strict_types=1);

final class Session
{
    /** Clave donde se guardan los mensajes flash pendientes. */
    private const FLASH_KEY = '_flash';

    /** Clave donde se guardan los datos de un formulario tras un error. */
    private const OLD_KEY = '_old';

    /** Clave donde se guardan los errores de validación. */
    private const ERRORS_KEY = '_errors';

    /** Clave del momento de la última regeneración del ID de sesión. */
    private const RENEWED_KEY = '_renewed_at';

    /**
     * Arranca la sesión con parámetros seguros.
     * Se llama una única vez desde bootstrap.php.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // En CLI (scripts de mantenimiento) no hay sesión.
        if (PHP_SAPI === 'cli') {
            return;
        }

        $lifetime = (int) config('session.lifetime', 60 * 60 * 24 * 30);
        $secure   = (bool) config('session.secure', true);

        // Si el sitio se sirve por HTTP, forzar cookie segura rompería el login.
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_name((string) config('session.name', 'fuerzalia_session'));

        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => base_path_uri() . '/',
            'domain'   => '',
            'secure'   => $secure && $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // El identificador solo viaja por cookie, nunca por la URL.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_start();

        // Una precarga (public/precarga.php) puede no llegar a mostrarse:
        // la sesión se cierra sin guardar nada (ni rota el ID ni gasta los
        // avisos pendientes). Los avisos se pasan solo en memoria, para
        // que la página precargada enseñe los que tocan y no los de antes.
        if (self::isPrefetch()) {
            session_write_close();
            self::rotateFlash();

            return;
        }

        // Alargar la cookie cada 30 minutos, con el MISMO identificador.
        // Antes aquí se cambiaba y se borraba el anterior: si esa respuesta
        // se perdía (gimnasio sin cobertura), el móvil se quedaba fuera y no
        // se guardaba nada más. El identificador sí cambia al entrar, al
        // cambiar la contraseña y al borrar la cuenta (regenerate()).
        $last = self::get(self::RENEWED_KEY);
        if (!is_int($last) || (time() - $last) > 1800) {
            self::renewCookie($lifetime);
        }

        self::rotateFlash();
    }

    /** La petición es una precarga del navegador (Sec-Purpose: prefetch). */
    public static function isPrefetch(): bool
    {
        $purpose = (string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? '');

        return str_contains(strtolower($purpose), 'prefetch');
    }

    /** Vuelve a mandar la cookie de sesión con la caducidad al día. */
    private static function renewCookie(int $lifetime): void
    {
        $params = session_get_cookie_params();

        setcookie((string) session_name(), (string) session_id(), [
            'expires'  => time() + $lifetime,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
        $_SESSION[self::RENEWED_KEY] = time();
    }

    /** Regenera el identificador de sesión conservando los datos. */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::RENEWED_KEY] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Destruye por completo la sesión y su cookie. */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    // -----------------------------------------------------------------
    // Mensajes flash (viven una única petición)
    // -----------------------------------------------------------------

    /**
     * Guarda un mensaje para mostrarlo en la siguiente petición.
     *
     * @param string $type success|error|warning|info
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY]['next'][$type][] = $message;
    }

    /**
     * Devuelve (y consume) los mensajes flash de esta petición.
     *
     * @return array<string, string[]>
     */
    public static function takeFlash(): array
    {
        $messages = $_SESSION[self::FLASH_KEY]['current'] ?? [];
        unset($_SESSION[self::FLASH_KEY]['current']);

        return $messages;
    }

    /** Mueve los mensajes de "siguiente petición" a "petición actual". */
    private static function rotateFlash(): void
    {
        $_SESSION[self::FLASH_KEY]['current'] = $_SESSION[self::FLASH_KEY]['next'] ?? [];
        $_SESSION[self::FLASH_KEY]['next']    = [];

        // Lo mismo con los datos antiguos de formulario...
        $_SESSION[self::OLD_KEY]['current'] = $_SESSION[self::OLD_KEY]['next'] ?? [];
        $_SESSION[self::OLD_KEY]['next']    = [];

        // ...y con los errores de validación.
        $_SESSION[self::ERRORS_KEY]['current'] = $_SESSION[self::ERRORS_KEY]['next'] ?? [];
        $_SESSION[self::ERRORS_KEY]['next']    = [];
    }

    // -----------------------------------------------------------------
    // Datos antiguos de formulario (para repoblar tras un error)
    // -----------------------------------------------------------------

    /**
     * Guarda los datos enviados para repoblar el formulario.
     * Nunca guarda campos de contraseña ni el token CSRF.
     *
     * @param array<string, mixed> $data
     */
    public static function setOldInput(array $data): void
    {
        unset($data['_token']);

        foreach (array_keys($data) as $key) {
            if (str_contains((string) $key, 'password')) {
                unset($data[$key]);
            }
        }

        $_SESSION[self::OLD_KEY]['next'] = $data;
    }

    public static function getOldInput(string $field, mixed $default = ''): mixed
    {
        return $_SESSION[self::OLD_KEY]['current'][$field] ?? $default;
    }

    // -----------------------------------------------------------------
    // Errores de validación
    // -----------------------------------------------------------------

    /**
     * Guarda los errores de validación para la siguiente petición.
     *
     * @param array<string, string> $errors campo => mensaje
     */
    public static function setErrors(array $errors): void
    {
        $_SESSION[self::ERRORS_KEY]['next'] = $errors;
    }

    /**
     * Errores de validación de la petición actual.
     *
     * @return array<string, string>
     */
    public static function errors(): array
    {
        return $_SESSION[self::ERRORS_KEY]['current'] ?? [];
    }

    /** Mensaje de error de un campo concreto, o null. */
    public static function error(string $field): ?string
    {
        return $_SESSION[self::ERRORS_KEY]['current'][$field] ?? null;
    }
}
