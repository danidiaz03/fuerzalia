<?php
/**
 * Comprueba PushService contra el vector de prueba del apéndice A del
 * RFC 8291 (cifrado del contenido de un aviso Web Push) y la firma
 * ES256 / JWT de VAPID (RFC 8292). Es la validación más importante de
 * todo PushService: si esto pasa, el cifrado interopera de verdad con
 * los navegadores, no solo "compila".
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class PushServiceTest extends TestCase
{
    /** Reconstruye un DER "SEQUENCE { INTEGER r, INTEGER s }" a partir de r||s (64 bytes). */
    private function toDerSignature(string $raw): string
    {
        $toInteger = static function (string $v): string {
            $v = ltrim($v, "\x00");
            if ($v === '' || ord($v[0]) > 0x7f) {
                $v = "\x00" . $v;
            }

            return "\x02" . chr(strlen($v)) . $v;
        };

        $seq = $toInteger(substr($raw, 0, 32)) . $toInteger(substr($raw, 32, 32));

        return "\x30" . chr(strlen($seq)) . $seq;
    }

    public function testRfc8291ApendiceAElCuerpoCifradoCoincideConElVector(): void
    {
        $plaintext = 'When I grow up, I want to be a watermelon';

        // Receptor (el navegador), datos exactos del RFC.
        $uaPublic   = PushService::base64UrlDecode('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4');
        $authSecret = PushService::base64UrlDecode('BTBZMqHH6r4Tts7J_aSIgg');

        // Emisor (nosotros): clave efímera y sal fijadas por el RFC.
        $asPrivateRaw = PushService::base64UrlDecode('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
        $asPublicRaw  = PushService::base64UrlDecode('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
        $salt         = PushService::base64UrlDecode('DGv6ra1nlYgDCS1FRnbzlw');

        $expected = 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZ'
            . 'IIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN';

        // Clave privada efímera del RFC, montada a mano en DER "EC PRIVATE KEY".
        $der = hex2bin('30770201010420')
            . $asPrivateRaw
            . hex2bin('a00a06082a8648ce3d030107a144034200')
            . $asPublicRaw;

        $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode((string) $der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";

        $key = openssl_pkey_get_private($pem);
        $this->assertNotNull($key, 'la clave efímera del RFC debe leerse con openssl');

        $this->assertSame($asPublicRaw, PushService::rawPublicKeyOf($key), 'el punto público derivado debe coincidir con el del RFC');

        $body     = PushService::encryptPayload($plaintext, $uaPublic, $authSecret, $salt, $pem);
        $obtained = PushService::base64UrlEncode($body);

        $this->assertSame($expected, $obtained, 'el cuerpo cifrado debe coincidir byte a byte con el vector del RFC 8291');

        $this->assertSame(16 + 4 + 1 + 65 + strlen($plaintext) + 1 + 16, strlen($body), 'longitud: sal + rs + idlen + clave + cifrado + tag');
        $this->assertSame(4096, unpack('N', substr($body, 16, 4))[1], 'rs (tamaño de registro) debe ser 4096');
        $this->assertSame(65, ord($body[20]), 'idlen debe ser 65 (clave pública sin comprimir)');
    }

    public function testBase64UrlIdaYVuelta(): void
    {
        $original = "\x00\xff\xfe~?binario";
        $this->assertSame($original, PushService::base64UrlDecode(PushService::base64UrlEncode($original)));
    }

    public function testBase64UrlSinRellenoNiCaracteresNoUrl(): void
    {
        $encoded = PushService::base64UrlEncode(random_bytes(30));
        $this->assertNotContains('=', $encoded);
        $this->assertNotContains('+', $encoded);
        $this->assertNotContains('/', $encoded);
    }

    public function testDerToRawSignatureProduceSiempre64BytesYVerificaConOpenssl(): void
    {
        $pair = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $this->assertNotNull($pair);
        $publicKey = openssl_pkey_get_public(openssl_pkey_get_details($pair)['key']);

        // Se repite muchas veces: hay ~1/256 de probabilidad de que r o s
        // tengan un byte alto a 0x00 (justo donde falla un relleno mal hecho).
        for ($i = 0; $i < 300; $i++) {
            $data = 'mensaje de prueba ' . $i;
            $der  = '';
            openssl_sign($data, $der, $pair, OPENSSL_ALGO_SHA256);

            $raw = PushService::derToRawSignature($der);
            $this->assertSame(64, strlen($raw), "la firma en crudo debe medir 64 bytes (iteración {$i})");

            $rebuiltDer = $this->toDerSignature($raw);
            $this->assertSame(1, openssl_verify($data, $rebuiltDer, $publicKey, OPENSSL_ALGO_SHA256), "la firma reconstruida debe verificar (iteración {$i})");
        }
    }

    public function testEcdhConClavesEnvueltasAManoDaElMismoSecretoPorLosDosLados(): void
    {
        $a = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $b = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

        $secretA = openssl_pkey_derive(PushService::pemFromRawPublicKey(PushService::rawPublicKeyOf($b)), $a, 32);
        $secretB = openssl_pkey_derive(PushService::pemFromRawPublicKey(PushService::rawPublicKeyOf($a)), $b, 32);

        $this->assertSame($secretA, $secretB);
        $this->assertSame(32, strlen((string) $secretA));
    }

    public function testVapidHeaderProduceUnJwtEs256BienFormado(): void
    {
        $vapid = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $privatePem = '';
        openssl_pkey_export($vapid, $privatePem);

        $GLOBALS['fuerzalia_config']['push'] = [
            'public_key'  => PushService::base64UrlEncode(PushService::rawPublicKeyOf($vapid)),
            'private_key' => $privatePem,
            'subject'     => 'mailto:pruebas@fuerzalia.local',
        ];

        $vapidPublicKey = openssl_pkey_get_public(openssl_pkey_get_details($vapid)['key']);

        $header = PushService::vapidHeader('https://fcm.googleapis.com/fcm/send/abc123?x=1');
        $this->assertMatches('/^vapid t=/', $header);

        preg_match('/^vapid t=([^,]+), k=(.+)$/', $header, $m);
        [$h, $c, $s] = explode('.', $m[1]);

        $jwtHeader = json_decode(PushService::base64UrlDecode($h), true);
        $claims    = json_decode(PushService::base64UrlDecode($c), true);

        $this->assertSame('ES256', $jwtHeader['alg'] ?? null);
        $this->assertSame('JWT', $jwtHeader['typ'] ?? null);
        $this->assertSame('https://fcm.googleapis.com', $claims['aud'] ?? null, 'aud debe ser el origen del endpoint, sin ruta ni query');
        $this->assertSame('mailto:pruebas@fuerzalia.local', $claims['sub'] ?? null);
        $this->assertGreaterThan((float) time(), (float) ($claims['exp'] ?? 0));
        $this->assertLessThan((float) (time() + 86400 + 1), (float) ($claims['exp'] ?? 0), 'el RFC 8292 no admite más de 24h de validez');

        $this->assertSame(65, strlen(PushService::base64UrlDecode($m[2])), 'k debe ser la clave pública sin comprimir (65 bytes)');

        $signature = $this->toDerSignature(PushService::base64UrlDecode($s));
        $this->assertSame(1, openssl_verify($h . '.' . $c, $signature, $vapidPublicKey, OPENSSL_ALGO_SHA256), 'la firma del JWT debe verificar contra la clave pública VAPID');
    }

    public function testEncodePayloadNoEscapaAcentosYRecortaLongitudes(): void
    {
        $json = PushService::encodePayload([
            'title' => 'Hoy toca Día 2 · Empuje',
            'body'  => str_repeat('x', 500),
            'url'   => '/gym/entrenar',
        ]);

        $decoded = json_decode($json, true);

        $this->assertSame('Hoy toca Día 2 · Empuje', $decoded['title']);
        $this->assertSame('/gym/entrenar', $decoded['url']);
        $this->assertSame('fuerzalia', $decoded['tag']);
        $this->assertSame(300, mb_strlen($decoded['body']), 'el cuerpo se recorta a 300 caracteres');
    }
}
