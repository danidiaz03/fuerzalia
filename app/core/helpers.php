<?php
/**
 * Fuerzalia - Funciones de ayuda globales.
 *
 * Se cargan a mano desde config/bootstrap.php porque no son clases.
 */

declare(strict_types=1);

if (!function_exists('config')) {
    /**
     * Lee un valor de configuración con notación de puntos.
     * Ejemplo: config('db.host'), config('ai.model', 'claude-sonnet-5')
     */
    function config(string $key, mixed $default = null): mixed
    {
        $value = $GLOBALS['fuerzalia_config'] ?? [];

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('e')) {
    /**
     * Escapa una cadena para imprimirla en HTML.
     * TODA salida dinámica debe pasar por aquí.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_path_uri')) {
    /**
     * Prefijo de URL en el que vive la aplicación, tal y como lo ve el
     * navegador. Devuelve '' si el dominio apunta directamente a /public,
     * o '/subcarpeta' si está instalada en un subdirectorio.
     *
     * Caso Hostinger sin poder cambiar la carpeta raíz: el proyecto entero
     * está en public_html y el .htaccess de la raíz reescribe internamente
     * cada petición hacia public/. Entonces SCRIPT_NAME es /public/index.php
     * pero la URL que pidió el navegador no lleva /public: se quita ese
     * tramo para que los enlaces y los estáticos salgan limpios.
     */
    function base_path_uri(): string
    {
        static $base = null;

        if ($base === null) {
            $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
            $base   = ($script === '/' || $script === '.') ? '' : rtrim($script, '/');

            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');

            if ($base !== '' && str_ends_with($base, '/public')
                && $uri !== $base && !str_starts_with($uri, $base . '/') && !str_starts_with($uri, $base . '?')) {
                $base = substr($base, 0, -strlen('/public'));
            }
        }

        return $base;
    }
}

if (!function_exists('url')) {
    /**
     * Construye una URL interna respetando el subdirectorio de instalación.
     */
    function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');

        return base_path_uri() . ($path === '/' ? '/' : rtrim($path, '/'));
    }
}

if (!function_exists('absolute_url')) {
    /**
     * URL completa (con dominio), para lo que sale de la aplicación: un
     * QR, un enlace que se manda por WhatsApp, una etiqueta Open Graph.
     * Manda `app.url` de la configuración; sin ella, el dominio de la
     * petición.
     */
    function absolute_url(string $path = '/'): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');

        if ($configured === '') {
            $scheme     = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $configured = $scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        return $configured . url($path);
    }
}

if (!function_exists('asset')) {
    /**
     * URL de un archivo estático, con parámetro de versión para romper la caché.
     */
    function asset(string $path): string
    {
        $path = '/assets/' . ltrim($path, '/');
        $file = BASE_PATH . '/public' . $path;
        $ver  = is_file($file) ? (string) filemtime($file) : '1';

        return base_path_uri() . $path . '?v=' . $ver;
    }
}

if (!function_exists('redirect')) {
    /**
     * Redirige a una ruta interna y detiene la ejecución.
     */
    function redirect(string $path, int $status = 302): never
    {
        if (!headers_sent()) {
            header('Location: ' . url($path), true, $status);
        }
        exit;
    }
}

if (!function_exists('is_safe_internal_path')) {
    /**
     * ¿Es una ruta interna segura para redirigir?
     *
     * Debe empezar por una sola barra. Se rechaza "//evil.com" (URL
     * relativa al protocolo) y cualquier cosa con esquema o salto de línea:
     * son las tres formas de convertir una redirección en un salto a
     * otro dominio.
     */
    function is_safe_internal_path(string $path): bool
    {
        if ($path === '' || $path[0] !== '/') {
            return false;
        }

        if (str_starts_with($path, '//') || str_starts_with($path, '/\\')) {
            return false;
        }

        // Ni saltos de línea (inyección de cabeceras) ni esquemas.
        if (preg_match('/[\r\n\x00]/', $path) === 1) {
            return false;
        }

        return !preg_match('#^/[a-z][a-z0-9+.\-]*:#i', $path);
    }
}

if (!function_exists('back')) {
    /**
     * Vuelve a la página anterior, solo si es realmente de este sitio.
     *
     * Se compara el host EXACTO del referer, no si lo contiene: si no,
     * una URL como https://midominio.com.atacante.es colaría.
     */
    function back(string $fallback = '/'): never
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host    = (string) ($_SERVER['HTTP_HOST'] ?? '');

        if ($referer !== '' && $host !== '') {
            $refererHost = parse_url($referer, PHP_URL_HOST);

            if (is_string($refererHost)) {
                // El host de la petición puede traer puerto; lo quitamos.
                $ownHost = strtolower(explode(':', $host)[0]);

                if (strtolower($refererHost) === $ownHost) {
                    if (!headers_sent()) {
                        header('Location: ' . $referer, true, 302);
                    }
                    exit;
                }
            }
        }

        redirect($fallback);
    }
}

if (!function_exists('offer_undo')) {
    /**
     * Añade un botón «Deshacer» al aviso de éxito de la siguiente página
     * (partials/flash.php). $path es la ruta POST que lo deshace.
     */
    function offer_undo(string $path, string $label = 'Deshacer'): void
    {
        Session::set('_undo_offer', ['path' => $path, 'label' => $label]);
    }
}

if (!function_exists('is_json_request')) {
    /**
     * ¿La petición espera una respuesta JSON?
     * (llamada a /api/..., cabecera Accept o petición fetch)
     */
    function is_json_request(): bool
    {
        $uri    = $_SERVER['REQUEST_URI'] ?? '';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xrw    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($uri, '/api/')
            || str_contains($accept, 'application/json')
            || strtolower($xrw) === 'xmlhttprequest';
    }
}

if (!function_exists('old')) {
    /**
     * Recupera el valor introducido en un formulario tras un error de validación.
     */
    function old(string $field, mixed $default = ''): mixed
    {
        return Session::getOldInput($field, $default);
    }
}

if (!function_exists('error_for')) {
    /** Mensaje de error de validación de un campo, o null. */
    function error_for(string $field): ?string
    {
        return Session::error($field);
    }
}

if (!function_exists('has_error')) {
    /** ¿Ese campo tiene un error de validación? */
    function has_error(string $field): bool
    {
        return Session::error($field) !== null;
    }
}

if (!function_exists('csrf_token')) {
    /** Token CSRF de la sesión actual. */
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    /** Campo oculto con el token CSRF, listo para pegar en un formulario. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash')) {
    /**
     * Guarda un mensaje que se mostrará en la siguiente petición.
     * Tipos: success | error | warning | info
     */
    function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }
}

if (!function_exists('auth')) {
    /** Usuario autenticado como array, o null. */
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('auth_id')) {
    /** ID del usuario autenticado, o null. */
    function auth_id(): ?int
    {
        return Auth::id();
    }
}

if (!function_exists('is_post')) {
    /** ¿La petición actual es POST? */
    function is_post(): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('input')) {
    /**
     * Lee un campo de POST o GET ya recortado de espacios.
     * No escapa: escapar es responsabilidad de la vista con e().
     */
    function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }
}

if (!function_exists('format_number')) {
    /** Formatea un número al estilo español: 1.234,5 */
    function format_number(float|int|null $value, int $decimals = 1): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format((float) $value, $decimals, ',', '.');
    }
}

if (!function_exists('number_value')) {
    /**
     * Número con punto decimal y sin separador de miles, para usarlo
     * dentro de value="" en un <input type="number">.
     * format_number() es para MOSTRAR (1.234,5); esta es para FORMULARIOS (1234.5).
     */
    function number_value(float|int|null $value, int $decimals = 2): string
    {
        if ($value === null) {
            return '';
        }

        $text = number_format((float) $value, $decimals, '.', '');

        // Quitamos los ceros sobrantes: 4.00 -> 4, 1.50 -> 1.5
        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }
}

if (!function_exists('format_date')) {
    /** Formatea una fecha 'Y-m-d' como 'd/m/Y'. */
    function format_date(?string $date, string $format = 'd/m/Y'): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00') {
            return '—';
        }

        $dt = date_create($date);

        return $dt ? $dt->format($format) : '—';
    }
}

if (!function_exists('format_date_long')) {
    /**
     * Fecha en español largo: "miércoles, 9 de septiembre de 2026".
     * PHP devuelve los nombres en inglés, así que los traducimos aquí.
     */
    function format_date_long(?string $date, bool $withWeekday = true): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        $dt = date_create($date);

        if ($dt === false) {
            return '—';
        }

        $days = ['Sunday' => 'domingo', 'Monday' => 'lunes', 'Tuesday' => 'martes',
                 'Wednesday' => 'miércoles', 'Thursday' => 'jueves', 'Friday' => 'viernes',
                 'Saturday' => 'sábado'];

        $months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                   'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

        $text = sprintf(
            '%s de %s de %s',
            $dt->format('j'),
            $months[(int) $dt->format('n')],
            $dt->format('Y')
        );

        return $withWeekday ? $days[$dt->format('l')] . ', ' . $text : $text;
    }
}

if (!function_exists('today')) {
    /** Fecha de hoy en formato 'Y-m-d'. */
    function today(): string
    {
        return date('Y-m-d');
    }
}

if (!function_exists('icon')) {
    /**
     * Icono SVG en línea (trazo, 24×24, hereda el color del texto).
     *
     * Se usan iconos propios en vez de emoji porque estos se dibujan
     * distintos en cada sistema y desentonan en una interfaz; el SVG en
     * línea además no necesita ninguna petición ni permiso en la CSP.
     */
    function icon(string $name, string $class = ''): string
    {
        static $paths = [
            'home'        => 'M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10',
            'dumbbell'    => 'M6.5 6.5v11M17.5 6.5v11M3 9v6M21 9v6M6.5 12h11',
            'salad'       => 'M3 13h18a9 9 0 0 1-18 0ZM7 13c0-3 2-6 5-8 3 2 5 5 5 8M12 5V3',
            'sparkles'    => 'M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6M12 9l1 2 2 1-2 1-1 2-1-2-2-1 2-1Z',
            'user'        => 'M20 21a8 8 0 0 0-16 0M12 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
            'friends'     => 'M15 21v-1a4.5 4.5 0 0 0-4.5-4.5h-4A4.5 4.5 0 0 0 2 20v1M8.5 11.5a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-1a4.5 4.5 0 0 0-3.4-4.35M16 3.65a4 4 0 0 1 0 7.7',
            'share'       => 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
            'image'       => 'M3 5h18v14H3ZM3 16.5l5-5 4 4 3-3 5 5M8.5 10a1.2 1.2 0 1 0 0-2.4 1.2 1.2 0 0 0 0 2.4Z',
            'camera'      => 'M4 8h3l2-3h6l2 3h3v11H4ZM12 17a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z',
            'plus'        => 'M12 5v14M5 12h14',
            'check'       => 'M5 12.5 10 17l9-10',
            'x'           => 'M6 6l12 12M18 6 6 18',
            'alert'       => 'M12 9v4M12 17h.01M10.3 4.3 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0Z',
            'info'        => 'M12 16v-4M12 8h.01M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',
            'arrow-left'  => 'M19 12H5M11 18l-6-6 6-6',
            'arrow-right' => 'M5 12h14M13 6l6 6-6 6',
            'arrow-up'    => 'M12 19V5M6 11l6-6 6 6',
            'arrow-down'  => 'M12 5v14M6 13l6 6 6-6',
            'chevron-left'  => 'M15 5l-7 7 7 7',
            'chevron-right' => 'M9 5l7 7-7 7',
            'chevron'     => 'M9 6l6 6-6 6',
            'search'      => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM21 21l-5-5',
            'trash'       => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
            'play'        => 'M8 5.5v13l11-6.5z',
            'video'       => 'M15 10l4.55-2.27A1 1 0 0 1 21 8.62v6.76a1 1 0 0 1-1.45.9L15 14M3 8a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z',
            'sun'         => 'M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10ZM12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4',
            'moon'        => 'M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z',
            'logout'      => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
            'scale'       => 'M6 3h12l2 5H4ZM4 8v13h16V8M12 12v5M9.5 14.5h5',
            'flame'       => 'M12 22c4 0 7-3 7-7 0-3-2-5-3-7-1 2-2 3-3 3 0-3-1-6-3-8-1 4-5 6-5 12 0 4 3 7 7 7Z',
            'calendar'    => 'M4 5h16v16H4ZM4 10h16M8 3v4M16 3v4',
            'clock'       => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 7v5l3 2',
            'chart'       => 'M4 20V10M10 20V4M16 20v-8M22 20H2',
            'edit'        => 'M4 20h4l11-11-4-4L4 16ZM13 7l4 4',
            'copy'        => 'M9 9h11v11H9ZM4 15V4h11',
            'list'        => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
            'utensils'    => 'M5 3v18M5 3c-2 0-2 6 0 6M8 3c2 0 2 6 0 6M5 9v12M17 3c-2 2-2 8 0 9v9M17 3c2 2 2 8 0 9',
            'text'        => 'M4 6h16M4 11h12M4 16h16M4 21h8',
            'label'       => 'M5 3h14v18H5ZM8 8h8M8 12h8M8 16h5',
            'cart'        => 'M3 4h2l2.5 11h11L21 7H6.5M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2ZM17 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
            'target'      => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12ZM12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
            'barcode'     => 'M4 8V5h3M17 5h3v3M4 16v3h3M17 19h3v-3M8 9v6M11.5 9v6M14 9v6M16 9v6',
            'menu'        => 'M4 6h16M4 12h16M4 18h16',
            'book'        => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5ZM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5',
            'globe'       => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20',
            'bookmark'    => 'M6 3h12v18l-6-4-6 4Z',
            'bolt'        => 'M13 2 4 14h7l-1 8 9-12h-7l1-8Z',
            'download'    => 'M12 4v11M7 10l5 5 5-5M4 19h16',
            'shield'      => 'M12 3l8 3v6c0 4.8-3.4 8.2-8 9-4.6-.8-8-4.2-8-9V6l8-3ZM9 12l2 2 4-4',
            'smartphone'  => 'M7 3h10v18H7ZM11 18h2',
            'circle'      => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z',
            'check-circle' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM8 12l3 3 5-6',
            'timer'       => 'M10 2h4M12 14l3-3M12 22a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z',
            'plates'      => 'M2 12h20M5 8v8M8 6v12M16 6v12M19 8v8',
            'repeat'      => 'M17 2l4 4-4 4M3 11V8a2 2 0 0 1 2-2h16M7 22l-4-4 4-4M21 13v3a2 2 0 0 1-2 2H3',
            'trophy'      => 'M8 3h8v5a4 4 0 0 1-8 0ZM8 4H4v2a4 4 0 0 0 4 4M16 4h4v2a4 4 0 0 1-4 4M9 16h6v3H9ZM7 21h10M12 12v4',
            'bell'        => 'M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6M13.7 20a2 2 0 0 1-3.4 0',
            'bell-off'    => 'M18 9a6 6 0 0 0-8.5-5.5M6.3 6.3A6 6 0 0 0 6 9c0 5-2 6-2 6h13M13.7 20a2 2 0 0 1-3.4 0M3 3l18 18',
            'wifi'        => 'M2.5 9.5a15 15 0 0 1 19 0M5.5 13a10.5 10.5 0 0 1 13 0M8.5 16.5a6 6 0 0 1 7 0M12 20h.01',
            'wifi-off'    => 'M3 3l18 18M9.7 6.1a15 15 0 0 1 11.8 3.4M2.5 9.5a15 15 0 0 1 3.4-2.4M6.9 14.4a10.5 10.5 0 0 1 2.2-1.2M15.5 13a10.5 10.5 0 0 1 3 0M9.5 17.3a6 6 0 0 1 4.6-.7M12 20h.01',
            'cloud-up'    => 'M7 18a4 4 0 0 1-.4-8A6 6 0 0 1 18 9.6 3.7 3.7 0 0 1 17.5 17M12 21v-8M9 15l3-3 3 3',
            // voz-agua-ayuno
            'droplet'     => 'M12 3s7 8.2 7 13a7 7 0 0 1-14 0c0-4.8 7-13 7-13Z',
            'hourglass'   => 'M6 2h12M6 22h12M8 2c0 5 2.5 6.5 4 8-1.5 1.5-4 3-4 8M16 2c0 5-2.5 6.5-4 8 1.5 1.5 4 3 4 8',
            'mic'         => 'M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3ZM19 11a7 7 0 0 1-14 0M12 18v4',
            // experiencia
            'eye'         => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
            'eye-off'     => 'M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M6.1 6.6C3.8 8.2 2 12 2 12s3.6 7 10 7c2 0 3.7-.7 5.1-1.6M9.9 5.2A9.6 9.6 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.8 3.7',
            'sliders'     => 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h10M18 18h2M14 4v4M8 10v4M14 16v4',
            'palette'     => 'M12 21a9 9 0 1 1 9-9c0 2-1.6 3-3.5 3H16a2 2 0 0 0-1.4 3.4A1.8 1.8 0 0 1 12 21ZM7.5 12.5h.01M9.5 8.5h.01M14.5 8h.01M17 11h.01',
            'grip'        => 'M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01',
            // metas-e-informes
            'printer'     => 'M6 9V3h12v6M6 18H4v-6h16v6h-2M6 14h12v7H6ZM6 12h.01',
            'file-text'   => 'M6 2h9l5 5v15H6ZM15 2v5h5M8 12h8M8 16h8M8 8h3',
        ];

        // Rediseño «Patio» (dic. 2026): los iconos del sistema nuevo pisan a
        // los de antes con el mismo nombre, y se añaden los que faltaban.
        static $patio = [
            'home'      => 'M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-4v-6h-6v6H5a1 1 0 0 1-1-1z',
            'dumbbell'  => 'M6 7v10M18 7v10M3 10v4M21 10v4M6 12h12',
            'salad'     => 'M7 3v8M4 3v5a3 3 0 0 0 6 0V3M7 11v10M17 3c-2 2-3 4-3 7h3v11',
            'utensils'  => 'M7 3v8M4 3v5a3 3 0 0 0 6 0V3M7 11v10M17 3c-2 2-3 4-3 7h3v11',
            'chat'      => 'M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4.2A8 8 0 1 1 20 12z',
            'menu'      => 'M4 7h16M4 12h16M4 17h16',
            'search'    => 'M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zM20 20l-3.5-3.5',
            'moon'      => 'M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z',
            'plus'      => 'M12 5v14M5 12h14',
            'check'     => 'M5 12.5l4.5 4.5L19 7.5',
            'clock'     => 'M12 4a8 8 0 1 1 0 16 8 8 0 0 1 0-16zM12 8v4l3 2',
            'timer'     => 'M12 4a8 8 0 1 1 0 16 8 8 0 0 1 0-16zM12 8v4l3 2',
            'calendar'  => 'M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM4 10h16M9 3v4M15 3v4',
            'flame'     => 'M12 21c-4 0-7-2.8-7-6.6 0-3 2-5.1 3.5-6.4.3 1.9 1.4 3 2.5 3 0-3.2 1.2-6.2 4-8 0 4.2 5 6.2 5 11.4 0 3.8-3.1 6.6-8 6.6z',
            'camera'    => 'M4 8h3l2-3h6l2 3h3v11H4zM15.5 13a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0z',
            'barcode'   => 'M4 8V5h3M17 5h3v3M20 16v3h-3M7 19H4v-3M8 9v6M11 9v6M14 9v6M17 9v6',
            'droplet'   => 'M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z',
            'trophy'    => 'M8 4h8v5a4 4 0 0 1-8 0zM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M8 20h8',
            'undo'      => 'M9 14L4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3',
            'trash'     => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
            'edit'      => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
            'wifi-off'  => 'M3 3l18 18M8 8a5 5 0 0 0-1 0 4.5 4.5 0 0 0 0 9h10M14 6.4A6 6 0 0 1 20 12a4 4 0 0 1-.6 4.6',
            'scale'     => 'M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zM9 9a3 3 0 0 1 6 0M12 9l1.5-1.5',
            'friends'   => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M21 20a6 6 0 0 0-4-5.6',
            'groups'    => 'M4 6h16v10H8l-4 4z',
            'flag'      => 'M5 21V4M5 4h12l-2 4 2 4H5',
            'share'     => 'M12 15V3M7 8l5-5 5 5M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6',
            'target'    => 'M12 4a8 8 0 1 1 0 16 8 8 0 0 1 0-16zM12 8a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM12 12h.01',
            'medal'     => 'M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM8.5 14L7 21l5-3 5 3-1.5-7',
            'body'      => 'M12 6a2 2 0 1 0 0-.01M8 21v-7l-2-5h12l-2 5v7',
            'file-text' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5',
            'heart'     => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z',
            'mobility'  => 'M12 5a2 2 0 1 0 0-.01M7 21l3-7 2 2 2-2 3 7M5 10l7 2 7-2',
            'link'      => 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1',
            'minus'     => 'M5 12h14',
            'more'      => 'M5 12h.01M12 12h.01M19 12h.01',
            'chevron-down' => 'M6 9l6 6 6-6',
            'chevron-left' => 'M15 6l-6 6 6 6',
            'chevron-right'=> 'M9 6l6 6-6 6',
            'chevron'   => 'M9 6l6 6-6 6',
            'x'         => 'M6 6l12 12M18 6L6 18',
            'alert'     => 'M12 4a8 8 0 1 1 0 16 8 8 0 0 1 0-16zM12 8v5M12 16h.01',
        ];

        $d = $patio[$name] ?? $paths[$name] ?? $paths['info'];

        return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" viewBox="0 0 24 24" width="24" height="24"'
            . ' fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"'
            . ' aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
    }
}

if (!function_exists('back_link')) {
    /**
     * Botón de «volver» para encima del título de una página interior.
     */
    function back_link(string $path, string $label): string
    {
        // Rediseño: en el móvil es un botón cuadrado solo con la flecha (el
        // nombre queda para el lector de pantalla); en escritorio se ve.
        return '<a class="back-link" href="' . e(url($path)) . '" aria-label="Volver a ' . e($label) . '">'
            . icon('chevron-left') . '<span class="back-link__label sr-only">' . e($label) . '</span></a>';
    }
}

if (!function_exists('plural')) {
    /**
     * Cantidad con su sustantivo bien concordado: «1 entrada», «3 entradas».
     */
    function plural(int|float $count, string $singular, string $plural, int $decimals = 0): string
    {
        $isOne = abs($count - 1) < 0.000001;

        return format_number($count, $decimals) . ' ' . ($isOne ? $singular : $plural);
    }
}

if (!function_exists('view_exists')) {
    /** ¿Existe la plantilla indicada? Ej: 'auth/login' */
    function view_exists(string $view): bool
    {
        return is_file(VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php');
    }
}

if (!function_exists('normalize_text')) {
    /**
     * Clave de comparación de un nombre: minúsculas, sin acentos, sin
     * signos y con un solo espacio entre palabras.
     *
     * Sirve para casar textos que vienen de la IA con lo que hay en la
     * base («Press de Banca» = «press de banca» = «PRESS DE BANCA»), y
     * para sumar ingredientes de la lista de la compra por nombre. No
     * depende de intl ni de iconv, que en hosting compartido no siempre
     * están (y iconv translitera distinto según el sistema).
     */
    function normalize_text(string $text): string
    {
        static $accents = [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ];

        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = strtr($text, $accents);
        // Todo lo que no sea letra, número o espacio se convierte en espacio.
        $text = preg_replace('/[^a-z0-9%\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}

if (!function_exists('format_grams')) {
    /**
     * Cantidad legible para la lista de la compra: «250 g» o, a partir
     * de un kilo, «1,2 kg». Sin cantidad devuelve una raya.
     */
    function format_grams(float $grams): string
    {
        $grams = round($grams);

        if ($grams <= 0) {
            return '—';
        }

        if ($grams >= 1000) {
            return format_number($grams / 1000, 1) . ' kg';
        }

        return format_number(round($grams), 0) . ' g';
    }
}

if (!function_exists('avatar_html')) {
    /**
     * Avatar de una persona: su foto de perfil si tiene, o la inicial de
     * su nombre. $user necesita «id» y «name»; si trae «avatar_path» se usa
     * esa, y si no, se consulta (User::avatarPathFor, que la recuerda).
     * Es decorativo (aria-hidden): el nombre ya va escrito al lado.
     *
     * @param array<string, mixed> $user
     */
    function avatar_html(array $user, int $size = 40, string $class = 'avatar'): string
    {
        $name    = trim((string) ($user['name'] ?? ''));
        $initial = $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
        $userId  = (int) ($user['id'] ?? 0);
        $path    = array_key_exists('avatar_path', $user)
            ? (is_string($user['avatar_path']) && $user['avatar_path'] !== '' ? $user['avatar_path'] : null)
            : ($userId > 0 ? User::avatarPathFor($userId) : null);

        if ($path === null || $userId <= 0) {
            return '<span class="' . e($class) . '" aria-hidden="true">' . e($initial) . '</span>';
        }

        // ?v= cambia con cada foto nueva: el navegador no enseña la vieja.
        $src = url('/perfil/foto/' . $userId) . '?v=' . substr(md5($path), 0, 8);

        return '<span class="' . e($class) . ' has-photo" aria-hidden="true">'
            . '<img src="' . e($src) . '" alt="" width="' . $size . '" height="' . $size . '"'
            . ' loading="lazy" decoding="async"></span>';
    }
}
