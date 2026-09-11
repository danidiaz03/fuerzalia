<?php
/**
 * Fuerzalia - Datos del panel de administración.
 *
 * Todo lo de aquí es AGREGADO a propósito: cuántos usuarios hay, cuántos
 * entran, cuánta IA se gasta, cuánto ocupan las fotos. En ningún momento
 * se leen las comidas, los pesos ni los entrenos de una persona concreta:
 * el administrador lleva la instalación, no cotillea cuentas.
 *
 * Lo único que se ve de cada usuario es lo imprescindible para
 * administrarla: nombre, email enmascarado, rol, alta y último acceso.
 */

declare(strict_types=1);

final class AdminService
{
    /** Usuarios por página en la lista. */
    public const POR_PAGINA = 25;

    /** Líneas de error que se muestran. */
    public const LINEAS_LOG = 50;

    // =================================================================
    // Tarjetas de resumen
    // =================================================================

    /**
     * Los números de cabecera del panel.
     *
     * "Activo" significa haber registrado algo (un entreno o una comida)
     * en el periodo, no haber abierto la aplicación: es lo que de verdad
     * dice si alguien está usando Fuerzalia.
     *
     * @return array<string, int>
     */
    public static function summary(): array
    {
        return [
            'usuarios'      => (int) Database::value('SELECT COUNT(*) FROM users'),
            'activos_cuenta' => (int) Database::value('SELECT COUNT(*) FROM users WHERE is_active = 1'),
            'activos_7'     => self::activeUsers(7),
            'activos_30'    => self::activeUsers(30),
            'entrenadores'  => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'coach'"),
            'admins'        => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'"),
            'relaciones'    => (int) Database::value("SELECT COUNT(*) FROM coach_clients WHERE status = 'active'"),
            'dispositivos'  => (int) Database::value('SELECT COUNT(*) FROM push_subscriptions'),
            'con_push'      => (int) Database::value('SELECT COUNT(DISTINCT user_id) FROM push_subscriptions'),
        ];
    }

    /** Usuarios con al menos un entreno o una comida en los últimos N días. */
    public static function activeUsers(int $days): int
    {
        $days = max(1, min(365, $days));

        return (int) Database::value(
            'SELECT COUNT(*) FROM (
                 SELECT user_id FROM workout_sessions
                  WHERE session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
                 UNION
                 SELECT user_id FROM meal_entries
                  WHERE entry_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             ) AS activos'
        );
    }

    /**
     * Altas por semana, de la más antigua a la más reciente, para la
     * gráfica. Se rellenan las semanas sin ninguna alta con un cero: si
     * no, la gráfica se comprimiría y daría a entender que no hubo hueco.
     *
     * @return array<int, array{semana:string, etiqueta:string, altas:int}>
     */
    public static function signupsPerWeek(int $weeks = 12): array
    {
        $weeks = max(4, min(52, $weeks));

        $rows = Database::fetchAll(
            'SELECT DATE(created_at - INTERVAL WEEKDAY(created_at) DAY) AS semana,
                    COUNT(*) AS altas
             FROM users
             WHERE created_at >= (CURDATE() - INTERVAL ' . ($weeks * 7) . ' DAY)
             GROUP BY semana
             ORDER BY semana ASC'
        );

        $porSemana = [];
        foreach ($rows as $row) {
            $porSemana[(string) $row['semana']] = (int) $row['altas'];
        }

        // Lunes de la semana en curso, hacia atrás.
        $lunes  = new DateTimeImmutable('monday this week');
        $salida = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $dia   = $lunes->modify('-' . $i . ' week');
            $clave = $dia->format('Y-m-d');

            $salida[] = [
                'semana'   => $clave,
                'etiqueta' => $dia->format('d/m'),
                'altas'    => $porSemana[$clave] ?? 0,
            ];
        }

        return $salida;
    }

    /**
     * Peticiones a la IA de los últimos 30 días, por tipo.
     *
     * @return array<int, array{type:string, peticiones:int, usuarios:int}>
     */
    public static function aiUsageByType(int $days = 30): array
    {
        $days = max(1, min(365, $days));

        return Database::fetchAll(
            'SELECT type,
                    SUM(requests) AS peticiones,
                    COUNT(DISTINCT user_id) AS usuarios
             FROM ai_usage_daily
             WHERE usage_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             GROUP BY type
             ORDER BY peticiones DESC'
        );
    }

    /**
     * Lo mismo, repartido por proveedor.
     *
     * El proveedor no está en ai_usage_daily: cada usuario pone su propia
     * clave, así que se cruza con user_ai_settings. Quien no tenga ajustes
     * guardados aparece como «sin definir» (usó la clave global, si la hay).
     *
     * @return array<int, array{provider:string, peticiones:int, usuarios:int}>
     */
    public static function aiUsageByProvider(int $days = 30): array
    {
        $days = max(1, min(365, $days));

        return Database::fetchAll(
            "SELECT COALESCE(s.provider, 'sin definir') AS provider,
                    SUM(u.requests) AS peticiones,
                    COUNT(DISTINCT u.user_id) AS usuarios
             FROM ai_usage_daily u
             LEFT JOIN user_ai_settings s ON s.user_id = u.user_id
             WHERE u.usage_date >= (CURDATE() - INTERVAL " . $days . " DAY)
             GROUP BY provider
             ORDER BY peticiones DESC"
        );
    }

    // =================================================================
    // Estado de la instalación
    // =================================================================

    /**
     * Qué hay debajo: versiones, tamaño de las subidas y si la IA y los
     * avisos están configurados.
     *
     * @return array<string, string>
     */
    public static function environment(): array
    {
        $uploads = BASE_PATH . '/public/uploads';
        $tamano  = self::directorySize($uploads);

        return [
            'php'      => PHP_VERSION,
            'mysql'    => (string) (Database::value('SELECT VERSION()') ?? 'desconocida'),
            'uploads'  => self::formatBytes($tamano),
            'archivos' => (string) self::countFiles($uploads),
            'push'     => PushService::isConfigured() ? 'Configurado' : 'Sin configurar',
            'entorno'  => (string) config('app.env', 'production'),
            'zona'     => date_default_timezone_get(),
        ];
    }

    /** Tamaño total de una carpeta, en bytes. */
    public static function directorySize(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }

        $total = 0;

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file instanceof SplFileInfo && $file->isFile()) {
                    $total += $file->getSize();
                }
            }
        } catch (Throwable) {
            // Carpeta ilegible: mejor un 0 que un error 500 en el panel.
            return 0;
        }

        return $total;
    }

    /** Archivos que hay dentro de una carpeta (recursivo). */
    public static function countFiles(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }

        $total = 0;

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file instanceof SplFileInfo && $file->isFile()) {
                    $total++;
                }
            }
        } catch (Throwable) {
            return 0;
        }

        return $total;
    }

    /** 1536 -> «1,5 KB». */
    public static function formatBytes(int $bytes): string
    {
        $unidades = ['B', 'KB', 'MB', 'GB'];
        $valor    = (float) $bytes;
        $unidad   = 0;

        while ($valor >= 1024 && $unidad < count($unidades) - 1) {
            $valor /= 1024;
            $unidad++;
        }

        return format_number($valor, $unidad === 0 ? 0 : 1) . ' ' . $unidades[$unidad];
    }

    // =================================================================
    // Errores recientes
    // =================================================================

    /**
     * Últimas líneas de ERROR del registro de la aplicación.
     *
     * El manejador global de config/bootstrap.php ya escribe cada
     * excepción no capturada con Logger::error(), y Logger guarda un
     * archivo por día en /logs. Aquí solo se leen los archivos más
     * recientes de atrás hacia delante y se filtran las líneas de error,
     * sin cargar en memoria registros de meses.
     *
     * @return array<int, array{fecha:string, mensaje:string, ref:string}>
     */
    public static function recentErrors(int $limit = self::LINEAS_LOG): array
    {
        $limit = max(1, min(200, $limit));

        if (!is_dir(LOGS_PATH)) {
            return [];
        }

        $archivos = glob(LOGS_PATH . '/app-*.log') ?: [];
        rsort($archivos, SORT_STRING);

        $lineas = [];

        // Con los 7 archivos más recientes sobra para 50 líneas.
        foreach (array_slice($archivos, 0, 7) as $archivo) {
            $contenido = @file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if ($contenido === false) {
                continue;
            }

            foreach (array_reverse($contenido) as $linea) {
                if (!str_contains($linea, '] ERROR:')) {
                    continue;
                }

                // «[2026-09-12 10:00:00] ERROR: mensaje {"ref":"A1B2C3",...} | user=3 ip=...»
                $fecha   = '';
                $mensaje = $linea;

                if (preg_match('/^\[([^\]]+)\]\s+ERROR:\s*(.*)$/u', $linea, $m) === 1) {
                    $fecha   = $m[1];
                    $mensaje = $m[2];
                }

                // La referencia corta es lo único del contexto que sirve para
                // buscar el fallo en el log; el resto (traza, rutas, JSON) se
                // corta, que si no la tabla no hay quien la lea.
                $ref = '';

                if (preg_match('/"ref"\s*:\s*"([A-Za-z0-9]{1,16})"/', $mensaje, $r) === 1) {
                    $ref = $r[1];
                }

                $corte = mb_strpos($mensaje, ' {"');

                if ($corte !== false) {
                    $mensaje = mb_substr($mensaje, 0, $corte);
                }

                $lineas[] = [
                    'fecha'   => $fecha,
                    'ref'     => $ref,
                    'mensaje' => mb_substr(trim($mensaje), 0, 300),
                ];

                if (count($lineas) >= $limit) {
                    return $lineas;
                }
            }
        }

        return $lineas;
    }

    /** ¿Se está escribiendo el registro? Si no, el panel lo avisa. */
    public static function logStatus(): string
    {
        if (!config('log.enabled', true)) {
            return 'El registro está desactivado en config.php (log.enabled).';
        }

        if (!is_dir(LOGS_PATH) || !is_writable(LOGS_PATH)) {
            return 'La carpeta /logs no existe o no se puede escribir.';
        }

        return '';
    }

    // =================================================================
    // Lista de usuarios
    // =================================================================

    /**
     * Página de la lista de usuarios.
     *
     * @return array{rows:array<int, array<string, mixed>>, total:int, pages:int, page:int}
     */
    public static function users(int $page = 1, string $search = ''): array
    {
        $page   = max(1, $page);
        $search = mb_substr(trim($search), 0, 100);
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where    = 'WHERE u.name LIKE ? OR u.email LIKE ?';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $total = (int) Database::value('SELECT COUNT(*) FROM users u ' . $where, $params);
        $pages = max(1, (int) ceil($total / self::POR_PAGINA));
        $page  = min($page, $pages);
        $offset = ($page - 1) * self::POR_PAGINA;

        $rows = Database::fetchAll(
            'SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at, u.last_login_at
             FROM users u ' . $where . '
             ORDER BY u.id DESC
             LIMIT ' . self::POR_PAGINA . ' OFFSET ' . $offset,
            $params
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['email_masked'] = self::maskEmail((string) $row['email']);
            unset($rows[$index]['email']);
        }

        return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /**
     * «ana.lopez@gmail.com» -> «an•••••z@gmail.com».
     *
     * El dominio se deja entero (sirve para reconocer un correo de prueba
     * o uno corporativo) y del nombre solo se ven las puntas: suficiente
     * para dar soporte, insuficiente para copiar la lista de correos.
     */
    public static function maskEmail(string $email): string
    {
        $at = mb_strrpos($email, '@');

        if ($at === false || $at < 1) {
            return '•••';
        }

        $nombre  = mb_substr($email, 0, $at);
        $dominio = mb_substr($email, $at);
        $largo   = mb_strlen($nombre);

        if ($largo <= 2) {
            return mb_substr($nombre, 0, 1) . '•' . $dominio;
        }

        $visible = $largo <= 4 ? 1 : 2;

        return mb_substr($nombre, 0, $visible)
            . str_repeat('•', max(3, $largo - $visible - 1))
            . mb_substr($nombre, -1)
            . $dominio;
    }

    // =================================================================
    // Infraestructura: % de búsquedas de alimentos sin red
    // =================================================================

    /**
     * De las búsquedas de alimentos de los últimos N días, qué porcentaje
     * se resolvió sin salir a internet (base local con 5+ resultados, o
     * la caché de 24h) frente a las que tuvieron que llamar a Open Food
     * Facts. Ver FoodApiService::recordSearchResolution().
     *
     * @return array{local: int, network: int, total: int, percent: float}
     */
    public static function foodSearchStats(int $days = 30): array
    {
        $days = max(1, min(365, $days));

        $row = Database::fetch(
            'SELECT COALESCE(SUM(local_count), 0) AS local_count, COALESCE(SUM(network_count), 0) AS network_count
             FROM food_search_stats
             WHERE stat_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)'
        ) ?? ['local_count' => 0, 'network_count' => 0];

        $local   = (int) $row['local_count'];
        $network = (int) $row['network_count'];
        $total   = $local + $network;

        return [
            'local'   => $local,
            'network' => $network,
            'total'   => $total,
            'percent' => $total > 0 ? round(($local / $total) * 100, 1) : 0.0,
        ];
    }
}
