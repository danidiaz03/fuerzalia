<?php
/**
 * Fuerzalia - Perfil profesional del entrenador (alta de entrenador).
 *
 * Lo que ven sus clientes y quien abre su enlace: nombre visible,
 * especialidades, una frase y una foto opcional. Trae además el enlace
 * propio (/e/{slug}) y un código corto («RAUL-48») para apuntarse sin
 * enlace.
 *
 * Los entrenadores de antes del alta no tienen fila: ensure() la crea la
 * primera vez que hace falta, con su nombre de cuenta.
 */

declare(strict_types=1);

final class CoachProfile extends Model
{
    protected static string $table = 'coach_profiles';

    /** Especialidades que se pueden elegir (clave => texto). */
    public const ESPECIALIDADES = [
        'fuerza'         => 'Fuerza',
        'hipertrofia'    => 'Hipertrofia',
        'perdida-grasa'  => 'Pérdida de grasa',
        'nutricion'      => 'Nutrición',
        'rehabilitacion' => 'Rehabilitación',
        'movilidad'      => 'Movilidad',
        'resistencia'    => 'Resistencia',
        'principiantes'  => 'Principiantes',
    ];

    /** @return array<string, mixed>|null */
    public static function forUser(int $userId): ?array
    {
        return Database::fetch('SELECT * FROM coach_profiles WHERE user_id = ? LIMIT 1', [$userId]);
    }

    /**
     * El perfil de un entrenador por su enlace, solo si sigue siendo
     * entrenador y su cuenta está activa.
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            "SELECT cp.*, u.name AS account_name
             FROM coach_profiles cp
             INNER JOIN users u ON u.id = cp.user_id
             WHERE cp.slug = ? AND u.is_active = 1 AND u.role IN ('coach','admin')
             LIMIT 1",
            [mb_strtolower(trim($slug))]
        );
    }

    /** @return array<string, mixed>|null */
    public static function findByCode(string $code): ?array
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');

        if ($code === '') {
            return null;
        }

        return Database::fetch(
            "SELECT cp.* FROM coach_profiles cp
             INNER JOIN users u ON u.id = cp.user_id
             WHERE REPLACE(cp.code, '-', '') = ? AND u.is_active = 1 AND u.role IN ('coach','admin')
             LIMIT 1",
            [$code]
        );
    }

    /**
     * El perfil del entrenador, creándolo con su nombre de cuenta si aún
     * no lo tiene.
     *
     * @return array<string, mixed>
     */
    public static function ensure(int $userId, string $name): array
    {
        $profile = self::forUser($userId);

        if ($profile !== null) {
            return $profile;
        }

        $name = trim($name) === '' ? 'Entrenador' : trim($name);

        Database::insert('coach_profiles', [
            'user_id'      => $userId,
            'display_name' => mb_substr($name, 0, 100),
            'slug'         => self::uniqueSlug($name),
            'code'         => self::uniqueCode($name),
        ]);

        return (array) self::forUser($userId);
    }

    /**
     * Guarda nombre visible, especialidades y frase.
     *
     * @param string[] $specialties
     */
    public static function saveFor(int $userId, string $displayName, array $specialties, string $bio): void
    {
        $validas = array_values(array_intersect(array_keys(self::ESPECIALIDADES), $specialties));

        Database::update('coach_profiles', [
            'display_name' => mb_substr(trim($displayName), 0, 100),
            'specialties'  => $validas === [] ? null : implode(',', $validas),
            'bio'          => trim($bio) === '' ? null : mb_substr(trim($bio), 0, 200),
        ], ['user_id' => $userId]);
    }

    public static function setPhoto(int $userId, ?string $path): void
    {
        Database::update('coach_profiles', ['photo_path' => $path], ['user_id' => $userId]);
    }

    /**
     * Las especialidades como textos.
     *
     * @param array<string, mixed>|null $profile
     * @return string[]
     */
    public static function specialtyLabels(?array $profile): array
    {
        if ($profile === null || trim((string) ($profile['specialties'] ?? '')) === '') {
            return [];
        }

        $labels = [];

        foreach (explode(',', (string) $profile['specialties']) as $key) {
            if (isset(self::ESPECIALIDADES[$key])) {
                $labels[] = self::ESPECIALIDADES[$key];
            }
        }

        return $labels;
    }

    /** @param array<string, mixed>|null $profile @return string[] */
    public static function specialtyKeys(?array $profile): array
    {
        $raw = trim((string) ($profile['specialties'] ?? ''));

        return $raw === '' ? [] : explode(',', $raw);
    }

    /** ¿Tiene una foto que se pueda servir? */
    public static function hasPhoto(?array $profile): bool
    {
        return $profile !== null
            && ProgressPhotoService::absolutePath((string) ($profile['photo_path'] ?? ''), (int) $profile['user_id']) !== null;
    }

    /** Dirección completa del enlace propio. */
    public static function link(array $profile): string
    {
        return rtrim((string) config('app.url'), '/') . url('/e/' . $profile['slug']);
    }

    /** El enlace sin «https://», para enseñarlo. */
    public static function linkLabel(array $profile): string
    {
        return (string) preg_replace('#^https?://#', '', self::link($profile));
    }

    /** Inicial para el círculo cuando no hay foto. */
    public static function initial(string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name) === '' ? '?' : trim($name), 0, 1));
    }

    // =================================================================
    // Enlace y código
    // =================================================================

    private static function uniqueSlug(string $name): string
    {
        $base = preg_replace('/[^a-z0-9]+/', '-', normalize_text($name)) ?? '';
        $base = trim(mb_substr(trim($base, '-'), 0, 32), '-');
        $base = $base === '' ? 'entrenador' : $base;
        $slug = $base;

        for ($intento = 0; $intento < 20; $intento++) {
            if (Database::value('SELECT user_id FROM coach_profiles WHERE slug = ?', [$slug]) === null) {
                return $slug;
            }

            $slug = $base . '-' . random_int(2, 999);
        }

        return $base . '-' . bin2hex(random_bytes(3));
    }

    private static function uniqueCode(string $name): string
    {
        $letras = strtoupper(preg_replace('/[^a-z]/', '', normalize_text(explode(' ', trim($name))[0] ?? '')) ?? '');
        $letras = substr($letras === '' ? 'FZ' : $letras, 0, 5);

        for ($intento = 0; $intento < 30; $intento++) {
            $code = $letras . '-' . random_int($intento < 15 ? 10 : 100, $intento < 15 ? 99 : 999);

            if (Database::value('SELECT user_id FROM coach_profiles WHERE code = ?', [$code]) === null) {
                return $code;
            }
        }

        return $letras . '-' . strtoupper(bin2hex(random_bytes(2)));
    }
}
