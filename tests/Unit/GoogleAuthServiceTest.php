<?php
/**
 * Entrar con Google: la comprobación del id_token (sin red). Se arma un
 * token con la forma que devuelve Google y se prueba que solo se acepta
 * si es para nuestra app, de Google, vigente y con nuestro nonce.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class GoogleAuthServiceTest extends TestCase
{
    private const CLIENT = '123-abc.apps.googleusercontent.com';

    private function token(array $claims): string
    {
        $b64 = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        return $b64('{"alg":"RS256"}') . '.' . $b64((string) json_encode($claims + [
            'iss'            => 'https://accounts.google.com',
            'aud'            => self::CLIENT,
            'exp'            => 2000000000,
            'nonce'          => 'n0nce',
            'sub'            => '1098765',
            'email'          => 'Ana@Gmail.com',
            'email_verified' => true,
            'given_name'     => 'Ana',
        ])) . '.firma';
    }

    private function withClient(callable $fn): void
    {
        $previous = $GLOBALS['fuerzalia_config']['google'] ?? null;
        $GLOBALS['fuerzalia_config']['google'] = ['client_id' => self::CLIENT, 'client_secret' => 'x'];
        try {
            $fn();
        } finally {
            if ($previous === null) {
                unset($GLOBALS['fuerzalia_config']['google']);
            } else {
                $GLOBALS['fuerzalia_config']['google'] = $previous;
            }
        }
    }

    public function testTokenValidoDevuelveLaCuenta(): void
    {
        $this->withClient(function (): void {
            $claims = GoogleAuthService::validateIdToken($this->token([]), 'n0nce', 1900000000);
            $this->assertNotNull($claims);
            $this->assertSame('1098765', $claims['sub']);
            $this->assertSame('ana@gmail.com', $claims['email']);
            $this->assertTrue($claims['email_verified']);
            $this->assertSame('Ana', $claims['name']);
        });
    }

    public function testRechazaOtroNonceOtraAppOtroEmisorOCaducado(): void
    {
        $this->withClient(function (): void {
            $this->assertNull(GoogleAuthService::validateIdToken($this->token([]), 'otro', 1900000000), 'nonce distinto');
            $this->assertNull(GoogleAuthService::validateIdToken($this->token(['aud' => 'otra-app']), 'n0nce', 1900000000), 'para otra app');
            $this->assertNull(GoogleAuthService::validateIdToken($this->token(['iss' => 'https://malo.example']), 'n0nce', 1900000000), 'otro emisor');
            $this->assertNull(GoogleAuthService::validateIdToken($this->token(['exp' => 1000]), 'n0nce', 1900000000), 'caducado');
            $this->assertNull(GoogleAuthService::validateIdToken('no-es-un-token', 'n0nce', 1900000000), 'mal formado');
        });
    }

    public function testSinConfiguracionNoSeOfrece(): void
    {
        $previous = $GLOBALS['fuerzalia_config']['google'] ?? null;
        $GLOBALS['fuerzalia_config']['google'] = ['client_id' => '', 'client_secret' => ''];
        $this->assertFalse(GoogleAuthService::isEnabled());
        $GLOBALS['fuerzalia_config']['google'] = $previous;
    }
}
