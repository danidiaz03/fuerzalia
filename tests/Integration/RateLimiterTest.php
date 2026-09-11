<?php
/**
 * Tests de RateLimiter (sección "infraestructura"): cuenta intentos por
 * bucket en una ventana de tiempo y calcula el Retry-After.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class RateLimiterTest extends DbTestCase
{
    public function testAttemptPermiteHastaElMaximoYLuegoBloquea(): void
    {
        $bucket = 'test:ip:1.2.3.4';

        $this->assertTrue(RateLimiter::attempt($bucket, 3, 60));
        $this->assertTrue(RateLimiter::attempt($bucket, 3, 60));
        $this->assertTrue(RateLimiter::attempt($bucket, 3, 60));

        // El cuarto intento ya supera el máximo de 3.
        $this->assertFalse(RateLimiter::attempt($bucket, 3, 60));
    }

    public function testTooManyAttemptsNoRegistraNadaPorSiSola(): void
    {
        $bucket = 'test:ip:solo-lectura';

        $this->assertFalse(RateLimiter::tooManyAttempts($bucket, 1, 60));
        $this->assertFalse(RateLimiter::tooManyAttempts($bucket, 1, 60));

        RateLimiter::hit($bucket);

        $this->assertTrue(RateLimiter::tooManyAttempts($bucket, 1, 60));
    }

    public function testBucketsDistintosNoSeMezclanEntreSi(): void
    {
        $a = 'test:ip:9.9.9.9';
        $b = 'test:ip:8.8.8.8';

        RateLimiter::hit($a);
        RateLimiter::hit($a);

        $this->assertTrue(RateLimiter::tooManyAttempts($a, 2, 60));
        $this->assertFalse(RateLimiter::tooManyAttempts($b, 2, 60));
    }

    public function testFueraDeLaVentanaDeTiempoNoCuenta(): void
    {
        $bucket = 'test:ip:ventana-vieja';

        // Insertamos directamente un intento con una fecha antigua, para
        // no depender de sleep() en el test.
        Database::query(
            'INSERT INTO rate_limits (bucket, created_at) VALUES (?, NOW() - INTERVAL 2 HOUR)',
            [$bucket]
        );

        $this->assertFalse(RateLimiter::tooManyAttempts($bucket, 1, 60 * 60));
    }

    public function testRetryAfterSecondsDevuelveUnValorPositivoDentroDeLaVentana(): void
    {
        $bucket = 'test:ip:retry';

        RateLimiter::hit($bucket);

        $retryAfter = RateLimiter::retryAfterSeconds($bucket, 60);

        $this->assertTrue($retryAfter > 0 && $retryAfter <= 60);
    }

    public function testIpBucketIncluyeLaIpDeLaPeticion(): void
    {
        $_SERVER['REMOTE_ADDR'] = '203.0.113.9';

        $this->assertSame('login:ip:203.0.113.9', RateLimiter::ipBucket('login'));
    }
}
