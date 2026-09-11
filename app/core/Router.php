<?php
/**
 * Fuerzalia - Enrutador sencillo.
 *
 * Soporta dos formatos, para ser robusto en cualquier hosting:
 *   1. Rutas amigables:  /gym/rutinas          (requiere mod_rewrite)
 *   2. Parámetro r:      /index.php?r=gym/rutinas   (siempre funciona)
 *
 * Los parámetros dinámicos se declaran entre llaves: '/gym/rutinas/{id}'
 * y llegan al controlador como argumentos en el mismo orden.
 */

declare(strict_types=1);

final class Router
{
    /** @var array<string, array<int, array{pattern: string, handler: string|callable, params: string[]}>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    /** Ruta a la que redirigir cuando no se encuentra nada. */
    private ?string $notFoundView = 'errors/404';

    public function get(string $path, string|callable $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    public function post(string $path, string|callable $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    /**
     * Registra la misma acción para GET y POST (formularios que se
     * muestran y se envían en la misma URL).
     */
    public function any(string $path, string|callable $handler): self
    {
        return $this->add('GET', $path, $handler)->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, string|callable $handler): self
    {
        $params = [];

        // '/gym/rutinas/{id}' -> '#^/gym/rutinas/([^/]+)$#'
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use (&$params): string {
                $params[] = $m[1];
                return '([^/]+)';
            },
            $this->normalize($path)
        );

        $this->routes[$method][] = [
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
            'params'  => $params,
        ];

        return $this;
    }

    /**
     * Ruta solicitada, normalizada y sin el prefijo de instalación.
     */
    public function currentPath(): string
    {
        // Formato ?r=... (fallback sin mod_rewrite)
        if (isset($_GET['r']) && is_string($_GET['r']) && $_GET['r'] !== '') {
            return $this->normalize($_GET['r']);
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Quitar la query string.
        $position = strpos($uri, '?');
        if ($position !== false) {
            $uri = substr($uri, 0, $position);
        }

        // Quitar el subdirectorio de instalación, si lo hay.
        $base = base_path_uri();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }

        return $this->normalize(rawurldecode($uri));
    }

    /** Método HTTP de la petición (solo usamos GET y POST). */
    public function currentMethod(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        return in_array($method, ['GET', 'POST'], true) ? $method : 'GET';
    }

    /**
     * Busca la ruta y ejecuta su controlador.
     */
    public function dispatch(): void
    {
        $path   = $this->currentPath();
        $method = $this->currentMethod();

        // Límite de peticiones para lo público: la API JSON y los
        // perfiles públicos (/u/{slug}) no exigen sesión, así que son el
        // blanco más fácil para raspar datos o saturar el servidor.
        // 120 peticiones por hora y por IP (sección "infraestructura").
        if ($this->isPubliclyRateLimited($path)) {
            $bucket = RateLimiter::ipBucket('publico');

            if (!RateLimiter::attempt($bucket, 120, 3600)) {
                $this->tooManyRequests(RateLimiter::retryAfterSeconds($bucket, 3600));

                return;
            }
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['pattern'], $path, $matches) !== 1) {
                continue;
            }

            array_shift($matches); // El primer elemento es la coincidencia completa.

            $this->run($route['handler'], $matches);

            return;
        }

        $this->notFound($path);
    }

    /**
     * Invoca el handler: 'ControladorX@metodo' o una función anónima.
     *
     * @param array<int, string> $args
     */
    private function run(string|callable $handler, array $args): void
    {
        if (is_callable($handler)) {
            $handler(...$args);

            return;
        }

        if (!str_contains($handler, '@')) {
            throw new InvalidArgumentException("Handler mal formado: {$handler}");
        }

        [$controllerName, $action] = explode('@', $handler, 2);

        if (!class_exists($controllerName)) {
            throw new RuntimeException("No existe el controlador {$controllerName}.");
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $action)) {
            throw new RuntimeException("No existe el método {$controllerName}::{$action}().");
        }

        $controller->{$action}(...$args);
    }

    /**
     * Respuesta 404.
     */
    private function notFound(string $path): void
    {
        http_response_code(404);

        Logger::info('Ruta no encontrada', ['path' => $path]);

        if (is_json_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Recurso no encontrado.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        if ($this->notFoundView !== null && view_exists($this->notFoundView)) {
            require VIEWS_PATH . '/' . $this->notFoundView . '.php';

            return;
        }

        echo 'Página no encontrada.';
    }

    /**
     * Deja la ruta como '/algo/asi': con barra inicial y sin barra final.
     */
    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    // -----------------------------------------------------------------
    // Límite de peticiones para rutas públicas (sección "infraestructura")
    // -----------------------------------------------------------------

    /** ¿Esta ruta es pública (sin sesión) y por tanto necesita límite por IP? */
    private function isPubliclyRateLimited(string $path): bool
    {
        return str_starts_with($path, '/api/') || preg_match('#^/u/[^/]+#', $path) === 1;
    }

    /** Respuesta 429, en el formato que corresponda. */
    private function tooManyRequests(int $retryAfter): void
    {
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);

        if (is_json_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'error' => 'Demasiadas peticiones. Vuelve a intentarlo en ' . $retryAfter . ' segundos.'],
                JSON_UNESCAPED_UNICODE
            );

            return;
        }

        if (view_exists('errors/429')) {
            require VIEWS_PATH . '/errors/429.php';

            return;
        }

        echo 'Demasiadas peticiones. Vuelve a intentarlo en ' . $retryAfter . ' segundos.';
    }
}
