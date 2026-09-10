<?php
/**
 * Fuerzalia - Imágenes y GIFs demostrativos de los ejercicios.
 *
 * Los archivos se guardan en /public/uploads/ejercicios y en la base de
 * datos solo queda la ruta relativa ("uploads/ejercicios/ej-12-a1b2c3.gif").
 *
 * Por qué se alojan aquí y no se enlazan de fuera: la cabecera
 * Content-Security-Policy del proyecto trae img-src 'self', así que una
 * imagen de otro dominio simplemente no se vería. Alojarlas nosotros
 * evita además depender de que un tercero no borre el archivo ni cambie
 * de política, y no cuesta nada.
 *
 * Comprobaciones antes de aceptar un archivo:
 *   - que venga de una subida real (is_uploaded_file)
 *   - el tamaño
 *   - el tipo MIME de verdad, leído del contenido con finfo, no el que
 *     dice el navegador, que es texto que manda el cliente
 *   - que getimagesize() lo reconozca como imagen
 * y el nombre se genera aquí: nunca se usa el que traía el archivo.
 */

declare(strict_types=1);

final class ExerciseMediaService
{
    /** Carpeta de destino, relativa a /public. */
    public const RELATIVE_DIR = 'uploads/ejercicios';

    /** Tamaño máximo del archivo: 3 MB. */
    public const MAX_BYTES = 3 * 1024 * 1024;

    /** Tipos aceptados => extensión con la que se guarda. */
    public const ALLOWED = [
        'image/gif'  => 'gif',
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** Ruta absoluta de la carpeta de subidas. */
    public static function directory(): string
    {
        return BASE_PATH . '/public/' . self::RELATIVE_DIR;
    }

    /**
     * Guarda un archivo subido y devuelve su ruta relativa.
     *
     * @param array<string, mixed> $file una entrada de $_FILES
     * @return array{ok:bool, path:string|null, error:string|null}
     */
    public static function store(array $file, int $exerciseId): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            return self::fail('No has elegido ningún archivo.');
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return self::fail('La imagen pesa demasiado. El máximo son 3 MB.');
        }

        if ($error !== UPLOAD_ERR_OK) {
            Logger::warning('Subida de imagen de ejercicio fallida', ['codigo' => $error]);

            return self::fail('No se ha podido subir la imagen. Inténtalo otra vez.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');

        // Sin esto, un parámetro manipulado podría hacer que copiáramos
        // cualquier archivo del servidor al que llega el navegador.
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return self::fail('El archivo no ha llegado bien. Inténtalo otra vez.');
        }

        if (filesize($tmp) > self::MAX_BYTES) {
            return self::fail('La imagen pesa demasiado. El máximo son 3 MB.');
        }

        $mime = self::mimeOf($tmp);

        if (!isset(self::ALLOWED[$mime])) {
            return self::fail('Formato no admitido. Sube un GIF, JPG, PNG o WEBP.');
        }

        // Que finfo diga que es una imagen no basta: esto confirma que se
        // puede decodificar de verdad y da las dimensiones.
        $size = @getimagesize($tmp);

        if ($size === false || (int) $size[0] < 1 || (int) $size[1] < 1) {
            return self::fail('Ese archivo no parece una imagen válida.');
        }

        if (!self::ensureDirectory()) {
            return self::fail('No se puede escribir en la carpeta de imágenes. Revisa los permisos de /public/uploads.');
        }

        $name = sprintf('ej-%d-%s.%s', $exerciseId, bin2hex(random_bytes(4)), self::ALLOWED[$mime]);
        $dest = self::directory() . '/' . $name;

        if (!move_uploaded_file($tmp, $dest)) {
            return self::fail('No se ha podido guardar la imagen.');
        }

        @chmod($dest, 0644);

        return ['ok' => true, 'path' => self::RELATIVE_DIR . '/' . $name, 'error' => null];
    }

    /**
     * Borra un archivo guardado por nosotros.
     *
     * Solo toca lo que esté dentro de la carpeta de subidas: si la ruta
     * apunta a cualquier otro sitio (o intenta salirse con ..), no se hace
     * nada. Es la red de seguridad por si un valor raro llegara a la BD.
     */
    public static function remove(?string $stored): void
    {
        $path = self::absolutePath($stored);

        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * URL con la que pintar el medio en una plantilla, o null si no hay.
     *
     * Lleva la fecha del archivo como parámetro para que al cambiar la
     * imagen el navegador no siga enseñando la anterior.
     */
    public static function publicUrl(?string $stored): ?string
    {
        $path = self::absolutePath($stored);

        if ($path === null || !is_file($path)) {
            return null;
        }

        return base_path_uri() . '/' . ltrim((string) $stored, '/') . '?v=' . filemtime($path);
    }

    /**
     * Convierte la ruta guardada en ruta absoluta, comprobando que se
     * queda dentro de la carpeta de subidas.
     */
    private static function absolutePath(?string $stored): ?string
    {
        $stored = trim((string) $stored);

        if ($stored === '' || !str_starts_with($stored, self::RELATIVE_DIR . '/')) {
            return null;
        }

        // El nombre lo generamos nosotros: solo estos caracteres son válidos.
        $name = substr($stored, strlen(self::RELATIVE_DIR) + 1);

        if (preg_match('/^[A-Za-z0-9._-]+$/', $name) !== 1 || str_contains($name, '..')) {
            return null;
        }

        return self::directory() . '/' . $name;
    }

    /** Tipo MIME leído del contenido del archivo. */
    private static function mimeOf(string $path): string
    {
        if (!function_exists('finfo_open')) {
            // Sin fileinfo nos apoyamos en getimagesize, que también lee
            // el contenido. Es el plan B para hostings muy pelados.
            $size = @getimagesize($path);

            return is_array($size) ? (string) ($size['mime'] ?? '') : '';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return '';
        }

        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        return is_string($mime) ? $mime : '';
    }

    /** Crea la carpeta de subidas si hace falta y deja su .htaccess. */
    private static function ensureDirectory(): bool
    {
        $dir = self::directory();

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        if (!is_writable($dir)) {
            return false;
        }

        // Aquí solo se sirven imágenes: nada de ejecutar PHP aunque
        // alguien consiguiera colar un archivo con código dentro.
        $htaccess = $dir . '/.htaccess';

        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, self::htaccessContent());
        }

        return true;
    }

    /** @return array{ok:bool, path:null, error:string} */
    private static function fail(string $message): array
    {
        return ['ok' => false, 'path' => null, 'error' => $message];
    }

    /** Contenido del .htaccess que protege la carpeta de subidas. */
    public static function htaccessContent(): string
    {
        // php_flag va dentro de <IfModule mod_php>: en un servidor donde PHP
        // corre como CGI/FastCGI (lo normal en hosting compartido) esa
        // directiva no se reconoce y Apache respondería 500 en toda la
        // carpeta. Lo que de verdad protege aquí es la lista blanca de
        // extensiones de abajo, que no depende de cómo esté montado PHP.
        return <<<'TXT'
        # Carpeta de imágenes subidas por los usuarios.
        # Aquí NUNCA se ejecuta código: solo se sirven imágenes.

        Options -Indexes

        <IfModule mod_php.c>
            php_flag engine off
        </IfModule>

        <IfModule mod_php7.c>
            php_flag engine off
        </IfModule>

        <IfModule mod_mime.c>
            RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phps
            RemoveType .php .phtml .php3 .php4 .php5 .php7 .php8 .phps
        </IfModule>

        # Lista blanca: solo se sirve lo que sea una imagen. Todo lo demás,
        # incluido cualquier .php que alguien lograra colar, se deniega.
        <FilesMatch ".*">
            Require all denied
        </FilesMatch>

        <FilesMatch "(?i)\.(gif|jpe?g|png|webp)$">
            Require all granted
        </FilesMatch>
        TXT;
    }
}
