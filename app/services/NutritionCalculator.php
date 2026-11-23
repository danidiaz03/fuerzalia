<?php
/**
 * Fuerzalia - Cálculos nutricionales.
 *
 * Metabolismo basal por la ecuación de Mifflin-St Jeor (1990), que es la
 * que mejor se ajusta en población general:
 *   Hombres: (10 x peso kg) + (6,25 x altura cm) - (5 x edad) + 5
 *   Mujeres: (10 x peso kg) + (6,25 x altura cm) - (5 x edad) - 161
 *
 * Son estimaciones. El dato real se ajusta observando la evolución del
 * peso durante 2-3 semanas.
 */

declare(strict_types=1);

final class NutritionCalculator
{
    /** Multiplicadores de gasto según el nivel de actividad. */
    public const ACTIVITY_FACTORS = [
        'sedentary'   => 1.20, // Trabajo de oficina, sin ejercicio
        'light'       => 1.375, // 1-3 entrenos por semana
        'moderate'    => 1.55, // 3-5 entrenos por semana
        'active'      => 1.725, // 6-7 entrenos por semana
        'very_active' => 1.90, // Entreno diario intenso o trabajo físico
    ];

    /** Etiquetas en español para los desplegables. */
    public const ACTIVITY_LABELS = [
        'sedentary'   => 'Sedentario (poco o nada de ejercicio)',
        'light'       => 'Ligero (1-3 entrenos por semana)',
        'moderate'    => 'Moderado (3-5 entrenos por semana)',
        'active'      => 'Activo (6-7 entrenos por semana)',
        'very_active' => 'Muy activo (entreno diario intenso o trabajo físico)',
    ];

    public const GOAL_LABELS = [
        'lose_fat'    => 'Perder grasa',
        'maintain'    => 'Mantener',
        'gain_muscle' => 'Ganar músculo',
    ];

    /** Qué implica cada objetivo, para que la elección sea informada. */
    public const GOAL_DESCRIPTIONS = [
        // En palabras de calle: los porcentajes y los g/kg están en el
        // README y en el perfil, no en la primera pantalla.
        'lose_fat'    => 'Comes algo menos de lo que gastas, con mucha proteína para no perder músculo.',
        'maintain'    => 'Comes lo que gastas. Para ganar fuerza y forma sin cambiar de peso.',
        'gain_muscle' => 'Comes algo más de lo que gastas para construir músculo.',
    ];

    /** Ajuste calórico sobre el gasto total según el objetivo. */
    private const GOAL_ADJUSTMENT = [
        'lose_fat'    => -0.20, // Déficit del 20 %
        'maintain'    => 0.00,
        'gain_muscle' => 0.12, // Superávit del 12 %
    ];

    /** Gramos de proteína por kilo de peso corporal según el objetivo. */
    private const PROTEIN_PER_KG = [
        'lose_fat'    => 2.2, // Más proteína en déficit protege la masa muscular
        'maintain'    => 1.8,
        'gain_muscle' => 2.0,
    ];

    /** Porcentaje de las calorías que se cubre con grasa. */
    private const FAT_RATIO = [
        'lose_fat'    => 0.25,
        'maintain'    => 0.28,
        'gain_muscle' => 0.25,
    ];

    /** Calorías por gramo de cada macronutriente. */
    public const KCAL_PER_G = ['protein' => 4, 'carbs' => 4, 'fat' => 9];

    /**
     * Tope de proteína como fracción de las calorías objetivo.
     * Sin este límite, una persona con mucho peso y un déficit marcado
     * acabaría con casi todas sus calorías en proteína y apenas hidratos.
     */
    private const MAX_PROTEIN_RATIO = 0.40;

    /**
     * Metabolismo basal (TMB) en kcal/día.
     *
     * @param string $sex 'm' o 'f'
     */
    public static function bmr(string $sex, float $weightKg, int $heightCm, int $age): int
    {
        $base = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);
        $base += ($sex === 'f') ? -161 : 5;

        return (int) max(800, round($base));
    }

    /**
     * Gasto energético total diario (TDEE) = TMB x factor de actividad.
     */
    public static function tdee(int $bmr, string $activityLevel): int
    {
        $factor = self::ACTIVITY_FACTORS[$activityLevel] ?? 1.55;

        return (int) round($bmr * $factor);
    }

    /**
     * Calorías objetivo según el objetivo del usuario.
     * Nunca se baja del metabolismo basal: dietas por debajo de la TMB
     * no son recomendables sin supervisión profesional.
     */
    public static function targetCalories(int $tdee, string $goal, int $bmr): int
    {
        $adjustment = self::GOAL_ADJUSTMENT[$goal] ?? 0.0;
        $target     = (int) round($tdee * (1 + $adjustment));

        return max($target, $bmr);
    }

    /**
     * Reparto de macronutrientes en gramos.
     *
     * Orden de cálculo: primero la proteína (por peso corporal), después
     * la grasa (porcentaje de las calorías) y los hidratos con lo que queda.
     *
     * @return array{protein: int, carbs: int, fat: int}
     */
    public static function macros(int $targetKcal, float $weightKg, string $goal): array
    {
        $proteinPerKg = self::PROTEIN_PER_KG[$goal] ?? 1.8;
        $fatRatio     = self::FAT_RATIO[$goal] ?? 0.28;

        $proteinG = (int) round($weightKg * $proteinPerKg);

        // La proteína nunca pasa del 40 % de las calorías del día.
        $maxProteinG = (int) round(($targetKcal * self::MAX_PROTEIN_RATIO) / self::KCAL_PER_G['protein']);
        $proteinG    = min($proteinG, $maxProteinG);

        $fatG = (int) round(($targetKcal * $fatRatio) / self::KCAL_PER_G['fat']);

        // La grasa no debería bajar de 0,6 g por kilo (salud hormonal).
        $fatG = max($fatG, (int) round($weightKg * 0.6));

        $remainingKcal = $targetKcal
            - ($proteinG * self::KCAL_PER_G['protein'])
            - ($fatG * self::KCAL_PER_G['fat']);

        $carbsG = (int) round(max(0, $remainingKcal) / self::KCAL_PER_G['carbs']);

        return ['protein' => $proteinG, 'carbs' => $carbsG, 'fat' => $fatG];
    }

    /**
     * Calcula de una vez TMB, TDEE, calorías objetivo y macros.
     *
     * @return array{tmb_kcal:int, tdee_kcal:int, target_kcal:int,
     *               target_protein_g:int, target_carbs_g:int, target_fat_g:int}
     */
    public static function fullProfile(
        string $sex,
        float $weightKg,
        int $heightCm,
        int $age,
        string $activityLevel,
        string $goal
    ): array {
        $bmr    = self::bmr($sex, $weightKg, $heightCm, $age);
        $tdee   = self::tdee($bmr, $activityLevel);
        $target = self::targetCalories($tdee, $goal, $bmr);
        $macros = self::macros($target, $weightKg, $goal);

        return [
            'tmb_kcal'         => $bmr,
            'tdee_kcal'        => $tdee,
            'target_kcal'      => $target,
            'target_protein_g' => $macros['protein'],
            'target_carbs_g'   => $macros['carbs'],
            'target_fat_g'     => $macros['fat'],
        ];
    }

    /**
     * Calorías que suman unos macros concretos.
     * Sirve para avisar al usuario si edita los macros a mano y no cuadran.
     */
    public static function kcalFromMacros(int $proteinG, int $carbsG, int $fatG): int
    {
        return ($proteinG * self::KCAL_PER_G['protein'])
            + ($carbsG * self::KCAL_PER_G['carbs'])
            + ($fatG * self::KCAL_PER_G['fat']);
    }

    /**
     * Edad en años a partir de la fecha de nacimiento ('Y-m-d').
     */
    public static function age(?string $birthDate): ?int
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }

        $birth = date_create($birthDate);

        if ($birth === false) {
            return null;
        }

        return (int) $birth->diff(new DateTime('today'))->y;
    }

    /** Índice de masa corporal. */
    public static function bmi(float $weightKg, int $heightCm): ?float
    {
        if ($heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100;

        return round($weightKg / ($heightM ** 2), 1);
    }

    /** Interpretación orientativa del IMC (OMS). */
    public static function bmiLabel(?float $bmi): string
    {
        if ($bmi === null) {
            return '—';
        }

        return match (true) {
            $bmi < 18.5 => 'Bajo peso',
            $bmi < 25.0 => 'Peso normal',
            $bmi < 30.0 => 'Sobrepeso',
            default     => 'Obesidad',
        };
    }
}
