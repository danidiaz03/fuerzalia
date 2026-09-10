<?php
/**
 * Fuerzalia - Tareas programadas, versión web.
 *
 * Para hostings sin acceso SSH (Hostinger sí lo tiene, pero por si acaso
 * o si prefieres no usarlo): hPanel permite programar una URL con
 * "wget"/"curl" en vez de un comando PHP. Este archivo hace lo mismo que
 * los scripts de database/cron/ pero comprobando un token secreto,
 * igual que database/diagnostico.php.
 *
 * CONFIGURACIÓN
 *   En config/config.php:
 *     'security' => ['cron_token' => 'una-cadena-larga-y-aleatoria'],
 *
 * CÓMO PROGRAMARLO EN HOSTINGER
 *   hPanel > Avanzado > Cron Jobs > Crear un nuevo cron job:
 *     Minuto: 0   Hora: 18   Día: *   Mes: *   Día de la semana: 0 (domingo)
 *     Comando:
 *       curl -s "https://tudominio.com/cron.php?tarea=resumen-semanal&token=esa-cadena"
 *
 * Sin el token correcto responde 404, igual que el diagnóstico web: no
 * hace falta ocultar este archivo, pero tampoco debe quedar accesible
 * para cualquiera sin más.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

$expected = (string) config('security.cron_token', '');
$given    = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';

if ($expected === '' || !hash_equals($expected, $given)) {
    http_response_code(404);
    exit("No encontrado.\n");
}

$tarea = (string) ($_GET['tarea'] ?? '');

switch ($tarea) {
    case 'resumen-semanal':
        $result = WeeklyReportService::sendPendingReports();

        printf(
            "Resumen semanal (%s): %d enviados, %d ya estaban enviados, %d fallidos (de %d usuarios con el aviso activado).\n",
            $result['week_start'],
            $result['sent'],
            $result['skipped'],
            $result['failed'],
            $result['total']
        );

        Logger::info('Resumen semanal ejecutado (web)', $result);
        break;

    default:
        http_response_code(400);
        echo "Tarea desconocida. Usa ?tarea=resumen-semanal\n";
}
