<?php
/**
 * Fuerzalia - Tarjeta de progreso semanal en PNG, para compartir.
 *
 * Genera una imagen 1080x1080 con GD: fondo de marca, y los números de
 * la semana (kg levantados, entrenos, récord destacado, kcal medias
 * frente al objetivo). No guarda nada: se genera al vuelo en cada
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
        ];
    }

    /** Genera el PNG y devuelve sus bytes. */
    public static function render(array $data): string
    {
        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);

        // Degradado vertical naranja de marca -> naranja oscuro.
        self::gradient($img, [0xe8, 0x59, 0x0c], [0xa8, 0x3a, 0x05]);

        $white   = imagecolorallocate($img, 255, 255, 255);
        $whiteSoft = imagecolorallocatealpha($img, 255, 255, 255, 40);
        $cardBg  = imagecolorallocate($img, 255, 255, 255);
        $textMuted = imagecolorallocate($img, 120, 100, 90);
        $accent  = imagecolorallocate($img, 232, 89, 12);

        $margin = 60;
        $cardX1 = $margin;
        $cardY1 = 190;
        $cardX2 = self::WIDTH - $margin;
        $cardY2 = self::HEIGHT - 60;

        self::roundedRect($img, $cardX1, $cardY1, $cardX2, $cardY2, 36, $cardBg);

        // --- Cabecera: marca y rango de fechas ---
        self::text($img, 64, 92, 'Fuerzalia', 40, $white, true);
        self::text($img, 64, 140, self::rangeLabel((string) $data['from'], (string) $data['to']), 22, $whiteSoft, false);

        // --- Cuerpo de la tarjeta ---
        $padX = $cardX1 + 56;
        $y    = $cardY1 + 90;

        self::text($img, $padX, $y, 'Tu semana', 26, $textMuted, false);
        $y += 60;

        self::statLine($img, $padX, $y, number_format((float) $data['volume'], 0, ',', '.') . ' kg', 'levantados en total', $accent, $textMuted);
        $y += 118;

        self::statLine($img, $padX, $y, (string) $data['sessions'], $data['sessions'] === 1 ? 'entreno esta semana' : 'entrenos esta semana', $accent, $textMuted);
        $y += 118;

        if ($data['record'] !== null) {
            $label = $data['record_is_new'] ? 'récord esta semana' : 'tu mejor marca';
            self::statLine(
                $img,
                $padX,
                $y,
                number_format((float) $data['record']['estimated_1rm'], 1, ',', '.') . ' kg',
                $label . ' · ' . (string) $data['record']['exercise_name'],
                $accent,
                $textMuted
            );
            $y += 118;
        }

        $kcalLine = number_format((float) $data['avg_kcal'], 0, ',', '.') . ' kcal';
        $kcalNote = (int) $data['target_kcal'] > 0
            ? 'media/día · objetivo ' . number_format((float) $data['target_kcal'], 0, ',', '.')
            : 'media diaria registrada';

        self::statLine($img, $padX, $y, $kcalLine, $kcalNote, $accent, $textMuted);

        // --- Pie: el dominio de la app, sin esquema ni barras ---
        $host = (string) (parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: 'fuerzalia.com');
        self::text($img, $padX, $cardY2 - 36, $host, 22, $textMuted, false);

        if (!self::hasTtfFonts()) {
            // Fallback documentado: sin FreeType no hay tildes ni negrita
            // real, pero la tarjeta se genera igual con las fuentes
            // internas de GD en vez de fallar.
            imagestring($img, 2, $cardX1 + 20, $cardY2 - 20, '(fuente basica: sin FreeType en este servidor)', $textMuted);
        }

        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        unset($img);

        return $bytes;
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
        return format_date($from) . ' - ' . format_date($to);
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
