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
}
