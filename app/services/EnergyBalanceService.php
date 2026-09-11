<?php
/**
 * Fuerzalia - Tu gasto real, medido con tus propios datos.
 *
 * La cifra teórica (Mifflin-St Jeor por el factor de actividad) es una
 * media de población: acierta el gasto de una persona concreta con un
 * error habitual de 200-300 kcal, porque no sabe cuánto te mueves de
 * verdad fuera del gimnasio, cuánta masa muscular tienes ni cómo
 * responde tu metabolismo. Lo que sí lo sabe es la báscula.
 *
 * La idea es un balance de energía de toda la vida:
 *
 *     gasto real = calorías medias comidas - (Δpeso kg × 7700 / días)
 *
 * 7700 kcal es lo que aporta (o cuesta) aproximadamente un kilo de peso
 * corporal. Si comes 2.400 kcal de media y en 28 días has bajado 1 kg,
 * ese kilo son 7700 kcal repartidas en 28 días = 275 kcal/día que te
 * faltaban: tu gasto real ronda las 2.675 kcal.
 *
 * Condiciones para dar una cifra (si no, no se enseña nada):
 *   - al menos 21 días con comidas registradas en las últimas 4 semanas
 *   - al menos dos pesajes separados por 21 días o más en esa ventana
 *
 * Aun así es una estimación: el peso se mueve por agua, sal, glucógeno y
 * lo que haya en el intestino. Por eso los dos pesajes de los extremos se
 * suavizan con la media de los tres más cercanos y por eso la tarjeta
 * enseña siempre la confianza.
 */

declare(strict_types=1);

final class EnergyBalanceService
{
    /** Días que mira hacia atrás. */
    public const WINDOW_DAYS = 28;

    /** Días con comidas registrados que hacen falta como mínimo. */
    public const MIN_MEAL_DAYS = 21;

    /** Días que deben separar el primer pesaje del último. */
    public const MIN_WEIGHT_SPAN = 21;

    /** Calorías que equivalen a un kilo de peso corporal. */
    public const KCAL_PER_KG = 7700;

    /** Frase de una línea sobre por qué el teórico casi nunca acierta. */
    public const WHY_TEXT = 'La cifra teórica sale de una fórmula de población y no sabe cuánto te mueves '
        . 'fuera del gimnasio ni cómo es tu metabolismo, así que suele fallar por 200 o 300 kcal; '
        . 'esta se mide con lo que tú comes y lo que marca tu báscula.';

    /**
     * Estima el gasto real de un usuario.
     *
     * @return array{
     *     ok: bool,
     *     reason: string|null,
     *     meal_days: int,
     *     span_days: int,
     *     avg_kcal: int,
     *     weight_change: float,
     *     real_tdee: int,
     *     theoretical_tdee: int,
     *     difference: int,
     *     confidence: string,
     *     confidence_label: string,
     *     suggested_target: int|null,
     *     current_target: int
     * }
     */
    public static function estimate(int $userId): array
    {
        $profile = UserProfile::forUser($userId);

        $empty = [
            'ok'               => false,
            'reason'           => null,
            'meal_days'        => 0,
            'span_days'        => 0,
            'avg_kcal'         => 0,
            'weight_change'    => 0.0,
            'real_tdee'        => 0,
            'theoretical_tdee' => (int) ($profile['tdee_kcal'] ?? 0),
            'difference'       => 0,
            'confidence'       => 'none',
            'confidence_label' => 'Sin datos suficientes',
            'suggested_target' => null,
            'current_target'   => (int) ($profile['target_kcal'] ?? 0),
        ];

        // --- Comidas: un día cuenta si tiene algo apuntado con calorías.
        $meals = Database::fetch(
            'SELECT COUNT(*) AS dias, AVG(kcal) AS media FROM (
                 SELECT entry_date, SUM(kcal) AS kcal
                   FROM meal_entries
                  WHERE user_id = ? AND entry_date >= (CURDATE() - INTERVAL ' . self::WINDOW_DAYS . ' DAY)
                    AND entry_date <= CURDATE()
                  GROUP BY entry_date
                 HAVING SUM(kcal) > 0
             ) AS dias_con_comida',
            [$userId]
        ) ?? [];

        $mealDays = (int) ($meals['dias'] ?? 0);
        $avgKcal  = (int) round((float) ($meals['media'] ?? 0));

        $empty['meal_days'] = $mealDays;
        $empty['avg_kcal']  = $avgKcal;

        if ($mealDays < self::MIN_MEAL_DAYS) {
            $empty['reason'] = sprintf(
                'Necesito al menos %d días con comidas apuntadas en las últimas 4 semanas y llevas %d.',
                self::MIN_MEAL_DAYS,
                $mealDays
            );

            return $empty;
        }

        // --- Peso: los extremos de la ventana, suavizados.
        $weights = Database::fetchAll(
            'SELECT measured_on, weight_kg FROM body_weights
              WHERE user_id = ? AND measured_on >= (CURDATE() - INTERVAL ' . self::WINDOW_DAYS . ' DAY)
                AND measured_on <= CURDATE()
              ORDER BY measured_on ASC',
            [$userId]
        );

        if (count($weights) < 2) {
            $empty['reason'] = 'Necesito al menos dos pesajes en las últimas 4 semanas.';

            return $empty;
        }

        $first = (string) $weights[0]['measured_on'];
        $last  = (string) $weights[count($weights) - 1]['measured_on'];
        $span  = (int) round((strtotime($last) - strtotime($first)) / 86400);

        $empty['span_days'] = $span;

        if ($span < self::MIN_WEIGHT_SPAN) {
            $empty['reason'] = sprintf(
                'Entre tu primer y tu último pesaje de este mes hay %s: hacen falta al menos %d días para que el cálculo signifique algo.',
                plural($span, 'día', 'días'),
                self::MIN_WEIGHT_SPAN
            );

            return $empty;
        }

        // Media de los tres pesajes de cada extremo: el peso de un día
        // suelto se mueve medio kilo por el agua y la sal de la víspera.
        $startKg = self::averageOf(array_slice($weights, 0, 3));
        $endKg   = self::averageOf(array_slice($weights, -3));
        $change  = round($endKg - $startKg, 2);

        $realTdee = (int) round($avgKcal - (($change * self::KCAL_PER_KG) / $span));

        // Un resultado absurdo (por un pesaje mal tecleado o por días sin
        // apuntar la mitad de lo que se comió) no se enseña.
        if ($realTdee < 1000 || $realTdee > 6000) {
            $empty['reason'] = 'Los números no cuadran: revisa que no haya un peso mal anotado o días a medio apuntar.';

            return $empty;
        }

        $confidence = match (true) {
            $mealDays >= 26 && $span >= 26 => 'alta',
            $mealDays >= 24               => 'media',
            default                       => 'baja',
        };

        $goal = (string) ($profile['goal'] ?? 'maintain');
        $bmr  = (int) ($profile['tmb_kcal'] ?? 0);

        // La cifra teórica se vuelve a calcular con la fórmula, no se lee
        // de tdee_kcal: si el usuario ya pulsó «Ajustar mi objetivo», esa
        // columna guarda el gasto REAL y la comparación no diría nada.
        $theoretical = $bmr > 0
            ? NutritionCalculator::tdee($bmr, (string) ($profile['activity_level'] ?? 'moderate'))
            : 0;

        return [
            'ok'               => true,
            'reason'           => null,
            'meal_days'        => $mealDays,
            'span_days'        => $span,
            'avg_kcal'         => $avgKcal,
            'weight_change'    => $change,
            'real_tdee'        => $realTdee,
            'theoretical_tdee' => $theoretical,
            'difference'       => $theoretical > 0 ? $realTdee - $theoretical : 0,
            'confidence'       => $confidence,
            'confidence_label' => self::confidenceLabel($confidence),
            'suggested_target' => NutritionCalculator::targetCalories($realTdee, $goal, max(800, $bmr)),
            'current_target'   => (int) ($profile['target_kcal'] ?? 0),
        ];
    }

    /**
     * Guarda el gasto real como base de los cálculos y recalcula los
     * objetivos. Es lo que hace el botón «Ajustar mi objetivo».
     *
     * @return array<string, int>|null los valores recalculados, o null
     */
    public static function applyTo(int $userId, int $realTdee): ?array
    {
        UserProfile::saveFor($userId, [
            'real_tdee_kcal' => max(1000, min(6000, $realTdee)),
            'use_real_tdee'  => 1,
            // Si tenía los macros a mano, el ajuste no serviría de nada:
            // volvemos al cálculo automático, que es lo que ha pedido.
            'macros_manual'  => 0,
        ]);

        return UserProfile::recalculate($userId);
    }

    /** Vuelve a la cifra teórica. */
    public static function revert(int $userId): void
    {
        UserProfile::saveFor($userId, ['use_real_tdee' => 0]);
        UserProfile::recalculate($userId);
    }

    /** Etiqueta en español de la confianza. */
    public static function confidenceLabel(string $confidence): string
    {
        return match ($confidence) {
            'alta'  => 'Confianza alta',
            'media' => 'Confianza media',
            'baja'  => 'Confianza justa',
            default => 'Sin datos suficientes',
        };
    }

    /**
     * Explicación de la confianza, para el texto pequeño de la tarjeta.
     */
    public static function confidenceHint(string $confidence, int $mealDays, int $spanDays): string
    {
        $base = sprintf(
            '%s con comidas apuntadas y %s entre el primer y el último pesaje.',
            plural($mealDays, 'día', 'días'),
            plural($spanDays, 'día', 'días')
        );

        return match ($confidence) {
            'alta'  => $base . ' Casi no falta nada: la cifra es de fiar.',
            'media' => $base . ' Sigue apuntando y en unos días será más exacta.',
            default => $base . ' Con tan pocos datos, tómatela como una primera aproximación.',
        };
    }

    /**
     * Media de peso de unas filas de body_weights.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private static function averageOf(array $rows): float
    {
        if ($rows === []) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($rows as $row) {
            $sum += (float) $row['weight_kg'];
        }

        return $sum / count($rows);
    }
}
