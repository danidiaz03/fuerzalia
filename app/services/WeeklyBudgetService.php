<?php
/**
 * Fuerzalia - Objetivo semanal (día flexible).
 *
 * Comer siempre las mismas calorías todos los días es cómodo para el
 * cálculo, pero no para la vida: hay comidas familiares, cenas fuera y
 * domingos raros. Con esta opción el objetivo diario fijo se sustituye
 * por un presupuesto SEMANAL (objetivo × 7) que se reparte solo: si un
 * día te pasas, los siguientes bajan un poco; si te quedas corto, suben.
 *
 * Para que no salgan disparates, el objetivo de un día nunca se separa
 * más de un 25 % del objetivo base. Sin ese tope, una comilona el sábado
 * dejaría el domingo en 600 kcal, que no es un plan: es un castigo.
 *
 * La semana va de lunes a domingo, igual que el planificador.
 */

declare(strict_types=1);

final class WeeklyBudgetService
{
    /** Cuánto puede separarse el objetivo de un día del objetivo base. */
    public const MAX_SHIFT = 0.25;

    /** Días de la semana. */
    public const DAYS = 7;

    // =================================================================
    // Cálculo (lógica pura, sin base de datos)
    // =================================================================

    /**
     * Objetivo de calorías de hoy con el presupuesto semanal.
     *
     * @param int   $baseTarget     objetivo diario del perfil
     * @param float $consumedBefore kcal de los días YA cerrados de la semana
     * @param int   $daysElapsed    cuántos días de la semana ya se han cerrado (0-6)
     */
    public static function dayTarget(int $baseTarget, float $consumedBefore, int $daysElapsed): int
    {
        if ($baseTarget <= 0) {
            return 0;
        }

        $daysElapsed = max(0, min(self::DAYS - 1, $daysElapsed));
        $daysLeft    = self::DAYS - $daysElapsed;

        $remaining = ($baseTarget * self::DAYS) - max(0.0, $consumedBefore);
        $perDay    = $remaining / $daysLeft;

        $floor = $baseTarget * (1 - self::MAX_SHIFT);
        $top   = $baseTarget * (1 + self::MAX_SHIFT);

        return (int) round(max($floor, min($top, $perDay)));
    }

    /**
     * Resumen del presupuesto de la semana.
     *
     * @param float $consumedBefore kcal de los días ya cerrados
     * @param float $consumedToday  kcal de hoy
     * @return array{budget:int, consumed:float, remaining:float, day_target:int,
     *               days_elapsed:int, days_left:int, adjusted:bool, over:bool}
     */
    public static function summary(
        int $baseTarget,
        float $consumedBefore,
        float $consumedToday,
        int $daysElapsed
    ): array {
        $daysElapsed = max(0, min(self::DAYS - 1, $daysElapsed));
        $budget      = $baseTarget * self::DAYS;
        $consumed    = max(0.0, $consumedBefore) + max(0.0, $consumedToday);
        $dayTarget   = self::dayTarget($baseTarget, $consumedBefore, $daysElapsed);

        return [
            'budget'       => $budget,
            'consumed'     => round($consumed, 1),
            'remaining'    => round($budget - $consumed, 1),
            'day_target'   => $dayTarget,
            'days_elapsed' => $daysElapsed,
            'days_left'    => self::DAYS - $daysElapsed,
            'adjusted'     => $baseTarget > 0 && $dayTarget !== $baseTarget,
            'over'         => $consumed > $budget,
        ];
    }

    /**
     * Frase para el diario y el inicio: «Te quedan 6 400 kcal esta semana».
     * Si ya se ha pasado, se dice sin dramatizar.
     *
     * @param array{remaining:float, days_left:int, over:bool} $summary
     */
    public static function sentence(array $summary): string
    {
        $remaining = (float) $summary['remaining'];

        if ($remaining < 0) {
            return 'Llevas ' . format_number(abs($remaining), 0)
                . ' kcal por encima del presupuesto de la semana. No pasa nada: se compensa solo en los próximos días.';
        }

        return 'Te quedan ' . format_number($remaining, 0) . ' kcal esta semana';
    }

    // =================================================================
    // Con los datos del usuario
    // =================================================================

    /** ¿Este perfil usa el presupuesto semanal? */
    public static function isEnabled(array $profile): bool
    {
        return (int) ($profile['weekly_budget'] ?? 0) === 1
            && (int) ($profile['target_kcal'] ?? 0) > 0;
    }

    /**
     * Presupuesto de la semana en la que cae esa fecha, con lo ya comido.
     * Devuelve null si el usuario no tiene activada la opción.
     *
     * @return array<string, mixed>|null
     */
    public static function forUser(int $userId, ?string $date = null): ?array
    {
        $date    = $date ?? today();
        $profile = UserProfile::forUser($userId);

        if (!self::isEnabled($profile)) {
            return null;
        }

        $base   = (int) $profile['target_kcal'];
        $monday = MealPlanSlot::mondayOf($date);

        // Solo cuentan los días ANTERIORES al de referencia dentro de la
        // semana: los del futuro todavía no han pasado.
        $rows = MealEntry::totalsBetween($userId, $monday, $date);

        $before = 0.0;
        $todayKcal = 0.0;

        foreach ($rows as $row) {
            $rowDate = (string) $row['entry_date'];
            $kcal    = (float) $row['kcal'];

            if ($rowDate < $date) {
                $before += $kcal;
                continue;
            }

            if ($rowDate === $date) {
                $todayKcal += $kcal;
            }
        }

        $elapsed = RecipeBatch::daysSince($monday, $date);

        $summary = self::summary($base, $before, $todayKcal, $elapsed);

        $summary['base_target'] = $base;
        $summary['monday']      = $monday;
        $summary['sunday']      = date('Y-m-d', strtotime($monday . ' +6 days'));
        $summary['sentence']    = self::sentence($summary);

        return $summary;
    }
}
