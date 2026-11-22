<?php
/**
 * Fuerzalia - Perfil del usuario.
 *
 * El peso actual no vive aquí: se lee de body_weights (fuente única).
 */

declare(strict_types=1);

final class UserProfile extends Model
{
    protected static string $table = 'user_profiles';

    /** Valores permitidos, alineados con los ENUM de la base de datos. */
    public const SEXES     = ['m', 'f'];
    public const GOALS     = ['lose_fat', 'maintain', 'gain_muscle'];
    public const ACTIVITY  = ['sedentary', 'light', 'moderate', 'active', 'very_active'];

    /**
     * Perfil de un usuario. Si por lo que sea no existe, lo crea vacío.
     *
     * @return array<string, mixed>
     */
    public static function forUser(int $userId): array
    {
        $profile = Database::fetch('SELECT * FROM user_profiles WHERE user_id = ? LIMIT 1', [$userId]);

        if ($profile === null) {
            Database::insert('user_profiles', ['user_id' => $userId]);
            $profile = Database::fetch('SELECT * FROM user_profiles WHERE user_id = ? LIMIT 1', [$userId]);
        }

        return $profile ?? [];
    }

    /**
     * Guarda los datos del perfil.
     *
     * @param array<string, mixed> $data
     */
    public static function saveFor(int $userId, array $data): void
    {
        Database::update('user_profiles', $data, ['user_id' => $userId]);
    }

    /**
     * Recalcula TMB, TDEE, calorías y macros a partir del perfil y del
     * último peso registrado. No hace nada si faltan datos o si el usuario
     * ha fijado los macros a mano.
     *
     * @return array<string, int>|null los valores calculados, o null
     */
    public static function recalculate(int $userId): ?array
    {
        $profile = self::forUser($userId);
        $weight  = BodyWeight::latestWeight($userId);
        $age     = NutritionCalculator::age($profile['birth_date'] ?? null);
        $height  = (int) ($profile['height_cm'] ?? 0);

        // Sin peso, altura o edad no se puede calcular nada fiable.
        if ($weight === null || $height <= 0 || $age === null) {
            return null;
        }

        $calculated = NutritionCalculator::fullProfile(
            (string) ($profile['sex'] ?? 'm'),
            $weight,
            $height,
            $age,
            (string) ($profile['activity_level'] ?? 'moderate'),
            (string) ($profile['goal'] ?? 'maintain')
        );

        // Gasto real observado: si el usuario pulsó «Ajustar mi objetivo»
        // en la tarjeta «Tu gasto real», los objetivos parten de esa cifra
        // medida con sus comidas y su peso, no de la teórica de la fórmula
        // (ver EnergyBalanceService).
        $realTdee = (int) ($profile['real_tdee_kcal'] ?? 0);

        if ((int) ($profile['use_real_tdee'] ?? 0) === 1 && $realTdee > 0) {
            $goal = (string) ($profile['goal'] ?? 'maintain');

            $calculated['tdee_kcal']   = $realTdee;
            $calculated['target_kcal'] = NutritionCalculator::targetCalories(
                $realTdee,
                $goal,
                $calculated['tmb_kcal']
            );

            $macros = NutritionCalculator::macros($calculated['target_kcal'], $weight, $goal);

            $calculated['target_protein_g'] = $macros['protein'];
            $calculated['target_carbs_g']   = $macros['carbs'];
            $calculated['target_fat_g']     = $macros['fat'];
        }

        // Si el usuario editó los macros a mano, respetamos su reparto y
        // actualizamos solo los valores informativos.
        if ((int) ($profile['macros_manual'] ?? 0) === 1) {
            $calculated['target_kcal']      = (int) ($profile['target_kcal'] ?? $calculated['target_kcal']);
            $calculated['target_protein_g'] = (int) ($profile['target_protein_g'] ?? 0);
            $calculated['target_carbs_g']   = (int) ($profile['target_carbs_g'] ?? 0);
            $calculated['target_fat_g']     = (int) ($profile['target_fat_g'] ?? 0);
        }

        self::saveFor($userId, $calculated);

        return $calculated;
    }

    /**
     * ¿Los objetivos de este perfil parten del gasto real medido?
     *
     * @param array<string, mixed> $profile
     */
    public static function usesRealTdee(array $profile): bool
    {
        return (int) ($profile['use_real_tdee'] ?? 0) === 1
            && (int) ($profile['real_tdee_kcal'] ?? 0) > 0;
    }

    /**
     * ¿Tiene el perfil los datos mínimos para funcionar?
     *
     * @param array<string, mixed> $profile
     */
    public static function isComplete(array $profile): bool
    {
        return !empty($profile['birth_date'])
            && (int) ($profile['height_cm'] ?? 0) > 0
            && (int) ($profile['target_kcal'] ?? 0) > 0;
    }

    // =================================================================
    // Validación compartida entre /perfil y la bienvenida
    // =================================================================

    /**
     * Reglas de los datos corporales: sexo, fecha de nacimiento, altura,
     * peso actual y nivel de actividad. Las aplican tanto el formulario
     * de /perfil como el primer paso de la bienvenida, así que viven en
     * un único sitio y no pueden desincronizarse.
     *
     * @return string|null la fecha de nacimiento ya normalizada (Y-m-d), o null
     */
    public static function validateBody(Validator $v): ?string
    {
        $v->required('sex', 'Elige una opción: se usa en la fórmula del metabolismo.')
          ->in('sex', self::SEXES, 'Selecciona una opción válida.');
        $v->required('birth_date', 'La fecha de nacimiento es necesaria para calcular tu metabolismo.')
          ->validDate('birth_date');
        $v->required('height_cm')->numericBetween('height_cm', 100, 250, 'La altura debe estar entre 100 y 250 cm.');
        $v->required('weight_kg')->numericBetween('weight_kg', 25, 400, 'El peso debe estar entre 25 y 400 kg.');
        $v->in('activity_level', self::ACTIVITY, 'Selecciona un nivel de actividad válido.');

        // La fecha de nacimiento debe dar una edad razonable.
        $birthDate = $v->date('birth_date');

        if ($birthDate !== null) {
            $age = NutritionCalculator::age($birthDate);
            $v->check('birth_date', $age !== null && $age >= 14 && $age <= 100, 'La edad debe estar entre 14 y 100 años.');
        }

        return $birthDate;
    }

    /**
     * Devuelve el valor si está en la lista permitida y, si no, el
     * predeterminado. Validator::in() deja pasar los valores vacíos, así
     * que un POST manual con "sex=" llegaría al ENUM y MySQL lo rechazaría:
     * esto lo evita.
     *
     * @param string[] $allowed
     */
    public static function enumOr(string $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    // =================================================================
    // Bienvenida (primeros pasos) y checklist del inicio
    // =================================================================

    /**
     * ¿Tiene pendiente la bienvenida de tres pasos?
     *
     * @param array<string, mixed> $profile
     */
    public static function needsOnboarding(array $profile): bool
    {
        return empty($profile['onboarded_at']);
    }

    /** Da la bienvenida por terminada (o saltada). No se vuelve a mostrar. */
    public static function markOnboarded(int $userId): void
    {
        Database::query(
            'UPDATE user_profiles SET onboarded_at = NOW() WHERE user_id = ? AND onboarded_at IS NULL',
            [$userId]
        );
    }

    /** Oculta la tarjeta «Empieza bien» del inicio en todos los dispositivos. */
    public static function hideChecklist(int $userId): void
    {
        self::saveFor($userId, ['hide_checklist' => 1]);
    }
}
