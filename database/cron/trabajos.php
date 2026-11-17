<?php
/**
 * Fuerzalia - Procesa la cola de trabajos en segundo plano (tarea programada).
 *
 * Reclama y ejecuta lo que haya pendiente en la tabla `jobs` (JobQueue):
 *   - share_card:      tarjetas PNG de «Compartir tu semana» que no se
 *                       pudieron generar al vuelo cuando alguien las pidió.
 *   - data_export_zip: la exportación completa de datos (ZIP con fotos de
 *                       progreso incluidas); al terminar, avisa por correo
 *                       y por aviso push con un enlace de descarga válido
 *                       48 horas.
 *   - weekly_email:    el resumen semanal por correo que no llegó a
 *                       enviarse en la propia pasada de resumen-semanal.php
 *                       (por ejemplo, un fallo temporal de SMTP).
 *   - db_backup:       la copia de seguridad diaria de la base de datos
 *                       (normalmente la encola y procesa copia-seguridad.php
 *                       en la misma pasada; este cron es la red de
 *                       seguridad si por lo que sea quedó pendiente).
 *   - guest_cleanup:   no es una cola: borra las cuentas de invitado de
 *                       «Probar sin cuenta» que ya han caducado.
 *
 * Cada trabajo tiene hasta 3 intentos con espera exponencial (2, 8 y 32
 * minutos) antes de darse por fallido de verdad; los fallos definitivos
 * quedan visibles en /admin.
 *
 * CÓMO PROGRAMARLO EN HOSTINGER (con acceso SSH)
 *   hPanel > Avanzado > Cron Jobs > Crear un nuevo cron job, cada 10 minutos:
 *     Minuto: star-slash-10   Hora: *   Día: *   Mes: *   Día de la semana: *
 *     Comando:
 *       php /home/uXXXXXXXX/domains/tudominio.com/fuerzalia/database/cron/trabajos.php
 *
 * SIN SSH: usa la versión web, public/cron-trabajos.php?token=...
 * (el token es security.cron_token de config/config.php, el mismo que
 * usan cron.php y cron-avisos.php).
 *
 * OPCIONES
 *   --limite=20   trabajos como mucho por cola en esta pasada (por defecto 20)
 *   --silencio    solo escribe si se ha procesado algo
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo se ejecuta por línea de comandos. Usa public/cron-trabajos.php para la versión web.\n");
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$silencio = in_array('--silencio', $argv, true);
$limite   = 20;

foreach ($argv as $argumento) {
    if (str_starts_with($argumento, '--limite=')) {
        $limite = max(1, (int) substr($argumento, strlen('--limite=')));
    }
}

$inicio    = microtime(true);
$resultado = fuerzalia_procesar_cola_de_trabajos($limite);

$totalProcesados = array_sum(array_column($resultado, 'procesados'));

if (!$silencio || $totalProcesados > 0) {
    printf("[%s] Cola de trabajos (límite %d por cola):\n", date('Y-m-d H:i:s'), $limite);

    foreach ($resultado as $cola => $r) {
        printf("  · %-16s %d procesados · %d ok · %d fallidos\n", $cola, $r['procesados'], $r['ok'], $r['fallidos']);
    }

    printf("  (%.2f s)\n", microtime(true) - $inicio);
}

if ($totalProcesados > 0) {
    Logger::info('Cola de trabajos procesada', ['resultado' => $resultado]);
}

// Limpieza de exportaciones en cola ya caducadas (48 horas): no hace
// falta un cron aparte, con hacerlo aquí de vez en cuando basta.
DataExportService::pruneExpiredQueued();

exit(0);

/**
 * Procesa cada cola conocida con su manejador correspondiente.
 *
 * @return array<string, array{procesados:int, ok:int, fallidos:int}>
 */
function fuerzalia_procesar_cola_de_trabajos(int $limite): array
{
    $resultado = [];

    $resultado['share_card'] = JobQueue::work('share_card', $limite, static function (array $payload): void {
        ShareCardService::generateAndCache((int) $payload['user_id']);
    });

    $resultado['data_export_zip'] = JobQueue::work('data_export_zip', $limite, static function (array $payload): void {
        fuerzalia_procesar_exportacion((int) $payload['user_id']);
    });

    $resultado['weekly_email'] = JobQueue::work('weekly_email', $limite, static function (array $payload): void {
        if (!WeeklyReportService::sendReportForUser((int) $payload['user_id'])) {
            throw new RuntimeException('El envío del resumen semanal ha fallado.');
        }
    });

    $resultado['db_backup'] = JobQueue::work('db_backup', 1, static function (array $payload): void {
        BackupService::run();
    });

    // Probar sin cuenta: borra las cuentas de invitado caducadas. No es
    // una cola, pero va aquí porque este cron pasa cada 10 minutos.
    $invitados = GuestAccountService::purgeExpired();
    $resultado['guest_cleanup'] = ['procesados' => $invitados, 'ok' => $invitados, 'fallidos' => 0];

    return $resultado;
}

/** Genera el ZIP de un usuario y le avisa (correo + push) de que ya está listo. */
function fuerzalia_procesar_exportacion(int $userId): void
{
    $user = User::find($userId);

    if ($user === null) {
        // La cuenta se borró mientras esperaba en la cola: no hay a quién avisar.
        return;
    }

    $export = DataExportService::generateForQueue($userId);

    // Sin url(): este script se ejecuta por CLI/cron, sin una petición
    // web detrás, así que se concatena sobre app.url tal cual (la misma
    // razón que ya explica WeeklyReportService).
    $enlace = rtrim((string) config('app.url', ''), '/') . '/perfil/exportar/descargar?token=' . $export['token'];

    $cuerpo = '<p>Hola ' . e((string) $user['name']) . ',</p>'
        . '<p>Tu exportación completa de datos de Fuerzalia ya está lista. El enlace de descarga '
        . 'es válido durante 48 horas:</p>'
        . '<p style="margin:24px 0;"><a href="' . e($enlace) . '" '
        . 'style="background:#e8590c;color:#fff;padding:12px 22px;border-radius:8px;'
        . 'text-decoration:none;display:inline-block;">Descargar mi exportación</a></p>';

    MailService::send(
        (string) $user['email'],
        'Tu exportación de datos de Fuerzalia está lista',
        MailService::layout('Exportación de datos', $cuerpo)
    );

    if (PushService::isConfigured()) {
        PushService::sendToUser($userId, [
            'title' => 'Tu exportación está lista',
            'body'  => 'Descarga el ZIP con todos tus datos. El enlace caduca en 48 horas.',
            'url'   => '/perfil/exportar/descargar?token=' . $export['token'],
        ]);
    }
}
