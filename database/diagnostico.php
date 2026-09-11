<?php
/**
 * Fuerzalia - Diagnóstico de la instalación.
 *
 * Comprueba que el servidor tiene todo lo que la aplicación necesita:
 * extensiones de PHP, conexión a la base de datos, permisos de escritura
 * y salida a internet para Open Food Facts y la API de IA.
 *
 * CÓMO USARLO
 *   Por SSH (recomendado):
 *       php database/diagnostico.php
 *
 *   Sin SSH: copia este archivo a /public/diagnostico.php y añade a
 *   config/config.php una clave secreta:
 *       'security' => ['diagnostic_token' => 'una-cadena-larga-y-aleatoria'],
 *   Después ábrelo como https://tudominio.com/diagnostico.php?token=esa-cadena
 *   y BÓRRALO al terminar.
 *
 *   Sin token configurado, la versión web no responde: aunque no muestra
 *   contraseñas, sí revela versiones, rutas y el listado de tablas, y eso
 *   no debe quedar accesible para cualquiera.
 */

declare(strict_types=1);

// Este script vive en /database, así que la raíz está un nivel arriba.
// Si lo copias a /public, también funciona: probamos las dos rutas.
$bootstrap = is_file(dirname(__DIR__) . '/config/bootstrap.php')
    ? dirname(__DIR__) . '/config/bootstrap.php'
    : dirname(__DIR__) . '/../config/bootstrap.php';

require_once $bootstrap;

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    // Por web hace falta un token secreto. Comparación en tiempo constante.
    $expected = (string) config('security.diagnostic_token', '');
    $given    = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';

    if ($expected === '' || !hash_equals($expected, $given)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit("No encontrado.\n");
    }

    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
}

/** Imprime una línea de resultado. */
function check(string $label, bool $ok, string $detail = ''): void
{
    printf(
        "[%s] %-42s %s\n",
        $ok ? ' OK ' : 'FALLO',
        $label,
        $detail
    );
}

/**
 * Línea informativa: algo que conviene saber pero que no es un fallo.
 * Se usa para lo que es correcto en local y solo sería un problema en producción.
 */
function nota(string $label, string $detail = ''): void
{
    printf("[NOTA ] %-42s %s\n", $label, $detail);
}

echo "===========================================\n";
echo " Fuerzalia - Diagnóstico de la instalación\n";
echo "===========================================\n\n";

// ---------------------------------------------------------------------
// 1. PHP y extensiones
// ---------------------------------------------------------------------
echo "-- PHP --\n";
check('Versión de PHP 8.0 o superior', PHP_VERSION_ID >= 80000, PHP_VERSION);

foreach (['pdo_mysql', 'mbstring', 'json', 'openssl', 'curl'] as $extension) {
    $required = $extension !== 'curl';
    $loaded   = extension_loaded($extension);

    check(
        'Extensión ' . $extension,
        $loaded,
        $loaded ? '' : ($required ? 'IMPRESCINDIBLE' : 'sin ella no funcionan Open Food Facts ni la IA')
    );
}

// zip es opcional: sin ella, «Exportar tus datos» funciona igual, pero
// da un CSV por archivo en vez de un único ZIP.
check(
    'Extensión zip',
    class_exists('ZipArchive'),
    class_exists('ZipArchive') ? '' : 'sin ella, exportar los datos da un CSV por archivo en vez de un ZIP'
);

// ---------------------------------------------------------------------
// 2. Configuración
// ---------------------------------------------------------------------
echo "\n-- Configuración --\n";
check('config/config.php existe', is_file(CONFIG_PATH . '/config.php'));
check('app.url definida', config('app.url', '') !== '' && config('app.url') !== 'https://tudominio.com',
    (string) config('app.url', '(vacía)'));
// En local se trabaja en 'development' a propósito: ahí no es un fallo,
// solo un recordatorio de volver a 'production' antes de subir a Hostinger.
if (config('app.env') === 'production') {
    check('Entorno en producción', true, 'env = production');
} else {
    nota('Entorno de desarrollo', 'env = ' . (string) config('app.env', '?')
        . ' · correcto en local, cámbialo a production al publicar');
}

// ---------------------------------------------------------------------
// 3. Permisos de escritura
// ---------------------------------------------------------------------
echo "\n-- Permisos --\n";
check('/logs se puede escribir', is_writable(LOGS_PATH), LOGS_PATH);

// ---------------------------------------------------------------------
// 4. Base de datos
// ---------------------------------------------------------------------
echo "\n-- Base de datos --\n";

try {
    $version = Database::value('SELECT VERSION()');
    check('Conexión establecida', true, (string) $version);

    $expected = [
        'users', 'password_resets', 'login_attempts', 'user_profiles',
        'exercises', 'routines', 'routine_days', 'routine_exercises',
        'workout_sessions', 'workout_sets', 'body_weights',
        'foods', 'recipes', 'recipe_items', 'meal_entries',
        'ai_conversations', 'ai_usage_daily', 'diet_plans', 'diet_plan_meals',
        'user_ai_settings', 'friendships', 'routine_shares',
        'meal_templates', 'meal_template_items',
        'weekly_reports', 'achievements',
        'push_subscriptions', 'push_prefs',
        'exercise_notes', 'personal_records',
        'water_logs', 'fasting_windows',
        'challenges', 'challenge_participants',
        'coach_clients', 'coach_messages',
        'body_measurements', 'progress_photos',
        'goals', 'goal_checkins', 'shared_reports',
        'coach_programs', 'coach_program_weeks', 'program_assignments', 'checkins',
        'groups', 'group_members', 'group_posts', 'group_post_likes',
        // cardio-y-salud
        'activities', 'sleep_logs', 'cycle_logs', 'api_tokens',
        // entrenar-mejor
        'mobility_routines', 'mobility_poses',
        // comer-mejor
        'meal_plan_slots', 'recipe_batches', 'food_portions', 'stimulant_logs',
        'food_search_cache', 'food_search_stats',
        'jobs', 'audit_log', 'rate_limits',
    ];

    $existing = array_column(Database::fetchAll('SHOW TABLES'), 0);

    // SHOW TABLES devuelve la columna con un nombre variable; la releemos así.
    if ($existing === [] || $existing[0] === null) {
        $existing = [];
        foreach (Database::fetchAll('SHOW TABLES') as $row) {
            $existing[] = (string) reset($row);
        }
    }

    $missing = array_diff($expected, $existing);

    check(
        'Todas las tablas están creadas',
        $missing === [],
        $missing === [] ? count($expected) . ' tablas' : 'faltan: ' . implode(', ', $missing)
    );

    if ($missing === []) {
        $exercises = (int) Database::value('SELECT COUNT(*) FROM exercises WHERE user_id IS NULL');
        $foods     = (int) Database::value("SELECT COUNT(*) FROM foods WHERE source = 'seed'");

        check('Ejercicios del catálogo (seeds)', $exercises > 0, $exercises . ' ejercicios');
        check('Alimentos iniciales (seeds)', $foods > 0, $foods . ' alimentos');

        // El índice FULLTEXT es lo que hace rápido el buscador de alimentos.
        $fulltext = Database::fetchAll("SHOW INDEX FROM foods WHERE Key_name = 'ft_foods_search'");
        check('Índice FULLTEXT en foods', $fulltext !== []);
    }
} catch (Throwable $e) {
    check('Conexión establecida', false, $e->getMessage());
}

// ---------------------------------------------------------------------
// 5. Salida a internet
// ---------------------------------------------------------------------
echo "\n-- Conexiones salientes --\n";

if (!FoodApiService::isAvailable()) {
    check('Open Food Facts', false, 'cURL no está disponible');
} else {
    // Nutella: un código de barras que siempre está en la base de OFF.
    $id = FoodApiService::fetchByBarcodeAndCache('3017620422003');

    if ($id !== null) {
        $food = Food::find($id);
        check('Open Food Facts responde', true, (string) ($food['name'] ?? '') . ' · '
            . (string) ($food['kcal_100g'] ?? '?') . ' kcal/100 g');
        check('El producto queda cacheado en local', $food !== null, 'foods.id = ' . $id);
    } else {
        check('Open Food Facts responde', false, FoodApiService::lastError());
        echo "      (Si Hostinger bloquea las conexiones salientes, la aplicación\n";
        echo "       sigue funcionando con la base local y tus alimentos propios.)\n";
    }
}

// Las claves de la IA las pone cada usuario en su perfil; la del servidor es opcional.
$aiKey = trim((string) config('ai.api_key', ''));
nota('Claves de IA', $aiKey === ''
    ? 'cada usuario guarda la suya en Perfil › Asistente de IA (no hay clave compartida)'
    : 'hay clave compartida del servidor (' . (string) config('ai.provider', 'anthropic') . ' · ' . (string) config('ai.model', '') . ') para quien no tenga la suya');

if (Crypto::usingDerivedKey()) {
    nota('Clave de cifrado', 'security.encryption_key vacía: se deriva de las credenciales de la BD. '
        . 'Genera una con  php -r "echo bin2hex(random_bytes(32));"  antes de que la gente guarde sus claves');
} else {
    check('Clave de cifrado configurada', true, 'security.encryption_key definida');
}

// ---------------------------------------------------------------------
// 6. Avisos en el móvil (Web Push) y modo sin conexión
// ---------------------------------------------------------------------
echo "\n-- Avisos en el móvil y modo sin conexión --\n";

if (PushService::isConfigured()) {
    check('Claves VAPID configuradas', true, 'push.public_key y push.private_key');

    $sujeto = (string) config('push.subject', '');
    check(
        'push.subject con un mailto real',
        str_starts_with($sujeto, 'mailto:') && !str_contains($sujeto, 'tudominio.com'),
        $sujeto !== '' ? $sujeto : '(vacío)'
    );

    try {
        $suscripciones = (int) Database::value('SELECT COUNT(*) FROM push_subscriptions');
        nota('Dispositivos suscritos', (string) $suscripciones);
    } catch (Throwable $e) {
        nota('Dispositivos suscritos', 'no se ha podido consultar: ' . $e->getMessage());
    }
} else {
    nota('Avisos push desactivados', PushService::unavailableReason()
        . ' Genera las claves con  php database/generar-vapid.php');
}

$cronToken = (string) config('security.cron_token', '');
if ($cronToken === '') {
    nota('Cron por URL', 'security.cron_token vacío: /cron-avisos.php responde 404. '
        . 'Solo hace falta si programas las tareas por URL en vez de por SSH');
} else {
    check('Token del cron configurado', strlen($cronToken) >= 16,
        strlen($cronToken) >= 16 ? 'security.cron_token definido' : 'demasiado corto: usa al menos 16 caracteres');
}

// El service worker tiene que estar en la RAÍZ de la instalación: desde
// una subcarpeta su ámbito no cubriría toda la aplicación.
$sw = BASE_PATH . '/public/sw.js';
check('public/sw.js existe', is_file($sw), $sw);
check('Página /offline disponible', view_exists('offline/index'));

// ---------------------------------------------------------------------
// 7. Correo
// ---------------------------------------------------------------------
echo "\n-- Correo --\n";
$driver = (string) config('mail.driver', 'mail');
check('Driver configurado', true, $driver);

if ($driver === 'mail') {
    check('Función mail() disponible', function_exists('mail'),
        'con mail() los correos suelen ir a spam; considera SMTP');
}

// ---------------------------------------------------------------------
// 8. Cabeceras de seguridad (solo si se pasa una URL a comprobar)
// ---------------------------------------------------------------------
// El servidor de pruebas de PHP (php -S, el que se usa en local) no
// aplica public/.htaccess: esta comprobación solo tiene sentido contra un
// sitio de verdad servido por Apache. Por eso es opcional y hay que
// pedirla explícitamente con una URL, en vez de intentarlo siempre.
echo "\n-- Cabeceras de seguridad --\n";

$urlComprobar = null;

if ($isCli) {
    foreach ($argv ?? [] as $argumento) {
        if (str_starts_with($argumento, '--url=')) {
            $urlComprobar = substr($argumento, strlen('--url='));
        }
    }
} elseif (isset($_GET['url']) && is_string($_GET['url'])) {
    $urlComprobar = $_GET['url'];
}

if ($urlComprobar === null || $urlComprobar === '') {
    nota(
        'Comprobación de cabeceras',
        $isCli
            ? 'pásale una URL de verdad: php database/diagnostico.php --url=https://tudominio.com'
            : 'añade &url=https://tudominio.com a esta misma dirección'
    );
} elseif (!filter_var($urlComprobar, FILTER_VALIDATE_URL) || !str_starts_with($urlComprobar, 'http')) {
    check('URL válida', false, 'usa una dirección completa, con https://');
} elseif (!function_exists('curl_init')) {
    check('Cabeceras HTTP', false, 'cURL no está disponible: no se puede pedir la URL');
} else {
    $ch = curl_init($urlComprobar);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY         => true, // solo cabeceras: HEAD
        CURLOPT_HEADER         => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $respuesta = curl_exec($ch);
    $error     = curl_error($ch);
    unset($ch);

    if ($respuesta === false || $error !== '') {
        check('Se pudo pedir la URL', false, $error);
    } else {
        $cabeceras = [];
        foreach (explode("\r\n", (string) $respuesta) as $linea) {
            if (str_contains($linea, ':')) {
                [$nombre, $valor] = explode(':', $linea, 2);
                $cabeceras[strtolower(trim($nombre))] = trim($valor);
            }
        }

        $esHttps = str_starts_with($urlComprobar, 'https://');

        if ($esHttps) {
            check('Strict-Transport-Security (HSTS)', isset($cabeceras['strict-transport-security']),
                $cabeceras['strict-transport-security'] ?? 'ausente');
        } else {
            nota('Strict-Transport-Security (HSTS)', 'la URL es HTTP: solo hace falta comprobarlo en HTTPS');
        }

        check('Content-Security-Policy', isset($cabeceras['content-security-policy']),
            isset($cabeceras['content-security-policy']) ? 'presente' : 'ausente');
        check('X-Content-Type-Options: nosniff', ($cabeceras['x-content-type-options'] ?? '') === 'nosniff');
        check('Referrer-Policy', isset($cabeceras['referrer-policy']), $cabeceras['referrer-policy'] ?? 'ausente');
        check('Cross-Origin-Opener-Policy: same-origin', ($cabeceras['cross-origin-opener-policy'] ?? '') === 'same-origin');
    }
}

echo "\n===========================================\n";
echo " Fin del diagnóstico\n";
echo "===========================================\n";

if (!$isCli) {
    echo "\nRecuerda BORRAR este archivo de /public cuando termines.\n";
}
