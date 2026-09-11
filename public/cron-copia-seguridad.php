<?php
/**
 * Fuerzalia - Copia de seguridad diaria lanzada por URL.
 *
 * Para hostings sin SSH. Hace lo mismo que database/cron/copia-seguridad.php,
 * que es el camino recomendado: encola y procesa un trabajo 'db_backup'
 * (vuelca cada tabla en PHP puro y lo comprime en storage/backups/, fuera
 * de /public, con 7 días de retención).
 *
 * CÓMO PROGRAMARLO
 *   hPanel > Avanzado > Trabajos cron > una vez al día, de madrugada:
 *       https://tudominio.com/cron-copia-seguridad.php?token=EL_TOKEN
 *
 *   El token es security.cron_token de config/config.php (el mismo que
 *   cron.php, cron-avisos.php y cron-trabajos.php).
 *
 * Mientras cron_token esté vacío, esta URL responde 404.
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

// Volcar la base de datos entera puede tardar en un hosting compartido.
@set_time_limit(300);
ignore_user_abort(true);

$inicio = microtime(true);

JobQueue::push('db_backup', ['origen' => 'cron-diario-url']);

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
    http_response_code(500);
    printf("[%s] La copia de seguridad ha fallado. Revisa /admin para el detalle.\n", date('Y-m-d H:i:s'));
}
