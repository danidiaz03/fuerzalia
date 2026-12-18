<?php
/**
 * Fuerzalia - Tarjeta de progreso semanal en PNG, para compartir.
 *
 * Genera una imagen 1080x1350 con GD: fondo del acento del sistema
 * «Patio» y los números de la semana que el usuario elija (entrenos,
 * kilos, récords, racha y calorías). No guarda nada: se genera al vuelo en cada
 * petición a GET /compartir/semana.png.
 *
 * Tipografía: usa Inter (SIL OFL) en public/assets/fonts/ si GD tiene
 * imagettftext(). Si el hosting no trae la extensión FreeType de GD
 * (poco frecuente; Hostinger sí la trae), se cae a imagestring() con
 * las fuentes internas de GD: se ve peor, pero la tarjeta se genera
 * igual en vez de fallar.
 *
 * CACHÉ Y COLA (sección "infraestructura"): generar la imagen con GD no
 * es gratis (gradiente píxel a píxel + varias consultas), así que en vez
 * de rehacerla en cada petición se guarda un PNG en storage/share-cards/
 * y se refresca como mucho una vez por hora. Cuando la caché no está o
 * ha caducado, ShareController encola un trabajo ('share_card' en
 * JobQueue) y lo procesa ahí mismo para servir la imagen sin demora: así
 * la generación pasa por la misma cola que usa database/cron/trabajos.php
 * si por lo que sea la petición web no llega a completarse.
 */

declare(strict_types=1);

final class ShareCardService
{
    private const WIDTH  = 1080;
    private const HEIGHT = 1080;

    /** Minutos que se conserva la tarjeta cacheada antes de regenerarla. */
    private const CACHE_MINUTES = 60;

    /** ¿Puede este servidor generar la tarjeta? */
    public static function isAvailable(): bool
    {
        return extension_loaded('gd');
    }

    /** ¿Hay fuentes TTF y soporte FreeType, o se usará el fallback interno? */
    public static function hasTtfFonts(): bool
    {
        return function_exists('imagettftext')
            && is_file(self::fontPath('Bold'))
            && is_file(self::fontPath('Regular'));
    }

    /**
     * Datos de la semana (últimos 7 días) para la tarjeta.
     *
     * @return array<string, mixed>
     */
    public static function weeklyData(int $userId): array
    {
        $to   = today();
        $from = date('Y-m-d', strtotime('-6 days'));

        $profile = UserProfile::forUser($userId);
        $volSets = WorkoutSet::volumeAndSetsLastDays($userId, 7);
        $sessions = WorkoutSession::countLastDays($userId, 7);

        // Récord destacado: el mejor de esta semana si lo hay, si no la
        // mejor marca histórica (para que la tarjeta no salga vacía).
        $record = WorkoutSet::recentRecords($userId, 7, 1)[0] ?? null;
        $recordIsNew = $record !== null;

        if ($record === null) {
            $record = WorkoutSet::personalRecords($userId, 1)[0] ?? null;
        }

        $avg = MealEntry::averageLastDays($userId, 7);

        return [
            'from'         => $from,
            'to'           => $to,
            'volume'       => $volSets['volume'],
            'sessions'     => $sessions,
            'record'       => $record,
            'record_is_new'=> $recordIsNew,
            'avg_kcal'     => $avg['kcal'],
            'avg_days'     => $avg['days'],
            'target_kcal'  => (int) ($profile['target_kcal'] ?? 0),
            'records'      => count(WorkoutSet::recentRecords($userId, 7, 50)),
            'streak'       => AchievementService::streakFor($userId),
        ];
    }

    /** Qué datos puede llevar la tarjeta, en su orden, y cuáles salen sin tocar nada. */
    public const PARTS = ['entrenos' => 'Entrenos', 'kilos' => 'Kilos', 'records' => 'Récords', 'racha' => 'Racha', 'calorias' => 'Calorías'];
    public const DEFAULT_PARTS = ['entrenos', 'kilos', 'records', 'racha'];

    /**
     * Fondo de la tarjeta: el acento fuerte del sistema «Patio» (lleva
     * texto blanco con contraste AA). Se elige con ?acento= desde la
     * página, que conoce el acento del usuario.
     */
    public const ACCENTS = [
        'azul'    => [0x03, 0x69, 0xA1],
        'naranja' => [0xC2, 0x41, 0x0C],
        'verde'   => [0x23, 0x70, 0x32],
        'morado'  => [0x5F, 0x3D, 0xC4],
        'rosa'    => [0xA6, 0x1E, 0x4D],
    ];

    /** Alto de la tarjeta: 4:5, el formato vertical que mejor se ve en las redes. */
    private const CARD_HEIGHT = 1350;

    /**
     * Genera el PNG y devuelve sus bytes.
     *
     * @param array<int, string> $parts qué datos se ven (claves de PARTS)
     */
    public static function render(array $data, array $parts = self::DEFAULT_PARTS, string $accent = 'azul'): string
    {
        $w = self::WIDTH;
        $h = self::CARD_HEIGHT;
        $img = imagecreatetruecolor($w, $h);

        [$r, $g, $b] = self::ACCENTS[$accent] ?? self::ACCENTS['azul'];
        $bg        = imagecolorallocate($img, $r, $g, $b);
        $white     = imagecolorallocate($img, 255, 255, 255);
        $whiteSoft = imagecolorallocatealpha($img, 255, 255, 255, 22);
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);

        $pad = 84;

        // Marca: cuadrado blanco con la mancuerna y el nombre.
        self::roundedRect($img, $pad, $pad, $pad + 84, $pad + 84, 26, $white);
        $bar = 9;
        $cx = $pad + 42;
        $cy = $pad + 42;
        imagesetthickness($img, $bar);
        imageline($img, $cx - 22, $cy - 15, $cx - 22, $cy + 15, $bg);
        imageline($img, $cx + 22, $cy - 15, $cx + 22, $cy + 15, $bg);
        imageline($img, $cx - 22, $cy, $cx + 22, $cy, $bg);
        imageline($img, $cx - 33, $cy - 7, $cx - 33, $cy + 7, $bg);
        imageline($img, $cx + 33, $cy - 7, $cx + 33, $cy + 7, $bg);
        imagesetthickness($img, 1);
        self::text($img, $pad + 110, $pad + 62, 'Fuerzalia', 54, $white, true);

        self::text($img, $pad, $pad + 190, 'Mi semana · ' . self::rangeLabel((string) $data['from'], (string) $data['to']), 38, $whiteSoft, false);

        // La cifra grande: los entrenos (o, si se quitan, la primera que quede).
        $lines = [];
        $sessions = (int) $data['sessions'];
        $lines['entrenos'] = [(string) $sessions, $sessions === 1 ? 'entreno esta semana' : 'entrenos esta semana'];
        $lines['kilos'] = [number_format((float) $data['volume'], 0, ',', '.') . ' kg', 'levantados'];
        $records = (int) ($data['records'] ?? 0);
        $lines['records'] = [(string) $records, $records === 1 ? 'récord nuevo' : 'récords nuevos'];
        $streak = (int) ($data['streak'] ?? 0);
        $lines['racha'] = [$streak . ($streak === 1 ? ' día' : ' días'), 'de racha'];
        $lines['calorias'] = [number_format((float) $data['avg_kcal'], 0, ',', '.') . ' kcal', 'de media al día'];

        $chosen = array_values(array_filter(array_keys(self::PARTS), static fn (string $k): bool => in_array($k, $parts, true)));
        if ($chosen === []) {
            $chosen = ['entrenos'];
        }

        $big = array_shift($chosen);
        self::text($img, $pad, $pad + 470, $lines[$big][0], 190, $white, true);
        self::text($img, $pad, $pad + 560, $lines[$big][1], 46, $white, true);

        // El resto, abajo: cifra en negrita y lo que es al lado.
        $y = $h - $pad - (count($chosen) - 1) * 92;
        foreach ($chosen as $key) {
            [$value, $label] = $lines[$key];
            self::text($img, $pad, $y, $value, 50, $white, true);
            self::text($img, $pad + self::textWidth($value, 50, true) + 20, $y, $label, 50, $whiteSoft, false);
            $y += 92;
        }

        if (!self::hasTtfFonts()) {
            imagestring($img, 2, $pad, $h - 30, '(fuente basica: sin FreeType en este servidor)', $white);
        }

        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        unset($img);

        return $bytes;
    }

    /** Ancho aproximado de un texto, para colocar lo que va detrás. */
    private static function textWidth(string $text, int $size, bool $bold): int
    {
        if (self::hasTtfFonts()) {
            $box = imagettfbbox($size * 0.75, 0, self::fontPath($bold ? 'Bold' : 'Regular'), $text);

            return $box === false ? 0 : (int) abs($box[2] - $box[0]);
        }

        return strlen(self::stripAccents($text)) * imagefontwidth($bold ? 5 : 3);
    }

    /**
     * Tarjeta del perfil público (retos-y-perfil-publico): solo nombre y
     * los datos que el usuario haya marcado como visibles. Nunca lleva
     * peso ni nutrición, a diferencia de render(): esta la puede ver
     * cualquiera con el enlace, sin haber iniciado sesión.
     *
     * @param array{name:string, streak:int|null, workouts30:int|null, record:array<string, mixed>|null} $data
     */
    public static function renderPublic(array $data): string
    {
        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);

        self::gradient($img, [0xe8, 0x59, 0x0c], [0xa8, 0x3a, 0x05]);

        $white     = imagecolorallocate($img, 255, 255, 255);
        $whiteSoft = imagecolorallocatealpha($img, 255, 255, 255, 40);
        $cardBg    = imagecolorallocate($img, 255, 255, 255);
        $textMuted = imagecolorallocate($img, 120, 100, 90);
        $accent    = imagecolorallocate($img, 232, 89, 12);

        $margin = 60;
        $cardX1 = $margin;
        $cardY1 = 190;
        $cardX2 = self::WIDTH - $margin;
        $cardY2 = self::HEIGHT - 60;

        self::roundedRect($img, $cardX1, $cardY1, $cardX2, $cardY2, 36, $cardBg);

        self::text($img, 64, 92, 'Fuerzalia', 40, $white, true);
        self::text($img, 64, 140, 'Perfil público', 22, $whiteSoft, false);

        $padX = $cardX1 + 56;
        $y    = $cardY1 + 90;

        self::text($img, $padX, $y, (string) $data['name'], 30, $textMuted, true);
        $y += 70;

        if ($data['streak'] !== null) {
            self::statLine($img, $padX, $y, (string) $data['streak'], plural((int) $data['streak'], 'día seguido', 'días seguidos'), $accent, $textMuted);
            $y += 118;
        }

        if ($data['workouts30'] !== null) {
            self::statLine($img, $padX, $y, (string) $data['workouts30'], 'entrenos en los últimos 30 días', $accent, $textMuted);
            $y += 118;
        }

        if ($data['record'] !== null) {
            self::statLine(
                $img,
                $padX,
                $y,
                number_format((float) $data['record']['best_1rm'], 1, ',', '.') . ' kg',
                'récord · ' . (string) $data['record']['exercise_name'],
                $accent,
                $textMuted
            );
        }

        $host = (string) (parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: 'fuerzalia.com');
        self::text($img, $padX, $cardY2 - 36, $host, 22, $textMuted, false);

        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        unset($img);

        return $bytes;
    }

    // -----------------------------------------------------------------
    // Dibujo
    // -----------------------------------------------------------------

    private static function gradient($img, array $top, array $bottom): void
    {
        for ($y = 0; $y < self::HEIGHT; $y++) {
            $ratio = $y / self::HEIGHT;
            $r = (int) round($top[0] + ($bottom[0] - $top[0]) * $ratio);
            $g = (int) round($top[1] + ($bottom[1] - $top[1]) * $ratio);
            $b = (int) round($top[2] + ($bottom[2] - $top[2]) * $ratio);

            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, self::WIDTH, $y, $color);
        }
    }

    /** Rectángulo con esquinas redondeadas, relleno. */
    private static function roundedRect($img, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);

        imagefilledellipse($img, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    }

    /** Un número grande + su descripción debajo, alineados a la izquierda. */
    private static function statLine($img, int $x, int $y, string $value, string $note, int $valueColor, int $muted): void
    {
        self::text($img, $x, $y, $value, 46, $valueColor, true);
        self::text($img, $x, $y + 38, $note, 22, $muted, false);
    }

    /** Escribe texto con TTF si está disponible, si no con la fuente interna de GD. */
    private static function text($img, int $x, int $y, string $text, int $size, int $color, bool $bold): void
    {
        if (self::hasTtfFonts()) {
            $font = self::fontPath($bold ? 'Bold' : 'Regular');
            imagettftext($img, $size * 0.75, 0, $x, $y, $color, $font, $text);

            return;
        }

        // Fallback: fuente interna de GD (fija, sin acentos correctos en
        // todos los caracteres, pero no requiere ninguna extensión más).
        $gdFont = $bold ? 5 : 3;
        imagestring($img, $gdFont, $x, $y - 14, self::stripAccents($text), $color);
    }

    private static function stripAccents(string $text): string
    {
        $map = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N'];

        return strtr($text, $map);
    }

    private static function fontPath(string $variant): string
    {
        return BASE_PATH . '/public/assets/fonts/Inter-' . $variant . '.ttf';
    }

    private static function rangeLabel(string $from, string $to): string
    {
        $months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $a = (int) strtotime($from);
        $b = (int) strtotime($to);
        $left = date('n', $a) === date('n', $b) ? date('j', $a) : date('j', $a) . ' de ' . $months[(int) date('n', $a)];

        return $left . ' al ' . date('j', $b) . ' de ' . $months[(int) date('n', $b)];
    }

    // =================================================================
    // Caché en disco y cola de trabajos (sección "infraestructura")
    // =================================================================

    /** Carpeta donde se guardan las tarjetas generadas, fuera de /public. */
    public static function cacheDirectory(): string
    {
        return BASE_PATH . '/storage/share-cards';
    }

    /** Ruta del PNG cacheado de un usuario. */
    public static function cachePath(int $userId): string
    {
        return self::cacheDirectory() . '/' . $userId . '.png';
    }

    /** ¿La tarjeta cacheada existe y todavía no ha caducado? */
    public static function isCacheFresh(int $userId): bool
    {
        $path = self::cachePath($userId);

        if (!is_file($path)) {
            return false;
        }

        $mtime = filemtime($path);

        return $mtime !== false && (time() - $mtime) < (self::CACHE_MINUTES * 60);
    }

    /**
     * Genera la tarjeta de un usuario y la deja en la caché de disco.
     * Es lo que ejecuta el trabajo en cola 'share_card' (ver
     * database/cron/trabajos.php), pero también se puede llamar directo.
     */
    public static function generateAndCache(int $userId): string
    {
        $path = self::cachePath($userId);
        $dir  = dirname($path);

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $png = self::render(self::weeklyData($userId));

        // Escritura atómica: primero a un temporal y luego rename(), para
        // que nadie llegue a leer un archivo a medio escribir.
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, $png, LOCK_EX);
        rename($tmp, $path);

        return $path;
    }
}
