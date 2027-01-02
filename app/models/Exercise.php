<?php
/**
 * Fuerzalia - Catálogo de ejercicios.
 *
 * user_id NULL  -> ejercicio global, visible para todos (viene de seeds.sql)
 * user_id valor -> ejercicio personalizado, solo de ese usuario
 */

declare(strict_types=1);

final class Exercise extends Model
{
    protected static string $table = 'exercises';

    /** Grupos musculares, alineados con el ENUM de la base de datos. */
    public const MUSCLE_GROUPS = [
        'chest'      => 'Pecho',
        'back'       => 'Espalda',
        'shoulders'  => 'Hombro',
        'biceps'     => 'Bíceps',
        'triceps'    => 'Tríceps',
        'legs'       => 'Pierna',
        'glutes'     => 'Glúteo',
        'hamstrings' => 'Isquiotibiales',
        'calves'     => 'Gemelo',
        'core'       => 'Core',
        'forearms'   => 'Antebrazo',
        'full_body'  => 'Cuerpo completo',
        'cardio'     => 'Cardio',
    ];

    public const EQUIPMENT = [
        'barbell'    => 'Barra',
        'dumbbell'   => 'Mancuerna',
        'machine'    => 'Máquina',
        'cable'      => 'Polea',
        'bodyweight' => 'Peso corporal',
        'kettlebell' => 'Kettlebell',
        'band'       => 'Goma elástica',
        'other'      => 'Otro',
    ];

    /** Nombre legible de un grupo muscular. */
    public static function groupLabel(?string $key): string
    {
        return self::MUSCLE_GROUPS[$key ?? ''] ?? '—';
    }

    /** ¿Es una máquina asistida? Ahí el peso ayuda: menos es mejor. */
    public static function isAssisted(int $id): bool
    {
        return (int) Database::value('SELECT is_assisted FROM exercises WHERE id = ?', [$id]) === 1;
    }

    /** Palabras que no dicen nada al buscar. */
    private const SEARCH_SKIP = ['de', 'del', 'con', 'en', 'la', 'el', 'los', 'las', 'a', 'al', 'y', 'para', 'por'];

    /** Lo que se mira al buscar: nombre, músculo y material. */
    public static function searchText(array $exercise): string
    {
        return $exercise['name'] . ' ' . self::groupLabel((string) $exercise['muscle_group']) . ' ' . self::equipmentLabel((string) $exercise['equipment']);
    }

    /**
     * ¿Encaja el ejercicio con el filtro? Busca por palabras sueltas, sin
     * acentos ni plurales: «sentadilla barra» encuentra «Sentadilla frontal»
     * (con barra). Misma regla que filtro-ejercicios.js.
     *
     * @param array<string, mixed> $exercise
     */
    public static function matches(array $exercise, string $search, ?string $group = null, ?string $equipment = null): bool
    {
        if (($group !== null && $exercise['muscle_group'] !== $group) || ($equipment !== null && $exercise['equipment'] !== $equipment)) {
            return false;
        }

        $text = normalize_text(self::searchText($exercise));

        foreach (preg_split('/[^a-z0-9]+/', normalize_text($search), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (in_array($word, self::SEARCH_SKIP, true)) {
                continue;
            }
            if (!str_contains($text, strlen($word) > 3 ? (string) preg_replace('/s$/', '', $word) : $word)) {
                return false;
            }
        }

        return true;
    }

    /** Nombre legible del material. */
    public static function equipmentLabel(?string $key): string
    {
        return self::EQUIPMENT[$key ?? ''] ?? '—';
    }

    /**
     * Ejercicios disponibles para un usuario: los globales más los suyos.
     *
     * @param string|null $group  filtro por grupo muscular
     * @param string|null $search búsqueda por nombre
     * @return array<int, array<string, mixed>>
     */
    public static function available(int $userId, ?string $group = null, ?string $search = null): array
    {
        $sql    = 'SELECT * FROM exercises WHERE (user_id IS NULL OR user_id = ?)';
        $params = [$userId];

        // Solo aceptamos grupos de la lista cerrada: nunca llega texto libre al SQL.
        if ($group !== null && isset(self::MUSCLE_GROUPS[$group])) {
            $sql     .= ' AND muscle_group = ?';
            $params[] = $group;
        }

        if ($search !== null && $search !== '') {
            $sql     .= ' AND name LIKE ?';
            // Escapamos los comodines de LIKE para que se busquen como texto.
            $params[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        }

        $sql .= ' ORDER BY is_custom DESC, name ASC';

        return Database::fetchAll($sql, $params);
    }

    /**
     * Un ejercicio, siempre que sea global o del propio usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findAvailable(int $id, int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM exercises
             WHERE id = ? AND (user_id IS NULL OR user_id = ?)
             LIMIT 1',
            [$id, $userId]
        );
    }

    /**
     * Ejercicios agrupados por grupo muscular, para los desplegables.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function groupedForSelect(int $userId): array
    {
        $grouped = [];

        foreach (self::available($userId) as $exercise) {
            $grouped[(string) $exercise['muscle_group']][] = $exercise;
        }

        // Ordenamos según el orden de MUSCLE_GROUPS, no alfabéticamente.
        $ordered = [];
        foreach (array_keys(self::MUSCLE_GROUPS) as $key) {
            if (isset($grouped[$key])) {
                $ordered[$key] = $grouped[$key];
            }
        }

        return $ordered;
    }

    /**
     * Crea un ejercicio personalizado. Devuelve su ID.
     *
     * @throws RuntimeException si el usuario ya tiene uno con ese nombre
     */
    public static function createCustom(
        int $userId,
        string $name,
        string $muscleGroup,
        string $equipment,
        bool $isUnilateral = false,
        ?string $notes = null
    ): int {
        $name = mb_substr(trim($name), 0, 120);

        if (self::nameExistsForUser($userId, $name)) {
            throw new RuntimeException('Ya tienes un ejercicio con ese nombre.');
        }

        return Database::insert('exercises', [
            'user_id'       => $userId,
            'name'          => $name,
            'muscle_group'  => isset(self::MUSCLE_GROUPS[$muscleGroup]) ? $muscleGroup : 'full_body',
            'equipment'     => isset(self::EQUIPMENT[$equipment]) ? $equipment : 'other',
            'is_custom'     => 1,
            'is_unilateral' => $isUnilateral ? 1 : 0,
            'notes'         => $notes,
        ]);
    }

    /** ¿Ese usuario ya tiene un ejercicio con ese nombre? */
    public static function nameExistsForUser(int $userId, string $name): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM exercises WHERE user_id = ? AND name = ?',
            [$userId, $name]
        ) > 0;
    }

    /**
     * Actualiza un ejercicio propio. Los globales no se pueden tocar.
     *
     * @param array<string, mixed> $data
     */
    public static function updateCustom(int $id, int $userId, array $data): int
    {
        return Database::update('exercises', $data, ['id' => $id, 'user_id' => $userId]);
    }

    /**
     * Borra un ejercicio propio. Solo si no se está usando en ninguna
     * rutina ni entreno: si no, se perdería el historial.
     */
    public static function deleteCustom(int $id, int $userId): bool
    {
        $inUse = (int) Database::value(
            'SELECT
                (SELECT COUNT(*) FROM routine_exercises WHERE exercise_id = ?) +
                (SELECT COUNT(*) FROM workout_sets      WHERE exercise_id = ?)',
            [$id, $id]
        );

        if ($inUse > 0) {
            return false;
        }

        return Database::delete('exercises', ['id' => $id, 'user_id' => $userId]) > 0;
    }

    /** Número de ejercicios personalizados del usuario. */
    public static function customCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM exercises WHERE user_id = ?',
            [$userId]
        );
    }

    // =================================================================
    // Copia entre usuarios
    // =================================================================

    /**
     * Devuelve un ID de ejercicio que este usuario pueda usar de verdad.
     *
     * Hace falta al copiar la rutina de un amigo: los ejercicios globales
     * valen tal cual, pero los personalizados del amigo no son visibles
     * para nadie más. En ese caso se busca uno propio que se llame igual y,
     * si no lo hay, se clona en el catálogo del usuario (con su imagen).
     *
     * @param bool $withNotes false = sin la nota que escribió su autor
     *
     * @return int el ID a usar, o 0 si el ejercicio original ya no existe
     */
    public static function adoptForUser(int $exerciseId, int $userId, bool $withNotes = true): int
    {
        $original = self::find($exerciseId);

        if ($original === null) {
            return 0;
        }

        // Global o ya suyo: se usa el mismo.
        if ($original['user_id'] === null || (int) $original['user_id'] === $userId) {
            return $exerciseId;
        }

        $name = (string) $original['name'];

        $mine = Database::fetch(
            'SELECT id FROM exercises WHERE user_id = ? AND name = ? LIMIT 1',
            [$userId, $name]
        );

        if ($mine !== null) {
            return (int) $mine['id'];
        }

        return Database::insert('exercises', [
            'user_id'       => $userId,
            'name'          => $name,
            'muscle_group'  => $original['muscle_group'],
            'equipment'     => $original['equipment'],
            'is_custom'     => 1,
            'is_unilateral' => $original['is_unilateral'],
            'notes'         => $withNotes ? $original['notes'] : null,
            'media_url'     => $original['media_url'] ?? null,
            'media_url_alt' => $original['media_url_alt'] ?? null,
            'media_credit'  => $original['media_credit'] ?? null,
        ]);
    }

    // =================================================================
    // Imagen o GIF demostrativo
    // =================================================================

    /**
     * Guarda el medio de un ejercicio propio.
     *
     * Los globales no se tocan desde la aplicación: son de todos los
     * usuarios y sus imágenes las pone el script de importación.
     *
     * @param string|null $url    ruta dentro de /public o URL https
     * @param string|null $alt    segundo fotograma, para animar el gesto
     * @param string|null $credit atribución, si la licencia la exige
     */
    public static function setMedia(int $id, int $userId, ?string $url, ?string $alt = null, ?string $credit = null): bool
    {
        return self::updateCustom($id, $userId, [
            'media_url'     => $url,
            'media_url_alt' => $alt,
            'media_credit'  => $credit !== null && $credit !== '' ? mb_substr($credit, 0, 180) : null,
        ]) > 0;
    }

    /**
     * ¿Tiene este ejercicio algo que enseñar?
     *
     * @param array<string, mixed> $exercise
     */
    public static function hasMedia(array $exercise): bool
    {
        return trim((string) ($exercise['media_url'] ?? '')) !== '';
    }

    // =================================================================
    // Vídeos de demostración
    // =================================================================

    /** Cualquier ejercicio por id, sin filtrar por dueño (para administración). */
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM exercises WHERE id = ? LIMIT 1', [$id]);
    }

    /** Guarda (o quita, con null) el enlace del vídeo. */
    public static function setVideo(int $id, ?string $url): void
    {
        Database::update('exercises', ['video_url' => $url], ['id' => $id]);
    }

    /** @var array<int, string|null> caché por petición para no repetir consultas en el entreno */
    private static array $videoCache = [];

    /** Enlace del vídeo de un ejercicio, o null. */
    public static function videoFor(int $id): ?string
    {
        $url = (string) (self::videoRow($id)['video_url'] ?? '');

        return $url === '' ? null : $url;
    }

    /**
     * Lo que hace falta para decidir qué vídeo se enseña (Lía o enlace).
     *
     * @return array<string, mixed>|null
     */
    public static function videoRow(int $id): ?array
    {
        if (!array_key_exists($id, self::$videoCache)) {
            self::$videoCache[$id] = Database::fetch(
                'SELECT name, muscle_group, equipment, user_id, video_url FROM exercises WHERE id = ?',
                [$id]
            );
        }

        return self::$videoCache[$id];
    }
}
