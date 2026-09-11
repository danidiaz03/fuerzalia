<?php
/**
 * Fuerzalia - Avisos suaves sobre micronutrientes.
 *
 * Mira los totales del día (fibra, azúcares, sal y grasa saturada) y
 * devuelve, como mucho, un par de frases tranquilas del estilo «hoy
 * llevas bastante sal». Nunca regaña ni diagnostica: esto NO es consejo
 * médico ni nutricional, solo una referencia general.
 *
 * Los umbrales son los de las recomendaciones públicas de la OMS y la
 * EFSA para una persona adulta sana:
 *
 *   Sal              menos de 5 g al día            (OMS, 2023)
 *   Azúcares libres  menos de 50 g al día           (OMS, ~10 % de 2000 kcal)
 *   Fibra            al menos 25 g al día           (EFSA, adultos)
 *   Grasa saturada   menos del 10 % de las calorías (OMS/EFSA)
 *
 * Son cifras para el día ENTERO, así que los avisos «te falta» (fibra)
 * solo aparecen cuando el día ya está acabando o es un día pasado: a
 * media mañana no tiene ningún sentido decir que falta fibra.
 */

declare(strict_types=1);

final class NutrientAdvice
{
    /** Umbrales del día completo, en gramos (y en % de kcal la saturada). */
    public const THRESHOLDS = [
        'salt_g'          => 5.0,
        'sugar_g'         => 50.0,
        'fiber_g'         => 25.0,
        'saturated_pct'   => 10.0,
    ];

    /** A partir de esta hora se considera que el día ya está hecho. */
    private const END_OF_DAY_HOUR = 20;

    /**
     * Avisos para los totales de un día.
     *
     * @param array<string, float|int> $totals salida de MealEntry::dayTotals()
     * @param bool $isToday false en un día pasado: entonces el día está cerrado
     * @return array<int, array{text:string, tone:string}>
     */
    public static function forDay(array $totals, bool $isToday = true): array
    {
        if ((int) ($totals['entries'] ?? 0) === 0) {
            return [];
        }

        $dayIsOver = !$isToday || (int) date('G') >= self::END_OF_DAY_HOUR;
        $notes     = [];

        // En un día pasado no se puede decir «hoy»: se cambia el arranque
        // de cada frase y se deja el resto igual.
        $llevas = $isToday ? 'Hoy llevas' : 'Ese día llevabas';

        $salt = (float) ($totals['salt_g'] ?? 0);

        if ($salt > self::THRESHOLDS['salt_g']) {
            $notes[] = [
                'text' => $llevas . ' bastante sal: ' . format_number($salt, 1)
                    . ' g, y la referencia de la OMS para todo el día son 5 g.',
                'tone' => 'over',
            ];
        }

        $sugar = (float) ($totals['sugar_g'] ?? 0);

        if ($sugar > self::THRESHOLDS['sugar_g']) {
            $notes[] = [
                'text' => $llevas . ' bastante azúcar: ' . format_number($sugar, 0)
                    . ' g, por encima de los 50 g que la OMS toma como referencia diaria.',
                'tone' => 'over',
            ];
        }

        $saturatedPct = self::saturatedPercent($totals);

        if ($saturatedPct !== null && $saturatedPct > self::THRESHOLDS['saturated_pct']) {
            $notes[] = [
                'text' => 'La grasa saturada ' . ($isToday ? 'va' : 'iba') . ' por el ' . format_number($saturatedPct, 0)
                    . ' % de las calorías del día; lo habitual es recomendar menos del 10 %.',
                'tone' => 'over',
            ];
        }

        $fiber = (float) ($totals['fiber_g'] ?? 0);

        if ($dayIsOver && $fiber < self::THRESHOLDS['fiber_g']) {
            $notes[] = [
                'text' => ($isToday ? 'Hoy te has quedado en ' : 'Ese día te quedaste en ') . format_number($fiber, 0)
                    . ' g de fibra. La referencia para el día son 25 g: fruta, legumbres o integrales suman rápido.',
                'tone' => 'under',
            ];
        }

        return $notes;
    }

    /**
     * Qué porcentaje de las calorías del día viene de grasa saturada.
     * Null si no hay calorías registradas (no se puede calcular).
     *
     * @param array<string, float|int> $totals
     */
    public static function saturatedPercent(array $totals): ?float
    {
        $kcal = (float) ($totals['kcal'] ?? 0);

        if ($kcal <= 0) {
            return null;
        }

        // 1 g de grasa aporta 9 kcal.
        return round((((float) ($totals['saturated_fat_g'] ?? 0)) * 9 / $kcal) * 100, 1);
    }

    /**
     * Cuántas entradas del día no traían ningún micronutriente, para
     * poder decir con honestidad que la suma se queda corta.
     *
     * @param array<string, float|int> $totals
     */
    public static function missingCount(array $totals): int
    {
        $missing = [];

        foreach (array_keys(MealEntry::MICRONUTRIENTS) as $field) {
            $missing[] = (int) ($totals[$field . '_missing'] ?? 0);
        }

        return $missing === [] ? 0 : max($missing);
    }
}
