<?php
/**
 * Autenticación por token personal de la API de salud.
 *
 * Se prueba ApiToken::check(), que es lo que ejecuta el trait
 * ApiTokenAuth en cada petición: token válido, revocado, inexistente,
 * ausente y límite de peticiones por hora.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class ApiTokenTest extends DbTestCase
{
    public function testElTokenSeGuardaHasheadoNuncaEnClaro(): void
    {
        $userId = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'iPhone de Ana');

        $fila = ApiToken::find($emitido['id']);

        $this->assertNotNull($fila);
        $this->assertNotSame($emitido['token'], $fila['token_hash']);
        $this->assertSame(hash('sha256', $emitido['token']), $fila['token_hash']);
        $this->assertMatches('/^ft_[a-f0-9]{64}$/', $emitido['token']);
    }

    public function testTokenValido(): void
    {
        $userId  = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'iPhone');

        $resultado = ApiToken::check($emitido['token']);

        $this->assertTrue($resultado['ok']);
        $this->assertSame(200, $resultado['status']);
        $this->assertSame($userId, (int) $resultado['token']['user_id']);
        $this->assertSame(ApiToken::RATE_LIMIT_PER_HOUR - 1, $resultado['remaining']);

        // Usarlo deja constancia de cuándo fue la última vez.
        $this->assertNotNull(ApiToken::find($emitido['id'])['last_used_at']);
    }

    public function testTokenRevocado(): void
    {
        $userId  = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'Móvil viejo');

        $this->assertTrue(ApiToken::revoke($emitido['id'], $userId));

        $resultado = ApiToken::check($emitido['token']);

        $this->assertFalse($resultado['ok']);
        $this->assertSame(401, $resultado['status']);
        $this->assertNull($resultado['token']);

        // Revocarlo dos veces no hace nada: ya estaba.
        $this->assertFalse(ApiToken::revoke($emitido['id'], $userId));
    }

    public function testNoSePuedeRevocarElTokenDeOtraPersona(): void
    {
        $ana  = $this->makeUser('ana@test.local');
        $luis = $this->makeUser('luis@test.local');

        $emitido = ApiToken::issue($ana, 'iPhone de Ana');

        $this->assertFalse(ApiToken::revoke($emitido['id'], $luis));
        $this->assertTrue(ApiToken::check($emitido['token'])['ok']);
    }

    public function testTokenInexistente(): void
    {
        $this->makeUser();

        $resultado = ApiToken::check('ft_' . str_repeat('a', 64));

        $this->assertFalse($resultado['ok']);
        $this->assertSame(401, $resultado['status']);
        $this->assertContains('no válido', $resultado['error']);
    }

    public function testSinTokenEnLaCabecera(): void
    {
        $resultado = ApiToken::check(null);

        $this->assertFalse($resultado['ok']);
        $this->assertSame(401, $resultado['status']);
        $this->assertContains('Authorization', $resultado['error']);

        $this->assertFalse(ApiToken::check('')['ok']);
        $this->assertFalse(ApiToken::check('   ')['ok']);
    }

    public function testLimiteDePeticionesPorHora(): void
    {
        $userId  = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'Atajo muy nervioso');

        // Se abre la ventana ahora mismo y se deja el contador al tope,
        // para no tener que hacer 120 peticiones de verdad.
        Database::update(
            'api_tokens',
            ['window_started_at' => date('Y-m-d H:i:s'), 'window_count' => ApiToken::RATE_LIMIT_PER_HOUR],
            ['id' => $emitido['id']]
        );

        $resultado = ApiToken::check($emitido['token']);

        $this->assertFalse($resultado['ok']);
        $this->assertSame(429, $resultado['status']);
        $this->assertSame(0, $resultado['remaining']);
        $this->assertContains((string) ApiToken::RATE_LIMIT_PER_HOUR, $resultado['error']);

        // La cabecera Retry-After sale de la ventana abierta.
        $this->assertGreaterThan(0, (float) ApiToken::secondsUntilReset((array) $resultado['token']));
    }

    public function testLaVentanaCaducadaReiniciaElContador(): void
    {
        $userId  = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'iPhone');

        // Una ventana abierta hace dos horas ya no vale.
        Database::update(
            'api_tokens',
            [
                'window_started_at' => date('Y-m-d H:i:s', time() - 7200),
                'window_count'      => ApiToken::RATE_LIMIT_PER_HOUR,
            ],
            ['id' => $emitido['id']]
        );

        $resultado = ApiToken::check($emitido['token']);

        $this->assertTrue($resultado['ok']);
        $this->assertSame(ApiToken::RATE_LIMIT_PER_HOUR - 1, $resultado['remaining']);
        $this->assertSame(1, (int) ApiToken::find($emitido['id'])['window_count']);
    }

    public function testElContadorSubeEnCadaPeticion(): void
    {
        $userId  = $this->makeUser();
        $emitido = ApiToken::issue($userId, 'iPhone');

        ApiToken::check($emitido['token']);
        ApiToken::check($emitido['token']);
        $tercera = ApiToken::check($emitido['token']);

        $this->assertSame(ApiToken::RATE_LIMIT_PER_HOUR - 3, $tercera['remaining']);
        $this->assertSame(3, (int) ApiToken::find($emitido['id'])['window_count']);
    }

    public function testLaListaSeparaActivosDeRevocados(): void
    {
        $userId = $this->makeUser();

        $uno = ApiToken::issue($userId, 'Uno');
        ApiToken::issue($userId, 'Dos');
        ApiToken::revoke($uno['id'], $userId);

        $this->assertSame(1, ApiToken::activeCount($userId));
        $this->assertCount(2, ApiToken::listFor($userId));

        // Los revocados van al final de la lista.
        $lista = ApiToken::listFor($userId);
        $this->assertNull($lista[0]['revoked_at']);
        $this->assertNotNull($lista[1]['revoked_at']);
    }

    public function testBorrarLaCuentaSeLlevaSusTokens(): void
    {
        $userId = $this->makeUser();
        ApiToken::issue($userId, 'iPhone');

        Database::query('DELETE FROM users WHERE id = ?', [$userId]);

        $this->assertSame(0, ApiToken::activeCount($userId));
    }
}
