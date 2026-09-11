<?php
/**
 * Fuerzalia - Caso de prueba base.
 *
 * Cada clase de test hereda de aquí para tener aserciones. Un fallo de
 * aserción lanza AssertionFailedError, que el runner (tests/run.php)
 * atrapa para marcar el test como fallido sin detener el resto.
 *
 * Métodos de ciclo de vida opcionales: setUp() antes de cada test*,
 * tearDown() después de cada uno (aunque haya fallado).
 */

declare(strict_types=1);

final class AssertionFailedError extends RuntimeException
{
}

abstract class TestCase
{
    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    // -----------------------------------------------------------------
    // Aserciones
    // -----------------------------------------------------------------

    protected function assertTrue(mixed $condition, string $message = ''): void
    {
        if ($condition !== true) {
            $this->fail($message !== '' ? $message : 'Se esperaba true, se obtuvo ' . $this->describe($condition));
        }
    }

    protected function assertFalse(mixed $condition, string $message = ''): void
    {
        if ($condition !== false) {
            $this->fail($message !== '' ? $message : 'Se esperaba false, se obtuvo ' . $this->describe($condition));
        }
    }

    protected function assertNull(mixed $value, string $message = ''): void
    {
        if ($value !== null) {
            $this->fail($message !== '' ? $message : 'Se esperaba null, se obtuvo ' . $this->describe($value));
        }
    }

    protected function assertNotNull(mixed $value, string $message = ''): void
    {
        if ($value === null) {
            $this->fail($message !== '' ? $message : 'Se esperaba un valor distinto de null');
        }
    }

    /** Igualdad estricta (===). */
    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $this->fail($message !== '' ? $message : sprintf(
                'Se esperaba %s, se obtuvo %s',
                $this->describe($expected),
                $this->describe($actual)
            ));
        }
    }

    protected function assertNotSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            $this->fail($message !== '' ? $message : sprintf(
                'No se esperaba que ambos valores fueran %s',
                $this->describe($actual)
            ));
        }
    }

    /**
     * Igualdad "razonable": para números admite una tolerancia (por
     * defecto 0.0001, para redondeos de coma flotante); para el resto
     * compara con == después de descartar el caso numérico.
     */
    protected function assertEquals(mixed $expected, mixed $actual, float $tolerance = 0.0001, string $message = ''): void
    {
        if (is_numeric($expected) && is_numeric($actual)) {
            if (abs((float) $expected - (float) $actual) > $tolerance) {
                $this->fail($message !== '' ? $message : sprintf(
                    'Se esperaba %s (± %s), se obtuvo %s',
                    $this->describe($expected),
                    $tolerance,
                    $this->describe($actual)
                ));
            }

            return;
        }

        if ($expected != $actual) { // phpcs:ignore -- comparación laxa a propósito
            $this->fail($message !== '' ? $message : sprintf(
                'Se esperaba %s, se obtuvo %s',
                $this->describe($expected),
                $this->describe($actual)
            ));
        }
    }

    /** ¿$haystack contiene $needle? Vale para cadenas y para arrays. */
    protected function assertContains(mixed $needle, mixed $haystack, string $message = ''): void
    {
        if (is_string($haystack)) {
            $ok = str_contains($haystack, (string) $needle);
        } elseif (is_array($haystack)) {
            $ok = in_array($needle, $haystack, true);
        } else {
            $ok = false;
        }

        if (!$ok) {
            $this->fail($message !== '' ? $message : sprintf(
                'Se esperaba encontrar %s dentro de %s',
                $this->describe($needle),
                $this->describe($haystack)
            ));
        }
    }

    protected function assertNotContains(mixed $needle, mixed $haystack, string $message = ''): void
    {
        if (is_string($haystack)) {
            $ok = !str_contains($haystack, (string) $needle);
        } elseif (is_array($haystack)) {
            $ok = !in_array($needle, $haystack, true);
        } else {
            $ok = true;
        }

        if (!$ok) {
            $this->fail($message !== '' ? $message : sprintf(
                'No se esperaba encontrar %s dentro de %s',
                $this->describe($needle),
                $this->describe($haystack)
            ));
        }
    }

    /** La cadena $subject cumple la expresión regular $pattern (con delimitadores). */
    protected function assertMatches(string $pattern, string $subject, string $message = ''): void
    {
        if (preg_match($pattern, $subject) !== 1) {
            $this->fail($message !== '' ? $message : sprintf(
                'Se esperaba que %s cumpliera %s',
                $this->describe($subject),
                $pattern
            ));
        }
    }

    protected function assertCount(int $expected, mixed $haystack, string $message = ''): void
    {
        $actual = is_countable($haystack) ? count($haystack) : -1;

        if ($actual !== $expected) {
            $this->fail($message !== '' ? $message : sprintf(
                'Se esperaban %d elementos, se obtuvieron %d',
                $expected,
                $actual
            ));
        }
    }

    protected function assertGreaterThan(float $expected, float $actual, string $message = ''): void
    {
        if (!($actual > $expected)) {
            $this->fail($message !== '' ? $message : sprintf('Se esperaba un valor mayor que %s, se obtuvo %s', $expected, $actual));
        }
    }

    protected function assertLessThan(float $expected, float $actual, string $message = ''): void
    {
        if (!($actual < $expected)) {
            $this->fail($message !== '' ? $message : sprintf('Se esperaba un valor menor que %s, se obtuvo %s', $expected, $actual));
        }
    }

    /**
     * Comprueba que $callback lanza una excepción de la clase indicada
     * (o de una subclase). Si $messageContains no es null, además se
     * comprueba que el mensaje de la excepción lo contiene.
     */
    protected function expectException(string $exceptionClass, callable $callback, ?string $messageContains = null): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            if (!($e instanceof $exceptionClass)) {
                $this->fail(sprintf(
                    'Se esperaba una excepción %s, se obtuvo %s: %s',
                    $exceptionClass,
                    get_class($e),
                    $e->getMessage()
                ));

                return;
            }

            if ($messageContains !== null && !str_contains($e->getMessage(), $messageContains)) {
                $this->fail(sprintf(
                    'El mensaje de la excepción no contiene "%s" (mensaje real: "%s")',
                    $messageContains,
                    $e->getMessage()
                ));
            }

            return;
        }

        $this->fail(sprintf('Se esperaba que se lanzara %s y no se lanzó ninguna excepción', $exceptionClass));
    }

    protected function fail(string $message): never
    {
        throw new AssertionFailedError($message);
    }

    private function describe(mixed $value): string
    {
        if (is_string($value)) {
            return '"' . $value . '"';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return 'null';
        }

        if (is_array($value) || is_object($value)) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

            return $json === false ? gettype($value) : $json;
        }

        return (string) $value;
    }
}
