<?php
/**
 * Fuerzalia - Copia de seguridad diaria de la base de datos (tarea programada).
 *
 * Encola un trabajo 'db_backup' (JobQueue) y lo procesa en la misma
 * pasada: así funciona con un solo cron diario aunque database/cron/trabajos.php
 * no esté programado, y a la vez queda constancia en la cola (con sus
 * reintentos y su visibilidad en /admin) si algo fallara.
 *
 * BackupService::run() vuelca cada tabla con SELECT -> INSERT en PHP puro
 * (sin depender de mysqldump) y lo comprime con gzip en storage/backups/,
 * fuera de /public. Se conservan 7 días; las copias más antiguas se
 * borran solas. Se descarga desde /admin (solo administradores).
 *
 * CÓMO PROGRAMARLO EN HOSTINGER (con acceso SSH)
 *   hPanel > Avanzado > Cron Jobs > Crear un nuevo cron job, una vez al día
 *   a una hora de poco tráfico (por ejemplo, las 4 de la madrugada):
 *     Minuto: 0   Hora: 4   Día: *   Mes: *   Día de la semana: *
 *     Comando:
 *       php /home/uXXXXXXXX/domains/tudominio.com/fuerzalia/database/cron/copia-seguridad.php
 *
 * SIN SSH: usa la versión web, public/cron-copia-seguridad.php?token=...
 * (el token es security.cron_token de config/config.php, el mismo que
 * usan cron.php, cron-avisos.php y cron-trabajos.php).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo se ejecuta por línea de comandos. Usa public/cron-copia-seguridad.php para la versión web.\n");
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$inicio = microtime(true);

JobQueue::push('db_backup', ['origen' => 'cron-diario']);

$resultado = JobQueue::work('db_backup', 1, static function (array $payload): void {
    BackupService::run();
});

if ($resultado['ok'] > 0) {
    $copias = BackupService::list();
    $ultima = $copias[0] ?? null;

    printf(
        "[%s] Copia de seguridad generada%s (%.2f s)\n",
        date('Y-m-d H:i:s'),
        $ultima !== null ? ': ' . $ultima['name'] . ' (' . AdminService::formatBytes($ultima['size']) . ')' : '',
        microtime(true) - $inicio
    );
} else {
    printf("[%s] La copia de seguridad ha fallado. Revisa /admin para el detalle.\n", date('Y-m-d H:i:s'));
}

exit($resultado['ok'] > 0 ? 0 : 1);
