<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class CryptoTest extends TestCase
{
    public function testCifraYDescifraIdaYVuelta(): void
    {
        $plano   = 'sk-ant-api03-esto-es-una-clave-secreta';
        $cifrado = Crypto::encrypt($plano);

        $this->assertNotSame($plano, $cifrado);
        $this->assertMatches('/^v1:/', $cifrado);
        $this->assertSame($plano, Crypto::decrypt($cifrado));
    }

    public function testCadaCifradoUsaUnIvDistinto(): void
    {
        // Con IV aleatorio, cifrar dos veces el mismo texto da salidas
        // distintas (si no, algo va muy mal con random_bytes).
        $a = Crypto::encrypt('mismo-texto');
        $b = Crypto::encrypt('mismo-texto');

        $this->assertNotSame($a, $b);
        $this->assertSame('mismo-texto', Crypto::decrypt($a));
        $this->assertSame('mismo-texto', Crypto::decrypt($b));
    }

    public function testDescifrarSinPrefijoDeVersionDevuelveNull(): void
    {
        $this->assertNull(Crypto::decrypt('esto-no-es-nuestro-formato'));
    }

    public function testDescifrarBasura64ValidaPeroCortaDevuelveNull(): void
    {
        $this->assertNull(Crypto::decrypt('v1:' . base64_encode('demasiado-corto')));
    }

    public function testManipularElTextoCifradoSeDetecta(): void
    {
        $cifrado = Crypto::encrypt('dato sensible');

        // Cambiamos un carácter del cuerpo base64 (después del prefijo
        // "v1:"), simulando una manipulación del valor guardado en BD.
        $cuerpo = substr($cifrado, 3);
        $bytes  = base64_decode($cuerpo, true);
        $this->assertNotNull($bytes);

        // Se voltea un bit del último byte (parte del texto cifrado, no
        // del IV ni de la etiqueta): con AES-GCM eso invalida la etiqueta
        // de autenticación y el descifrado debe fallar.
        $bytes[strlen($bytes) - 1] = chr(ord($bytes[strlen($bytes) - 1]) ^ 0x01);

        $manipulado = 'v1:' . base64_encode($bytes);

        $this->assertNull(Crypto::decrypt($manipulado));
    }

    public function testManipularElIvTambienSeDetecta(): void
    {
        $cifrado = Crypto::encrypt('otro dato');
        $bytes   = (string) base64_decode(substr($cifrado, 3), true);

        // El IV son los primeros 12 bytes.
        $bytes[0] = chr(ord($bytes[0]) ^ 0xFF);

        $this->assertNull(Crypto::decrypt('v1:' . base64_encode($bytes)));
    }

    public function testUsingDerivedKeyReflejaLaConfiguracion(): void
    {
        // En config/config.php de este entorno hay una encryption_key
        // propia, así que NO debería estar usando la derivada.
        $configured = trim((string) config('security.encryption_key', ''));

        if ($configured === '') {
            $this->assertTrue(Crypto::usingDerivedKey());
        } else {
            $this->assertFalse(Crypto::usingDerivedKey());
        }
    }
}
