<?php
/**
 * Fuerzalia - Web Push en PHP puro (sin librerías ni Composer).
 *
 * Implementa el protocolo entero, que son tres piezas encajadas:
 *
 *   1. VAPID (RFC 8292). Un JWT firmado con ES256 (curva P-256) que le
 *      dice al servidor de notificaciones del navegador quiénes somos.
 *      Viaja en la cabecera  Authorization: vapid t=<jwt>, k=<clave>.
 *
 *   2. Cifrado del contenido (RFC 8291 sobre RFC 8188, «aes128gcm»).
 *      El navegador nos dio en la suscripción su clave pública (p256dh)
 *      y un secreto de autenticación (auth). Generamos una clave EC
 *      efímera, hacemos ECDH con la suya, derivamos con HKDF-SHA256 una
 *      clave AES-128 y un nonce, y ciframos. Ni Google ni Apple pueden
 *      leer el aviso: solo el navegador del usuario.
 *
 *   3. El envío por HTTPS con cURL, con TTL y Urgency.
 *
 * Las claves VAPID se generan con  php database/generar-vapid.php  y se
 * guardan en config/config.php bajo la clave 'push'.
 *
 * La implementación está validada contra el vector de prueba del
 * apéndice A del RFC 8291 (ver el informe de la rama).
 */

declare(strict_types=1);

final class PushService
{
    /** Tamaño de registro del RFC 8188. Nuestros avisos caben de sobra. */
    private const RECORD_SIZE = 4096;

    /** Validez del JWT de VAPID. El RFC 8292 no admite más de 24 h. */
    private const JWT_TTL = 12 * 3600;

    /** Cuánto guarda el servidor push el aviso si el móvil está apagado. */
    private const TTL = 86400;

    /** Fallos seguidos tras los que damos la suscripción por muerta. */
    public const MAX_FAILURES = 5;

    /** Prefijo DER de una clave pública P-256 en formato SubjectPublicKeyInfo. */
    private const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    // =================================================================
    // Configuración
    // =================================================================

    /** ¿Están puestas las claves y hay cURL? Sin esto no se puede enviar nada. */
    public static function isConfigured(): bool
    {
        return function_exists('curl_init')
            && self::publicKey() !== ''
            && trim((string) config('push.private_key', '')) !== '';
    }

    /** Clave pública VAPID en base64url; es la que ve el navegador. */
    public static function publicKey(): string
    {
        return trim((string) config('push.public_key', ''));
    }

    /** Motivo por el que los avisos no están disponibles, o '' si lo están. */
    public static function unavailableReason(): string
    {
        if (!function_exists('curl_init')) {
            return 'La extensión cURL de PHP no está disponible en este servidor.';
        }

        if (self::publicKey() === '' || trim((string) config('push.private_key', '')) === '') {
            return 'Faltan las claves VAPID en config/config.php (genéralas con database/generar-vapid.php).';
        }

        return '';
    }

    // =================================================================
    // Envío
    // =================================================================

    /**
     * Envía un aviso a TODAS las suscripciones de un usuario.
     *
     * @param array<string, mixed> $payload título, cuerpo y URL del aviso
     * @return array{enviados:int, borrados:int, fallidos:int}
     */
    public static function sendToUser(int $userId, array $payload): array
    {
        $resultado = ['enviados' => 0, 'borrados' => 0, 'fallidos' => 0];

        if (!self::isConfigured()) {
            return $resultado;
        }

        foreach (PushSubscription::forUser($userId) as $subscription) {
            $envio = self::sendToSubscription($subscription, $payload);

            if ($envio['ok']) {
                $resultado['enviados']++;
                continue;
            }

            $resultado[$envio['gone'] ? 'borrados' : 'fallidos']++;
        }

        return $resultado;
    }

    /**
     * Envía un aviso a una suscripción concreta y actualiza su estado.
     *
     * Un 404 o un 410 significan que esa suscripción ya no existe en el
     * navegador (app desinstalada, permisos revocados): se borra. Otros
     * errores solo suman un fallo; a los MAX_FAILURES seguidos, fuera.
     *
     * @param array<string, mixed> $subscription fila de push_subscriptions
     * @param array<string, mixed> $payload
     * @return array{ok:bool, status:int, gone:bool, error:string}
     */
    public static function sendToSubscription(array $subscription, array $payload): array
    {
        $id = (int) $subscription['id'];

        try {
            $body = self::encryptPayload(
                self::encodePayload($payload),
                self::base64UrlDecode((string) $subscription['p256dh']),
                self::base64UrlDecode((string) $subscription['auth'])
            );

            $headers = [
                'Authorization: ' . self::vapidHeader((string) $subscription['endpoint']),
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'TTL: ' . self::TTL,
                'Urgency: ' . (string) ($payload['urgency'] ?? 'normal'),
            ];

            $respuesta = self::post((string) $subscription['endpoint'], $body, $headers);
        } catch (Throwable $e) {
            Logger::error('No se pudo preparar el aviso push', ['id' => $id, 'error' => $e->getMessage()]);
            PushSubscription::markFailure($id);

            return ['ok' => false, 'status' => 0, 'gone' => false, 'error' => $e->getMessage()];
        }

        $status = $respuesta['status'];

        // 201 es lo normal; algunos servidores devuelven 200 o 202.
        if ($status >= 200 && $status < 300) {
            PushSubscription::markSent($id);

            return ['ok' => true, 'status' => $status, 'gone' => false, 'error' => ''];
        }

        if ($status === 404 || $status === 410) {
            PushSubscription::deleteById($id);
            Logger::info('Suscripción push caducada, eliminada', ['id' => $id, 'status' => $status]);

            return ['ok' => false, 'status' => $status, 'gone' => true, 'error' => 'La suscripción ya no existe.'];
        }

        PushSubscription::markFailure($id);
        Logger::warning('Fallo al enviar un aviso push', [
            'id'     => $id,
            'status' => $status,
            'error'  => $respuesta['error'],
            'body'   => mb_substr($respuesta['body'], 0, 200),
        ]);

        return [
            'ok'     => false,
            'status' => $status,
            'gone'   => false,
            'error'  => $respuesta['error'] !== '' ? $respuesta['error'] : 'El servidor de avisos respondió ' . $status . '.',
        ];
    }

    /**
     * Cuerpo JSON que recibirá el service worker en el evento 'push'.
     *
     * @param array<string, mixed> $payload
     */
    public static function encodePayload(array $payload): string
    {
        $json = json_encode([
            'title' => mb_substr((string) ($payload['title'] ?? 'Fuerzalia'), 0, 100),
            'body'  => mb_substr((string) ($payload['body'] ?? ''), 0, 300),
            'url'   => (string) ($payload['url'] ?? '/'),
            'tag'   => (string) ($payload['tag'] ?? 'fuerzalia'),
        ], JSON_UNESCAPED_UNICODE);

        return $json === false ? '{}' : $json;
    }

    // =================================================================
    // 1. VAPID: el JWT firmado con ES256
    // =================================================================

    /**
     * Cabecera Authorization completa para un endpoint.
     *
     * El «aud» del JWT es el origen del endpoint (esquema + host), no la
     * URL entera: es lo que exigen tanto FCM como Mozilla y Apple.
     */
    public static function vapidHeader(string $endpoint): string
    {
        $origen = self::originOf($endpoint);

        $header = ['typ' => 'JWT', 'alg' => 'ES256'];
        $claims = [
            'aud' => $origen,
            'exp' => time() + self::JWT_TTL,
            'sub' => (string) config('push.subject', 'mailto:admin@localhost'),
        ];

        $firmado = self::base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES))
            . '.' . self::base64UrlEncode((string) json_encode($claims, JSON_UNESCAPED_SLASHES));

        $jwt = $firmado . '.' . self::base64UrlEncode(self::signEs256($firmado));

        return 'vapid t=' . $jwt . ', k=' . self::publicKey();
    }

    /**
     * Firma ES256 (ECDSA con P-256 y SHA-256) en formato «raw»: 64 bytes,
     * r y s de 32 bytes cada uno.
     *
     * openssl_sign() devuelve la firma en DER (una secuencia ASN.1 con dos
     * enteros de longitud variable, que además pueden llevar un 0x00 delante
     * para que no se lean como negativos). JOSE quiere r||s en crudo, así
     * que hay que desmontar el DER a mano.
     */
    private static function signEs256(string $data): string
    {
        $pem = trim((string) config('push.private_key', ''));
        $key = openssl_pkey_get_private($pem);

        if ($key === false) {
            throw new RuntimeException('La clave privada VAPID (push.private_key) no es válida.');
        }

        $der = '';

        if (!openssl_sign($data, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('No se pudo firmar el JWT de VAPID.');
        }

        return self::derToRawSignature($der);
    }

    /** DER (SEQUENCE de dos INTEGER) -> r||s de 64 bytes. */
    public static function derToRawSignature(string $der): string
    {
        $pos = 0;

        // La SEQUENCE exterior solo envuelve: se salta su cabecera y los
        // dos INTEGER quedan justo detrás, en el mismo búfer.
        self::readDerLength($der, $pos, "\x30");

        $r = self::readDerLength($der, $pos, "\x02");
        $r = substr($der, $pos, $r);
        $pos += strlen($r);

        $s = self::readDerLength($der, $pos, "\x02");
        $s = substr($der, $pos, $s);

        return self::toFixed32($r) . self::toFixed32($s);
    }

    /**
     * Comprueba la etiqueta ASN.1 en $pos, avanza $pos hasta el valor y
     * devuelve cuántos bytes ocupa ese valor.
     */
    private static function readDerLength(string $der, int &$pos, string $etiqueta): int
    {
        if ($pos + 2 > strlen($der) || $der[$pos] !== $etiqueta) {
            throw new RuntimeException('Firma DER con un formato inesperado.');
        }

        $pos++;
        $tam = ord($der[$pos]);
        $pos++;

        // Longitud larga (más de 127 bytes): el byte alto dice cuántos bytes
        // ocupa la longitud real. Con P-256 no llega a pasar, pero es barato.
        if ($tam > 0x80) {
            $bytes = $tam - 0x80;
            $tam   = 0;

            for ($i = 0; $i < $bytes; $i++) {
                $tam = ($tam << 8) | ord($der[$pos + $i]);
            }

            $pos += $bytes;
        }

        return $tam;
    }

    /** Un INTEGER de DER a 32 bytes exactos (quitando el 0x00 de signo). */
    private static function toFixed32(string $value): string
    {
        $value = ltrim($value, "\x00");

        if (strlen($value) > 32) {
            throw new RuntimeException('Componente de la firma más largo de lo posible en P-256.');
        }

        return str_pad($value, 32, "\x00", STR_PAD_LEFT);
    }

    // =================================================================
    // 2. Cifrado del contenido: RFC 8291 sobre RFC 8188 (aes128gcm)
    // =================================================================

    /**
     * Cifra el aviso para una suscripción concreta.
     *
     * Devuelve el cuerpo HTTP completo, con la cabecera de registro del
     * RFC 8188 delante:
     *
     *     salt (16) | rs (4, big endian) | idlen (1) | keyid (65) | cifrado
     *
     * donde keyid es NUESTRA clave pública efímera, para que el navegador
     * pueda hacer su lado del ECDH.
     *
     * Los dos últimos parámetros existen solo para poder reproducir el
     * vector de prueba del apéndice A del RFC 8291: en producción se
     * generan al azar en cada envío, como debe ser.
     *
     * @param string      $plaintext     contenido en claro (JSON)
     * @param string      $uaPublicKey   p256dh del navegador, 65 bytes en crudo
     * @param string      $authSecret    secreto auth del navegador, 16 bytes
     * @param string|null $salt          16 bytes; null = aleatorio
     * @param string|null $ephemeralPem  clave efímera en PEM; null = nueva
     */
    public static function encryptPayload(
        string $plaintext,
        string $uaPublicKey,
        string $authSecret,
        ?string $salt = null,
        ?string $ephemeralPem = null
    ): string {
        if (strlen($uaPublicKey) !== 65 || $uaPublicKey[0] !== "\x04") {
            throw new RuntimeException('La clave pública del navegador (p256dh) no es un punto P-256 válido.');
        }

        $salt ??= random_bytes(16);

        if (strlen($salt) !== 16) {
            throw new RuntimeException('La sal debe medir 16 bytes.');
        }

        // --- Nuestra clave efímera -----------------------------------
        $efimera = $ephemeralPem !== null
            ? openssl_pkey_get_private($ephemeralPem)
            : openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

        if ($efimera === false) {
            throw new RuntimeException('No se pudo generar la clave efímera P-256.');
        }

        $asPublicKey = self::rawPublicKeyOf($efimera);

        // --- ECDH: el secreto compartido con el navegador ------------
        // Sin pasar la longitud: en P-256 el secreto son siempre 32 bytes
        // y el tercer parámetro está deprecado desde PHP 8.5.
        $secreto = openssl_pkey_derive(self::pemFromRawPublicKey($uaPublicKey), $efimera);

        if ($secreto === false || strlen($secreto) !== 32) {
            throw new RuntimeException('El intercambio de claves ECDH ha fallado.');
        }

        // --- HKDF, en dos vueltas (RFC 8291 §3.4) --------------------
        // Primero se mezcla el secreto ECDH con el «auth» del navegador
        // para obtener el material de clave (IKM); solo después entra
        // la sal de este envío concreto.
        $ikm = self::hkdf(
            $authSecret,
            $secreto,
            "WebPush: info\x00" . $uaPublicKey . $asPublicKey,
            32
        );

        $cek   = self::hkdf($salt, $ikm, "Content-Encoding: aes128gcm\x00", 16);
        $nonce = self::hkdf($salt, $ikm, "Content-Encoding: nonce\x00", 12);

        // --- AES-128-GCM ---------------------------------------------
        // Como mandamos un único registro, el relleno termina en 0x02
        // («este es el último»); dentro de un registro intermedio sería 0x01.
        $etiqueta = '';
        $cifrado  = openssl_encrypt(
            $plaintext . "\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $etiqueta,
            '',
            16
        );

        if ($cifrado === false) {
            throw new RuntimeException('No se pudo cifrar el aviso con AES-128-GCM.');
        }

        return $salt
            . pack('N', self::RECORD_SIZE)
            . chr(strlen($asPublicKey))
            . $asPublicKey
            . $cifrado . $etiqueta;
    }

    /**
     * HKDF con SHA-256 (RFC 5869) en una sola vuelta de expansión, que es
     * lo único que necesita Web Push: nunca pedimos más de 32 bytes.
     */
    private static function hkdf(string $salt, string $ikm, string $info, int $length): string
    {
        if ($length > 32) {
            throw new RuntimeException('Esta implementación de HKDF no pasa de 32 bytes.');
        }

        $prk = hash_hmac('sha256', $ikm, $salt, true);

        return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $length);
    }

    /** Punto público sin comprimir (65 bytes: 0x04 || X || Y) de una clave EC. */
    public static function rawPublicKeyOf(OpenSSLAsymmetricKey $key): string
    {
        $detalles = openssl_pkey_get_details($key);

        if ($detalles === false || !isset($detalles['ec']['x'], $detalles['ec']['y'])) {
            throw new RuntimeException('No se pudieron leer las coordenadas de la clave EC.');
        }

        return "\x04"
            . str_pad($detalles['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($detalles['ec']['y'], 32, "\x00", STR_PAD_LEFT);
    }

    /**
     * Envuelve un punto P-256 en crudo como clave pública PEM, que es lo
     * único que sabe leer openssl_pkey_derive().
     *
     * La cabecera DER de un SubjectPublicKeyInfo de P-256 es siempre la
     * misma (identifica el algoritmo «id-ecPublicKey» y la curva
     * «prime256v1»), así que basta con pegarle delante los 26 bytes fijos.
     */
    public static function pemFromRawPublicKey(string $raw): string
    {
        $der = (string) hex2bin(self::P256_SPKI_PREFIX) . $raw;

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    // =================================================================
    // 3. Envío HTTP
    // =================================================================

    /**
     * @param string[] $headers
     * @return array{status:int, body:string, error:string}
     */
    private static function post(string $url, string $body, array $headers): array
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => (int) config('push.timeout', 15),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        $respuesta = curl_exec($ch);
        $status    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error     = curl_error($ch);

        // Desde PHP 8.5 curl_close() está deprecado: el handle se libera solo.
        unset($ch);

        return [
            'status' => $status,
            'body'   => $respuesta === false ? '' : (string) $respuesta,
            'error'  => $error,
        ];
    }

    /** Esquema y host de una URL: 'https://fcm.googleapis.com'. */
    private static function originOf(string $url): string
    {
        $partes = parse_url($url);

        if (!isset($partes['scheme'], $partes['host'])) {
            throw new RuntimeException('El endpoint de la suscripción no es una URL válida.');
        }

        $origen = $partes['scheme'] . '://' . $partes['host'];

        // El puerto solo se incluye si no es el estándar del esquema.
        if (isset($partes['port']) && !in_array((int) $partes['port'], [80, 443], true)) {
            $origen .= ':' . (int) $partes['port'];
        }

        return $origen;
    }

    // =================================================================
    // base64url (RFC 4648 §5): como base64 pero con - y _ y sin relleno
    // =================================================================

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), false);

        return $decoded === false ? '' : $decoded;
    }
}
