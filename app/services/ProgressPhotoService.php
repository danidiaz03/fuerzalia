<?php
/**
 * Fuerzalia - Guardado de las fotos de progreso.
 *
 * Son las fotos más personales que guarda la aplicación, así que se
 * tratan aparte de las de los ejercicios:
 *
 *   - Viven en public/uploads/progreso/{user_id}/, una carpeta por
 *     persona, con un .htaccess que DENIEGA todo: ni listado ni acceso
 *     directo al archivo, aunque alguien acierte el nombre.
 *   - El nombre es aleatorio (16 bytes en hexadecimal), nunca el del
 *     archivo original ni nada deducible de la fecha o del usuario.
 *   - La única forma de verlas es /cuerpo/fotos/{id}/ver, que comprueba
 *     la sesión y que la foto sea de quien la pide.
 *   - Se recomprimen al guardarlas: se reduce el lado mayor a 1600 px y
 *     se vuelven a codificar en JPEG al 82 %. Una foto de móvil de 4 MB
 *     acaba pesando unos 300 KB, y de paso se pierden los metadatos EXIF
 *     (incluida la geolocalización, que en una foto así no pinta nada).
 *
 * La validación de la imagen que llega se hace con el trait
 * ReadsImageInput, el mismo que usan la foto de una comida y la de una
 * etiqueta nutricional: el tipo se deduce del CONTENIDO, no del nombre.
 */

declare(strict_types=1);

final class ProgressPhotoService
{
    /** Carpeta de destino, relativa a /public. */
    public const RELATIVE_DIR = 'uploads/progreso';

    /** Lado mayor de la foto ya guardada, en píxeles. */
    public const MAX_SIDE = 1600;

    /** Calidad del JPEG resultante. */
    public const JPEG_QUALITY = 82;

    /** Carpeta absoluta de un usuario. */
    public static function directory(int $userId): string
    {
        return BASE_PATH . '/public/' . self::RELATIVE_DIR . '/' . $userId;
    }

    /**
     * Guarda unos bytes de imagen ya validados y devuelve la ruta
     * relativa con la que apuntarla desde la base de datos.
     *
     * @return array{ok:bool, path:string|null, error:string|null}
     */
    public static function store(string $bytes, int $userId): array
    {
        if (!self::ensureDirectory($userId)) {
            return self::fail('No se puede escribir en la carpeta de fotos. Revisa los permisos de /public/uploads.');
        }

        $jpeg = self::recompress($bytes);

        if ($jpeg === null) {
            return self::fail('No se ha podido procesar la foto. Prueba con otra o con un formato distinto (JPG o PNG).');
        }

        $name = bin2hex(random_bytes(16)) . '.jpg';
        $dest = self::directory($userId) . '/' . $name;

        if (@file_put_contents($dest, $jpeg) === false) {
            return self::fail('No se ha podido guardar la foto.');
        }

        @chmod($dest, 0640);

        return [
            'ok'    => true,
            'path'  => self::RELATIVE_DIR . '/' . $userId . '/' . $name,
            'error' => null,
        ];
    }

    /**
     * Reduce y recomprime la imagen a JPEG. Devuelve los bytes nuevos, o
     * null si GD no puede con ella.
     *
     * Sin GD (hosting muy pelado) se guardan los bytes originales: la
     * foto ya pasó la validación de tipo y de tamaño, así que es seguro,
     * simplemente ocupará más.
     */
    private static function recompress(string $bytes): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return $bytes;
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return null;
        }

        $width  = imagesx($image);
        $height = imagesy($image);
        $side   = max($width, $height);

        if ($side > self::MAX_SIDE) {
            $ratio  = self::MAX_SIDE / $side;
            $scaled = imagescale($image, (int) round($width * $ratio), (int) round($height * $ratio));

            // Nada de imagedestroy(): desde PHP 8.0 las imágenes son
            // objetos y los libera el recolector solo; en 8.5 la función
            // está además marcada como obsoleta.
            if ($scaled !== false) {
                $image = $scaled;
            }
        }

        // Un PNG con transparencia sobre negro queda fatal: se aplana
        // sobre blanco antes de pasarlo a JPEG.
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));

        if ($flat !== false) {
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, imagesx($image), imagesy($image), $white === false ? 0 : $white);
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            $image = $flat;
        }

        ob_start();
        $ok  = imagejpeg($image, null, self::JPEG_QUALITY);
        $out = (string) ob_get_clean();

        return ($ok && $out !== '') ? $out : null;
    }

    /**
     * Ruta absoluta de una foto guardada, comprobando que se queda dentro
     * de la carpeta del usuario indicado. Devuelve null si no cuadra: es
     * la red de seguridad por si un valor raro llegara a la base de datos.
     */
    public static function absolutePath(?string $stored, int $userId): ?string
    {
        $stored = trim((string) $stored);
        $prefix = self::RELATIVE_DIR . '/' . $userId . '/';

        if ($stored === '' || !str_starts_with($stored, $prefix)) {
            return null;
        }

        $name = substr($stored, strlen($prefix));

        // El nombre lo generamos nosotros: 32 hexadecimales y .jpg.
        if (preg_match('/^[a-f0-9]{32}\.jpg$/', $name) !== 1) {
            return null;
        }

        return self::directory($userId) . '/' . $name;
    }

    /** Borra el archivo de una foto. Ignora lo que no esté en su sitio. */
    public static function remove(?string $stored, int $userId): void
    {
        $path = self::absolutePath($stored, $userId);

        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Borra TODAS las fotos de un usuario y su carpeta. Lo llama el
     * borrado de cuenta: las filas se van solas con el ON DELETE CASCADE,
     * pero los archivos hay que quitarlos a mano.
     */
    public static function removeAllFor(int $userId): void
    {
        $dir = self::directory($userId);

        if (!is_dir($dir)) {
            return;
        }

        foreach ((array) glob($dir . '/*') as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }

        @unlink($dir . '/.htaccess');
        @rmdir($dir);
    }

    /** Crea la carpeta del usuario con su .htaccess si hace falta. */
    private static function ensureDirectory(int $userId): bool
    {
        $base = BASE_PATH . '/public/' . self::RELATIVE_DIR;

        foreach ([$base, self::directory($userId)] as $dir) {
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                return false;
            }
        }

        foreach ([$base, self::directory($userId)] as $dir) {
            $htaccess = $dir . '/.htaccess';

            if (!is_file($htaccess)) {
                @file_put_contents($htaccess, self::htaccessContent());
            }
        }

        return is_writable(self::directory($userId));
    }

    /**
     * Contenido del .htaccess de las carpetas de fotos.
     *
     * Al revés que el de los ejercicios: aquí NO se sirve nada por HTTP.
     * Las fotos salen por /cuerpo/fotos/{id}/ver, que es quien comprueba
     * la sesión. Sin esto, cualquiera con el enlace podría verlas.
     */
    public static function htaccessContent(): string
    {
        return <<<'TXT'
        # Fotos de progreso: carpeta PRIVADA.
        #
        # Nada de aquí se sirve directamente por HTTP. La única forma de
        # ver una foto es /cuerpo/fotos/{id}/ver, que comprueba la sesión
        # y que la foto sea de quien la pide.

        Options -Indexes

        Require all denied

        <IfModule !mod_authz_core.c>
            Order allow,deny
            Deny from all
        </IfModule>
        TXT;
    }

    /** @return array{ok:bool, path:null, error:string} */
    private static function fail(string $message): array
    {
        return ['ok' => false, 'path' => null, 'error' => $message];
    }
}
