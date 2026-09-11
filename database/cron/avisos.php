<?php
/**
 * Fuerzalia - Recordatorios push. Tarea programada (CLI).
 *
 * Recorre a quien tenga los avisos activados y envía lo que toque:
 *   - el entreno del día, a la hora que cada uno haya elegido
 *   - un aviso a partir de las 20:00 si el diario de comidas está vacío
 *
 * Los lunes avanza además una semana los programas del entrenador que
 * estén en marcha (ProgramService::advance).
 *
 * Como mucho un aviso de cada tipo y persona al día: lo controla la
 * propia tabla push_prefs (last_workout_on y last_meals_on).
 *
 * También aprovecha esta misma pasada (da igual la hora: se controla con
 * challenge_participants.last_rank_checked_on) para revisar los retos con
 * amigos activos: avisa por push a quien le hayan adelantado en el
 * ranking desde la última comprobación, y otorga el logro «Primer reto
 * ganado» a quien haya quedado primero en uno que acabase hace poco.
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

// ---------------------------------------------------------------------
// comer-mejor: precarga del planificador semanal.
//
// Las casillas de HOY se vuelcan al diario como entradas «planificadas»
// (no cuentan hasta que la persona pulse «Lo he comido»). Cada casilla
// se vuelca una sola vez, así que ejecutar esto de más no duplica nada.
// Quien no tenga cron no se queda sin ello: el primer acceso del día al
// diario o al planificador hace exactamente lo mismo.
// ---------------------------------------------------------------------
if (!$simular) {
    $plan = MealPlanService::preloadAllToday($usuario);

    if (!$silencio || $plan['entries'] > 0) {
        printf(
            "[%s] Plan semanal: %d personas · %d comidas del día pasadas al diario como planificadas\n",
            date('Y-m-d H:i:s'),
            $plan['users'],
            $plan['entries']
        );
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

// ---------------------------------------------------------------------
// Retos con amigos: ranking del día y logro del ganador.
// ---------------------------------------------------------------------
if (!$simular) {
    $retos = ChallengeService::runDailyChecks();

    if (!$silencio || $retos['avisos'] > 0 || $retos['ganadores'] > 0) {
        printf(
            "[%s] Retos: %d avisos de ranking · %d logros de ganador\n",
            date('Y-m-d H:i:s'),
            $retos['avisos'],
            $retos['ganadores']
        );
    }
}

// ---------------------------------------------------------------------
// entrenador-y-grupos: programas de varias semanas.
//
// Los lunes se sube una semana a cada programa en marcha, se copia la
// rutina que toca a la cuenta del cliente y se le avisa. Es idempotente
// por fecha (`program_assignments.last_advanced_on`), así que da igual
// que el cron pase cada hora: solo la primera pasada del lunes hace algo.
// ---------------------------------------------------------------------
if (!$simular && (int) date('N') === 1) {
    $programas = ProgramService::advance();

    if (!$silencio || $programas['avanzados'] > 0 || $programas['terminados'] > 0) {
        printf(
            "[%s] Programas: %d avanzados · %d terminados · %d cancelados\n",
            date('Y-m-d H:i:s'),
            $programas['avanzados'],
            $programas['terminados'],
            $programas['cancelados']
        );
    }
}

// ---------------------------------------------------------------------
// metas-e-informes: revisión diaria de metas (cumplidas, falladas, y
// avisos de desviación sostenida).
// ---------------------------------------------------------------------
if (!$simular) {
    $metas = GoalService::refreshAll();

    if (!$silencio || $metas['cumplidas'] > 0 || $metas['avisos'] > 0 || $metas['falladas'] > 0) {
        printf(
            "[%s] Metas: %d revisadas · %d cumplidas · %d falladas · %d avisos de desviación\n",
            date('Y-m-d H:i:s'),
            $metas['revisadas'],
            $metas['cumplidas'],
            $metas['falladas'],
            $metas['avisos']
        );
    }
}

exit(0);
