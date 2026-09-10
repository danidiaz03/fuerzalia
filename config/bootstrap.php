<?php
/**
 * Fuerzalia - Arranque de la aplicación.
 *
 * Este archivo se incluye una sola vez desde public/index.php y se encarga de:
 *   1. Definir las rutas base del proyecto.
 *   2. Cargar la configuración.
 *   3. Registrar el autoloader de clases (no usamos Composer).
 *   4. Configurar zona horaria, errores y manejo de excepciones.
 *   5. Arrancar la sesión segura.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// 1. Rutas base (sin barra final)
// ---------------------------------------------------------------------
define('BASE_PATH',       dirname(__DIR__));
define('APP_PATH',        BASE_PATH . '/app');
define('CONFIG_PATH',     BASE_PATH . '/config');
define('VIEWS_PATH',      APP_PATH . '/views');
define('LOGS_PATH',       BASE_PATH . '/logs');
define('DATABASE_PATH',   BASE_PATH . '/database');

// ---------------------------------------------------------------------
// 2. Configuración
// ---------------------------------------------------------------------
$configFile = CONFIG_PATH . '/config.php';

if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit(
        '<h1>Falta la configuración</h1>'
        . '<p>Copia <code>config/config.example.php</code> como '
        . '<code>config/config.php</code> y rellena tus datos de conexión.</p>'
    );
}

/** @var array $config Configuración global de la aplicación. */
$config = require $configFile;

// Se guarda en una variable global accesible desde el helper config().
$GLOBALS['fuerzalia_config'] = $config;

// ---------------------------------------------------------------------
// 3. Autoloader por convención de carpetas
// ---------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    // Carpetas donde buscamos clases, en orden de prioridad.
    static $dirs = [
        APP_PATH . '/core/',
        APP_PATH . '/models/',
        APP_PATH . '/services/',
        APP_PATH . '/controllers/',
        APP_PATH . '/controllers/api/',
    ];

    // Solo permitimos nombres de clase seguros (evita path traversal).
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
        return;
    }

    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// helpers.php contiene funciones sueltas, no clases: se carga a mano.
require_once APP_PATH . '/core/helpers.php';

// ---------------------------------------------------------------------
// 4. Zona horaria, errores y excepciones
// ---------------------------------------------------------------------
date_default_timezone_set($config['app']['timezone'] ?? 'Europe/Madrid');

$isDev = ($config['app']['env'] ?? 'production') === 'development';

error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOGS_PATH . '/php-error.log');

// Convertimos los avisos de PHP en excepciones para no dejar pasar fallos silenciosos.
//
// Las deprecaciones son la excepción: solo anuncian que algo dejará de existir
// en una versión futura, y el código sigue funcionando. En un hosting compartido
// la versión de PHP la elige el panel y puede subir de un día para otro, así que
// lanzarlas convertiría un simple aviso en un error 500 en toda la aplicación.
// Se registran para poder arreglarlas con calma.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false; // El error estaba silenciado con @.
    }

    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        Logger::warning('Aviso de deprecación de PHP', [
            'message' => $message,
            'file'    => $file,
            'line'    => $line,
        ]);

        return true;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Cualquier excepción no capturada acaba aquí: se registra y se muestra un 500 limpio.
set_exception_handler(static function (Throwable $e) use ($isDev): void {
    // Referencia corta que se le enseña al usuario y queda en el log. Permite
    // localizar el fallo concreto sin contar en pantalla qué ha pasado.
    try {
        $errorRef = strtoupper(bin2hex(random_bytes(3)));
    } catch (Throwable) {
        // Sin generador aleatorio disponible: la hora sirve igual para
        // encontrar la línea en el log.
        $errorRef = strtoupper(substr(dechex(hrtime(true)), -6));
    }

    Logger::error($e->getMessage(), [
        'ref'   => $errorRef,
        'file'  => $e->getFile(),
        'line'  => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    if (!headers_sent()) {
        http_response_code(500);
    }

    // Si la petición esperaba JSON, respondemos JSON.
    if (is_json_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'ref'   => $errorRef,
            'error' => $isDev ? $e->getMessage() : 'Se ha producido un error interno.',
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $errorPage = VIEWS_PATH . '/errors/500.php';
    if (is_file($errorPage)) {
        $exception = $isDev ? $e : null;
        require $errorPage;
    } else {
        echo 'Error interno del servidor.';
    }
});

// Errores fatales (que no pasan por set_exception_handler).
register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        Logger::error('Error fatal: ' . $error['message'], [
            'file' => $error['file'],
            'line' => $error['line'],
        ]);
    }
});

// ---------------------------------------------------------------------
// 5. Sesión segura
// ---------------------------------------------------------------------
Session::start();
