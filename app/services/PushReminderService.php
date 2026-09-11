<?php
/**
 * Fuerzalia - Recordatorios automáticos por Web Push.
 *
 * Cuatro avisos, como mucho uno de cada por día y persona (el de ayuno,
 * como mucho uno por ventana de ayuno):
 *
 *   Entreno.  A la hora que el usuario haya elegido (push_hour), si hoy
 *             le toca un día de su rutina y todavía no ha entrenado.
 *   Comidas.  A partir de las 20:00, si el diario de hoy sigue vacío.
 *   Agua.     A la hora elegida (water_reminder_hour), si hoy llevas
 *             menos del 50 % de tu objetivo de agua.
 *   Ayuno.    Cuando un ayuno abierto supera su objetivo de horas y
 *             todavía no se ha avisado (columna notified_at).
 *
 * Lo llaman los dos puntos de entrada del cron:
 *   database/cron/avisos.php   (por SSH o cron de verdad, recomendado)
 *   public/cron-avisos.php     (por URL con token, si no hay SSH)
 *
 * Está pensado para ejecutarse CADA HORA. Por eso hay una tolerancia de
 * una hora: si el cron se retrasa o se salta una vuelta, el aviso todavía
 * sale en la siguiente en lugar de perderse hasta mañana.
 *
 * «Qué toca hoy» no se calcula aquí: se reutiliza Routine::suggestNextDay(),
 * exactamente el mismo método estático que usa el dashboard para deducir
 * el entreno del día. Si algún día cambia la regla, cambia en los dos
 * sitios a la vez.
 */

declare(strict_types=1);

final class PushReminderService
{
    /** Margen, en horas, para no perder el aviso si el cron se retrasa. */
    private const TOLERANCIA_HORAS = 1;

    /**
     * Recorre a todos los usuarios con avisos activos y envía lo que toque.
     *
     * @param bool     $dryRun     true = decidir y contar, pero no enviar ni marcar
     * @param int|null $soloUsuario limitar a un usuario (para probar)
     * @return array{revisados:int, entreno:int, comidas:int, enviados:int, errores:int, detalle:array<int, string>}
     */
    public static function run(bool $dryRun = false, ?int $soloUsuario = null): array
    {
        $resumen = [
            'revisados' => 0,
            'entreno'   => 0,
            'comidas'   => 0,
            'agua'      => 0,
            'ayuno'     => 0,
            'enviados'  => 0,
            'errores'   => 0,
            'detalle'   => [],
        ];

        if (!PushService::isConfigured()) {
            $resumen['detalle'][] = 'Avisos desactivados: ' . PushService::unavailableReason();

            return $resumen;
        }

        $hoy  = today();
        $hora = (int) date('G');

        foreach (PushSubscription::subscribedUserIds() as $userId) {
            if ($soloUsuario !== null && $userId !== $soloUsuario) {
                continue;
            }

            $resumen['revisados']++;
            $prefs = PushPref::forUser($userId);

            foreach (self::pendingFor($userId, $prefs, $hoy, $hora) as $aviso) {
                $resumen[$aviso['tipo']]++;

                if ($dryRun) {
                    $resumen['detalle'][] = sprintf(
                        'Usuario %d · %s (simulado): %s',
                        $userId,
                        $aviso['tipo'],
                        $aviso['payload']['title']
                    );
                    continue;
                }

                $envio = PushService::sendToUser($userId, $aviso['payload']);

                // La marca se pone aunque falle algún dispositivo: si el
                // endpoint está roto, insistir cada hora no lo arregla y sí
                // llenaría el log. El aviso de ayuno no usa push_prefs (no es
                // «una vez al día» sino «una vez por ventana de ayuno»): se
                // marca en la propia fila de fasting_windows.
                if ($aviso['tipo'] === 'ayuno') {
                    FastingWindow::markNotified((int) $aviso['fasting_id']);
                } else {
                    PushPref::saveFor($userId, [$aviso['columna'] => $hoy]);
                }

                $resumen['enviados'] += $envio['enviados'];
                $resumen['errores']  += $envio['fallidos'];

                $resumen['detalle'][] = sprintf(
                    'Usuario %d · %s: %d enviados, %d borrados, %d fallidos · %s',
                    $userId,
                    $aviso['tipo'],
                    $envio['enviados'],
                    $envio['borrados'],
                    $envio['fallidos'],
                    $aviso['payload']['title']
                );
            }
        }

        return $resumen;
    }

    /**
     * Qué avisos le tocan ahora mismo a un usuario.
     *
     * @param array<string, mixed> $prefs
     * @return array<int, array{tipo:string, columna:string, payload:array<string, mixed>}>
     */
    private static function pendingFor(int $userId, array $prefs, string $hoy, int $hora): array
    {
        $avisos = [];

        // ---------------------------------------------------------
        // Entreno del día
        // ---------------------------------------------------------
        $horaElegida = PushPref::clampHour((int) ($prefs['push_hour'] ?? 9));

        if ((int) ($prefs['push_workout'] ?? 1) === 1
            && (string) ($prefs['last_workout_on'] ?? '') !== $hoy
            && $hora >= $horaElegida
            && $hora <= $horaElegida + self::TOLERANCIA_HORAS
            && !self::hasTrainedOn($userId, $hoy)
        ) {
            $dia = Routine::suggestNextDay($userId);

            if ($dia !== null) {
                $avisos[] = [
                    'tipo'    => 'entreno',
                    'columna' => 'last_workout_on',
                    'payload' => [
                        'title' => sprintf(
                            'Hoy toca Día %d · %s',
                            (int) $dia['day_order'],
                            (string) $dia['name']
                        ),
                        'body'  => trim((string) ($dia['routine_name'] ?? '')) !== ''
                            ? 'Rutina «' . (string) $dia['routine_name'] . '». Toca para empezar.'
                            : 'Toca para empezar el entreno.',
                        'url'   => '/gym/entrenar',
                        'tag'   => 'fuerzalia-entreno',
                    ],
                ];
            }
        }

        // ---------------------------------------------------------
        // Diario de comidas vacío
        // ---------------------------------------------------------
        if ((int) ($prefs['push_meals'] ?? 1) === 1
            && (string) ($prefs['last_meals_on'] ?? '') !== $hoy
            && $hora >= PushPref::MEALS_HOUR
            && MealEntry::dayTotals($userId, $hoy)['entries'] === 0
        ) {
            $avisos[] = [
                'tipo'    => 'comidas',
                'columna' => 'last_meals_on',
                'payload' => [
                    'title' => '¿Qué has comido hoy?',
                    'body'  => 'Apúntalo en 1 minuto.',
                    'url'   => '/nutricion',
                    'tag'   => 'fuerzalia-comidas',
                ],
            ];
        }

        // ---------------------------------------------------------
        // Agua: menos del 50 % del objetivo a la hora elegida
        // ---------------------------------------------------------
        $horaAgua = PushPref::clampHour((int) ($prefs['water_reminder_hour'] ?? 17));

        if ((int) ($prefs['water_reminder'] ?? 0) === 1
            && (string) ($prefs['last_water_on'] ?? '') !== $hoy
            && $hora >= $horaAgua
            && $hora <= $horaAgua + self::TOLERANCIA_HORAS
        ) {
            $user = User::find($userId);
            $meta = $user !== null ? WaterLog::summaryFor($userId, $hoy, (int) $user['water_goal_ml']) : null;

            if ($meta !== null && $meta['percent'] < 50) {
                $avisos[] = [
                    'tipo'    => 'agua',
                    'columna' => 'last_water_on',
                    'payload' => [
                        'title' => '¿Has bebido agua?',
                        'body'  => sprintf('Llevas %d ml de tu objetivo de %d ml.', $meta['ml'], $meta['goal']),
                        'url'   => '/nutricion',
                        'tag'   => 'fuerzalia-agua',
                    ],
                ];
            }
        }

        // ---------------------------------------------------------
        // Ayuno: se ha cumplido el objetivo de horas
        // ---------------------------------------------------------
        if ((int) ($prefs['fasting_reminder'] ?? 1) === 1) {
            $window = FastingWindow::openPastTarget($userId);

            if ($window !== null) {
                $avisos[] = [
                    'tipo'        => 'ayuno',
                    'fasting_id'  => (int) $window['id'],
                    'payload'     => [
                        'title' => '¡Objetivo de ayuno cumplido!',
                        'body'  => sprintf('Llevas %s horas. Puedes terminarlo cuando quieras.', rtrim(rtrim(number_format(FastingWindow::elapsedHours($window), 1, ',', ''), '0'), ',')),
                        'url'   => '/nutricion/ayuno',
                        'tag'   => 'fuerzalia-ayuno',
                    ],
                ];
            }
        }

        return $avisos;
    }

    /**
     * ¿Ha registrado algún entreno hoy?
     *
     * Se consulta aquí con un COUNT en lugar de tocar el modelo del
     * gimnasio: es una pregunta que solo se hace el cron.
     */
    private static function hasTrainedOn(int $userId, string $fecha): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND session_date = ?',
            [$userId, $fecha]
        ) > 0;
    }
}
