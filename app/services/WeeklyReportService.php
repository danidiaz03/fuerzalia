<?php
/**
 * Fuerzalia - Resumen semanal por correo.
 *
 * Lo usan tanto el script de cron (database/cron/resumen-semanal.php,
 * por SSH) como su versión web (public/cron.php?tarea=resumen-semanal,
 * para hostings sin acceso SSH). Construye el correo y lo envía con
 * MailService; la tabla `weekly_reports` (UNIQUE user_id + week_start)
 * es lo que garantiza no mandar el mismo resumen dos veces.
 *
 * La "semana" es la de calendario (lunes a domingo) que contiene la
 * fecha en la que se ejecuta: si se lanza en domingo (el caso normal,
 * programado a las 18:00), es la semana que acaba de terminar.
 */

declare(strict_types=1);

final class WeeklyReportService
{
    /**
     * Recorre los usuarios activos con la preferencia activada y les
     * envía el resumen si no lo tenían ya para esta semana.
     *
     * @return array{week_start: string, total: int, sent: int, skipped: int, failed: int}
     */
    public static function sendPendingReports(): array
    {
        $weekStart = self::currentWeekStart();
        $users     = self::usersWithWeeklyEmail();

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($users as $user) {
            $userId = (int) $user['id'];

            if (self::alreadySent($userId, $weekStart)) {
                $skipped++;
                continue;
            }

            if (self::sendReportForUser($userId)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'week_start' => $weekStart,
            'total'      => count($users),
            'sent'       => $sent,
            'skipped'    => $skipped,
            'failed'     => $failed,
        ];
    }

    /**
     * Usuarios con el resumen semanal activado (sección "infraestructura":
     * lo usa también database/cron/trabajos.php, que encola un trabajo por
     * usuario pendiente en vez de mandar los correos uno detrás de otro
     * dentro de la misma petición de cron).
     *
     * @return array<int, array{id:int, name:string, email:string}>
     */
    public static function usersWithWeeklyEmail(): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.name, u.email
             FROM users u
             INNER JOIN user_profiles p ON p.user_id = u.id
             WHERE u.is_active = 1 AND p.weekly_email = 1
               AND u.guest_expires_at IS NULL'
        );
    }

    /** ¿A este usuario ya le toca el resumen de la semana en curso y aún no se le mandó? */
    public static function isPendingForUser(int $userId): bool
    {
        return !self::alreadySent($userId, self::currentWeekStart());
    }

    /**
     * Construye y envía el resumen semanal a UN usuario. Es lo que ejecuta
     * el trabajo en cola 'weekly_email' (ver JobQueue y
     * database/cron/trabajos.php), pero también sirve para mandarlo
     * directamente sin pasar por la cola.
     */
    public static function sendReportForUser(int $userId): bool
    {
        $weekStart = self::currentWeekStart();
        $user      = User::find($userId);

        if ($user === null) {
            return false;
        }

        $report = self::buildForUser($userId, (string) $user['name'], $weekStart);
        $ok     = MailService::send((string) $user['email'], $report['subject'], $report['html'], $report['text']);

        if ($ok) {
            self::markSent($userId, $weekStart);
        } else {
            Logger::warning('No se pudo enviar el resumen semanal', ['user_id' => $userId, 'week_start' => $weekStart]);
        }

        return $ok;
    }

    /** Lunes de la semana de calendario en curso, en formato Y-m-d. */
    public static function currentWeekStart(): string
    {
        return date('Y-m-d', strtotime('monday this week'));
    }

    /** ¿Ya se le envió el resumen de esa semana a ese usuario? */
    private static function alreadySent(int $userId, string $weekStart): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM weekly_reports WHERE user_id = ? AND week_start = ?',
            [$userId, $weekStart]
        ) > 0;
    }

    /** Marca la semana como enviada. Idempotente ante una carrera. */
    private static function markSent(int $userId, string $weekStart): void
    {
        Database::query(
            'INSERT INTO weekly_reports (user_id, week_start) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$userId, $weekStart]
        );
    }

    // -----------------------------------------------------------------
    // Contenido del correo
    // -----------------------------------------------------------------

    /**
     * @return array{subject: string, html: string, text: string}
     */
    private static function buildForUser(int $userId, string $name, string $weekStart): array
    {
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
        $profile = UserProfile::forUser($userId);

        // --- Entrenos ---
        $sessionsRow = Database::fetch(
            'SELECT COUNT(*) AS sessions, COUNT(DISTINCT session_date) AS days
             FROM workout_sessions WHERE user_id = ? AND session_date BETWEEN ? AND ?',
            [$userId, $weekStart, $weekEnd]
        ) ?? ['sessions' => 0, 'days' => 0];

        $volumeRow = Database::fetch(
            'SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) AS volume
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0 AND s.session_date BETWEEN ? AND ?',
            [$userId, $weekStart, $weekEnd]
        ) ?? ['volume' => 0];

        $sessions = (int) $sessionsRow['sessions'];
        $trainingDays = (int) $sessionsRow['days'];
        $volume = (float) $volumeRow['volume'];

        // --- Récords nuevos de la semana ---
        $records = self::newRecordsInRange($userId, $weekStart, $weekEnd);

        // --- Nutrición ---
        $mealRows = MealEntry::totalsBetween($userId, $weekStart, $weekEnd);
        $mealDays = count($mealRows);
        $avgKcal  = 0.0;
        $avgProtein = 0.0;
        $avgCarbs   = 0.0;
        $avgFat     = 0.0;

        if ($mealDays > 0) {
            foreach ($mealRows as $row) {
                $avgKcal    += (float) $row['kcal'];
                $avgProtein += (float) $row['protein_g'];
                $avgCarbs   += (float) $row['carbs_g'];
                $avgFat     += (float) $row['fat_g'];
            }
            $avgKcal    = round($avgKcal / $mealDays, 0);
            $avgProtein = round($avgProtein / $mealDays, 0);
            $avgCarbs   = round($avgCarbs / $mealDays, 0);
            $avgFat     = round($avgFat / $mealDays, 0);
        }

        $targetKcal = (int) ($profile['target_kcal'] ?? 0);

        // --- Peso ---
        $weightChange7  = BodyWeight::change($userId, 7);
        $weightChange30 = BodyWeight::change($userId, 30);
        $latestWeight   = BodyWeight::latest($userId);

        // --- Consejos para la semana que viene, con reglas simples ---
        $tips = self::buildTips($mealDays, $sessions, $profile, $weightChange7);

        $appUrl        = rtrim((string) config('app.url', ''), '/');
        // OJO: no se usa el helper url() aquí. Este servicio también lo
        // invoca el script de cron por CLI, donde no hay una petición
        // web real detrás y base_path_uri() (de la que depende url())
        // devolvería basura al mirar $_SERVER['SCRIPT_NAME']. app.url ya
        // es la URL pública completa, así que basta con concatenar la
        // ruta tal cual.
        $unsubscribeUrl = $appUrl . '/email/baja?u=' . $userId . '&t=' . self::unsubscribeToken($userId);

        $rangeLabel = format_date($weekStart) . ' - ' . format_date($weekEnd);

        // ---------------------------------------------------------------
        // HTML
        // ---------------------------------------------------------------
        $html = '<p>Hola ' . e($name) . ',</p>'
            . '<p>Este es tu resumen de la semana del ' . e($rangeLabel) . ':</p>';

        $html .= '<h3 style="margin:20px 0 6px;font-size:15px;color:#c2410c;">Entrenos</h3>'
            . '<p style="margin:0 0 4px;">'
            . ($sessions === 0
                ? 'No registraste ningún entreno esta semana.'
                : sprintf(
                    '%d entreno%s en %d día%s, %s kg levantados en total.',
                    $sessions,
                    $sessions === 1 ? '' : 's',
                    $trainingDays,
                    $trainingDays === 1 ? '' : 's',
                    number_format($volume, 0, ',', '.')
                ))
            . '</p>';

        if ($records !== []) {
            $html .= '<p style="margin:4px 0 0;"><strong>Récords nuevos:</strong></p><ul style="margin:4px 0;padding-left:20px;">';
            foreach ($records as $record) {
                $html .= '<li>' . e((string) $record['exercise_name']) . ': '
                    . number_format((float) $record['estimated_1rm'], 1, ',', '.') . ' kg (1RM estimado)</li>';
            }
            $html .= '</ul>';
        }

        $html .= '<h3 style="margin:20px 0 6px;font-size:15px;color:#c2410c;">Nutrición</h3>';

        if ($mealDays === 0) {
            $html .= '<p style="margin:0;">No registraste ninguna comida esta semana.</p>';
        } else {
            $html .= '<p style="margin:0;">'
                . 'Media de ' . number_format($avgKcal, 0, ',', '.') . ' kcal/día'
                . ($targetKcal > 0 ? ' (tu objetivo son ' . number_format($targetKcal, 0, ',', '.') . ')' : '')
                . ', con ' . number_format($avgProtein, 0, ',', '.') . ' g de proteína, '
                . number_format($avgCarbs, 0, ',', '.') . ' g de hidratos y '
                . number_format($avgFat, 0, ',', '.') . ' g de grasa de media. '
                . 'Registraste comidas ' . $mealDays . ' de 7 días.'
                . '</p>';
        }

        $html .= '<h3 style="margin:20px 0 6px;font-size:15px;color:#c2410c;">Peso</h3>';

        if ($latestWeight === null) {
            $html .= '<p style="margin:0;">Todavía no has anotado ningún peso.</p>';
        } else {
            $html .= '<p style="margin:0;">Último registro: ' . number_format((float) $latestWeight['weight_kg'], 1, ',', '.') . ' kg. '
                . self::changeSentence('En 7 días', $weightChange7)
                . ' ' . self::changeSentence('En 30 días', $weightChange30)
                . '</p>';
        }

        $html .= '<h3 style="margin:20px 0 6px;font-size:15px;color:#c2410c;">La semana que viene</h3>'
            . '<ul style="margin:4px 0;padding-left:20px;">';
        foreach ($tips as $tip) {
            $html .= '<li>' . e($tip) . '</li>';
        }
        $html .= '</ul>';

        // metas-e-informes: si esta semana termina el mes (es su último
        // día), enlazamos al informe mensual completo.
        $monthReportUrl = self::monthReportUrlIfMonthEnds($weekEnd, $appUrl);

        if ($monthReportUrl !== null) {
            $html .= '<p style="margin:12px 0 0;"><a href="' . e($monthReportUrl) . '" style="color:#c2410c;">'
                . 'Ver el informe completo del mes →</a></p>';
        }

        $html .= '<p style="margin-top:20px;"><a href="' . e($appUrl . '/') . '" '
            . 'style="display:inline-block;background:#c2410c;color:#fff;text-decoration:none;'
            . 'padding:10px 18px;border-radius:8px;font-weight:600;">Abrir Fuerzalia</a></p>';

        $html .= '<p style="margin-top:24px;font-size:11px;color:#9aa5b1;">'
            . '¿No quieres recibir este correo cada semana? '
            . '<a href="' . e($unsubscribeUrl) . '" style="color:#9aa5b1;">Darte de baja del resumen semanal</a>.'
            . '</p>';

        // ---------------------------------------------------------------
        // Texto plano
        // ---------------------------------------------------------------
        $textLines = [
            'Hola ' . $name . ',',
            '',
            'Tu resumen de la semana del ' . $rangeLabel . ':',
            '',
            'ENTRENOS',
            $sessions === 0
                ? 'No registraste ningún entreno esta semana.'
                : sprintf('%d entreno(s) en %d día(s), %s kg levantados en total.', $sessions, $trainingDays, number_format($volume, 0, ',', '.')),
        ];

        foreach ($records as $record) {
            $textLines[] = 'Récord: ' . $record['exercise_name'] . ' - ' . number_format((float) $record['estimated_1rm'], 1, ',', '.') . ' kg';
        }

        $textLines[] = '';
        $textLines[] = 'NUTRICIÓN';
        $textLines[] = $mealDays === 0
            ? 'No registraste ninguna comida esta semana.'
            : sprintf('Media de %s kcal/día. Comidas registradas %d de 7 días.', number_format($avgKcal, 0, ',', '.'), $mealDays);

        $textLines[] = '';
        $textLines[] = 'PESO';
        $textLines[] = $latestWeight === null
            ? 'Todavía no has anotado ningún peso.'
            : 'Último: ' . number_format((float) $latestWeight['weight_kg'], 1, ',', '.') . ' kg. '
                . self::changeSentence('En 7 días', $weightChange7) . ' ' . self::changeSentence('En 30 días', $weightChange30);

        $textLines[] = '';
        $textLines[] = 'LA SEMANA QUE VIENE';
        foreach ($tips as $tip) {
            $textLines[] = '- ' . $tip;
        }

        if ($monthReportUrl !== null) {
            $textLines[] = '';
            $textLines[] = 'Informe completo del mes: ' . $monthReportUrl;
        }

        $textLines[] = '';
        $textLines[] = 'Abre Fuerzalia: ' . $appUrl . '/';
        $textLines[] = '';
        $textLines[] = 'Darte de baja del resumen semanal: ' . $unsubscribeUrl;

        return [
            'subject' => 'Tu resumen semanal de Fuerzalia (' . $rangeLabel . ')',
            'html'    => MailService::layout('Resumen semanal', $html),
            'text'    => implode("\n", $textLines),
        ];
    }

    /** Frase "En 7 días: +0,80 kg." o "" si no hay dato. */
    private static function changeSentence(string $label, ?float $value): string
    {
        if ($value === null) {
            return '';
        }

        $sign = $value > 0 ? '+' : '';

        return $label . ': ' . $sign . number_format($value, 2, ',', '.') . ' kg.';
    }

    /**
     * Récords (1RM estimado) conseguidos dentro del rango, que de verdad
     * son nuevos: no se había llegado a ese nivel antes del rango.
     *
     * @return array<int, array{exercise_name: string, estimated_1rm: float}>
     */
    private static function newRecordsInRange(int $userId, string $from, string $to): array
    {
        return Database::fetchAll(
            'SELECT e.name AS exercise_name, MAX(ws.estimated_1rm) AS estimated_1rm
             FROM workout_sets ws
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0 AND ws.estimated_1rm IS NOT NULL
               AND s.session_date BETWEEN ? AND ?
               AND ws.estimated_1rm = (
                    SELECT MAX(w2.estimated_1rm) FROM workout_sets w2
                    WHERE w2.user_id = ws.user_id AND w2.exercise_id = ws.exercise_id
               )
               AND NOT EXISTS (
                    SELECT 1 FROM workout_sets w3
                    INNER JOIN workout_sessions s3 ON s3.id = w3.session_id
                    WHERE w3.user_id = ws.user_id AND w3.exercise_id = ws.exercise_id
                      AND w3.is_warmup = 0 AND w3.estimated_1rm IS NOT NULL
                      AND s3.session_date < ?
                      AND w3.estimated_1rm >= ws.estimated_1rm
               )
             GROUP BY e.name
             ORDER BY estimated_1rm DESC
             LIMIT 5',
            [$userId, $from, $to, $from]
        );
    }

    /**
     * Consejos para la semana que viene, con reglas simples (nada de IA).
     *
     * @param array<string, mixed> $profile
     * @return array<int, string>
     */
    private static function buildTips(int $mealDays, int $sessions, array $profile, ?float $weightChange7): array
    {
        $tips = [];

        if ($mealDays < 5) {
            $tips[] = "Has registrado comidas {$mealDays} de 7 días: apunta al menos 5 para que las medias signifiquen algo.";
        }

        if ($sessions < 2) {
            $tips[] = $sessions === 0
                ? 'No entrenaste esta semana: aunque sea un entreno corto, ayuda a no perder la rutina.'
                : "Solo entrenaste {$sessions} vez esta semana: intenta llegar al menos a 2 o 3.";
        }

        $goal = (string) ($profile['goal'] ?? 'maintain');

        if ($weightChange7 === null) {
            $tips[] = 'No anotaste tu peso esta semana: pésate al menos una vez, siempre en condiciones parecidas.';
        } elseif ($goal === 'lose_fat' && $weightChange7 > 0.3) {
            $tips[] = 'Tu peso ha subido esta semana con el objetivo de perder grasa: revisa las raciones antes de tocar nada más.';
        } elseif ($goal === 'gain_muscle' && $weightChange7 < -0.2) {
            $tips[] = 'Tu peso ha bajado esta semana con el objetivo de ganar músculo: puede que te falten calorías.';
        }

        if ($tips === []) {
            $tips[] = 'Buena semana: mantén el ritmo en entrenos, comidas registradas y peso anotado.';
        }

        return array_slice($tips, 0, 3);
    }

    // -----------------------------------------------------------------
    // Enlace de baja
    // -----------------------------------------------------------------

    /** Token HMAC para el enlace de baja del correo semanal de un usuario. */
    public static function unsubscribeToken(int $userId): string
    {
        return hash_hmac('sha256', 'weekly-unsub:' . $userId, self::secret());
    }

    /** ¿Es válido ese token para ese usuario? Comparación en tiempo constante. */
    public static function verifyUnsubscribeToken(int $userId, string $token): bool
    {
        return $token !== '' && hash_equals(self::unsubscribeToken($userId), $token);
    }

    /**
     * Mismo secreto (y misma lógica de reserva) que usa Crypto para las
     * claves de API: security.encryption_key si está definida, si no se
     * deriva de las credenciales de la base de datos.
     */
    private static function secret(): string
    {
        $configured = trim((string) config('security.encryption_key', ''));

        if ($configured !== '') {
            return $configured;
        }

        return 'fuerzalia|' . config('db.pass', '') . '|' . config('db.name', '') . '|' . config('db.user', '');
    }

    // -----------------------------------------------------------------
    // metas-e-informes
    // -----------------------------------------------------------------

    /**
     * Si $weekEnd es el último día de su mes, la URL del informe mensual
     * de ese mes; si no, null (no siempre coincide: la mayoría de meses
     * no terminan en domingo).
     */
    private static function monthReportUrlIfMonthEnds(string $weekEnd, string $appUrl): ?string
    {
        $lastDayOfMonth = date('Y-m-t', strtotime($weekEnd));

        if ($weekEnd !== $lastDayOfMonth) {
            return null;
        }

        return $appUrl . '/informes/' . date('Y-m', strtotime($weekEnd));
    }
}
