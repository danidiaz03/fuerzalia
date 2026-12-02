<?php
/**
 * Fuerzalia - Controlador base.
 *
 * De aquí heredan todos los controladores. Ofrece:
 *   - render():      pinta una vista dentro del layout común
 *   - json():        respuesta JSON para los endpoints de /api
 *   - requireAuth(): corta el paso a los usuarios no autenticados
 *   - guardPost():   valida el token CSRF en las peticiones POST
 */

declare(strict_types=1);

abstract class Controller
{
    /** Título que se mostrará en la etiqueta <title>. */
    protected string $pageTitle = 'Fuerzalia';

    /** Identificador de la sección activa en el menú. */
    protected string $activeNav = '';

    public function __construct()
    {
        // Cualquier POST que llegue a un controlador debe traer token CSRF válido.
        if (is_post()) {
            Csrf::verify();
        }
    }

    /**
     * Renderiza una vista dentro del layout.
     *
     * @param string               $view 'auth/login', 'gym/rutinas', ...
     * @param array<string, mixed> $data variables disponibles en la plantilla
     */
    protected function render(string $view, array $data = [], bool $withLayout = true): void
    {
        $file = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("No se encuentra la vista: {$view}");
        }

        // Variables comunes a todas las vistas.
        $data['pageTitle'] = $data['pageTitle'] ?? $this->pageTitle;
        $data['activeNav'] = $data['activeNav'] ?? $this->activeNav;
        $data['user']      = Auth::user();

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if (!$withLayout) {
            echo $content;

            return;
        }

        // Precarga de los enlaces al tocarlos (public/precarga.php): el
        // cambio de página se nota inmediato en Chrome.
        if (!headers_sent()) {
            header('Speculation-Rules: "' . url('/precarga.php') . '"');
        }

        require VIEWS_PATH . '/layouts/header.php';
        echo $content;
        require VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Devuelve una respuesta JSON y termina la petición.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Respuesta JSON correcta.
     *
     * @param array<string, mixed> $data
     */
    protected function jsonOk(array $data = [], int $status = 200): never
    {
        $this->json(['ok' => true] + $data, $status);
    }

    /** Respuesta JSON de error. */
    protected function jsonError(string $message, int $status = 400): never
    {
        $this->json(['ok' => false, 'error' => $message], $status);
    }

    /**
     * Exige sesión iniciada. Si no la hay, redirige al login
     * recordando a dónde quería ir el usuario.
     */
    protected function requireAuth(): array
    {
        $user = Auth::user();

        if ($user !== null) {
            return $user;
        }

        if (is_json_request()) {
            $this->jsonError('Debes iniciar sesión.', 401);
        }

        // Solo guardamos la ruta si es interna y segura.
        $intended = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        Session::set('_intended', is_safe_internal_path($intended) ? $intended : '/');
        flash('warning', 'Inicia sesión para continuar.');
        redirect('/login');
    }

    /**
     * Exige una cuenta de verdad, no de invitado (Probar sin cuenta).
     *
     * Para todo lo que llega a otras personas o deja algo fuera de la
     * propia cuenta: solicitudes de amistad, perfil público, grupos,
     * chat y tokens de API. Una cuenta creada de un botón no debería
     * poder hacerlo.
     *
     * @return array<string, mixed> el usuario autenticado
     */
    protected function requireRealAccount(): array
    {
        $user = $this->requireAuth();

        if (!GuestAccountService::isGuest($user)) {
            return $user;
        }

        $message = 'Esto necesita una cuenta guardada. Ponle email y contraseña y sigue donde estabas.';

        if (is_json_request()) {
            $this->jsonError($message, 403);
        }

        flash('warning', $message);
        redirect('/probar/guardar');
    }

    /**
     * Exige que el usuario NO tenga sesión (páginas de login y registro).
     */
    protected function requireGuest(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
    }

    /**
     * Vuelve al formulario conservando lo escrito y mostrando los errores.
     *
     * @param array<string, string> $errors campo => mensaje
     */
    protected function backWithErrors(array $errors, string $fallback = '/'): never
    {
        Session::setErrors($errors);
        Session::setOldInput($_POST);
        back($fallback);
    }

    // =================================================================
    // Permisos de entrenador y administración
    // =================================================================

    /**
     * Exige que el usuario sea entrenador (rol 'coach' o 'admin').
     *
     * El rol solo abre la puerta del apartado Clientes; para ver los
     * datos de una persona concreta hace falta además requireCoachOf().
     *
     * @return array<string, mixed> el usuario autenticado
     */
    protected function requireCoach(): array
    {
        $user = $this->requireAuth();

        if (in_array((string) ($user['role'] ?? 'user'), ['coach', 'admin'], true)) {
            return $user;
        }

        $this->denyAccess('Activa «Soy entrenador» en tu perfil para usar esta parte.');
    }

    /**
     * Exige que el usuario sea administrador de la instalación.
     *
     * El rol 'admin' no se puede pedir desde la aplicación: se pone a
     * mano en la base de datos (ver README).
     *
     * @return array<string, mixed> el usuario autenticado
     */
    protected function requireAdmin(): array
    {
        $user = $this->requireAuth();

        if ((string) ($user['role'] ?? 'user') === 'admin') {
            return $user;
        }

        $this->denyAccess('Esta parte es solo para administradores.');
    }

    /**
     * Exige que el usuario sea el entrenador ACTIVO de ese cliente.
     *
     * Es la comprobación de verdad: el rol no basta, tiene que existir la
     * relación aceptada. Se llama al principio de cada acción que lee o
     * asigna algo de un cliente, para que revocar corte el acceso al
     * instante aunque el entrenador tuviera la página abierta.
     *
     * Ojo: un administrador NO pasa por aquí. Administrar la instalación
     * no da derecho a mirar los datos de nadie.
     *
     * @return array<string, mixed> la ficha del cliente (id, nombre y estado)
     */
    protected function requireCoachOf(int $clientId): array
    {
        $user  = $this->requireAuth();
        $ficha = CoachClient::clientOf((int) $user['id'], $clientId);

        if ($ficha !== null) {
            return $ficha;
        }

        $this->denyAccess('Esa persona no es cliente tuyo.');
    }

    /**
     * Corta el paso a quien no tiene permiso: 403 y a la portada.
     * En JSON responde con el mismo código y un mensaje corto.
     */
    protected function denyAccess(string $message): never
    {
        Logger::warning('Acceso denegado', [
            'path'    => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'user_id' => (int) (Session::get('user_id') ?? 0),
        ]);

        if (is_json_request()) {
            $this->jsonError($message, 403);
        }

        if (!headers_sent()) {
            http_response_code(403);
        }

        flash('error', $message);
        redirect('/');
    }

    /**
     * Lee el cuerpo JSON de una petición fetch().
     *
     * @return array<string, mixed>
     */
    protected function jsonInput(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    // =================================================================
    // Límite de peticiones (sección "infraestructura")
    // =================================================================

    /**
     * Aplica un límite de peticiones por IP para una acción concreta
     * (login, registro, recuperar contraseña...). Si se supera, responde
     * 429 con `Retry-After` (JSON o página amable, según la petición) y
     * TERMINA la petición; si no, registra el intento y deja continuar.
     *
     * No sustituye a Auth::isLockedOut() (que sigue frenando la fuerza
     * bruta contra el login por email+IP): esto es un freno más genérico,
     * pensado para rutas que no dependen de que exista una cuenta.
     */
    protected function enforceRateLimit(string $action, int $max, int $windowSeconds): void
    {
        $bucket = RateLimiter::ipBucket($action);

        if (RateLimiter::attempt($bucket, $max, $windowSeconds)) {
            return;
        }

        $retryAfter = RateLimiter::retryAfterSeconds($bucket, $windowSeconds);

        if (!headers_sent()) {
            http_response_code(429);
            header('Retry-After: ' . $retryAfter);
        }

        if (is_json_request()) {
            $this->jsonError('Demasiadas peticiones. Vuelve a intentarlo en ' . $retryAfter . ' segundos.', 429);
        }

        $this->render('errors/429', ['retryAfter' => $retryAfter], false);
        exit;
    }
}
