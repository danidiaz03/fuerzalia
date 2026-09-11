<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/**
 * Batch cooking: al registrar una receta en el diario se descuentan
 * raciones de las tandas cocinadas, de la más antigua a la más nueva.
 */
final class RecipeBatchTest extends TestCase
{
    public function testDescuentaDelLoteMasAntiguoPrimero(): void
    {
        $result = RecipeBatch::distribute([2.0, 5.0], 1.0);

        $this->assertEquals(1.0, $result['left'][0]);
        $this->assertEquals(5.0, $result['left'][1]);
        $this->assertEquals(1.0, $result['used']);
        $this->assertEquals(0.0, $result['missing']);
    }

    public function testCuandoUnLoteSeAgotaSigueConElSiguiente(): void
    {
        $result = RecipeBatch::distribute([2.0, 5.0], 3.5);

        $this->assertEquals(0.0, $result['left'][0]);
        $this->assertEquals(3.5, $result['left'][1]);
        $this->assertEquals(2.0, $result['taken'][0]);
        $this->assertEquals(1.5, $result['taken'][1]);
        $this->assertEquals(3.5, $result['used']);
        $this->assertEquals(0.0, $result['missing']);
    }

    public function testLoQueNoCabeEnNingunLoteSeCuentaAparte(): void
    {
        // Quedaban 3 raciones y se registran 5: dos venían de otro sitio.
        $result = RecipeBatch::distribute([1.0, 2.0], 5.0);

        $this->assertEquals(0.0, $result['left'][0]);
        $this->assertEquals(0.0, $result['left'][1]);
        $this->assertEquals(3.0, $result['used']);
        $this->assertEquals(2.0, $result['missing']);
    }

    public function testSinLotesNoSeDescuentaNada(): void
    {
        $result = RecipeBatch::distribute([], 2.0);

        $this->assertSame([], $result['left']);
        $this->assertEquals(0.0, $result['used']);
        $this->assertEquals(2.0, $result['missing']);
    }

    public function testRegistrarCeroRacionesNoToacaLosLotes(): void
    {
        $result = RecipeBatch::distribute([4.0], 0.0);

        $this->assertEquals(4.0, $result['left'][0]);
        $this->assertEquals(0.0, $result['used']);
    }

    public function testMediasRacionesSeDescuentanIgual(): void
    {
        $result = RecipeBatch::distribute([3.0], 0.5);

        $this->assertEquals(2.5, $result['left'][0]);
        $this->assertEquals(0.5, $result['used']);
    }

    public function testDiasDesdeQueSeCocino(): void
    {
        $this->assertSame(0, RecipeBatch::daysSince('2026-09-11', '2026-09-11'));
        $this->assertSame(4, RecipeBatch::daysSince('2026-09-07', '2026-09-11'));
        // Una fecha futura no da días negativos.
        $this->assertSame(0, RecipeBatch::daysSince('2026-09-20', '2026-09-11'));
    }

    public function testALosCuatroDiasSeConsideraQueLlevaTiempoHecha(): void
    {
        $this->assertSame(4, RecipeBatch::STALE_DAYS);
        $this->assertTrue(RecipeBatch::daysSince('2026-09-07', '2026-09-11') >= RecipeBatch::STALE_DAYS);
        $this->assertFalse(RecipeBatch::daysSince('2026-09-09', '2026-09-11') >= RecipeBatch::STALE_DAYS);
    }
}
