<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class NutritionCalculatorTest extends TestCase
{
    public function testBmrHombreMifflinStJeor(): void
    {
        // (10*80)+(6.25*180)-(5*30)+5 = 800+1125-150+5 = 1780
        $this->assertSame(1780, NutritionCalculator::bmr('m', 80, 180, 30));
    }

    public function testBmrMujerMifflinStJeor(): void
    {
        // (10*60)+(6.25*165)-(5*25)-161 = 600+1031.25-125-161 = 1345.25 -> 1345
        $this->assertSame(1345, NutritionCalculator::bmr('f', 60, 165, 25));
    }

    public function testBmrNuncaBajaDe800(): void
    {
        $this->assertSame(800, NutritionCalculator::bmr('f', 30, 120, 90));
    }

    public function testTdeeAplicaElFactorDeActividad(): void
    {
        $this->assertSame((int) round(1780 * 1.55), NutritionCalculator::tdee(1780, 'moderate'));
        $this->assertSame((int) round(1780 * 1.20), NutritionCalculator::tdee(1780, 'sedentary'));
    }

    public function testTdeeConNivelDesconocidoUsaModerado(): void
    {
        $this->assertSame(NutritionCalculator::tdee(1780, 'moderate'), NutritionCalculator::tdee(1780, 'algo-raro'));
    }

    public function testTargetCaloriesAplicaDeficitYSuperavit(): void
    {
        $this->assertSame((int) round(2000 * 0.80), NutritionCalculator::targetCalories(2000, 'lose_fat', 1500));
        $this->assertSame((int) round(2000 * 1.12), NutritionCalculator::targetCalories(2000, 'gain_muscle', 1500));
        $this->assertSame(2000, NutritionCalculator::targetCalories(2000, 'maintain', 1500));
    }

    public function testTargetCaloriesNuncaBajaDelMetabolismoBasal(): void
    {
        // TDEE muy bajo con un déficit del 20%: el resultado no puede
        // caer por debajo del BMR, aunque el cálculo directo lo haga.
        $this->assertSame(1600, NutritionCalculator::targetCalories(1900, 'lose_fat', 1600));
    }

    public function testMacrosRepartenProteinaGrasaEHidratos(): void
    {
        $macros = NutritionCalculator::macros(2000, 80, 'maintain');

        $this->assertSame((int) round(80 * 1.8), $macros['protein']);
        $this->assertGreaterThan(0, $macros['carbs']);
        $this->assertGreaterThan(0, $macros['fat']);

        // Las calorías de los tres macros no deben superar el objetivo.
        $kcal = NutritionCalculator::kcalFromMacros($macros['protein'], $macros['carbs'], $macros['fat']);
        $this->assertLessThan(2010, (float) $kcal);
    }

    public function testMacrosLaProteinaNuncaSuperaElCuarentaPorCientoDeLasCalorias(): void
    {
        // Persona muy pesada en déficit marcado: sin el tope, la proteína
        // (2.2 g/kg) se comería casi todas las calorías.
        $macros = NutritionCalculator::macros(1800, 150, 'lose_fat');

        $maxProteinKcal = 1800 * 0.40;
        $this->assertLessThan($maxProteinKcal + 1, (float) ($macros['protein'] * 4));
    }

    public function testMacrosLaGrasaNuncaBajaDe06GPorKilo(): void
    {
        $macros = NutritionCalculator::macros(1200, 100, 'lose_fat');

        $this->assertGreaterThan(59.0, (float) $macros['fat']); // >= 60 g (100 kg * 0.6)
    }

    public function testFullProfileEncadenaLosCuatroCalculos(): void
    {
        $profile = NutritionCalculator::fullProfile('m', 80, 180, 30, 'moderate', 'maintain');

        $this->assertSame(1780, $profile['tmb_kcal']);
        $this->assertSame(NutritionCalculator::tdee(1780, 'moderate'), $profile['tdee_kcal']);
        $this->assertGreaterThan(0, $profile['target_protein_g']);
    }

    public function testKcalFromMacros(): void
    {
        $this->assertSame(100 * 4 + 50 * 4 + 20 * 9, NutritionCalculator::kcalFromMacros(100, 50, 20));
    }

    public function testAgeCalculaAniosCumplidos(): void
    {
        $birthDate = date('Y-m-d', strtotime('-25 years -3 days'));
        $this->assertSame(25, NutritionCalculator::age($birthDate));
    }

    public function testAgeConFechaVaciaEsNull(): void
    {
        $this->assertNull(NutritionCalculator::age(null));
        $this->assertNull(NutritionCalculator::age(''));
    }

    public function testBmiYSuEtiqueta(): void
    {
        $bmi = NutritionCalculator::bmi(70, 175);
        $this->assertEquals(22.9, $bmi, 0.1);
        $this->assertSame('Peso normal', NutritionCalculator::bmiLabel($bmi));

        $this->assertSame('Bajo peso', NutritionCalculator::bmiLabel(17.0));
        $this->assertSame('Sobrepeso', NutritionCalculator::bmiLabel(27.0));
        $this->assertSame('Obesidad', NutritionCalculator::bmiLabel(32.0));
        $this->assertSame('—', NutritionCalculator::bmiLabel(null));
    }

    public function testBmiConAlturaCeroEsNull(): void
    {
        $this->assertNull(NutritionCalculator::bmi(70, 0));
    }
}
