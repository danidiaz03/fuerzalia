<?php
/**
 * Fuerzalia - Resumen semanal por correo (tarea programada).
 *
 * Recorre los usuarios activos con la preferencia "weekly_email"
 * activada y les envía un correo con lo que han hecho esta semana:
 * entrenos, récords nuevos, nutrición media frente al objetivo y
 * variación de peso, más 2-3 consejos para la semana que viene.
 *
 * Es idempotente: la tabla `weekly_reports` (UNIQUE user_id + week_start)
 * impide mandar el mismo resumen dos veces si el cron se ejecuta más de
 * una vez la misma semana.
 *
 * CÓMO PROGRAMARLO EN HOSTINGER (con acceso SSH)
 *   hPanel > Avanzado > Cron Jobs > Crear un nuevo cron job:
 *     Minuto: 0   Hora: 18   Día: *   Mes: *   Día de la semana: 0 (domingo)
 *     Comando:
 *       php /home/uXXXXXXXX/domains/tudominio.com/fuerzalia/database/cron/resumen-semanal.php
 *
 *   (Ajusta la ruta a donde hayas subido el proyecto; recuerda que va
 *   FUERA de public_html, junto a /app, /config y /database.)
 *
 * SIN SSH: usa la versión web, public/cron.php?tarea=resumen-semanal&token=...
 * Ver ese archivo y el README para más detalles.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo se ejecuta por línea de comandos. Usa public/cron.php para la versión web.\n");
}

$result = WeeklyReportService::sendPendingReports();

printf(
    "Resumen semanal (%s): %d enviados, %d ya estaban enviados, %d fallidos (de %d usuarios con el aviso activado).\n",
    $result['week_start'],
    $result['sent'],
    $result['skipped'],
    $result['failed'],
    $result['total']
);

Logger::info('Resumen semanal ejecutado', $result);
