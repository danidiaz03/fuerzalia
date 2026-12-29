<?php
/**
 * Fuerzalia - Lo que el chat puede consultar de la persona que pregunta.
 *
 * En vez de mandar todo el historial en cada mensaje, la IA recibe un
 * resumen corto (overview) y unas consultas (tools) que pide cuando le hacen
 * falta: rutinas, entrenos por fechas, evolución de un ejercicio, resumen de
 * un periodo, comidas, peso y objetivos, y el catálogo de ejercicios.
 *
 * Reglas:
 *   - Solo lectura: ninguna consulta cambia nada.
 *   - El usuario lo pone siempre la aplicación (el de la sesión). La IA no
 *     puede pedir los datos de otra persona: no hay parámetro para eso.
 *   - Todo lo que llega de la IA se valida: fechas, listas cerradas y textos
 *     que solo se comparan en PHP o van como parámetros.
 *   - El ciclo menstrual, el sueño y las fotos no se le pasan.
 */

declare(strict_types=1);

final class ChatDataService
{
    /** Por encima de estos entrenos se da una línea por entreno, sin series. */
    private const DETAILED_SESSIONS = 12;
    private const MAX_SESSIONS      = 120;
    private const MAX_CHARS         = 14000;

    /**
     * Consultas disponibles, con sus parámetros en JSON Schema.
     *
     * @return array<int, array{name:string, description:string, schema:array<string, mixed>}>
     */
    public static function tools(): array
    {
        $date = static fn (string $what): array => ['type' => 'string', 'description' => $what . ' en formato AAAA-MM-DD.'];
        $tool = static fn (string $name, string $description, array $props, array $required = []): array => [
            'name'        => $name,
            'description' => $description,
            'schema'      => [
                'type'                 => 'object',
                'properties'           => $props === [] ? new stdClass() : $props,
                'required'             => $required,
                'additionalProperties' => false,
            ],
        ];

        return [
            $tool('ver_rutinas', 'Rutinas de la persona con todos sus días, ejercicios, series, repeticiones, descansos y notas. Sin nombre devuelve las que usa ahora y la lista del resto.', [
                'nombre' => ['type' => 'string', 'description' => 'Nombre o parte del nombre de una rutina concreta.'],
            ]),
            $tool('ver_entrenos', 'Entrenos hechos: fecha, rutina, duración, sensación, notas y cada serie con su peso y repeticiones. Sin fechas devuelve los últimos. Con muchos entrenos da solo una línea por entreno: acota las fechas para ver las series.', [
                'desde'     => $date('Primer día'),
                'hasta'     => $date('Último día'),
                'ejercicio' => ['type' => 'string', 'description' => 'Solo los entrenos con este ejercicio, y solo sus series.'],
            ]),
            $tool('ver_ejercicio', 'Cómo va la persona en un ejercicio: evolución por día (mejor peso y fuerza estimada), récords, última vez y su nota.', [
                'nombre' => ['type' => 'string', 'description' => 'Nombre del ejercicio, por ejemplo «press de banca».'],
                'dias'   => ['type' => 'integer', 'description' => 'Cuántos días atrás mirar. Por defecto 365.'],
            ], ['nombre']),
            $tool('ver_resumen_entrenos', 'Totales de entreno de un periodo: entrenos, series, kilos levantados, reparto por músculo, evolución por semanas, récords y comparación con el periodo anterior de la misma duración.', [
                'desde' => $date('Primer día'),
                'hasta' => $date('Último día'),
            ], ['desde', 'hasta']),
            $tool('ver_comidas', 'Lo que ha comido: calorías y macros por día y, si son 7 días o menos, cada comida.', [
                'desde' => $date('Primer día'),
                'hasta' => $date('Último día'),
            ], ['desde', 'hasta']),
            $tool('ver_peso_y_objetivos', 'Peso corporal, medidas y objetivos que se ha puesto.', [
                'dias' => ['type' => 'integer', 'description' => 'Cuántos días atrás mirar. Por defecto 90.'],
            ]),
            $tool('buscar_ejercicios', 'Ejercicios que existen en la aplicación. Úsala antes de recomendar ejercicios para dar nombres que la persona pueda encontrar.', [
                'texto'    => ['type' => 'string', 'description' => 'Palabras del nombre.'],
                'musculo'  => ['type' => 'string', 'enum' => array_keys(Exercise::MUSCLE_GROUPS)],
                'material' => ['type' => 'string', 'enum' => array_keys(Exercise::EQUIPMENT)],
            ]),
        ];
    }

    /**
     * Ejecuta una consulta y devuelve el resultado en texto. Nunca lanza: un
     * fallo se cuenta a la IA para que responda con lo que sepa.
     *
     * @param array<string, mixed> $args
     */
    public static function run(int $userId, string $name, array $args): string
    {
        try {
            $text = match ($name) {
                'ver_rutinas'          => self::routines($userId, self::str($args, 'nombre')),
                'ver_entrenos'         => self::sessions($userId, $args),
                'ver_ejercicio'        => self::exercise($userId, self::str($args, 'nombre'), self::int($args, 'dias', 365, 7, 1825)),
                'ver_resumen_entrenos' => self::summary($userId, $args),
                'ver_comidas'          => self::meals($userId, $args),
                'ver_peso_y_objetivos' => self::body($userId, self::int($args, 'dias', 90, 7, 1825)),
                'buscar_ejercicios'    => self::catalogue($userId, $args),
                default                => 'Esa consulta no existe.',
            };
        } catch (Throwable $e) {
            Logger::error('Falló una consulta del chat', ['consulta' => $name, 'error' => $e->getMessage()]);

            return 'No se han podido leer esos datos ahora mismo.';
        }

        return mb_strlen($text) > self::MAX_CHARS
            ? mb_substr($text, 0, self::MAX_CHARS) . "\n(Recortado: acota las fechas para ver el resto.)"
            : $text;
    }

    /** Resumen corto que va en todos los mensajes: con él bastan muchas preguntas. */
    public static function overview(int $userId): string
    {
        $lines    = [];
        $routines = Routine::listForUser($userId);

        if ($routines === []) {
            $lines[] = '- Rutinas: no tiene ninguna.';
        } else {
            $lines[] = '- Rutinas: ' . implode('; ', array_map(
                static fn (array $r): string => '«' . $r['name'] . '» (' . plural((int) $r['days_count'], 'día', 'días')
                    . ((int) $r['is_active'] === 1 ? ', la usa ahora' : ', guardada') . ')',
                array_slice($routines, 0, 15)
            )) . (count($routines) > 15 ? ' y ' . (count($routines) - 15) . ' más' : '') . '.';

            $next = Routine::suggestNextDay($userId);
            if ($next !== null) {
                $lines[] = '- Lo siguiente que le toca: «' . $next['name'] . '» de «' . $next['routine_name'] . '».';
            }
        }

        foreach ([7, 28] as $days) {
            $t       = WorkoutSet::periodTotals($userId, $days);
            $lines[] = "- Últimos $days días: " . self::totalsText($t);
        }

        $last = WorkoutSession::history($userId, 5);
        if ($last !== []) {
            $lines[] = '- Últimos entrenos:';
            foreach ($last as $s) {
                $lines[] = '  · ' . self::sessionLine($s);
            }
        }

        return implode("\n", $lines);
    }

    /** Para modelos que no admiten consultas: lo más útil, ya incluido. */
    public static function fullContext(int $userId): string
    {
        return self::run($userId, 'ver_rutinas', [])
            . "\n\n" . self::run($userId, 'ver_entrenos', []);
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    private static function routines(int $userId, string $name): string
    {
        $all = Routine::listForUser($userId);

        if ($all === []) {
            return 'No tiene ninguna rutina.';
        }

        if ($name !== '') {
            $found = array_values(array_filter($all, static fn (array $r): bool => self::contains((string) $r['name'], $name)));
            if ($found === []) {
                return 'No hay ninguna rutina con ese nombre. Tiene: ' . self::names($all) . '.';
            }
        } else {
            $found = array_values(array_filter($all, static fn (array $r): bool => (int) $r['is_active'] === 1));
            $found = $found === [] ? array_slice($all, 0, 1) : $found;
        }

        $shown = array_slice($found, 0, 3);
        $parts = [];
        foreach ($shown as $r) {
            $parts[] = self::routineText($userId, (int) $r['id']);
        }

        $ids  = array_column($shown, 'id');
        $rest = array_filter($all, static fn (array $r): bool => !in_array($r['id'], $ids, true));
        if ($rest !== []) {
            $parts[] = 'Otras rutinas suyas (pídelas por su nombre): ' . self::names($rest) . '.';
        }

        return implode("\n\n", $parts);
    }

    private static function routineText(int $userId, int $id): string
    {
        $routine = Routine::withDays($id, $userId);
        if ($routine === null) {
            return '';
        }

        $lines = ['RUTINA «' . $routine['name'] . '»' . ((int) $routine['is_active'] === 1 ? ' (la usa ahora)' : ' (guardada)')];
        if (trim((string) ($routine['description'] ?? '')) !== '') {
            $lines[] = 'Descripción: ' . trim((string) $routine['description']);
        }

        foreach ($routine['days'] as $day) {
            $lines[] = 'Día «' . $day['name'] . '»' . ($day['exercises'] === [] ? ': sin ejercicios' : '');
            foreach ($day['exercises'] as $re) {
                $lines[] = '- ' . $re['name'] . ' (' . Exercise::groupLabel((string) $re['muscle_group']) . ', '
                    . mb_strtolower(Exercise::equipmentLabel((string) $re['equipment'])) . '): ' . TrainingAnalysisService::targetText($re)
                    . (!empty($re['superset_group']) ? ' · superserie ' . $re['superset_group'] : '')
                    . (trim((string) ($re['notes'] ?? '')) !== '' ? ' · nota: ' . trim((string) $re['notes']) : '');
            }
        }

        return implode("\n", $lines);
    }

    /** @param array<string, mixed> $args */
    private static function sessions(int $userId, array $args): string
    {
        $from     = self::date($args, 'desde');
        $to       = self::date($args, 'hasta');
        $wanted   = self::str($args, 'ejercicio');
        $exercise = null;

        if ($wanted !== '') {
            $exercise = self::findExercise($userId, $wanted);
            if ($exercise === null) {
                return self::exerciseNotFound($userId, $wanted);
            }
        }

        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $where  = 's.user_id = ?';
        $params = [$userId];
        if ($from !== null) {
            $where   .= ' AND s.session_date >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $where   .= ' AND s.session_date <= ?';
            $params[] = $to;
        }
        if ($exercise !== null) {
            $where   .= ' AND EXISTS (SELECT 1 FROM workout_sets x WHERE x.session_id = s.id AND x.exercise_id = ?)';
            $params[] = (int) $exercise['id'];
        }

        $total = (int) Database::value("SELECT COUNT(*) FROM workout_sessions s WHERE $where", $params);
        if ($total === 0) {
            return 'No hay entrenos' . ($exercise !== null ? ' con ' . $exercise['name'] : '') . ' en esas fechas.';
        }

        // Sin fechas: los últimos, con todas sus series.
        $limit = $from === null && $to === null ? self::DETAILED_SESSIONS : self::MAX_SESSIONS;
        $rows  = Database::fetchAll(
            "SELECT s.*, d.name AS day_name, r.name AS routine_name,
                    (SELECT COUNT(*) FROM workout_sets ws WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS sets_count,
                    (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS volume
             FROM workout_sessions s
             LEFT JOIN routine_days d ON d.id = s.routine_day_id
             LEFT JOIN routines r     ON r.id = d.routine_id
             WHERE $where
             ORDER BY s.session_date DESC, s.id DESC
             LIMIT $limit",
            $params
        );

        $lines = [plural($total, 'entreno', 'entrenos') . ' en total' . (count($rows) < $total ? '; se ven los ' . count($rows) . ' más recientes' : '') . '.'];

        if (count($rows) > self::DETAILED_SESSIONS) {
            foreach ($rows as $s) {
                $lines[] = '- ' . self::sessionLine($s);
            }
            $lines[] = 'Para ver las series, pide un periodo más corto.';

            return implode("\n", $lines);
        }

        $bySession = self::setsOf(array_map(static fn (array $s): int => (int) $s['id'], $rows), $exercise !== null ? (int) $exercise['id'] : null);
        $lines[]   = 'Las series van como peso en kg × repeticiones; 0 kg es sin peso añadido; «esf.» es el esfuerzo de 1 a 10; «de ayuda» es lo que descarga la máquina asistida (menos es mejor).';
        foreach ($rows as $s) {
            $lines[] = '';
            $lines[] = self::sessionLine($s);
            if (trim((string) ($s['notes'] ?? '')) !== '') {
                $lines[] = '  Nota: ' . trim((string) $s['notes']);
            }
            foreach ($bySession[(int) $s['id']] ?? [] as $exerciseName => $sets) {
                $lines[] = '  - ' . $exerciseName . ': ' . TrainingAnalysisService::setsText($sets);
            }
        }

        return implode("\n", $lines);
    }

    private static function exercise(int $userId, string $name, int $days): string
    {
        $exercise = $name === '' ? null : self::findExercise($userId, $name);
        if ($exercise === null) {
            return self::exerciseNotFound($userId, $name);
        }

        $id    = (int) $exercise['id'];
        $lines = [$exercise['name'] . ' (' . Exercise::groupLabel((string) $exercise['muscle_group']) . ', '
            . mb_strtolower(Exercise::equipmentLabel((string) $exercise['equipment'])) . ')'];
        $last  = WorkoutSet::lastPerformance($userId, $id);

        if ($last === null) {
            $lines[] = 'Nunca lo ha registrado.';
        } else {
            $lines[] = 'Última vez (' . $last['date'] . '): ' . TrainingAnalysisService::setsText($last['sets']);

            foreach (PersonalRecord::latestForExercise($userId, $id) as $r) {
                $lines[] = 'Récord · ' . PersonalRecord::kindLabel((string) $r['kind']) . ': ' . number_value((float) $r['value'], 1)
                    . ' kg (' . substr((string) $r['achieved_at'], 0, 10) . ')';
            }

            $points = WorkoutSet::exerciseProgress($userId, $id, $days);
            $lines[] = "Evolución en los últimos $days días (" . plural(count($points), 'día', 'días') . ' con este ejercicio):';
            foreach (self::sample($points, 40) as $p) {
                $text = $p['least_assist'] !== null
                    ? 'ayuda mínima ' . number_value((float) $p['least_assist'], 1) . ' kg'
                    : 'mejor peso ' . number_value((float) $p['top_weight'], 1) . ' kg'
                        . ($p['best_1rm'] !== null ? ', fuerza estimada a 1 repetición ' . number_value((float) $p['best_1rm'], 1) . ' kg' : '');
                $lines[] = '- ' . $p['session_date'] . ': ' . $text . ', ' . (int) $p['total_reps'] . ' repeticiones en total';
            }
        }

        $note = ExerciseNote::textFor($userId, $id);
        if ($note !== '') {
            $lines[] = 'Su nota: ' . $note;
        }

        return implode("\n", $lines);
    }

    /** @param array<string, mixed> $args */
    private static function summary(int $userId, array $args): string
    {
        [$from, $to] = self::range($args, 28);
        $length      = (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days + 1;
        $prevTo      = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
        $prevFrom    = (new DateTimeImmutable($from))->modify("-$length days")->format('Y-m-d');

        $lines = [
            "Del $from al $to: " . self::totalsText(self::totals($userId, $from, $to)),
            "Periodo anterior ($prevFrom al $prevTo): " . self::totalsText(self::totals($userId, $prevFrom, $prevTo)),
        ];

        $join = 'FROM workout_sets ws
                 INNER JOIN workout_sessions s ON s.id = ws.session_id
                 INNER JOIN exercises e        ON e.id = ws.exercise_id
                 WHERE ws.user_id = ? AND ws.is_warmup = 0 AND s.session_date BETWEEN ? AND ?';

        $muscles = Database::fetchAll("SELECT e.muscle_group, COUNT(*) AS n, COUNT(DISTINCT s.session_date) AS d $join GROUP BY e.muscle_group ORDER BY n DESC", [$userId, $from, $to]);
        if ($muscles !== []) {
            $lines[] = 'Series por músculo: ' . implode(', ', array_map(
                static fn (array $m): string => Exercise::groupLabel((string) $m['muscle_group']) . ' ' . $m['n'] . ' (' . plural((int) $m['d'], 'día', 'días') . ')',
                $muscles
            )) . '.';
        }

        $top = Database::fetchAll("SELECT e.name, COUNT(*) AS n, MAX(ws.weight_kg) AS w $join GROUP BY e.id, e.name ORDER BY n DESC LIMIT 12", [$userId, $from, $to]);
        if ($top !== []) {
            $lines[] = 'Ejercicios más hechos: ' . implode(', ', array_map(
                static fn (array $x): string => $x['name'] . ' (' . plural((int) $x['n'], 'serie', 'series')
                    . ((float) $x['w'] > 0 ? ', máximo ' . number_value((float) $x['w'], 1) . ' kg' : '') . ')',
                $top
            )) . '.';
        }

        $weeks = Database::fetchAll("SELECT MIN(s.session_date) AS ini, COUNT(DISTINCT s.id) AS n, COUNT(*) AS sets_n, SUM(ws.weight_kg * ws.reps) AS vol $join GROUP BY YEARWEEK(s.session_date, 3) ORDER BY ini", [$userId, $from, $to]);
        if (count($weeks) > 1) {
            $lines[] = 'Por semanas:';
            foreach (array_slice($weeks, -53) as $w) {
                $lines[] = '- semana del ' . $w['ini'] . ': ' . plural((int) $w['n'], 'entreno', 'entrenos') . ', ' . $w['sets_n'] . ' series, ' . format_number((float) $w['vol'], 0) . ' kg';
            }
        }

        $records = Database::fetchAll(
            'SELECT pr.kind, pr.value, pr.achieved_at, e.name FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.user_id = ? AND pr.achieved_at >= ? AND pr.achieved_at < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY pr.achieved_at DESC LIMIT 30',
            [$userId, $from, $to]
        );
        $lines[] = $records === [] ? 'Récords en el periodo: ninguno.' : 'Récords en el periodo:';
        foreach ($records as $r) {
            $lines[] = '- ' . $r['name'] . ' · ' . PersonalRecord::kindLabel((string) $r['kind']) . ': ' . number_value((float) $r['value'], 1) . ' kg (' . substr((string) $r['achieved_at'], 0, 10) . ')';
        }

        return implode("\n", $lines);
    }

    /** @param array<string, mixed> $args */
    private static function meals(int $userId, array $args): string
    {
        [$from, $to] = self::range($args, 7);
        $days        = MealEntry::totalsBetween($userId, $from, $to);

        if ($days === []) {
            return "No hay comidas apuntadas del $from al $to.";
        }

        $macros = static fn (array $r): string => sprintf('%d kcal (P %dg / HC %dg / G %dg)', round((float) $r['kcal']), round((float) $r['protein_g']), round((float) $r['carbs_g']), round((float) $r['fat_g']));
        $lines  = [plural(count($days), 'día', 'días') . " con comidas apuntadas del $from al $to."];
        foreach (array_slice($days, -92) as $d) {
            $lines[] = '- ' . $d['entry_date'] . ': ' . $macros($d);
        }

        if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days < 7) {
            $entries = Database::fetchAll(
                "SELECT entry_date, meal_type, label, quantity_g, kcal, protein_g, carbs_g, fat_g FROM meal_entries
                 WHERE user_id = ? AND status = 'logged' AND entry_date BETWEEN ? AND ?
                 ORDER BY entry_date, FIELD(meal_type, 'breakfast', 'lunch', 'snack', 'dinner'), id LIMIT 200",
                [$userId, $from, $to]
            );
            $lines[] = 'Detalle:';
            foreach ($entries as $x) {
                $lines[] = '- ' . $x['entry_date'] . ' ' . mb_strtolower(MealEntry::mealLabel((string) $x['meal_type'])) . ': ' . $x['label']
                    . ($x['quantity_g'] !== null ? ' ' . number_value((float) $x['quantity_g'], 0) . ' g' : '') . ', ' . $macros($x);
            }
        }

        return implode("\n", $lines);
    }

    private static function body(int $userId, int $days): string
    {
        $lines   = [];
        $weights = BodyWeight::history($userId, $days);
        $lines[] = $weights === [] ? "No hay pesos apuntados en los últimos $days días." : 'Peso corporal:';
        foreach (self::sample($weights, 40) as $w) {
            $lines[] = '- ' . $w['measured_on'] . ': ' . number_value((float) $w['weight_kg'], 1) . ' kg'
                . ($w['body_fat_pct'] !== null ? ', ' . number_value((float) $w['body_fat_pct'], 1) . ' % de grasa' : '');
        }

        $fields   = ['neck_cm' => 'cuello', 'chest_cm' => 'pecho', 'waist_cm' => 'cintura', 'hips_cm' => 'cadera', 'arm_cm' => 'brazo', 'thigh_cm' => 'muslo', 'calf_cm' => 'gemelo'];
        $measures = Database::fetchAll('SELECT * FROM body_measurements WHERE user_id = ? AND measured_on >= (CURDATE() - INTERVAL ' . $days . ' DAY) ORDER BY measured_on DESC LIMIT 12', [$userId]);
        if ($measures !== []) {
            $lines[] = 'Medidas (cm):';
            foreach ($measures as $m) {
                $parts = [];
                foreach ($fields as $field => $label) {
                    if ($m[$field] !== null) {
                        $parts[] = $label . ' ' . number_value((float) $m[$field], 1);
                    }
                }
                $lines[] = '- ' . $m['measured_on'] . ': ' . implode(', ', $parts);
            }
        }

        $kinds = ['weight' => 'peso corporal', 'exercise_weight' => 'peso en', 'e1rm' => 'fuerza estimada en', 'workouts_per_week' => 'entrenos por semana', 'streak' => 'racha', 'waist_cm' => 'cintura (cm)', 'custom_number' => 'propio'];
        $state = ['active' => 'en marcha', 'achieved' => 'conseguido', 'missed' => 'no llegó a tiempo', 'abandoned' => 'abandonado'];
        $goals = Database::fetchAll('SELECT g.*, e.name AS exercise_name FROM goals g LEFT JOIN exercises e ON e.id = g.exercise_id WHERE g.user_id = ? ORDER BY g.status = \'active\' DESC, g.id DESC LIMIT 15', [$userId]);
        $lines[] = $goals === [] ? 'No se ha puesto objetivos.' : 'Objetivos:';
        foreach ($goals as $g) {
            $lines[] = '- ' . trim(($kinds[$g['kind']] ?? '') . ' ' . ($g['exercise_name'] ?? '')) . (trim((string) $g['label']) !== '' ? ' («' . $g['label'] . '»)' : '')
                . ': llegar a ' . number_value((float) $g['target_value'], 1) . ' ' . $g['unit']
                . ($g['start_value'] !== null ? ' desde ' . number_value((float) $g['start_value'], 1) : '')
                . ($g['target_date'] !== null ? ' antes del ' . $g['target_date'] : '') . ' · ' . ($state[$g['status']] ?? $g['status']);
        }

        return implode("\n", $lines);
    }

    /** @param array<string, mixed> $args */
    private static function catalogue(int $userId, array $args): string
    {
        $group     = self::str($args, 'musculo');
        $equipment = self::str($args, 'material');
        $group     = isset(Exercise::MUSCLE_GROUPS[$group]) ? $group : null;
        $equipment = isset(Exercise::EQUIPMENT[$equipment]) ? $equipment : null;
        $text      = self::str($args, 'texto');
        $found     = array_values(array_filter(
            Exercise::available($userId),
            static fn (array $x): bool => Exercise::matches($x, $text, $group, $equipment)
        ));

        if ($found === []) {
            return 'No hay ejercicios que coincidan en la aplicación.';
        }

        return plural(count($found), 'ejercicio', 'ejercicios') . ":\n" . implode("\n", array_map(
            static fn (array $x): string => '- ' . $x['name'] . ' (' . Exercise::groupLabel((string) $x['muscle_group']) . ', ' . mb_strtolower(Exercise::equipmentLabel((string) $x['equipment'])) . ')',
            array_slice($found, 0, 60)
        ));
    }

    // -----------------------------------------------------------------
    // Piezas
    // -----------------------------------------------------------------

    /** «2026-12-19 · Full Body A, Empuje · 12 series, 4.300 kg · 55 min · sensación 3 de 5». */
    private static function sessionLine(array $s): string
    {
        $name = !empty($s['day_name'])
            ? $s['routine_name'] . ', ' . $s['day_name']
            : (trim((string) ($s['title'] ?? '')) !== '' ? (string) $s['title'] : 'entreno libre');
        $minutes = WorkoutSession::durationMinutes($s);

        return $s['session_date'] . ' · ' . $name . (($s['kind'] ?? 'strength') === 'mobility' ? ' (movilidad)' : '')
            . ' · ' . plural((int) $s['sets_count'], 'serie', 'series') . ', ' . format_number((float) $s['volume'], 0) . ' kg'
            . ($minutes !== null ? ' · ' . $minutes . ' min' : '')
            . (!empty($s['feeling']) ? ' · esfuerzo sentido ' . $s['feeling'] . ' de 5' : '')
            . (empty($s['finished_at']) ? ' · sin terminar' : '');
    }

    /**
     * Series de varias sesiones, por sesión y nombre de ejercicio, en el
     * orden en que se hicieron.
     *
     * @param array<int, int> $ids
     * @return array<int, array<string, array<int, array<string, mixed>>>>
     */
    private static function setsOf(array $ids, ?int $exerciseId): array
    {
        if ($ids === []) {
            return [];
        }

        $params = $ids;
        $extra  = '';
        if ($exerciseId !== null) {
            $extra    = ' AND ws.exercise_id = ?';
            $params[] = $exerciseId;
        }

        $out = [];
        foreach (Database::fetchAll(
            'SELECT ws.*, e.name FROM workout_sets ws INNER JOIN exercises e ON e.id = ws.exercise_id
             WHERE ws.session_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' . $extra . ' ORDER BY ws.id',
            $params
        ) as $set) {
            $out[(int) $set['session_id']][(string) $set['name']][] = $set;
        }

        return $out;
    }

    /** @return array{sessions:int, days:int, sets:int, volume:float} */
    private static function totals(int $userId, string $from, string $to): array
    {
        $row = Database::fetch(
            'SELECT COUNT(DISTINCT s.id) AS sessions, COUNT(DISTINCT s.session_date) AS days, COUNT(ws.id) AS n,
                    COALESCE(SUM(ws.weight_kg * ws.reps), 0) AS volume
             FROM workout_sessions s
             LEFT JOIN workout_sets ws ON ws.session_id = s.id AND ws.is_warmup = 0
             WHERE s.user_id = ? AND s.session_date BETWEEN ? AND ?',
            [$userId, $from, $to]
        );

        return ['sessions' => (int) $row['sessions'], 'days' => (int) $row['days'], 'sets' => (int) $row['n'], 'volume' => (float) $row['volume']];
    }

    /** @param array{sessions:int, days:int, sets:int, volume:float} $t */
    private static function totalsText(array $t): string
    {
        return $t['sessions'] === 0
            ? 'ningún entreno.'
            : plural($t['sessions'], 'entreno', 'entrenos') . ' en ' . plural($t['days'], 'día', 'días') . ', ' . $t['sets'] . ' series, ' . format_number($t['volume'], 0) . ' kg levantados.';
    }

    /** El ejercicio que mejor encaja: primero los que ha hecho, luego el catálogo. */
    private static function findExercise(int $userId, string $name): ?array
    {
        $done  = array_flip(array_map('intval', array_column(WorkoutSet::trainedExercises($userId), 'id')));
        $best  = null;
        $score = -1;

        foreach (Exercise::available($userId) as $x) {
            if (!Exercise::matches($x, $name)) {
                continue;
            }
            $s = (isset($done[(int) $x['id']]) ? 2 : 0) + (normalize_text((string) $x['name']) === normalize_text($name) ? 4 : 0);
            if ($s > $score || ($s === $score && mb_strlen((string) $x['name']) < mb_strlen((string) $best['name']))) {
                [$best, $score] = [$x, $s];
            }
        }

        return $best;
    }

    private static function exerciseNotFound(int $userId, string $name): string
    {
        $done = array_column(WorkoutSet::trainedExercises($userId), 'name');

        return 'No hay ningún ejercicio que encaje con «' . $name . '». '
            . ($done === [] ? 'Aún no ha registrado ninguno.' : 'Los que ha hecho: ' . implode(', ', array_slice($done, 0, 60)) . '.');
    }

    /** @param array<int, array<string, mixed>> $routines */
    private static function names(array $routines): string
    {
        return implode(', ', array_map(static fn (array $r): string => '«' . $r['name'] . '»', array_slice(array_values($routines), 0, 30)));
    }

    private static function contains(string $text, string $words): bool
    {
        $text = normalize_text($text);
        foreach (preg_split('/\s+/', normalize_text($words), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (!str_contains($text, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Como mucho $max filas repartidas, siempre con la primera y la última.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private static function sample(array $rows, int $max): array
    {
        $n = count($rows);
        if ($n <= $max) {
            return $rows;
        }

        $out = [];
        for ($i = 0; $i < $max; $i++) {
            $out[] = $rows[(int) round($i * ($n - 1) / ($max - 1))];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $args
     * @return array{0:string, 1:string}
     */
    private static function range(array $args, int $defaultDays): array
    {
        $to   = self::date($args, 'hasta') ?? today();
        $from = self::date($args, 'desde') ?? (new DateTimeImmutable($to))->modify('-' . ($defaultDays - 1) . ' days')->format('Y-m-d');

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    /** @param array<string, mixed> $args */
    private static function date(array $args, string $key): ?string
    {
        $value = self::str($args, $key);
        $date  = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value && $value >= '1990-01-01' && $value <= '2100-12-31' ? $value : null;
    }

    /** @param array<string, mixed> $args */
    private static function str(array $args, string $key): string
    {
        $value = $args[$key] ?? '';

        return is_scalar($value) ? mb_substr(trim((string) $value), 0, 120) : '';
    }

    /** @param array<string, mixed> $args */
    private static function int(array $args, string $key, int $default, int $min, int $max): int
    {
        $value = $args[$key] ?? null;

        return is_numeric($value) ? max($min, min($max, (int) $value)) : $default;
    }
}
