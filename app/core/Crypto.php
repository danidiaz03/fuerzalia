<?php
/**
 * Fuerzalia - Cifrado simétrico para secretos que hay que poder leer
 * después (las claves de API de cada usuario).
 *
 * AES-256-GCM con la extensión openssl, que ya es obligatoria. El
 * resultado lleva un prefijo de versión por si algún día cambia el
 * esquema: "v1:" + base64(iv · etiqueta · cifrado).
 *
 * La clave sale de security.encryption_key en config/config.php. Si no
 * está definida, se deriva de las credenciales de la base de datos, que
 * ya son secretas: peor que una clave propia, pero mucho mejor que
 * guardar las claves de API en claro. El diagnóstico avisa de ello.
 */

declare(strict_types=1);

final class Crypto
{
    private const CIPHER   = 'aes-256-gcm';
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;

    /** Cifra un texto. Lanza excepción si openssl falla. */
    public static function encrypt(string $plain): string
    {
        $iv  = random_bytes(self::IV_BYTES);
        $tag = '';

        $cipher = openssl_encrypt($plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_BYTES);

        if ($cipher === false) {
            throw new RuntimeException('No se pudo cifrar el dato.');
        }

        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    /**
     * Descifra lo que devolvió encrypt(). Devuelve null si el dato está
     * corrupto o se cifró con otra clave (por ejemplo, tras cambiar la
     * contraseña de la base de datos sin tener encryption_key propia).
     */
    public static function decrypt(string $payload): ?string
    {
        if (!str_starts_with($payload, 'v1:')) {
            return null;
        }

        $raw = base64_decode(substr($payload, 3), true);

        if ($raw === false || strlen($raw) <= self::IV_BYTES + self::TAG_BYTES) {
            return null;
        }

        $iv     = substr($raw, 0, self::IV_BYTES);
        $tag    = substr($raw, self::IV_BYTES, self::TAG_BYTES);
        $cipher = substr($raw, self::IV_BYTES + self::TAG_BYTES);

        $plain = openssl_decrypt($cipher, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        return $plain === false ? null : $plain;
    }

    /** ¿Se está usando la clave derivada por no haber configurado una propia? */
    public static function usingDerivedKey(): bool
    {
        return trim((string) config('security.encryption_key', '')) === '';
    }

    /** Clave binaria de 32 bytes. */
    private static function key(): string
    {
        $configured = trim((string) config('security.encryption_key', ''));

        if ($configured !== '') {
            // Vale cualquier cadena larga; se pasa por SHA-256 para tener
            // siempre 32 bytes, venga en hexadecimal o como texto.
            return hash('sha256', $configured, true);
        }

        return hash(
            'sha256',
            'fuerzalia|' . config('db.pass', '') . '|' . config('db.name', '') . '|' . config('db.user', ''),
            true
        );
    }
}
