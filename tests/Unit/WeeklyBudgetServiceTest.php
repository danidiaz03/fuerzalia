<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/**
 * Presupuesto semanal: el objetivo diario deja de ser fijo y se reparte
 * entre los días que quedan, con un tope de ±25 % para que ningún día
 * salga disparatado.
 */
final class WeeklyBudgetServiceTest extends TestCase
{
    public function testSinDiasCerradosElObjetivoEsElDeSiempre(): void
    {
        // Lunes por la mañana: 14 000 kcal para siete días = 2000 al día.
        $this->assertSame(2000, WeeklyBudgetService::dayTarget(2000, 0.0, 0));
    }

    public function testConDeficitLosDiasSiguientesSuben(): void
    {
        // Dos días comiendo 1500 en vez de 2000: sobran 1000 kcal.
        // Quedan cinco días: 14000 - 3000 = 11000 / 5 = 2200.
        $this->assertSame(2200, WeeklyBudgetService::dayTarget(2000, 3000.0, 2));
    }

    public function testConExcesoLosDiasSiguientesBajan(): void
    {
        // Tres días de 2500: 7500 comidas. 14000 - 7500 = 6500 / 4 = 1625.
        $this->assertSame(1625, WeeklyBudgetService::dayTarget(2000, 7500.0, 3));
    }

    public function testElTopeSuperiorEsUnVeinticincoPorCientoMas(): void
    {
        // Seis días en ayunas darían 14000 para el domingo: se corta en 2500.
        $this->assertSame(2500, WeeklyBudgetService::dayTarget(2000, 0.0, 6));
    }

    public function testElTopeInferiorEsUnVeinticincoPorCientoMenos(): void
    {
        // Seis días pasándose muchísimo: el domingo no baja de 1500.
        $this->assertSame(1500, WeeklyBudgetService::dayTarget(2000, 20000.0, 6));
    }

    public function testDiasElapsedSeAcotaAlaSemana(): void
    {
        // Un valor absurdo no puede dejar cero días por delante.
        $this->assertSame(1500, WeeklyBudgetService::dayTarget(2000, 20000.0, 99));
        $this->assertSame(2000, WeeklyBudgetService::dayTarget(2000, 0.0, -3));
    }

    public function testSinObjetivoNoHayPresupuesto(): void
    {
        $this->assertSame(0, WeeklyBudgetService::dayTarget(0, 1000.0, 2));
    }

    public function testResumenConDeficit(): void
    {
        $summary = WeeklyBudgetService::summary(2000, 3000.0, 500.0, 2);

        $this->assertSame(14000, $summary['budget']);
        $this->assertEquals(3500.0, $summary['consumed']);
        $this->assertEquals(10500.0, $summary['remaining']);
        $this->assertSame(2200, $summary['day_target']);
        $this->assertSame(5, $summary['days_left']);
        $this->assertTrue($summary['adjusted']);
        $this->assertFalse($summary['over']);
    }

    public function testResumenConExcesoAvisaDeQueSeHaPasado(): void
    {
        $summary = WeeklyBudgetService::summary(2000, 14000.0, 1000.0, 6);

        $this->assertTrue($summary['over']);
        $this->assertEquals(-1000.0, $summary['remaining']);
        // Aun pasándose, el objetivo del día no baja del tope.
        $this->assertSame(1500, $summary['day_target']);
    }

    public function testLaFraseCambiaSegunQuedeOSobrePresupuesto(): void
    {
        $left = WeeklyBudgetService::sentence(['remaining' => 6400.0, 'days_left' => 3, 'over' => false]);
        $this->assertContains('Te quedan', $left);

        $over = WeeklyBudgetService::sentence(['remaining' => -800.0, 'days_left' => 1, 'over' => true]);
        $this->assertContains('por encima', $over);
        $this->assertNotContains('-800', $over);
    }

    public function testIsEnabledNecesitaObjetivoYOpcionActivada(): void
    {
        $this->assertTrue(WeeklyBudgetService::isEnabled(['weekly_budget' => 1, 'target_kcal' => 2000]));
        $this->assertFalse(WeeklyBudgetService::isEnabled(['weekly_budget' => 0, 'target_kcal' => 2000]));
        $this->assertFalse(WeeklyBudgetService::isEnabled(['weekly_budget' => 1, 'target_kcal' => 0]));
        $this->assertFalse(WeeklyBudgetService::isEnabled([]));
    }
}
