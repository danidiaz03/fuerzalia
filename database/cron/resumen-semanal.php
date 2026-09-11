<?php
/**
 * Fuerzalia - Resumen semanal por correo (tarea programada).
 *
 * Recorre los usuarios activos con la preferencia "weekly_email"
 * activada y ENCOLA un trabajo por usuario pendiente ('weekly_email' en
 * JobQueue) en vez de mandar los correos uno detrás de otro dentro de
 * esta misma petición: si hay muchos usuarios o el correo tarda, un fallo
 * a mitad no dejaría a medias un envío en bucle, y cada correo se
 * reintenta por su cuenta (hasta 3 veces) si falla.
 *
 * Este mismo script procesa la cola justo después de encolarla (llama a
 * JobQueue::work()), así que en un cron semanal normal los correos
 * seguirán saliendo en esta misma pasada; si algo se queda pendiente
 * (por ejemplo, un fallo temporal de SMTP), lo recogerá la siguiente
 * pasada de database/cron/trabajos.php sin que haga falta reintentar el
 * resumen entero.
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

$weekStart = WeeklyReportService::currentWeekStart();
$users     = WeeklyReportService::usersWithWeeklyEmail();
$encolados = 0;
$saltados  = 0;

foreach ($users as $usuario) {
    $userId = (int) $usuario['id'];

    if (!WeeklyReportService::isPendingForUser($userId)) {
        $saltados++;
        continue;
    }

    JobQueue::push('weekly_email', ['user_id' => $userId]);
    $encolados++;
}

// Se procesa aquí mismo para que, en la pasada semanal normal, los
// correos sigan saliendo sin depender de que trabajos.php también esté
// programado. Lo que no se complete (fallo temporal de SMTP, etc.) queda
// en la cola para el siguiente repaso de trabajos.php, con sus reintentos.
$resultado = JobQueue::work('weekly_email', max(1, $encolados), static function (array $payload): void {
    if (!WeeklyReportService::sendReportForUser((int) $payload['user_id'])) {
        throw new RuntimeException('El envío del resumen semanal ha fallado.');
    }
});

printf(
    "Resumen semanal (%s): %d encolados, %d ya estaban enviados esta semana, %d enviados ahora, %d fallidos (de %d usuarios con el aviso activado).\n",
    $weekStart,
    $encolados,
    $saltados,
    $resultado['ok'],
    $resultado['fallidos'],
    count($users)
);

Logger::info('Resumen semanal ejecutado', [
    'week_start' => $weekStart,
    'encolados'  => $encolados,
    'saltados'   => $saltados,
    'enviados'   => $resultado['ok'],
    'fallidos'   => $resultado['fallidos'],
    'total'      => count($users),
]);
