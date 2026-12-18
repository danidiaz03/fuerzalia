<?php
/**
 * Ayudas de presentación de las pantallas del gimnasio (rediseño «Patio»).
 * Se cargan con require_once desde las vistas que las usan.
 */

declare(strict_types=1);

if (!function_exists('gy_when')) {
    /**
     * Cuándo fue algo, dicho como lo diría una persona: «Hoy», «Ayer»,
     * el día de la semana si fue esta última semana y la fecha si no.
     */
    function gy_when(?string $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $day  = substr($date, 0, 10);
        $diff = (int) round((strtotime(today()) - strtotime($day)) / 86400);

        if ($diff === 0) {
            return 'Hoy';
        }
        if ($diff === 1) {
            return 'Ayer';
        }
        if ($diff > 1 && $diff < 7) {
            $names = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

            return $names[(int) date('N', (int) strtotime($day))];
        }

        return format_date($day, 'd/m');
    }
}

if (!function_exists('gy_week_pattern')) {
    /**
     * Días de la semana (0 = lunes) en los que cae una rutina de N días,
     * para pintar la tira L M X J V S D de la biblioteca.
     *
     * @return array<int, int>
     */
    function gy_week_pattern(int $days): array
    {
        return match (true) {
            $days <= 1 => [0],
            $days === 2 => [0, 3],
            $days === 3 => [0, 2, 4],
            $days === 4 => [0, 1, 3, 4],
            $days === 5 => [0, 1, 2, 3, 4],
            $days === 6 => [0, 1, 2, 3, 4, 5],
            default => [0, 1, 2, 3, 4, 5, 6],
        };
    }
}

if (!function_exists('gy_week_strip')) {
    /** La tira L M X J V S D con los días de entreno marcados. */
    function gy_week_strip(int $days): string
    {
        $on   = gy_week_pattern($days);
        $html = '<span class="gy-week" aria-label="' . e(plural($days, 'día', 'días') . ' por semana') . '" role="img">';

        foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $i => $letter) {
            $html .= '<span class="gy-week__d' . (in_array($i, $on, true) ? ' is-on' : '') . '" aria-hidden="true">' . $letter . '</span>';
        }

        return $html . '</span>';
    }
}
