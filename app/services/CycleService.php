<?php
/**
 * Fuerzalia - Fase del ciclo menstrual, estimada a partir de las reglas
 * que la persona haya anotado.
 *
 * Es una ESTIMACIÓN de calendario, no un diagnóstico: se calcula la
 * duración media de los últimos ciclos (los días entre el inicio de una
 * regla y el de la siguiente) y se cuenta desde el último inicio.
 *
 *   - Menstrual:  los días de la regla.
 *   - Folicular:  desde que termina hasta unos días antes de ovular.
 *   - Ovulatoria: la ventana de la ovulación (unos 14 días ANTES de la
 *                 siguiente regla, que es la parte estable del ciclo).
 *   - Lútea:      desde la ovulación hasta la siguiente regla.
 *
 * El tono de los textos es deliberadamente tranquilo: la fase lútea no es
 * una excusa ni una tragedia, solo un contexto que explica por qué un día
 * la barra pesa más o la báscula sube un kilo. Nada de dramatizar.
 */

declare(strict_types=1);

final class CycleService
{
    /** Duración de ciclo que se asume cuando aún no hay dos reglas anotadas. */
    public const DEFAULT_CYCLE_DAYS = 28;

    /** Duraciones de ciclo que se consideran razonables para estimar. */
    public const MIN_CYCLE_DAYS = 21;
    public const MAX_CYCLE_DAYS = 35;

    /** Días de regla que se asumen si no se anotó cuándo terminó. */
    private const DEFAULT_PERIOD_DAYS = 5;

    /** Días que dura la fase lútea (la parte estable de todo ciclo). */
    private const LUTEAL_DAYS = 14;

    /** Medio ancho de la ventana de ovulación, en días. */
    private const OVULATION_WINDOW = 2;

    /** Fases y su etiqueta. */
    public const PHASES = [
        'menstrual'  => 'Fase menstrual',
        'follicular' => 'Fase folicular',
        'ovulatory'  => 'Fase ovulatoria',
        'luteal'     => 'Fase lútea',
    ];

    /**
     * Estima la fase de un día a partir de las reglas anotadas.
     *
     * @param string $onDate  día que se quiere estimar, 'Y-m-d'
     * @param array<int, array<string, mixed>> $periods filas de cycle_logs
     *        con period_start (y period_end opcional), en cualquier orden
     *
     * @return array{phase:string|null, label:string, day:int|null,
     *               cycle_length:int, note:string, tip:string,
     *               next_period:string|null}|null
     *         null si no hay ninguna regla anotada o la última es futura
     */
    public static function estimate(string $onDate, array $periods): ?array
    {
        $starts = [];

        foreach ($periods as $period) {
            $start = (string) ($period['period_start'] ?? '');

            if ($start !== '' && $start <= $onDate) {
                $starts[$start] = $period;
            }
        }

        if ($starts === []) {
            return null;
        }

        krsort($starts);

        $lastStart  = array_key_first($starts);
        $lastPeriod = $starts[$lastStart];

        $cycleLength = self::averageCycleLength(array_keys($starts));

        $day = self::daysBetween((string) $lastStart, $onDate) + 1; // El primer día de regla es el día 1.

        // Si hace más de un ciclo y medio que no se anota nada, no se
        // inventa una fase: sería adivinar.
        if ($day > (int) round($cycleLength * 1.5)) {
            return [
                'phase'        => null,
                'label'        => 'Sin estimación',
                'day'          => $day,
                'cycle_length' => $cycleLength,
                'note'         => 'Hace ' . plural($day, 'día', 'días') . ' de la última regla anotada, más de lo que dura tu ciclo: anota la siguiente y vuelvo a estimar.',
                'tip'          => '',
                'next_period'  => null,
            ];
        }

        $periodDays = self::periodLength($lastPeriod);
        $ovulation  = max(1, $cycleLength - self::LUTEAL_DAYS);

        $phase = match (true) {
            $day <= $periodDays                                  => 'menstrual',
            $day < $ovulation - self::OVULATION_WINDOW           => 'follicular',
            $day <= $ovulation + self::OVULATION_WINDOW          => 'ovulatory',
            default                                              => 'luteal',
        };

        return [
            'phase'        => $phase,
            'label'        => self::PHASES[$phase],
            'day'          => $day,
            'cycle_length' => $cycleLength,
            'note'         => self::note($phase),
            'tip'          => self::tip($phase),
            'next_period'  => date('Y-m-d', strtotime((string) $lastStart . ' +' . $cycleLength . ' days')),
        ];
    }

    /**
     * Duración media del ciclo a partir de los inicios de regla
     * anotados. Se usan como mucho los seis últimos ciclos y se descartan
     * los intervalos imposibles (un despiste al anotar no debe torcer la
     * media).
     *
     * @param array<int, string> $starts fechas 'Y-m-d', de la más reciente a la más antigua
     */
    public static function averageCycleLength(array $starts): int
    {
        $starts = array_values($starts);
        rsort($starts);

        $gaps = [];

        for ($i = 0; $i < count($starts) - 1 && count($gaps) < 6; $i++) {
            $gap = self::daysBetween($starts[$i + 1], $starts[$i]);

            if ($gap >= self::MIN_CYCLE_DAYS && $gap <= self::MAX_CYCLE_DAYS) {
                $gaps[] = $gap;
            }
        }

        if ($gaps === []) {
            return self::DEFAULT_CYCLE_DAYS;
        }

        return (int) round(array_sum($gaps) / count($gaps));
    }

    /** Días que duró esa regla (los anotados, o cinco por defecto). */
    private static function periodLength(array $period): int
    {
        $start = (string) ($period['period_start'] ?? '');
        $end   = $period['period_end'] ?? null;

        if ($start === '' || $end === null || (string) $end === '') {
            return self::DEFAULT_PERIOD_DAYS;
        }

        $days = self::daysBetween($start, (string) $end) + 1;

        return ($days >= 1 && $days <= 12) ? $days : self::DEFAULT_PERIOD_DAYS;
    }

    /** Días enteros entre dos fechas 'Y-m-d'. */
    private static function daysBetween(string $from, string $to): int
    {
        $a = strtotime($from . ' 00:00:00');
        $b = strtotime($to . ' 00:00:00');

        if ($a === false || $b === false) {
            return 0;
        }

        return (int) round(($b - $a) / 86400);
    }

    /** Qué suele pasar en esa fase, dicho sin dramatizar. */
    private static function note(string $phase): string
    {
        return match ($phase) {
            'menstrual'  => 'Los primeros días puedes notar menos energía. Si te apetece entrenar, entrena; si no, mover el cuerpo suave también cuenta.',
            'follicular' => 'Suele ser la fase en la que mejor se responde al entrenamiento de fuerza. Buen momento para intentar subir pesos.',
            'ovulatory'  => 'Fuerza en su punto alto. Ojo solo con la técnica: hay quien nota las articulaciones algo más laxas.',
            'luteal'     => 'Es normal notar menos fuerza y más retención de agua: el peso de la báscula puede subir 1-2 kg y no es grasa. Mira la tendencia, no el número de un día.',
            default      => '',
        };
    }

    /** Qué hacer con esa información, en una línea. */
    private static function tip(string $phase): string
    {
        return match ($phase) {
            'menstrual'  => 'Si hoy no sale, repite el peso de la última vez y ya está.',
            'follicular' => 'Si la primera serie sale sobrada, sube el peso.',
            'ovulatory'  => 'Buen día para un intento de récord, sin perder la técnica.',
            'luteal'     => 'Si el peso de hoy se te atraganta, repite carga: no es un retroceso.',
            default      => '',
        };
    }

    /**
     * ¿Debe el aviso de tendencia de peso tener en cuenta la fase? En la
     * lútea una subida de un kilo o dos es casi siempre agua, así que la
     * alerta de «estás subiendo de peso» se matiza en vez de asustar.
     */
    public static function affectsWeightTrend(?array $estimate): bool
    {
        return $estimate !== null && ($estimate['phase'] ?? null) === 'luteal';
    }

    /** Coletilla para el aviso de peso cuando toca fase lútea. */
    public static function weightTrendNote(): string
    {
        return 'Estás en fase lútea: parte de esa subida es retención de agua y se va sola. '
            . 'Compara mejor con el mismo momento del ciclo anterior.';
    }
}
