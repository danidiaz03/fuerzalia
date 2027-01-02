<?php
/**
 * Fuerzalia - Cola de trabajos lanzada por URL.
 *
 * Para hostings sin SSH, donde el cron de hPanel solo sabe pedir una
 * dirección web. Hace lo mismo que database/cron/trabajos.php, que es el
 * camino recomendado: procesa lo pendiente en `jobs` (tarjetas de
 * compartir, exportaciones grandes, resúmenes semanales sueltos y la
 * copia de seguridad si quedó pendiente).
 *
 * CÓMO PROGRAMARLO
 *   hPanel > Avanzado > Trabajos cron > cada 10 minutos:
 *       https://tudominio.com/cron-trabajos.php?token=EL_TOKEN
 *
 *   El token es security.cron_token de config/config.php (el mismo que
 *   ya usan cron.php y cron-avisos.php). Genera uno con:
 *       php -r "echo bin2hex(random_bytes(24));"
 *
 * Mientras cron_token esté vacío, esta URL responde 404.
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

if ($esperado === '' || !hash_equals($esperado, $recibido)) {
    http_response_code(404);
    exit("No encontrado.\n");
}

// Empaquetar un ZIP grande o mandar varios correos puede llevar su tiempo.
@set_time_limit(180);
ignore_user_abort(true);

$limite = isset($_GET['limite']) ? max(1, (int) $_GET['limite']) : 20;
$inicio = microtime(true);

$resultado = [
    'share_card' => JobQueue::work('share_card', $limite, static function (array $payload): void {
        ShareCardService::generateAndCache((int) $payload['user_id']);
    }),
    'data_export_zip' => JobQueue::work('data_export_zip', $limite, static function (array $payload): void {
        $userId = (int) $payload['user_id'];
        $user   = User::find($userId);

        if ($user === null) {
            return;
        }

        $export = DataExportService::generateForQueue($userId);
        $enlace = rtrim((string) config('app.url', ''), '/') . '/perfil/exportar/descargar?token=' . $export['token'];

        MailService::send(
            (string) $user['email'],
            'Tu exportación de datos de Fuerzalia está lista',
            MailService::layout(
                'Exportación de datos',
                '<p>Hola ' . e((string) $user['name']) . ',</p>'
                . '<p>Tu exportación completa ya está lista. El enlace caduca en 48 horas:</p>'
                . '<p><a href="' . e($enlace) . '">Descargar mi exportación</a></p>'
            )
        );

        if (PushService::isConfigured()) {
            PushService::sendToUser($userId, [
                'title' => 'Tu exportación está lista',
                'body'  => 'Descarga el ZIP con todos tus datos. El enlace caduca en 48 horas.',
                'url'   => '/perfil/exportar/descargar?token=' . $export['token'],
            ]);
        }
    }),
    'weekly_email' => JobQueue::work('weekly_email', $limite, static function (array $payload): void {
        if (!WeeklyReportService::sendReportForUser((int) $payload['user_id'])) {
            throw new RuntimeException('El envío del resumen semanal ha fallado.');
        }
    }),
    'db_backup' => JobQueue::work('db_backup', 1, static function (array $payload): void {
        BackupService::run();
    }),
];

// Probar sin cuenta: cuentas de invitado caducadas (igual que trabajos.php).
$invitados                  = GuestAccountService::purgeExpired();
$resultado['guest_cleanup'] = ['procesados' => $invitados, 'ok' => $invitados, 'fallidos' => 0];

DataExportService::pruneExpiredQueued();
WorkoutLink::purgeExpired();

printf("[%s] Cola de trabajos (límite %d por cola):\n", date('Y-m-d H:i:s'), $limite);

foreach ($resultado as $cola => $r) {
    printf("  · %-16s %d procesados · %d ok · %d fallidos\n", $cola, $r['procesados'], $r['ok'], $r['fallidos']);
}

printf("  (%.2f s)\n", microtime(true) - $inicio);

$totalProcesados = array_sum(array_column($resultado, 'procesados'));

if ($totalProcesados > 0) {
    Logger::info('Cola de trabajos procesada (por URL)', ['resultado' => $resultado]);
}
