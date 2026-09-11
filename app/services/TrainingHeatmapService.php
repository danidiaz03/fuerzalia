<?php
/**
 * Fuerzalia - Mapa de calor anual de días entrenados.
 *
 * El cuadrito por día de toda la vida: 53 columnas (una semana cada una,
 * de lunes a domingo) y un color más intenso cuantas más series hiciste
 * ese día. De un vistazo se ven los meses buenos y los parones, que es
 * información que ninguna gráfica de líneas da igual de rápido.
 *
 * Se dibuja como SVG generado aquí, sin librería ninguna: son unos 370
 * rectángulos, pesa unos pocos kB y funciona sin JavaScript. Los colores
 * salen de variables CSS (--heat-1 … --heat-4), así que el modo oscuro
 * lo cambia solo. El texto del tooltip va en <title>, que es lo que
 * enseña el navegador al pasar el ratón y lo que lee un lector de
 * pantalla.
 */

declare(strict_types=1);

final class TrainingHeatmapService
{
    /** Semanas que se pintan. */
    public const WEEKS = 53;

    /** Lado del cuadrito y separación, en unidades del SVG. */
    private const CELL = 11;
    private const GAP  = 3;

    /** Margen izquierdo (iniciales de los días) y superior (meses). */
    private const PAD_LEFT = 22;
    private const PAD_TOP  = 16;

    /**
     * Series a partir de las cuales sube cada nivel de color.
     * Una sesión normal ronda las 15-20 series, así que con estos cortes
     * se ven los cuatro tonos y no siempre el mismo.
     */
    private const LEVELS = [1, 8, 16, 24];

    /**
     * Todo lo que necesita la vista: el SVG, las rachas y el total.
     *
     * @return array{svg:string, current_streak:int, best_streak:int,
     *               trained_days:int, total_sets:int, from:string, to:string}
     */
    public static function build(int $userId): array
    {
        $days = self::setsByDay($userId);

        // La cuadrícula termina el domingo de esta semana y empieza el
        // lunes de 52 semanas antes: así las columnas salen cuadradas.
        $to   = self::sundayOfWeek(today());
        $from = date('Y-m-d', strtotime($to . ' -' . (self::WEEKS * 7 - 1) . ' days'));

        $streaks = self::streaks($days);

        return [
            'svg'            => self::svg($days, $from, $to),
            'current_streak' => $streaks['current'],
            'best_streak'    => $streaks['best'],
            'trained_days'   => count($days),
            'total_sets'     => array_sum($days),
            'from'           => $from,
            'to'             => $to,
        ];
    }

    /**
     * Series registradas por día en el último año.
     * Un entreno sin series cuenta igual como día entrenado (con 0).
     *
     * @return array<string, int> 'AAAA-MM-DD' => series
     */
    private static function setsByDay(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT s.session_date AS day, COUNT(ws.id) AS series
               FROM workout_sessions s
               LEFT JOIN workout_sets ws ON ws.session_id = s.id
              WHERE s.user_id = ?
                AND s.session_date >= (CURDATE() - INTERVAL 400 DAY)
              GROUP BY s.session_date',
            [$userId]
        );

        $days = [];
        foreach ($rows as $row) {
            $days[(string) $row['day']] = (int) $row['series'];
        }

        return $days;
    }

    /**
     * Racha actual y mejor racha de días seguidos entrenando.
     *
     * La actual admite que hoy todavía no hayas entrenado: mientras ayer
     * sí, la racha sigue viva (si no, a media mañana parecería rota).
     *
     * @param array<string, int> $days
     * @return array{current:int, best:int}
     */
    private static function streaks(array $days): array
    {
        if ($days === []) {
            return ['current' => 0, 'best' => 0];
        }

        $dates = array_keys($days);
        sort($dates);

        $best     = 1;
        $run      = 1;
        $previous = null;

        foreach ($dates as $date) {
            if ($previous !== null) {
                $diff = (int) round((strtotime($date) - strtotime($previous)) / 86400);
                $run  = $diff === 1 ? $run + 1 : 1;
            }

            $best     = max($best, $run);
            $previous = $date;
        }

        // Racha actual: se cuenta hacia atrás desde hoy (o desde ayer).
        $cursor = isset($days[today()]) ? today() : date('Y-m-d', strtotime('-1 day'));

        $current = 0;
        while (isset($days[$cursor]) && $current < 400) {
            $current++;
            $cursor = date('Y-m-d', strtotime($cursor . ' -1 day'));
        }

        return ['current' => $current, 'best' => $best];
    }

    /** Nivel de color (0-4) según las series de ese día. */
    private static function level(?int $sets): int
    {
        if ($sets === null) {
            return 0;
        }

        $level = 1;
        foreach (self::LEVELS as $index => $threshold) {
            if ($sets >= $threshold) {
                $level = $index + 1;
            }
        }

        return $level;
    }

    /** Domingo de la semana (lunes a domingo) en la que cae una fecha. */
    private static function sundayOfWeek(string $date): string
    {
        // 'N' devuelve 1 para lunes y 7 para domingo.
        $weekday = (int) date('N', (int) strtotime($date));

        return date('Y-m-d', strtotime($date . ' +' . (7 - $weekday) . ' days'));
    }

    /**
     * El SVG con la cuadrícula completa.
     *
     * @param array<string, int> $days
     */
    private static function svg(array $days, string $from, string $to): string
    {
        $step   = self::CELL + self::GAP;
        $width  = self::PAD_LEFT + (self::WEEKS * $step);
        $height = self::PAD_TOP + (7 * $step);

        $months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun',
                   'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

        $parts = [];

        // Iniciales de lunes, miércoles y viernes, como en el original.
        foreach ([0 => 'L', 2 => 'X', 4 => 'V'] as $row => $initial) {
            $parts[] = sprintf(
                '<text class="heatmap__axis" x="0" y="%d">%s</text>',
                self::PAD_TOP + ($row * $step) + self::CELL - 1,
                $initial
            );
        }

        $cursor    = $from;
        $lastMonth = '';

        for ($week = 0; $week < self::WEEKS; $week++) {
            for ($row = 0; $row < 7; $row++) {
                if ($cursor > $to) {
                    break 2;
                }

                $x = self::PAD_LEFT + ($week * $step);
                $y = self::PAD_TOP + ($row * $step);

                // La etiqueta del mes se pinta en la primera columna de
                // cada mes nuevo, una sola vez.
                if ($row === 0) {
                    $month = substr($cursor, 0, 7);

                    if ($month !== $lastMonth) {
                        $lastMonth = $month;
                        $parts[]   = sprintf(
                            '<text class="heatmap__axis" x="%d" y="10">%s</text>',
                            $x,
                            e($months[(int) substr($cursor, 5, 2)] ?? '')
                        );
                    }
                }

                $sets  = $days[$cursor] ?? null;
                $level = self::level($sets);

                $title = $sets === null
                    ? format_date($cursor) . ': sin entreno'
                    : format_date($cursor) . ': ' . plural($sets, 'serie', 'series');

                $parts[] = sprintf(
                    '<rect class="heatmap__cell heatmap__cell--%d" x="%d" y="%d" width="%d" height="%d" rx="2"><title>%s</title></rect>',
                    $level,
                    $x,
                    $y,
                    self::CELL,
                    self::CELL,
                    e($title)
                );

                $cursor = date('Y-m-d', strtotime($cursor . ' +1 day'));
            }
        }

        return sprintf(
            '<svg class="heatmap__svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" '
                . 'aria-label="Mapa de los días entrenados del último año">%s</svg>',
            $width,
            $height,
            $width,
            $height,
            implode('', $parts)
        );
    }

    /**
     * Leyenda «menos … más» con los cuatro niveles, para pintarla bajo
     * el mapa con los mismos colores.
     */
    public static function legend(): string
    {
        $cells = '';

        for ($level = 0; $level <= 4; $level++) {
            $cells .= '<span class="heatmap__key heatmap__key--' . $level . '"></span>';
        }

        return $cells;
    }
}
