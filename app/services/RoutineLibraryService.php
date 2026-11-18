<?php
/**
 * Fuerzalia - Biblioteca pública de rutinas.
 *
 * Compartir con un amigo (RoutineShare) es de uno a uno. La biblioteca es
 * de uno a todos: quien publica una rutina suya la deja a la vista de
 * cualquier persona con cuenta en /gym/biblioteca, que puede verla y
 * copiarla a las suyas. Igual que al compartir:
 *
 *   - se ve la rutina tal y como esté en cada momento (no es una foto);
 *   - nadie más puede cambiarla; la copia ya es de quien copia;
 *   - los ejercicios propios del autor se adoptan al copiar.
 *
 * Reglas para publicar: cuenta de verdad (no de invitado), rutina propia
 * que no sea de ejemplo ni asignada por un entrenador, y con al menos un
 * día con ejercicios. El autor aparece con su nombre de pila, y con
 * enlace a su perfil público solo si lo tiene activado.
 *
 * Las copias se cuentan por persona (routine_library_copies): copiar dos
 * veces no infla el contador. El administrador puede retirar una rutina
 * de la biblioteca (queda en la cuenta de su autor, sin publicar).
 */

declare(strict_types=1);

final class RoutineLibraryService
{
    /** Niveles que se pueden declarar al publicar. */
    public const LEVELS = [
        'beginner'     => 'Principiante',
        'intermediate' => 'Intermedio',
        'advanced'     => 'Avanzado',
    ];

    /** Filtros de días por semana (clave del filtro => [mínimo, máximo]). */
    public const DAY_FILTERS = [
        '2'  => [1, 2],
        '3'  => [3, 3],
        '4'  => [4, 4],
        '5+' => [5, 99],
    ];

    /** Rutinas por página. */
    public const PER_PAGE = 20;

    // =================================================================
    // Publicar
    // =================================================================

    /**
     * Publica (o actualiza el nivel de) una rutina propia.
     *
     * @return array{ok:bool, message:string}
     */
    public static function publish(int $routineId, int $userId, string $level): array
    {
        if (!isset(self::LEVELS[$level])) {
            return ['ok' => false, 'message' => 'Elige un nivel.'];
        }

        $routine = Routine::withDays($routineId, $userId);

        if ($routine === null) {
            return ['ok' => false, 'message' => 'Esa rutina no existe.'];
        }

        $problem = self::whyNotPublishable($routine);

        if ($problem !== null) {
            return ['ok' => false, 'message' => $problem];
        }

        $wasPublished = !empty($routine['published_at']);

        Database::update('routines', [
            'published_at'  => $wasPublished ? $routine['published_at'] : date('Y-m-d H:i:s'),
            'library_level' => $level,
        ], ['id' => $routineId]);

        if (!$wasPublished) {
            Audit::log($userId, $userId, 'routine_published', 'routine', $routineId);
        }

        return [
            'ok'      => true,
            'message' => $wasPublished
                ? 'Nivel actualizado.'
                : 'Publicada en la biblioteca. Cualquiera con cuenta puede verla y copiarla.',
        ];
    }

    /**
     * Motivo por el que una rutina no se puede publicar, o null si se puede.
     *
     * @param array<string, mixed> $routine rutina con 'days' (Routine::withDays)
     */
    public static function whyNotPublishable(array $routine): ?string
    {
        if (!empty($routine['is_demo'])) {
            return 'Las rutinas de ejemplo no se pueden publicar.';
        }

        if (!empty($routine['assigned_by'])) {
            return 'Esta rutina te la asignó tu entrenador: no es tuya para publicarla.';
        }

        foreach ($routine['days'] ?? [] as $day) {
            if (($day['exercises'] ?? []) !== []) {
                return null;
            }
        }

        return 'Añade al menos un día con ejercicios antes de publicarla.';
    }

    /** La saca de la biblioteca (la rutina sigue siendo de su autor). */
    public static function unpublish(int $routineId, int $userId): bool
    {
        $changed = Database::query(
            'UPDATE routines SET published_at = NULL WHERE id = ? AND user_id = ? AND published_at IS NOT NULL',
            [$routineId, $userId]
        )->rowCount() > 0;

        if ($changed) {
            Audit::log($userId, $userId, 'routine_unpublished', 'routine', $routineId);
        }

        return $changed;
    }

    /** Lo mismo, desde la administración, para cualquier rutina. */
    public static function withdraw(int $routineId, int $adminId): bool
    {
        $owner = Database::value('SELECT user_id FROM routines WHERE id = ? AND published_at IS NOT NULL', [$routineId]);

        if ($owner === null || $owner === false) {
            return false;
        }

        Database::query('UPDATE routines SET published_at = NULL WHERE id = ?', [$routineId]);
        Audit::log((int) $owner, $adminId, 'routine_withdrawn', 'routine', $routineId);

        return true;
    }

    // =================================================================
    // Explorar
    // =================================================================

    /**
     * Normaliza los filtros que llegan por la URL.
     *
     * @param array<string, mixed> $query
     * @return array{q:string, days:string, level:string, sort:string, page:int}
     */
    public static function filtersFrom(array $query): array
    {
        $days  = (string) ($query['dias'] ?? '');
        $level = (string) ($query['nivel'] ?? '');
        $sort  = (string) ($query['orden'] ?? '');

        return [
            'q'     => mb_substr(trim((string) ($query['q'] ?? '')), 0, 60),
            'days'  => isset(self::DAY_FILTERS[$days]) ? $days : '',
            'level' => isset(self::LEVELS[$level]) ? $level : '',
            'sort'  => $sort === 'recientes' ? 'recientes' : 'populares',
            'page'  => max(1, (int) ($query['pagina'] ?? 1)),
        ];
    }

    /**
     * Rutinas publicadas que cumplen los filtros, con su autor, días y
     * ejercicios contados, y si esta persona ya la ha copiado.
     *
     * @param array{q:string, days:string, level:string, sort:string, page:int} $filters
     * @return array{items:array<int, array<string, mixed>>, total:int, pages:int}
     */
    public static function search(array $filters, int $viewerId): array
    {
        $where  = ['r.published_at IS NOT NULL', 'u.is_active = 1', 'u.guest_expires_at IS NULL'];
        $params = [];

        if ($filters['q'] !== '') {
            $where[]  = '(r.name LIKE ? OR r.description LIKE ?)';
            $like     = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }

        if ($filters['level'] !== '') {
            $where[]  = 'r.library_level = ?';
            $params[] = $filters['level'];
        }

        $having = '';

        if ($filters['days'] !== '') {
            [$min, $max] = self::DAY_FILTERS[$filters['days']];
            $having = ' HAVING days_count BETWEEN ' . (int) $min . ' AND ' . (int) $max;
        }

        $order = $filters['sort'] === 'recientes'
            ? 'r.published_at DESC, r.id DESC'
            : 'r.library_copies DESC, r.published_at DESC, r.id DESC';

        $base = 'SELECT r.id, r.user_id, r.name, r.description, r.published_at, r.library_level,
                        r.library_copies, u.name AS author_name,
                        CASE WHEN u.public_enabled = 1 THEN u.public_slug END AS author_slug,
                        (SELECT COUNT(*) FROM routine_days d WHERE d.routine_id = r.id) AS days_count,
                        (SELECT COUNT(*) FROM routine_exercises re
                           INNER JOIN routine_days d2 ON d2.id = re.routine_day_id
                          WHERE d2.routine_id = r.id) AS exercises_count,
                        EXISTS (SELECT 1 FROM routine_library_copies c
                                 WHERE c.routine_id = r.id AND c.user_id = ?) AS copied
                   FROM routines r
                   INNER JOIN users u ON u.id = r.user_id
                  WHERE ' . implode(' AND ', $where) . $having;

        $allParams = array_merge([$viewerId], $params);

        $total = (int) Database::value('SELECT COUNT(*) FROM (' . $base . ') t', $allParams);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($filters['page'], $pages);

        $items = Database::fetchAll(
            $base . ' ORDER BY ' . $order . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $allParams
        );

        foreach ($items as $i => $item) {
            $items[$i]['author'] = self::authorName((string) $item['author_name']);
        }

        return ['items' => $items, 'total' => $total, 'pages' => $pages];
    }

    /**
     * Una rutina publicada, entera, para verla en detalle.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $routineId, int $viewerId): ?array
    {
        $row = Database::fetch(
            'SELECT r.id, r.user_id, u.name AS author_name,
                    CASE WHEN u.public_enabled = 1 THEN u.public_slug END AS author_slug
               FROM routines r
               INNER JOIN users u ON u.id = r.user_id
              WHERE r.id = ? AND r.published_at IS NOT NULL
                AND u.is_active = 1 AND u.guest_expires_at IS NULL',
            [$routineId]
        );

        if ($row === null) {
            return null;
        }

        // withDays() exige propiedad; aquí ya sabemos que está publicada.
        $routine = Routine::withDays($routineId, (int) $row['user_id']);

        if ($routine === null) {
            return null;
        }

        $routine['author']      = self::authorName((string) $row['author_name']);
        $routine['author_slug'] = $row['author_slug'];
        $routine['is_mine']     = (int) $row['user_id'] === $viewerId;
        $routine['copied']      = Database::fetch(
            'SELECT copy_id, copied_at FROM routine_library_copies WHERE routine_id = ? AND user_id = ?',
            [$routineId, $viewerId]
        );

        return $routine;
    }

    // =================================================================
    // Copiar
    // =================================================================

    /**
     * Copia una rutina de la biblioteca a las del usuario.
     *
     * @return array{routine_id:int, adopted:int}
     * @throws RuntimeException si no está publicada o es suya
     */
    public static function copy(int $routineId, int $userId): array
    {
        $routine = self::find($routineId, $userId);

        if ($routine === null) {
            throw new RuntimeException('Esa rutina ya no está en la biblioteca.');
        }

        if ($routine['is_mine']) {
            throw new RuntimeException('Esta rutina ya es tuya.');
        }

        $result = Routine::cloneFor($routine, $userId, $routine['name']);

        // Una persona cuenta una vez, la copie las veces que la copie; la
        // copia que se recuerda es la última.
        $isNew = Database::query(
            'INSERT INTO routine_library_copies (routine_id, user_id, copy_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE copy_id = VALUES(copy_id), copied_at = CURRENT_TIMESTAMP',
            [$routineId, $userId, $result['routine_id']]
        )->rowCount() === 1;

        if ($isNew) {
            Database::query('UPDATE routines SET library_copies = library_copies + 1 WHERE id = ?', [$routineId]);
        }

        return $result;
    }

    // =================================================================
    // Ayudas
    // =================================================================

    /**
     * Nombre con el que aparece el autor: solo el nombre de pila. Quien
     * publica no tiene por qué enseñar su nombre completo a todo el mundo.
     */
    public static function authorName(string $fullName): string
    {
        $first = preg_split('/\s+/u', trim($fullName))[0] ?? '';

        return $first !== '' ? $first : 'Alguien';
    }

    /** Etiqueta legible del nivel. */
    public static function levelLabel(?string $level): string
    {
        return self::LEVELS[(string) $level] ?? '';
    }
}
