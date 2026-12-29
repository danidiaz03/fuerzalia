<?php
/**
 * Fuerzalia - Semana de descarga.
 *
 * Entrenar duro semana tras semana acumula fatiga que no se va con una
 * noche buena. La costumbre de casi todos los programas es meter, cada
 * cuatro a ocho semanas, una semana suave: el mismo entreno con menos
 * peso y menos series. Fuerzalia la propone con una regla fija y
 * explicable, sin IA:
 *
 *   - 6 semanas seguidas con al menos 2 entrenos de fuerza, o
 *   - 4 semanas seguidas si el RPE medio de las dos últimas semanas
 *     es de 8,5 o más (vas muy cerca del fallo).
 *
 * Las semanas se cuentan desde la última descarga hecha. «Ahora no»
 * esconde la propuesta 7 días sin reiniciar la cuenta.
 *
 * Mientras dura (7 días desde que se empieza):
 *   - la carga sugerida y el plan de progresión bajan al 90 % del peso;
 *   - las series del plan se quedan en la mitad (redondeando hacia arriba);
 *   - el plan de progresión NO avanza al cerrar el entreno: una semana
 *     suave no debe contar como «fallo» ni como subida.
 *
 * evaluate() y las funciones apply*() son puras (no tocan la base de
 * datos) y tienen sus tests; status() es la envoltura que lee los datos.
 */

declare(strict_types=1);

final class DeloadService
{
    /** Semanas seguidas entrenando que disparan la propuesta. */
    public const WEEKS_NORMAL = 6;

    /** Semanas seguidas que la disparan si el RPE medio va alto. */
    public const WEEKS_HARD = 4;

    /** RPE medio a partir del cual se considera que se va muy al límite. */
    public const HARD_RPE = 8.5;

    /** Entrenos de fuerza por semana para que la semana cuente. */
    public const MIN_SESSIONS_PER_WEEK = 2;

    /** Días que dura una descarga (y que se esconde un «ahora no»). */
    public const LENGTH_DAYS = 7;

    /** Fracción del peso que se usa durante la descarga. */
    public const LOAD_FACTOR = 0.90;

    // =================================================================
    // Cálculo puro
    // =================================================================

    /**
     * Semanas seguidas con entrenos suficientes, contando hacia atrás.
     *
     * La semana en curso cuenta si YA llega al mínimo; si no, se empieza
     * por la anterior (a mitad de semana no se le puede pedir dos entrenos
     * a nadie). La primera semana que no llega corta la racha.
     *
     * @param array<string, int> $sessionsPerWeek lunes de cada semana (Y-m-d) => entrenos
     * @param string             $today           Y-m-d
     */
    public static function weeksInARow(array $sessionsPerWeek, string $today): int
    {
        $monday = self::mondayOf($today);
        $weeks  = 0;

        if (($sessionsPerWeek[$monday] ?? 0) >= self::MIN_SESSIONS_PER_WEEK) {
            $weeks++;
        }

        $cursor = $monday;

        // 52 como tope: nadie necesita saber más allá de un año.
        for ($i = 0; $i < 52; $i++) {
            $cursor = date('Y-m-d', strtotime($cursor . ' -7 days'));

            if (($sessionsPerWeek[$cursor] ?? 0) < self::MIN_SESSIONS_PER_WEEK) {
                break;
            }

            $weeks++;
        }

        return $weeks;
    }

    /**
     * ¿Toca proponer una descarga?
     *
     * @param int        $weeks  semanas seguidas (weeksInARow)
     * @param float|null $avgRpe RPE medio de las dos últimas semanas, o null si no se anota
     *
     * @return array{suggest:bool, weeks:int, threshold:int, hard:bool, reason:string}
     */
    public static function evaluate(int $weeks, ?float $avgRpe): array
    {
        $hard      = $avgRpe !== null && $avgRpe >= self::HARD_RPE;
        $threshold = $hard ? self::WEEKS_HARD : self::WEEKS_NORMAL;
        $suggest   = $weeks >= $threshold;

        $reason = '';

        if ($suggest) {
            $reason = 'Llevas ' . plural($weeks, 'semana seguida', 'semanas seguidas') . ' entrenando';
            $reason .= $hard
                ? ' y con un RPE medio de ' . format_number((float) $avgRpe, 1) . ': vas muy cerca del fallo.'
                : '.';
            $reason .= ' Una semana suave ahora ayuda a que la fatiga baje y el progreso siga.';
        }

        return [
            'suggest'   => $suggest,
            'weeks'     => $weeks,
            'threshold' => $threshold,
            'hard'      => $hard,
            'reason'    => $reason,
        ];
    }

    /**
     * Ajusta la sugerencia de carga de siempre (StrengthCalculator) a la
     * semana de descarga.
     *
     * @param array<string, mixed>|null $suggestion
     * @return array<string, mixed>|null
     */
    public static function applyToSuggestion(?array $suggestion): ?array
    {
        if ($suggestion === null) {
            return null;
        }

        // En una máquina asistida, aflojar es poner más ayuda.
        $assisted = !empty($suggestion['assisted']);

        $suggestion['weight_kg'] = $assisted
            ? (float) $suggestion['weight_kg'] + ($suggestion['action'] === 'increase' ? 2 : 1) * StrengthCalculator::ASSIST_STEP
            : self::reduce((float) $suggestion['weight_kg']);
        $suggestion['action']    = 'deload';
        $suggestion['reason']    = 'semana de descarga: ' . ($assisted ? 'algo más de ayuda' : '90 % del peso') . ' y la mitad de series, sin apretar';
        $suggestion['deload']    = true;

        return $suggestion;
    }

    /**
     * Ajusta el plan de progresión (ProgressionService::plan) a la semana
     * de descarga. Si el plan ya era de descarga (la semana 4 del 5/3/1,
     * o la descarga por fallos), se deja tal cual: no se descarga dos veces.
     *
     * @param array<string, mixed>|null $plan
     * @return array<string, mixed>|null
     */
    public static function applyToPlan(?array $plan): ?array
    {
        if ($plan === null || !empty($plan['deload'])) {
            return $plan;
        }

        $count = max(1, (int) ceil(count($plan['sets']) / 2));
        $sets  = array_slice($plan['sets'], 0, $count);

        foreach ($sets as $i => $set) {
            $sets[$i]['weight_kg'] = self::reduce((float) $set['weight_kg']);
            $sets[$i]['amrap']     = false;
        }

        $plan['sets']       = $sets;
        $plan['sets_count'] = $count;
        $plan['weight_kg']  = self::reduce((float) $plan['weight_kg']);
        $plan['deload']     = true;
        $plan['text']       = 'Semana de descarga: ' . plural($count, 'serie', 'series')
            . ' de ' . format_number((float) $plan['weight_kg'], 1) . ' kg × ' . (int) $plan['reps']
            . ', sin llegar al fallo. El plan sigue donde estaba la semana que viene.';

        return $plan;
    }

    /** El 90 % de un peso, redondeado al disco y nunca por debajo de uno. */
    public static function reduce(float $weightKg): float
    {
        if ($weightKg <= 0) {
            return 0.0;
        }

        return max(
            StrengthCalculator::LOAD_STEP,
            StrengthCalculator::roundToPlate($weightKg * self::LOAD_FACTOR, StrengthCalculator::LOAD_STEP)
        );
    }

    /** Lunes de la semana de una fecha (Y-m-d). */
    public static function mondayOf(string $date): string
    {
        $ts = strtotime($date);

        return date('Y-m-d', strtotime('-' . ((int) date('N', $ts) - 1) . ' days', $ts));
    }

    // =================================================================
    // Con la base de datos
    // =================================================================

    /** La descarga en curso hoy, o null. */
    public static function active(int $userId): ?array
    {
        return Database::fetch(
            "SELECT * FROM deload_weeks
              WHERE user_id = ? AND status = 'active' AND ? BETWEEN starts_on AND ends_on
              ORDER BY id DESC LIMIT 1",
            [$userId, today()]
        );
    }

    /** ¿Está hoy en semana de descarga? */
    public static function isActive(int $userId): bool
    {
        return self::active($userId) !== null;
    }

    /**
     * Cómo está la persona: en descarga, con una propuesta o nada.
     *
     * @return array{state:string, active:array<string, mixed>|null, days_left:int,
     *               weeks:int, reason:string}
     */
    public static function status(int $userId): array
    {
        $active = self::active($userId);

        if ($active !== null) {
            $daysLeft = (int) ((strtotime((string) $active['ends_on']) - strtotime(today())) / 86400) + 1;

            return ['state' => 'active', 'active' => $active, 'days_left' => max(1, $daysLeft), 'weeks' => 0, 'reason' => ''];
        }

        $none = ['state' => 'none', 'active' => null, 'days_left' => 0, 'weeks' => 0, 'reason' => ''];

        // Un «ahora no» reciente esconde la propuesta.
        $snoozed = (int) Database::value(
            "SELECT COUNT(*) FROM deload_weeks
              WHERE user_id = ? AND status = 'skipped' AND ends_on >= ?",
            [$userId, today()]
        ) > 0;

        if ($snoozed) {
            return $none;
        }

        // Solo cuentan las semanas posteriores a la última descarga.
        $lastEnd = Database::value(
            "SELECT MAX(ends_on) FROM deload_weeks WHERE user_id = ? AND status = 'active'",
            [$userId]
        );
        $since = $lastEnd !== null && $lastEnd !== false
            ? date('Y-m-d', strtotime((string) $lastEnd . ' +1 day'))
            : date('Y-m-d', strtotime('-1 year'));

        $rows = Database::fetchAll(
            "SELECT session_date FROM workout_sessions
              WHERE user_id = ? AND is_demo = 0 AND kind = 'strength'
                AND finished_at IS NOT NULL AND session_date >= ?",
            [$userId, $since]
        );

        $perWeek = [];
        foreach ($rows as $row) {
            $monday           = self::mondayOf((string) $row['session_date']);
            $perWeek[$monday] = ($perWeek[$monday] ?? 0) + 1;
        }

        // Si la última descarga terminó a mitad de semana, esa semana no
        // puede contar como «semana dura»: se descarta.
        if ($lastEnd !== null && $lastEnd !== false) {
            unset($perWeek[self::mondayOf((string) $lastEnd)]);
        }

        $avgRpe = Database::value(
            "SELECT AVG(ws.rpe) FROM workout_sets ws
              INNER JOIN workout_sessions s ON s.id = ws.session_id
              WHERE s.user_id = ? AND s.is_demo = 0 AND ws.is_warmup = 0
                AND ws.rpe IS NOT NULL AND s.session_date >= ?",
            [$userId, date('Y-m-d', strtotime('-14 days'))]
        );

        $eval = self::evaluate(
            self::weeksInARow($perWeek, today()),
            $avgRpe === null || $avgRpe === false ? null : (float) $avgRpe
        );

        if (!$eval['suggest']) {
            return $none;
        }

        return ['state' => 'suggest', 'active' => null, 'days_left' => 0, 'weeks' => $eval['weeks'], 'reason' => $eval['reason']];
    }

    /** Empieza hoy una semana de descarga. */
    public static function start(int $userId): void
    {
        if (self::isActive($userId)) {
            return;
        }

        Database::insert('deload_weeks', [
            'user_id'   => $userId,
            'starts_on' => today(),
            'ends_on'   => date('Y-m-d', strtotime(today() . ' +' . (self::LENGTH_DAYS - 1) . ' days')),
            'status'    => 'active',
        ]);
    }

    /** «Ahora no»: esconde la propuesta una semana. */
    public static function snooze(int $userId): void
    {
        Database::insert('deload_weeks', [
            'user_id'   => $userId,
            'starts_on' => today(),
            'ends_on'   => date('Y-m-d', strtotime(today() . ' +' . (self::LENGTH_DAYS - 1) . ' days')),
            'status'    => 'skipped',
        ]);
    }

    /**
     * Termina la descarga en curso. Cuenta como hecha (reinicia la cuenta
     * de semanas): quien la corta antes ya ha bajado el ritmo. Termina
     * AYER, porque los días se cuentan enteros y hoy ya se vuelve al plan.
     */
    public static function finish(int $userId): void
    {
        $active = self::active($userId);

        if ($active === null) {
            return;
        }

        // Empezada y terminada el mismo día: casi seguro un toque sin
        // querer. No queda como descarga hecha.
        if ((string) $active['starts_on'] === today()) {
            Database::delete('deload_weeks', ['id' => (int) $active['id']]);

            return;
        }

        Database::update(
            'deload_weeks',
            ['ends_on' => date('Y-m-d', strtotime(today() . ' -1 day'))],
            ['id' => (int) $active['id']]
        );
    }
}
