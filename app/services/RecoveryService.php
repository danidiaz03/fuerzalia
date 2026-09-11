<?php
/**
 * Fuerzalia - Recuperación: cómo llegas hoy al entreno.
 *
 * Una nota de 0 a 100 que junta dos cosas que cualquiera nota:
 *
 *   1. Cómo has dormido esta noche (horas y cómo te has levantado).
 *   2. Lo que cargaste ayer (series de trabajo y minutos de cardio).
 *
 * No es ciencia de precisión ni pretende serlo: es una regla fija,
 * explicable y sin IA, pensada para una cosa muy concreta: si has dormido
 * cuatro horas y ayer hiciste treinta series, hoy no es el día de subir
 * el peso. Cuando la nota es baja, la sugerencia de carga del entreno
 * baja un 5 % y se dice POR QUÉ.
 *
 * La lógica de verdad está en evaluate(), que no toca la base de datos:
 * se le pasan los datos ya leídos. score() es el envoltorio que los busca.
 */

declare(strict_types=1);

final class RecoveryService
{
    /** Por debajo de esta nota se recorta la carga sugerida. */
    public const LOW_THRESHOLD = 50;

    /** Cuánto se recorta la sugerencia cuando la recuperación es baja. */
    public const LOAD_REDUCTION = 0.05;

    /** Horas de sueño con las que se considera que has descansado del todo. */
    private const SLEEP_FULL_HOURS = 8.0;

    /** Horas de sueño por debajo de las cuales la nota de sueño es cero. */
    private const SLEEP_ZERO_HOURS = 4.0;

    /** Series de trabajo de ayer a partir de las cuales el castigo es máximo. */
    private const HARD_SETS = 25;

    /** Castigo máximo por la carga de ayer, en puntos. */
    private const MAX_LOAD_PENALTY = 20;

    /** Minutos de cardio de ayer a partir de los cuales el castigo es máximo. */
    private const HARD_CARDIO_MINUTES = 90;

    /** Castigo máximo por el cardio de ayer, en puntos. */
    private const MAX_CARDIO_PENALTY = 10;

    /**
     * Nota de recuperación de una persona hoy.
     *
     * @return array{score:int, label:string, tone:string, advice:string,
     *               sleep_hours:float|null, quality:int|null, sets_yesterday:int,
     *               cardio_minutes_yesterday:int, lower_load:bool, has_data:bool}
     */
    public static function score(int $userId): array
    {
        $sleep     = SleepLog::lastNight($userId);
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $sets = (int) Database::value(
            'SELECT COUNT(*) FROM workout_sets ws
               JOIN workout_sessions s ON s.id = ws.session_id
              WHERE s.user_id = ? AND s.session_date = ? AND ws.is_warmup = 0',
            [$userId, $yesterday]
        );

        $cardioSeconds = (int) Database::value(
            'SELECT COALESCE(SUM(duration_sec), 0) FROM activities
              WHERE user_id = ? AND activity_date = ?',
            [$userId, $yesterday]
        );

        return self::evaluate($sleep, $sets, (int) round($cardioSeconds / 60));
    }

    /**
     * El cálculo en sí, sin base de datos (así se puede probar solo).
     *
     * @param array<string, mixed>|null $sleep fila de sleep_logs de esta noche, o null
     * @param int $setsYesterday   series de trabajo de ayer
     * @param int $cardioYesterday minutos de cardio de ayer
     *
     * @return array{score:int, label:string, tone:string, advice:string,
     *               sleep_hours:float|null, quality:int|null, sets_yesterday:int,
     *               cardio_minutes_yesterday:int, lower_load:bool, has_data:bool}
     */
    public static function evaluate(?array $sleep, int $setsYesterday = 0, int $cardioYesterday = 0): array
    {
        $setsYesterday   = max(0, $setsYesterday);
        $cardioYesterday = max(0, $cardioYesterday);

        $asleepMin = $sleep === null ? 0 : (int) ($sleep['asleep_min'] ?? 0);
        $hours     = $asleepMin > 0 ? round($asleepMin / 60, 2) : null;
        $quality   = ($sleep === null || $sleep['quality'] === null) ? null : (int) $sleep['quality'];

        // Sin nada anotado no nos inventamos una nota: se dice que falta.
        if ($hours === null && $quality === null) {
            return [
                'score'                    => 0,
                'label'                    => 'Sin datos',
                'tone'                     => 'muted',
                'advice'                   => 'Anota cómo has dormido y te digo cómo llegas al entreno de hoy.',
                'sleep_hours'              => null,
                'quality'                  => null,
                'sets_yesterday'           => $setsYesterday,
                'cardio_minutes_yesterday' => $cardioYesterday,
                'lower_load'               => false,
                'has_data'                 => false,
            ];
        }

        // Nota del sueño: 0 con 4 horas o menos, 100 con 8 o más.
        $sleepScore = $hours === null
            ? null
            : self::clamp((($hours - self::SLEEP_ZERO_HOURS) / (self::SLEEP_FULL_HOURS - self::SLEEP_ZERO_HOURS)) * 100);

        // Nota de la sensación: 1 = 0 puntos, 5 = 100 puntos.
        $qualityScore = $quality === null ? null : self::clamp((($quality - 1) / 4) * 100);

        if ($sleepScore !== null && $qualityScore !== null) {
            // Las horas pesan más que la sensación: se pueden notar bien
            // cinco horas y aun así rendir peor.
            $base = 0.6 * $sleepScore + 0.4 * $qualityScore;
        } else {
            $base = $sleepScore ?? $qualityScore ?? 0.0;
        }

        $penalty = min(self::MAX_LOAD_PENALTY, ($setsYesterday / self::HARD_SETS) * self::MAX_LOAD_PENALTY)
            + min(self::MAX_CARDIO_PENALTY, ($cardioYesterday / self::HARD_CARDIO_MINUTES) * self::MAX_CARDIO_PENALTY);

        $score = (int) round(self::clamp($base - $penalty));

        [$label, $tone] = match (true) {
            $score >= 75 => ['Buena', 'success'],
            $score >= 50 => ['Normal', 'info'],
            $score >= 25 => ['Justa', 'warning'],
            default      => ['Baja', 'danger'],
        };

        return [
            'score'                    => $score,
            'label'                    => $label,
            'tone'                     => $tone,
            'advice'                   => self::advice($score, $hours, $quality, $setsYesterday, $cardioYesterday),
            'sleep_hours'              => $hours,
            'quality'                  => $quality,
            'sets_yesterday'           => $setsYesterday,
            'cardio_minutes_yesterday' => $cardioYesterday,
            'lower_load'               => $score < self::LOW_THRESHOLD,
            'has_data'                 => true,
        ];
    }

    /**
     * El consejo, en cristiano y sin alarmismos. Se nombra el motivo
     * principal (dormir poco, la carga de ayer) para que se entienda de
     * dónde sale la nota.
     */
    private static function advice(int $score, ?float $hours, ?int $quality, int $sets, int $cardio): string
    {
        $sleepText = $hours === null ? '' : 'Has dormido ' . format_number($hours, 1) . ' h: ';

        if ($score < 25) {
            return $sleepText . 'hoy repite el peso de la última vez y deja alguna repetición en la recámara. '
                . 'Entrenar con sueño no te hace más fuerte: solo te cansa más.';
        }

        if ($score < self::LOW_THRESHOLD) {
            $why = $sets >= self::HARD_SETS
                ? 'y ayer cargaste bastante: '
                : ($cardio >= 45 ? 'y ayer hiciste cardio largo: ' : '');

            return $sleepText . $why . 'hoy repite el peso en vez de subirlo. Ya subirás cuando descanses mejor.';
        }

        if ($score < 75) {
            return $sleepText . 'vas bien para entrenar. Si la primera serie sale sobrada, sube el peso; si no, repite.';
        }

        $extra = $quality !== null && $quality >= 4 ? ' y te has levantado bien' : '';

        // Sin adjetivos con género: «llegas con energía» vale para todo el mundo.
        return $sleepText . 'llegas con energía' . $extra . '. Buen día para intentar subir el peso.';
    }

    /** Deja un número entre 0 y 100. */
    private static function clamp(float $value): float
    {
        return max(0.0, min(100.0, $value));
    }

    // =================================================================
    // Correlación sueño ↔ volumen (la tarjeta de Progreso)
    // =================================================================

    /** Horas de sueño a partir de las cuales una semana se considera «buena». */
    public const GOOD_SLEEP_HOURS = 7.0;

    /** Semanas que hacen falta a cada lado para que la comparación signifique algo. */
    private const MIN_WEEKS_PER_GROUP = 2;

    /**
     * Compara el volumen levantado en las semanas que duermes bien con el
     * de las semanas que duermes poco.
     *
     * Es una comparación de medias, no una regresión: con diez o quince
     * semanas de datos, una correlación estadística sería darle una
     * precisión que no tiene. Se dice tal cual: «las semanas que duermes
     * más de 7 h levantas un X % más».
     *
     * @return array{
     *     ok: bool, message: string, percent: float|null,
     *     weeks_good: int, weeks_poor: int,
     *     volume_good: float, volume_poor: float
     * }
     */
    public static function sleepVsVolume(int $userId, int $weeks = 16): array
    {
        $empty = [
            'ok'          => false,
            'message'     => 'Anota unas semanas de sueño y aquí verás si dormir te cambia el entreno.',
            'percent'     => null,
            'weeks_good'  => 0,
            'weeks_poor'  => 0,
            'volume_good' => 0.0,
            'volume_poor' => 0.0,
        ];

        $sleep = SleepLog::weeklyAverageHours($userId, $weeks);

        if ($sleep === []) {
            return $empty;
        }

        // Las claves del sueño son lunes; las del volumen, el primer día
        // entrenado de cada semana. Se casan por semana ISO.
        $sleepByWeek = [];
        foreach ($sleep as $monday => $hours) {
            $sleepByWeek[date('oW', (int) strtotime((string) $monday))] = $hours;
        }

        $good = [];
        $poor = [];

        foreach (WorkoutSet::weeklyVolume($userId, $weeks) as $row) {
            $key    = date('oW', (int) strtotime((string) $row['week_start']));
            $hours  = $sleepByWeek[$key] ?? null;
            $volume = (float) $row['volume'];

            if ($hours === null || $volume <= 0) {
                continue;
            }

            if ($hours >= self::GOOD_SLEEP_HOURS) {
                $good[] = $volume;
            } else {
                $poor[] = $volume;
            }
        }

        if (count($good) < self::MIN_WEEKS_PER_GROUP || count($poor) < self::MIN_WEEKS_PER_GROUP) {
            $empty['weeks_good'] = count($good);
            $empty['weeks_poor'] = count($poor);
            $empty['message']    = 'Todavía no hay semanas suficientes de los dos tipos (durmiendo bien y durmiendo poco) para comparar.';

            return $empty;
        }

        $avgGood = array_sum($good) / count($good);
        $avgPoor = array_sum($poor) / count($poor);
        $percent = $avgPoor > 0 ? round((($avgGood - $avgPoor) / $avgPoor) * 100, 1) : null;

        $hours = format_number(self::GOOD_SLEEP_HOURS, 0);

        if ($percent === null) {
            $message = 'No hay volumen suficiente en las semanas de poco sueño para comparar.';
        } elseif ($percent >= 5) {
            $message = 'Las semanas que duermes más de ' . $hours . ' h levantas un '
                . format_number(abs($percent), 0) . ' % más de volumen.';
        } elseif ($percent <= -5) {
            $message = 'Curiosamente, las semanas que duermes más de ' . $hours . ' h levantas un '
                . format_number(abs($percent), 0) . ' % menos. Suele pasar cuando esas semanas entrenas menos días.';
        } else {
            $message = 'De momento tu volumen es parecido duermas más o menos de ' . $hours . ' h.';
        }

        return [
            'ok'          => true,
            'message'     => $message,
            'percent'     => $percent,
            'weeks_good'  => count($good),
            'weeks_poor'  => count($poor),
            'volume_good' => round($avgGood, 1),
            'volume_poor' => round($avgPoor, 1),
        ];
    }
}
