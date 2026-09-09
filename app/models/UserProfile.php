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
}
