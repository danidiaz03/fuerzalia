<?php
/**
 * Fuerzalia - Protección contra CSRF (Cross-Site Request Forgery).
 *
 * Todo formulario POST debe incluir csrf_field().
 * Toda llamada fetch() debe enviar la cabecera X-CSRF-Token.
 */

declare(strict_types=1);

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    /**
     * Devuelve el token de la sesión, creándolo si aún no existe.
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Comprueba un token recibido usando comparación en tiempo constante.
     */
    public static function isValid(?string $token): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    /**
     * Extrae el token de la petición: campo _token o cabecera X-CSRF-Token.
     */
    public static function tokenFromRequest(): ?string
    {
        if (isset($_POST['_token']) && is_string($_POST['_token'])) {
            return $_POST['_token'];
        }

        $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        return is_string($header) ? $header : null;
    }

    /**
     * Valida la petición actual y corta la ejecución si el token no cuadra.
     * Se invoca automáticamente en Controller para todo POST.
     */
    public static function verify(): void
    {
        if (self::isValid(self::tokenFromRequest())) {
            return;
        }

        Logger::warning('Token CSRF inválido', [
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'ip'  => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);

        http_response_code(419);

        if (is_json_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => 'Tu sesión ha caducado. Recarga la página e inténtalo de nuevo.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        flash('error', 'Tu sesión ha caducado. Vuelve a enviar el formulario.');
        back('/');
    }

    /** Invalida el token actual (por ejemplo, al cerrar sesión). */
    public static function reset(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}
