<?php
/**
 * Textos comunes de Metas (lista, detalle y nueva): el título en llano
 * («Sentadilla de 100 kg»), la fecha («antes del 31 de marzo») y el
 * número sin «,0» al final. Devuelve un array de funciones.
 */

$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

$num = static fn (float $v): string => format_number($v, fmod(round($v, 1), 1.0) === 0.0 ? 0 : 1);

$longDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};

$title = static function (array $goal) use ($num): string {
    $target = $num((float) $goal['target_value']);
    $exercise = (string) ($goal['exercise_name'] ?? '');

    return match ((string) $goal['kind']) {
        'weight'            => 'Pesar ' . $target . ' kg',
        'exercise_weight'   => ($exercise !== '' ? $exercise : 'Un ejercicio') . ' con ' . $target . ' kg',
        'e1rm'              => ($exercise !== '' ? $exercise : 'Récord') . ' de ' . $target . ' kg',
        'workouts_per_week' => $target . ' entrenos cada semana',
        'streak'            => 'Racha de ' . $target . ' días',
        'waist_cm'          => 'Cintura de ' . $target . ' cm',
        default             => GoalService::goalTitle($goal),
    };
};

$when = static function (array $goal) use ($longDate): string {
    if (empty($goal['target_date'])) {
        return 'sin fecha';
    }
    if ((string) $goal['kind'] === 'workouts_per_week' && !empty($goal['start_date'])) {
        $weeks = (int) round((strtotime((string) $goal['target_date']) - strtotime((string) $goal['start_date'])) / (7 * 86400));
        if ($weeks > 0) {
            return 'durante ' . $weeks . ' ' . ($weeks === 1 ? 'semana' : 'semanas') . ', hasta el ' . $longDate((string) $goal['target_date']);
        }
    }

    return 'antes del ' . $longDate((string) $goal['target_date']);
};

/** Frase de cómo vas: cuándo llegas a este ritmo. */
$tip = static function (array $goal, array $progress) use ($longDate): string {
    if ((string) $goal['kind'] === 'workouts_per_week' && ($progress['current'] ?? null) !== null) {
        return 'Esta semana llevas ' . format_number((float) $progress['current'], 0) . ' de ' . format_number((float) $goal['target_value'], 0) . '.';
    }
    if (($progress['percent'] ?? null) !== null && $progress['percent'] >= 100) {
        return 'Ya has llegado. Se marcará como cumplida en la próxima revisión.';
    }
    $projection = $progress['projection'] ?? null;
    if ($projection === null) {
        return 'Con un par de datos más te diremos cuándo llegas a este ritmo.';
    }
    $text = 'A tu ritmo, llegas hacia el ' . $longDate((string) $projection['date']);
    if (!empty($goal['target_date'])) {
        $diff = GoalService::diffDays($goal, $projection);
        if ($diff !== null && $diff > 0) {
            $text .= ', ' . plural($diff, 'día tarde', 'días tarde', 0);
        } elseif ($diff !== null && $diff < 0) {
            $text .= ', ' . plural(abs($diff), 'día antes', 'días antes', 0);
        } else {
            $text .= ', justo a tiempo';
        }
    }

    return $text . '.';
};

/** Unidad para leer: «entrenos/semana» se queda en «entrenos». */
$unit = static fn (array $goal): string => (string) $goal['unit'] === 'entrenos/semana' ? 'entrenos' : (string) $goal['unit'];

return ['unit' => $unit, 'num' => $num, 'longDate' => $longDate, 'title' => $title, 'when' => $when, 'tip' => $tip];
