<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class MealEntryTest extends DbTestCase
{
    public function testAddFoodCalculaMacrosProporcionalesALosGramos(): void
    {
        $userId = $this->makeUser();
        $foodId = $this->makeFood('Pechuga de pollo', 165.0, 31.0, 0.0, 3.6);
        $food   = Food::find($foodId);

        MealEntry::addFood($userId, today(), 'lunch', $food, 150.0);

        $totals = MealEntry::dayTotals($userId, today());

        $this->assertEquals(165 * 1.5, $totals['kcal'], 0.1);
        $this->assertEquals(31 * 1.5, $totals['protein_g'], 0.1);
        $this->assertSame(1, $totals['entries']);
    }

    public function testForDaySiempreDevuelveLasCuatroComidas(): void
    {
        $userId = $this->makeUser();

        $meals = MealEntry::forDay($userId, today());

        $this->assertSame(['breakfast', 'lunch', 'dinner', 'snack'], array_keys($meals));
        foreach ($meals as $meal) {
            $this->assertSame([], $meal['entries']);
        }
    }

    public function testForDayAgrupaPorTipoDeComidaYSumaTotales(): void
    {
        $userId = $this->makeUser();
        $foodId = $this->makeFood('Arroz', 130.0, 2.7, 28.0, 0.3);
        $food   = Food::find($foodId);

        MealEntry::addFood($userId, today(), 'lunch', $food, 100.0);
        MealEntry::addFood($userId, today(), 'lunch', $food, 200.0);
        MealEntry::addFood($userId, today(), 'dinner', $food, 50.0);

        $meals = MealEntry::forDay($userId, today());

        $this->assertCount(2, $meals['lunch']['entries']);
        $this->assertEquals(130 * 3, $meals['lunch']['totals']['kcal'], 0.1);
        $this->assertCount(1, $meals['dinner']['entries']);
    }

    public function testAddEstimatedAcotaValoresYAsignaEtiquetaPorDefecto(): void
    {
        $userId = $this->makeUser();

        $id = MealEntry::addEstimated($userId, today(), 'snack', '', null, [
            'kcal' => 999999, 'protein_g' => -10, 'carbs_g' => 20, 'fat_g' => 5,
        ], 'ai_photo');

        $row = Database::fetch('SELECT * FROM meal_entries WHERE id = ?', [$id]);

        $this->assertSame('Comida estimada por foto', $row['label']);
        $this->assertEquals(99999.0, (float) $row['kcal']);
        $this->assertEquals(0.0, (float) $row['protein_g'], 0.01, 'los macros negativos se acotan a 0');
    }

    public function testUpdateQuantityEscalaMacrosCongeladosSiElAlimentoYaNoExiste(): void
    {
        $userId = $this->makeUser();
        $foodId = $this->makeFood('Temporal', 200.0, 10.0, 20.0, 5.0);
        $food   = Food::find($foodId);

        $entryId = MealEntry::addFood($userId, today(), 'lunch', $food, 100.0);

        // El alimento se borra: la entrada ya guardó sus macros congelados.
        Database::delete('foods', ['id' => $foodId]);

        $before = Database::fetch('SELECT * FROM meal_entries WHERE id = ?', [$entryId]);
        $this->assertEquals(200.0, (float) $before['kcal'], 0.1);

        MealEntry::updateQuantity($entryId, $userId, 200.0); // el doble de gramos

        $after = Database::fetch('SELECT * FROM meal_entries WHERE id = ?', [$entryId]);
        $this->assertEquals(400.0, (float) $after['kcal'], 0.1, 'al doblar los gramos, los macros congelados se escalan x2');
    }

    public function testCopyDayDuplicaTodasLasEntradasDeUnDiaAOtro(): void
    {
        $userId = $this->makeUser();
        $foodId = $this->makeFood();
        $food   = Food::find($foodId);

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        MealEntry::addFood($userId, $yesterday, 'breakfast', $food, 100.0);
        MealEntry::addFood($userId, $yesterday, 'dinner', $food, 50.0);

        $copied = MealEntry::copyDay($userId, $yesterday, today());

        $this->assertSame(2, $copied);
        $this->assertSame(2, MealEntry::dayTotals($userId, today())['entries']);
        // El día original no se toca.
        $this->assertSame(2, MealEntry::dayTotals($userId, $yesterday)['entries']);
    }

    public function testCountForUser(): void
    {
        $userId = $this->makeUser();
        $foodId = $this->makeFood();
        $food   = Food::find($foodId);

        $this->assertSame(0, MealEntry::countForUser($userId));

        MealEntry::addFood($userId, today(), 'snack', $food, 30.0);

        $this->assertSame(1, MealEntry::countForUser($userId));
    }
}
