<?php
/**
 * Fuerzalia - Foto de perfil.
 *
 * Se guarda igual que las fotos de progreso (ProgressPhotoService): en
 * la carpeta privada del usuario, public/uploads/progreso/{id}/, con un
 * .htaccess que niega el acceso directo y un nombre aleatorio. La única
 * puerta es /perfil/foto/{id}, que comprueba quién la pide
 * (User::canSeeAvatar). Al borrar la cuenta, removeAllFor() vacía esa
 * carpeta, así que la foto se va con todo lo demás.
 *
 * Antes de guardarla:
 *   - El tipo se deduce del CONTENIDO (getimagesize y, si está, finfo),
 *     nunca del nombre ni de lo que diga el navegador: JPEG, PNG o WebP.
 *   - Con GD se recorta al centro en un cuadrado de 256 px y se vuelve a
 *     codificar en JPEG: se pierden los EXIF (la ubicación incluida) y
 *     cualquier cosa colada dentro del archivo. Sin GD se guarda tal cual,
 *     ya validada.
 */

declare(strict_types=1);

final class AvatarService
{
    /** Lado del cuadrado guardado, en píxeles. */
    public const SIZE = 256;

    /** Peso máximo del archivo subido. */
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** Tipos admitidos (por contenido). */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Lado mayor que se acepta del original, para no agotar memoria con GD. */
    private const MAX_SOURCE_SIDE = 8000;

    /**
     * Comprueba unos bytes. Devuelve el tipo MIME o el motivo del rechazo.
     *
     * @return array{ok:bool, mime:string|null, error:string|null}
     */
    public static function validate(string $bytes): array
    {
        if ($bytes === '') {
            return self::fail('La foto llegó vacía. Prueba otra vez.');
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            return self::fail('La foto pesa más de 5 MB. Elige una más ligera.');
        }

        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';

        if (!in_array($mime, self::TYPES, true)) {
            return self::fail('Eso no parece una foto. Usa una JPG, PNG o WebP.');
        }

        // Segunda opinión, si el servidor la tiene: finfo mira la firma del
        // archivo. Si no coincide con getimagesize, se rechaza.
        if (class_exists('finfo')) {
            $sniffed = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

            if ($sniffed !== '' && $sniffed !== $mime) {
                return self::fail('Eso no parece una foto. Usa una JPG, PNG o WebP.');
            }
        }

        $width  = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if ($width < 1 || $height < 1 || max($width, $height) > self::MAX_SOURCE_SIDE) {
            return self::fail('La foto tiene unas medidas que no podemos usar. Prueba con otra.');
        }

        return ['ok' => true, 'mime' => $mime, 'error' => null];
    }

    /**
     * Valida, recorta y guarda la foto de un usuario. No toca la base de
     * datos: devuelve la ruta relativa para User::setAvatar().
     *
     * @return array{ok:bool, path:string|null, error:string|null}
     */
    public static function store(string $bytes, int $userId): array
    {
        $check = self::validate($bytes);

        if (!$check['ok']) {
            return ['ok' => false, 'path' => null, 'error' => $check['error']];
        }

        $square = self::square($bytes);

        if ($square === null) {
            return ['ok' => false, 'path' => null, 'error' => 'No hemos podido procesar la foto. Prueba con otra.'];
        }

        return ProgressPhotoService::store($square, $userId);
    }

    /**
     * Cambia la foto de un usuario: guarda la nueva y borra la anterior.
     *
     * @return string|null el motivo si falla, null si ha ido bien
     */
    public static function replace(string $bytes, int $userId): ?string
    {
        $previous = User::avatarPathFor($userId);
        $stored   = self::store($bytes, $userId);

        if (!$stored['ok']) {
            return (string) $stored['error'];
        }

        User::setAvatar($userId, (string) $stored['path']);

        if ($previous !== null) {
            ProgressPhotoService::remove($previous, $userId);
        }

        return null;
    }

    /** Quita la foto de un usuario: el archivo y la ruta. */
    public static function remove(int $userId): void
    {
        $previous = User::avatarPathFor($userId);

        if ($previous !== null) {
            ProgressPhotoService::remove($previous, $userId);
        }

        User::setAvatar($userId, null);
    }

    /** Ruta absoluta del archivo de la foto, o null si no hay o no cuadra. */
    public static function absolutePath(int $userId): ?string
    {
        $path = ProgressPhotoService::absolutePath(User::avatarPathFor($userId), $userId);

        return $path !== null && is_file($path) ? $path : null;
    }

    /**
     * Recorte cuadrado al centro de SIZE px, en JPEG. Sin GD devuelve los
     * bytes tal cual (ya validados); null si GD no puede leerla.
     */
    public static function square(string $bytes): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return $bytes;
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return null;
        }

        $width  = imagesx($image);
        $height = imagesy($image);
        $side   = min($width, $height);
        $srcX   = intdiv($width - $side, 2);
        $srcY   = intdiv($height - $side, 2);

        $out = imagecreatetruecolor(self::SIZE, self::SIZE);

        if ($out === false) {
            return null;
        }

        // Un PNG con transparencia se aplana sobre blanco.
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefilledrectangle($out, 0, 0, self::SIZE, self::SIZE, $white === false ? 0 : $white);
        imagecopyresampled($out, $image, 0, 0, $srcX, $srcY, self::SIZE, self::SIZE, $side, $side);

        ob_start();
        $ok   = imagejpeg($out, null, 85);
        $jpeg = (string) ob_get_clean();

        return ($ok && $jpeg !== '') ? $jpeg : null;
    }

    /** @return array{ok:false, mime:null, error:string} */
    private static function fail(string $message): array
    {
        return ['ok' => false, 'mime' => null, 'error' => $message];
    }
}
