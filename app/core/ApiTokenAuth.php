<?php
/**
 * Fuerzalia - Autenticación por token personal (API de salud).
 *
 * Lo usan los endpoints /api/v1/salud/... , a los que llaman Atajos de
 * iOS o Health Auto Export. Ahí NO hay sesión ni cookies, así que
 * tampoco hay CSRF que valga: la identidad la da la cabecera
 *
 *     Authorization: Bearer ft_xxxxxxxx...
 *
 * El trait hace tres cosas y siempre en este orden:
 *   1. Saca el token de la cabecera (con los rodeos que hacen falta en
 *      Apache/CGI, donde Authorization no siempre llega a PHP).
 *   2. Lo busca por su hash; si no existe o está revocado -> 401.
 *   3. Cuenta la petición para el límite por hora; si se pasa -> 429.
 *
 * Quien lo use debe tener los métodos json()/jsonError() de Controller.
 */

declare(strict_types=1);

trait ApiTokenAuth
{
    /** La fila de api_tokens de la petición en curso. */
    private ?array $apiToken = null;

    /** Peticiones que le quedan al token en esta hora. */
    private int $apiRemaining = 0;

    /**
     * Exige un token válido. Devuelve el usuario dueño del token.
     * Corta la petición con 401 o 429 si algo no cuadra.
     *
     * @return array<string, mixed> la fila de users
     */
    protected function requireApiToken(): array
    {
        // La comprobación vive en ApiToken::check() para poder probarla
        // sin levantar un servidor; aquí solo se traduce a respuesta.
        $result = ApiToken::check(self::bearerToken());

        if (!$result['ok']) {
            if ($result['status'] === 401) {
                Logger::warning('Token de API no válido', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
            }

            if ($result['status'] === 429 && $result['token'] !== null && !headers_sent()) {
                header('Retry-After: ' . ApiToken::secondsUntilReset($result['token']));
            }

            $this->apiFail($result['error'], $result['status']);
        }

        $token = (array) $result['token'];

        $this->apiToken     = $token;
        $this->apiRemaining = $result['remaining'];

        $user = User::find((int) $token['user_id']);

        if ($user === null || (int) ($user['is_active'] ?? 1) !== 1) {
            $this->apiFail('La cuenta de este token no está activa.', 403);
        }

        return $user;
    }

    /** Peticiones restantes en la ventana actual. */
    protected function apiRemaining(): int
    {
        return $this->apiRemaining;
    }

    /**
     * El token de la cabecera Authorization, o null.
     *
     * En Apache con CGI/FastCGI (el caso de Hostinger) la cabecera no
     * llega como HTTP_AUTHORIZATION salvo que el .htaccess la copie, así
     * que se prueban también las variantes conocidas.
     */
    public static function bearerToken(): ?string
    {
        $candidates = [
            $_SERVER['HTTP_AUTHORIZATION'] ?? null,
            $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null,
        ];

        if (function_exists('apache_request_headers')) {
            foreach ((array) apache_request_headers() as $name => $value) {
                if (strtolower((string) $name) === 'authorization') {
                    $candidates[] = $value;
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            if (preg_match('/^Bearer\s+(\S+)$/i', trim($candidate), $m) === 1) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * Respuesta de error de la API: siempre JSON, nunca una redirección
     * ni una página HTML (al otro lado hay un Atajo, no un navegador).
     */
    protected function apiFail(string $message, int $status): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
