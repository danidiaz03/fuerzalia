<?php
/**
 * Fuerzalia - Registro de auditoría (sección "infraestructura").
 *
 * Cada fila es un hecho de seguridad o de gestión: quién lo hizo (actor_id,
 * NULL si lo hizo un cron), a quién afecta (user_id) y qué pasó (action).
 * Nunca se borra desde la aplicación: es el historial que permite
 * reconstruir "qué pasó" ante una duda o una cuenta comprometida.
 *
 * user_id y actor_id son NULL-ABLE con ON DELETE SET NULL: si se borra la
 * cuenta, el hecho de que se borró sigue en el registro (con el email en
 * meta, porque el user_id ya no sirve para identificar a nadie).
 */

declare(strict_types=1);

final class Audit
{
    /**
     * Registra un evento de auditoría.
     *
     * @param int|null             $userId      a quién afecta (null si es un hecho general)
     * @param int|null             $actorId     quién lo hizo (null = el propio sistema/cron)
     * @param array<string, mixed> $meta        datos extra, sin secretos (nunca contraseñas ni claves)
     */
    public static function log(
        ?int $userId,
        ?int $actorId,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $meta = []
    ): void {
        try {
            Database::insert('audit_log', [
                'user_id'      => $userId,
                'actor_id'     => $actorId,
                'action'       => mb_substr($action, 0, 60),
                'subject_type' => $subjectType === null ? null : mb_substr($subjectType, 0, 60),
                'subject_id'   => $subjectId,
                'ip'           => mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
                'user_agent'   => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                'meta'         => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (Throwable $e) {
            // El registro de auditoría nunca debe tumbar la petición real.
            Logger::warning('No se pudo escribir en audit_log', ['error' => $e->getMessage(), 'action' => $action]);
        }

        // Limpieza periódica de eventos muy antiguos (1 de cada 200 escrituras),
        // igual que login_attempts: conservamos un año, de sobra para revisar
        // un incidente sin que la tabla crezca sin límite.
        if (random_int(1, 200) === 1) {
            Database::query('DELETE FROM audit_log WHERE created_at < (NOW() - INTERVAL 365 DAY)');
        }
    }

    /**
     * Los últimos eventos que afectan a un usuario (los ve él mismo en
     * Perfil > Seguridad): sesiones e inicios recientes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentForUser(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::fetchAll(
            'SELECT * FROM audit_log WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Lista paginada para /admin/auditoria, con filtros opcionales.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public static function search(int $page = 1, string $userQuery = '', string $action = '', string $from = '', string $to = ''): array
    {
        $perPage = 40;
        $page    = max(1, $page);

        $where  = [];
        $params = [];

        if ($userQuery !== '') {
            $where[]  = '(u.name LIKE ? OR u.email LIKE ? OR a.user_id = ?)';
            $params[] = '%' . $userQuery . '%';
            $params[] = '%' . $userQuery . '%';
            $params[] = ctype_digit($userQuery) ? (int) $userQuery : 0;
        }

        if ($action !== '') {
            $where[]  = 'a.action = ?';
            $params[] = $action;
        }

        if ($from !== '') {
            $where[]  = 'a.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }

        if ($to !== '') {
            $where[]  = 'a.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) Database::value(
            'SELECT COUNT(*) FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ' . $whereSql,
            $params
        );

        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT a.*, u.name AS user_name, u.email AS user_email, ac.name AS actor_name
             FROM audit_log a
             LEFT JOIN users u  ON u.id = a.user_id
             LEFT JOIN users ac ON ac.id = a.actor_id
             ' . $whereSql . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Acciones conocidas, para el desplegable de filtro y para traducir la tabla. */
    public const ACTIONS = [
        'login_success'      => 'Inicio de sesión',
        'google_linked'      => 'Cuenta de Google enlazada',
        'login_failed'       => 'Intento de inicio fallido',
        'password_changed'   => 'Cambio de contraseña',
        'email_changed'      => 'Cambio de email',
        'role_changed'       => 'Cambio de rol',
        'account_deleted'    => 'Cuenta borrada',
        'data_exported'      => 'Exportación de datos',
        'ai_key_created'     => 'Clave de IA creada',
        'ai_key_revoked'     => 'Clave de IA revocada',
        'coach_assignment'   => 'Asignación del entrenador',
        'coach_accepted'     => 'Entrenador aceptado',
        'coach_revoked'      => 'Entrenador revocado/finalizado',
        'admin_user_updated' => 'Cambio desde /admin',
    ];

    /** Etiqueta legible de una acción, o la propia clave si no se conoce. */
    public static function actionLabel(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }

    /**
     * Dispositivo aproximado a partir del user-agent: nada de librerías,
     * solo lo básico para que la persona reconozca "sí, fui yo".
     */
    public static function deviceLabel(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        if ($ua === '') {
            return 'Dispositivo desconocido';
        }

        $so = match (true) {
            str_contains($ua, 'iPhone')  => 'iPhone',
            str_contains($ua, 'iPad')    => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS')  => 'Mac',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Linux')   => 'Linux',
            default                      => 'Dispositivo',
        };

        $navegador = match (true) {
            str_contains($ua, 'Edg/')     => 'Edge',
            str_contains($ua, 'Chrome/') && !str_contains($ua, 'Chromium') => 'Chrome',
            str_contains($ua, 'CriOS')    => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome') => 'Safari',
            default                       => '',
        };

        return trim($so . ($navegador !== '' ? ' · ' . $navegador : ''));
    }
}
