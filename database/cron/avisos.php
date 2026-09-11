<?php
/**
 * Fuerzalia - Recordatorios push. Tarea programada (CLI).
 *
 * Recorre a quien tenga los avisos activados y envía lo que toque:
 *   - el entreno del día, a la hora que cada uno haya elegido
 *   - un aviso a partir de las 20:00 si el diario de comidas está vacío
 *
 * Como mucho un aviso de cada tipo y persona al día: lo controla la
 * propia tabla push_prefs (last_workout_on y last_meals_on).
 *
 * CÓMO PROGRAMARLO
 *
 *   Con SSH (recomendado). En hPanel > Avanzado > Trabajos cron,
 *   «cada hora»:
 *       /usr/bin/php /home/uXXXX/domains/tudominio.com/database/cron/avisos.php
 *
 *   Sin SSH, con el cron por URL de hPanel:
 *       https://tudominio.com/cron-avisos.php?token=EL_TOKEN
 *   (el token es security.cron_token de config/config.php)
 *
 * Hay que ejecutarlo CADA HORA: el script decide él solo si toca enviar
 * algo o no. Ejecutarlo de más no duplica avisos.
 *
 * OPCIONES
 *   --simular        decide y cuenta, pero no envía ni marca nada
 *   --usuario=12     limita la pasada a ese usuario (para probar)
 *   --silencio       solo escribe si hay algo que contar
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("No encontrado.\n");
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$simular  = in_array('--simular', $argv, true);
$silencio = in_array('--silencio', $argv, true);
$usuario  = null;

foreach ($argv as $argumento) {
    if (str_starts_with($argumento, '--usuario=')) {
        $usuario = (int) substr($argumento, strlen('--usuario='));
    }
}

$inicio  = microtime(true);
$resumen = PushReminderService::run($simular, $usuario);

$hayAlgo = $resumen['enviados'] > 0 || $resumen['errores'] > 0 || $resumen['detalle'] !== [];

if (!$silencio || $hayAlgo) {
    printf(
        "[%s] Avisos push%s: %d usuarios revisados · %d de entreno · %d de comidas · %d de agua · %d de ayuno · %d enviados · %d con error (%.2f s)\n",
        date('Y-m-d H:i:s'),
        $simular ? ' (SIMULACIÓN)' : '',
        $resumen['revisados'],
        $resumen['entreno'],
        $resumen['comidas'],
        $resumen['agua'],
        $resumen['ayuno'],
        $resumen['enviados'],
        $resumen['errores'],
        microtime(true) - $inicio
    );

    foreach ($resumen['detalle'] as $linea) {
        echo '  · ' . $linea . "\n";
    }
}

// Que quede también en el log de la aplicación, para poder mirar atrás
// sin depender de que el cron guarde su salida en algún sitio.
if ($resumen['enviados'] > 0 || $resumen['errores'] > 0) {
    Logger::info('Recordatorios push enviados', [
        'enviados' => $resumen['enviados'],
        'errores'  => $resumen['errores'],
        'entreno'  => $resumen['entreno'],
        'comidas'  => $resumen['comidas'],
    ]);
}

exit(0);
