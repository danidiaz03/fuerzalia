<?php
/**
 * Fuerzalia - Recordatorios push lanzados por URL.
 *
 * Para hostings sin SSH, donde el cron de hPanel solo sabe pedir una
 * dirección web. Hace exactamente lo mismo que
 * database/cron/avisos.php, que es el camino recomendado.
 *
 * CÓMO PROGRAMARLO
 *   hPanel > Avanzado > Trabajos cron > «cada hora»:
 *       https://tudominio.com/cron-avisos.php?token=EL_TOKEN
 *
 *   El token es security.cron_token de config/config.php. Genera uno con:
 *       php -r "echo bin2hex(random_bytes(24));"
 *
 * Mientras cron_token esté vacío, esta URL responde 404: una tarea que
 * manda notificaciones a todo el mundo no puede quedar abierta a
 * cualquiera que adivine el nombre del archivo.
 *
 * Este archivo vive en /public y es un archivo real, así que Apache lo
 * sirve directamente sin pasar por el front controller.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$esperado = (string) config('security.cron_token', '');
$recibido = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';

// Comparación en tiempo constante para no filtrar el token a base de
// medir cuánto tarda la respuesta.
if ($esperado === '' || !hash_equals($esperado, $recibido)) {
    http_response_code(404);
    exit("No encontrado.\n");
}

// Puede haber muchas suscripciones y cada envío es una petición HTTPS.
@set_time_limit(300);
ignore_user_abort(true);

$inicio  = microtime(true);
$resumen = PushReminderService::run(false, null);

printf(
    "[%s] Avisos push: %d usuarios revisados · %d de entreno · %d de comidas · %d enviados · %d con error (%.2f s)\n",
    date('Y-m-d H:i:s'),
    $resumen['revisados'],
    $resumen['entreno'],
    $resumen['comidas'],
    $resumen['enviados'],
    $resumen['errores'],
    microtime(true) - $inicio
);

if ($resumen['enviados'] > 0 || $resumen['errores'] > 0) {
    Logger::info('Recordatorios push enviados (por URL)', [
        'enviados' => $resumen['enviados'],
        'errores'  => $resumen['errores'],
    ]);
}
