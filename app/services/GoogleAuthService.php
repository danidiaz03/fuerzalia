<?php
/**
 * Fuerzalia - Entrar con Google (OpenID Connect, flujo de código).
 *
 * 1. authorizationUrl() guarda en la sesión un «state», un «nonce» y el
 *    verificador PKCE, y devuelve la URL de Google a la que se manda al
 *    usuario.
 * 2. Google vuelve a /auth/google/callback con ?code=…&state=…
 *    handleCallback() comprueba el state, cambia el código por los tokens
 *    (petición del servidor a Google, con el secreto y el verificador) y
 *    valida el id_token: emisor, audiencia, caducidad y nonce.
 *
 * La firma del id_token no se comprueba aparte: llega directamente de
 * Google por TLS en respuesta a nuestra propia petición, que es el caso
 * en que OpenID Connect (Core 1.0, 3.1.3.7) permite fiarse del canal.
 * Así no hacen falta librerías ni descargar las claves públicas.
 *
 * Sin client_id y client_secret en config/config.php (sección «google»)
 * isEnabled() devuelve false y el botón no aparece.
 */

declare(strict_types=1);

final class GoogleAuthService
{
    public const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SESSION_KEY = '_google_oauth';
    /** El intento caduca a los 10 minutos: nadie tarda más en elegir cuenta. */
    private const MAX_AGE = 600;

    public static function isEnabled(): bool
    {
        return function_exists('curl_init')
            && trim((string) config('google.client_id', '')) !== ''
            && trim((string) config('google.client_secret', '')) !== '';
    }

    public static function redirectUri(): string
    {
        $custom = trim((string) config('google.redirect_uri', ''));

        return $custom !== ''
            ? $custom
            : rtrim((string) config('app.url', ''), '/') . '/auth/google/callback';
    }

    /** URL de Google para elegir cuenta. Deja el intento guardado en la sesión. */
    public static function authorizationUrl(): string
    {
        $state    = bin2hex(random_bytes(16));
        $nonce    = bin2hex(random_bytes(16));
        $verifier = self::base64url(random_bytes(48));

        Session::set(self::SESSION_KEY, [
            'state'    => $state,
            'nonce'    => $nonce,
            'verifier' => $verifier,
            'time'     => time(),
        ]);

        return self::AUTH_URL . '?' . http_build_query([
            'client_id'             => (string) config('google.client_id'),
            'redirect_uri'          => self::redirectUri(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $state,
            'nonce'                 => $nonce,
            'code_challenge'        => self::base64url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            'prompt'                => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Procesa la vuelta de Google.
     *
     * @param array<string, mixed> $query parámetros de la URL de vuelta
     * @return array{ok: bool, error?: string, sub?: string, email?: string, email_verified?: bool, name?: string}
     */
    public static function handleCallback(array $query): array
    {
        $pending = Session::get(self::SESSION_KEY);
        Session::forget(self::SESSION_KEY);

        if (isset($query['error'])) {
            return ['ok' => false, 'error' => $query['error'] === 'access_denied'
                ? 'Has cancelado la entrada con Google.'
                : 'Google no ha dejado entrar. Vuelve a intentarlo.'];
        }

        if (!is_array($pending) || (time() - (int) ($pending['time'] ?? 0)) > self::MAX_AGE) {
            return ['ok' => false, 'error' => 'La entrada con Google ha caducado. Vuelve a pulsar el botón.'];
        }

        $state = (string) ($query['state'] ?? '');
        $code  = (string) ($query['code'] ?? '');

        if ($code === '' || !hash_equals((string) $pending['state'], $state)) {
            return ['ok' => false, 'error' => 'No se ha podido comprobar la entrada con Google. Vuelve a intentarlo.'];
        }

        $tokens = self::exchangeCode($code, (string) $pending['verifier']);

        if ($tokens === null || !isset($tokens['id_token'])) {
            return ['ok' => false, 'error' => 'Google no ha respondido bien. Vuelve a intentarlo en un momento.'];
        }

        $claims = self::validateIdToken((string) $tokens['id_token'], (string) $pending['nonce'], time());

        if ($claims === null) {
            return ['ok' => false, 'error' => 'No se ha podido comprobar tu cuenta de Google. Vuelve a intentarlo.'];
        }

        return ['ok' => true] + $claims;
    }

    /**
     * Comprueba el id_token y devuelve lo que interesa de él, o null.
     * Pública y sin red para poder probarla.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: string}|null
     */
    public static function validateIdToken(string $idToken, string $nonce, int $now): ?array
    {
        $parts = explode('.', $idToken);

        if (count($parts) !== 3) {
            return null;
        }

        $payload = json_decode((string) self::base64urlDecode($parts[1]), true);

        if (!is_array($payload)) {
            return null;
        }

        $iss = (string) ($payload['iss'] ?? '');
        $aud = $payload['aud'] ?? '';
        $aud = is_array($aud) ? $aud : [(string) $aud];

        $valid = in_array($iss, ['https://accounts.google.com', 'accounts.google.com'], true)
            && in_array((string) config('google.client_id'), $aud, true)
            && (int) ($payload['exp'] ?? 0) > $now - 60
            && hash_equals($nonce, (string) ($payload['nonce'] ?? ''))
            && (string) ($payload['sub'] ?? '') !== ''
            && strlen((string) $payload['sub']) <= 64;

        if (!$valid) {
            return null;
        }

        $email = mb_strtolower(trim((string) ($payload['email'] ?? '')));
        $name  = trim((string) ($payload['given_name'] ?? $payload['name'] ?? ''));

        return [
            'sub'            => (string) $payload['sub'],
            'email'          => $email,
            'email_verified' => ($payload['email_verified'] ?? false) === true || ($payload['email_verified'] ?? '') === 'true',
            'name'           => $name !== '' ? $name : (string) strstr($email, '@', true),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function exchangeCode(string $code, string $verifier): ?array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            // token_url solo se cambia para probar con un Google simulado.
            CURLOPT_URL            => (string) config('google.token_url', self::TOKEN_URL),
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => (string) config('google.client_id'),
                'client_secret' => (string) config('google.client_secret'),
                'redirect_uri'  => self::redirectUri(),
                'grant_type'    => 'authorization_code',
                'code_verifier' => $verifier,
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);

        if ($body === false || $status !== 200) {
            Logger::warning('Google no aceptó el código de acceso', [
                'status' => $status,
                'error'  => $error !== '' ? $error : mb_substr((string) $body, 0, 300),
            ]);

            return null;
        }

        $decoded = json_decode((string) $body, true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function base64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $text): string|false
    {
        return base64_decode(strtr($text, '-_', '+/') . str_repeat('=', (4 - strlen($text) % 4) % 4), true);
    }
}
