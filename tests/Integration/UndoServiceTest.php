<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * «Deshacer» tras borrar (UndoService): recupera la fila tal cual, una
 * sola vez, solo para su dueño, solo tablas de la lista y con caducidad.
 */
final class UndoServiceTest extends DbTestCase
{
    private function peso(int $userId, string $date = '2026-11-10', float $kg = 80.0): array
    {
        $id = Database::insert('body_weights', ['user_id' => $userId, 'measured_on' => $date, 'weight_kg' => $kg]);

        return Database::fetch('SELECT * FROM body_weights WHERE id = ?', [$id]);
    }

    private function borrar(array $row): void
    {
        Database::delete('body_weights', ['id' => (int) $row['id']]);
        UndoService::remember('body_weights', $row);
    }

    public function testRecuperaLaFilaTalCualConSuId(): void
    {
        $userId = $this->makeUser();
        $row    = $this->peso($userId);
        $this->borrar($row);

        $result = UndoService::restore($userId);

        $this->assertTrue($result['ok']);
        $this->assertSame('/gym/peso', $result['back']);
        $back = Database::fetch('SELECT * FROM body_weights WHERE id = ?', [(int) $row['id']]);
        $this->assertNotNull($back);
        $this->assertSame('80.00', (string) $back['weight_kg']);
    }

    public function testOfreceElBotonEnElSiguienteAviso(): void
    {
        $userId = $this->makeUser();
        $this->borrar($this->peso($userId));

        $this->assertSame('/deshacer', Session::get('_undo_offer')['path'] ?? null);
    }

    public function testSoloUnaVez(): void
    {
        $userId = $this->makeUser();
        $this->borrar($this->peso($userId));

        $this->assertTrue(UndoService::restore($userId)['ok']);
        $this->assertFalse(UndoService::restore($userId)['ok']);
        $this->assertSame(1, (int) Database::value('SELECT COUNT(*) FROM body_weights'));
    }

    public function testNadieRecuperaLoDeOtro(): void
    {
        $ana  = $this->makeUser();
        $luis = $this->makeUser('luis@test.local');
        $this->borrar($this->peso($ana));

        $this->assertFalse(UndoService::restore($luis)['ok']);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM body_weights'));
    }

    public function testCaducaALosDiezMinutos(): void
    {
        $userId = $this->makeUser();
        $this->borrar($this->peso($userId));
        $_SESSION['_undo_row']['at'] = time() - UndoService::SECONDS - 1;

        $this->assertFalse(UndoService::restore($userId)['ok']);
    }

    public function testSiYaHayOtroPesoEseDiaLoDiceEnVezDeRomper(): void
    {
        $userId = $this->makeUser();
        $this->borrar($this->peso($userId, '2026-11-10', 80.0));
        $this->peso($userId, '2026-11-10', 79.5);

        $result = UndoService::restore($userId);

        $this->assertFalse($result['ok']);
        $this->assertContains('ya hay otro registro', $result['message']);
    }

    public function testLaEntradaDelDiarioVuelveASuDia(): void
    {
        $userId = $this->makeUser();
        $id     = Database::insert('meal_entries', [
            'user_id' => $userId, 'entry_date' => '2026-11-12', 'meal_type' => 'lunch',
            'label' => 'Lentejas', 'kcal' => 450,
        ]);
        $row = Database::fetch('SELECT * FROM meal_entries WHERE id = ?', [$id]);
        Database::delete('meal_entries', ['id' => $id]);
        UndoService::remember('meal_entries', $row);

        $result = UndoService::restore($userId);

        $this->assertTrue($result['ok']);
        $this->assertSame('/nutricion?fecha=2026-11-12', $result['back']);
    }

    public function testLaSerieVuelveASuNumeroYLasDeDetrasSeCorren(): void
    {
        $userId    = $this->makeUser();
        $sessionId = Database::insert('workout_sessions', [
            'user_id' => $userId, 'session_date' => '2026-11-20', 'started_at' => '2026-11-20 18:00:00',
        ]);
        $exerciseId = Database::insert('exercises', [
            'user_id' => $userId, 'name' => 'Press de banca', 'muscle_group' => 'chest',
            'equipment' => 'barbell', 'is_custom' => 1,
        ]);
        foreach ([60, 70, 80] as $n => $kg) {
            Database::insert('workout_sets', [
                'session_id' => $sessionId, 'exercise_id' => $exerciseId, 'user_id' => $userId,
                'set_number' => $n + 1, 'weight_kg' => $kg, 'reps' => 8,
            ]);
        }
        $segunda = Database::fetch('SELECT * FROM workout_sets WHERE set_number = 2');
        WorkoutSet::deleteOwned((int) $segunda['id'], $userId);
        UndoService::remember('workout_sets', $segunda, false);

        $this->assertNull(Session::get('_undo_offer'));

        $result = UndoService::restore($userId);

        $this->assertTrue($result['ok']);
        $this->assertSame('/gym/entrenos/' . $sessionId . '#ej-' . $exerciseId, $result['back']);
        $orden = Database::fetchAll('SELECT set_number, weight_kg FROM workout_sets ORDER BY set_number');
        $this->assertSame(['60.00', '70.00', '80.00'], array_map(static fn ($r) => (string) $r['weight_kg'], $orden));
        $this->assertSame([1, 2, 3], array_map(static fn ($r) => (int) $r['set_number'], $orden));
    }

    public function testSoloTablasDeLaLista(): void
    {
        $this->expectException(InvalidArgumentException::class, static function (): void {
            UndoService::remember('users', ['id' => 1, 'user_id' => 1]);
        });
    }
}
