<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Biblioteca pública de rutinas: qué se puede publicar, qué ve el resto,
 * los filtros, la copia (con ejercicios propios del autor adoptados) y el
 * contador de copias por persona.
 */
final class RoutineLibraryServiceTest extends DbTestCase
{
    /** Rutina con $dias días y un ejercicio por día; devuelve su id. */
    private function rutina(int $userId, string $nombre = 'Full body', int $dias = 3, ?int $exerciseId = null): int
    {
        $exerciseId ??= $this->makeExercise('Sentadilla ' . $nombre);
        $routineId    = Routine::createFor($userId, $nombre, 'Tres días, básicos');

        for ($i = 1; $i <= $dias; $i++) {
            $dayId = RoutineDay::addTo($routineId, 'Día ' . $i);
            RoutineExercise::addTo($dayId, $exerciseId, ['target_sets' => 4]);
        }

        return $routineId;
    }

    private function filtros(array $query = []): array
    {
        return RoutineLibraryService::filtersFrom($query);
    }

    public function testNoSePublicaUnaRutinaVacia(): void
    {
        $userId    = $this->makeUser();
        $routineId = Routine::createFor($userId, 'Vacía');

        $result = RoutineLibraryService::publish($routineId, $userId, 'beginner');

        $this->assertFalse($result['ok']);
        $this->assertContains('al menos un día', $result['message']);
    }

    public function testNoSePublicaLaRutinaDeOtro(): void
    {
        $ana       = $this->makeUser();
        $luis      = $this->makeUser('luis@test.local', 'Prueba12345', 'Luis Pérez');
        $routineId = $this->rutina($ana);

        $this->assertFalse(RoutineLibraryService::publish($routineId, $luis, 'beginner')['ok']);
        $this->assertSame(0, $this->search($luis)['total']);
    }

    public function testNoSePublicanLasDeEjemplo(): void
    {
        $userId    = $this->makeUser();
        $routineId = $this->rutina($userId);
        Database::query('UPDATE routines SET is_demo = 1 WHERE id = ?', [$routineId]);

        $this->assertFalse(RoutineLibraryService::publish($routineId, $userId, 'beginner')['ok']);
    }

    public function testPublicadaLaVeTodoElMundoConElNombreDePila(): void
    {
        $ana       = $this->makeUser();
        $luis      = $this->makeUser('luis@test.local', 'Prueba12345', 'Luis Pérez');
        $routineId = $this->rutina($ana);

        $this->assertTrue(RoutineLibraryService::publish($routineId, $ana, 'intermediate')['ok']);

        $result = $this->search($luis);
        $this->assertSame(1, $result['total']);
        $this->assertSame('Ana', $result['items'][0]['author']);
        $this->assertSame(3, (int) $result['items'][0]['days_count']);
        $this->assertSame(3, (int) $result['items'][0]['exercises_count']);
        $this->assertNull($result['items'][0]['author_slug'], 'Sin perfil público no se enlaza');

        $routine = RoutineLibraryService::find($routineId, $luis);
        $this->assertNotNull($routine);
        $this->assertFalse($routine['is_mine']);
        $this->assertCount(3, $routine['days']);
    }

    public function testQuitarlaLaSacaDeLaBiblioteca(): void
    {
        $ana       = $this->makeUser();
        $routineId = $this->rutina($ana);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');

        $this->assertTrue(RoutineLibraryService::unpublish($routineId, $ana));
        $this->assertNull(RoutineLibraryService::find($routineId, $ana));
        $this->assertSame(0, $this->search($ana)['total']);
    }

    public function testLosFiltrosDeDiasNivelYTexto(): void
    {
        $ana = $this->makeUser();
        RoutineLibraryService::publish($this->rutina($ana, 'Full body', 3), $ana, 'beginner');
        RoutineLibraryService::publish($this->rutina($ana, 'Torso pierna', 4), $ana, 'intermediate');
        RoutineLibraryService::publish($this->rutina($ana, 'PPL doble', 6), $ana, 'advanced');

        $this->assertSame(3, $this->search($ana)['total']);
        $this->assertSame(1, $this->search($ana, ['dias' => '4'])['total']);
        $this->assertSame('PPL doble', $this->search($ana, ['dias' => '5+'])['items'][0]['name']);
        $this->assertSame('Full body', $this->search($ana, ['nivel' => 'beginner'])['items'][0]['name']);
        $this->assertSame('Torso pierna', $this->search($ana, ['q' => 'torso'])['items'][0]['name']);
        $this->assertSame(0, $this->search($ana, ['q' => '100%'])['total'], 'El % se busca literal');

        // Un filtro inventado se ignora en vez de dejar la lista vacía.
        $this->assertSame(3, $this->search($ana, ['dias' => '9', 'nivel' => 'experto'])['total']);
    }

    public function testCopiarCreaUnaRutinaPropiaYAdoptaLosEjerciciosDelAutor(): void
    {
        $ana    = $this->makeUser();
        $luis   = $this->makeUser('luis@test.local', 'Prueba12345', 'Luis Pérez');
        $propio = Database::insert('exercises', [
            'user_id'      => $ana,
            'name'         => 'Sentadilla búlgara en Smith',
            'muscle_group' => 'legs',
            'equipment'    => 'machine',
            'is_custom'    => 1,
        ]);
        $routineId = $this->rutina($ana, 'Pierna', 2, $propio);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');

        $result = RoutineLibraryService::copy($routineId, $luis);

        $copy = Routine::withDays($result['routine_id'], $luis);
        $this->assertNotNull($copy);
        $this->assertSame('Pierna', $copy['name']);
        $this->assertCount(2, $copy['days']);
        $this->assertSame(4, (int) $copy['days'][0]['exercises'][0]['target_sets']);
        $this->assertSame(1, $result['adopted']);
        $this->assertNotSame($propio, (int) $copy['days'][0]['exercises'][0]['exercise_id']);
        $this->assertNull($copy['published_at'], 'La copia no sale publicada');
    }

    public function testLasCopiasSeCuentanPorPersona(): void
    {
        $ana       = $this->makeUser();
        $luis      = $this->makeUser('luis@test.local', 'Prueba12345', 'Luis Pérez');
        $eva       = $this->makeUser('eva@test.local', 'Prueba12345', 'Eva');
        $routineId = $this->rutina($ana);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');

        RoutineLibraryService::copy($routineId, $luis);
        $second = RoutineLibraryService::copy($routineId, $luis);
        RoutineLibraryService::copy($routineId, $eva);

        $this->assertSame(2, (int) Database::value('SELECT library_copies FROM routines WHERE id = ?', [$routineId]));

        $routine = RoutineLibraryService::find($routineId, $luis);
        $this->assertSame($second['routine_id'], (int) $routine['copied']['copy_id'], 'Recuerda la última copia');
        $this->assertSame(1, (int) $this->search($luis)['items'][0]['copied']);
    }

    public function testNoSeCopiaLaPropia(): void
    {
        $ana       = $this->makeUser();
        $routineId = $this->rutina($ana);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');

        $this->expectException(RuntimeException::class, static function () use ($routineId, $ana): void {
            RoutineLibraryService::copy($routineId, $ana);
        }, 'ya es tuya');
    }

    public function testLasDeUnaCuentaDeInvitadoNoSeVen(): void
    {
        $ana       = $this->makeUser();
        $luis      = $this->makeUser('luis@test.local', 'Prueba12345', 'Luis Pérez');
        $routineId = $this->rutina($ana);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');
        Database::query('UPDATE users SET guest_expires_at = DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE id = ?', [$ana]);

        $this->assertSame(0, $this->search($luis)['total']);
        $this->assertNull(RoutineLibraryService::find($routineId, $luis));
    }

    public function testLaAdministracionLaRetiraYQuedaConstancia(): void
    {
        $ana       = $this->makeUser();
        $admin     = $this->makeUser('admin@test.local', 'Prueba12345', 'Admin');
        $routineId = $this->rutina($ana);
        RoutineLibraryService::publish($routineId, $ana, 'beginner');

        $this->assertTrue(RoutineLibraryService::withdraw($routineId, $admin));
        $this->assertFalse(RoutineLibraryService::withdraw($routineId, $admin), 'Dos veces no');
        $this->assertNull(RoutineLibraryService::find($routineId, $ana));
        $this->assertNotNull(Routine::withDays($routineId, $ana), 'La rutina sigue siendo de su autora');
        $this->assertSame(1, (int) Database::value(
            "SELECT COUNT(*) FROM audit_log WHERE action = 'routine_withdrawn' AND actor_id = ?",
            [$admin]
        ));
    }

    public function testElNombreDePila(): void
    {
        $this->assertSame('Ana', RoutineLibraryService::authorName('Ana María López'));
        $this->assertSame('Alguien', RoutineLibraryService::authorName('   '));
    }

    /** @return array{items:array<int, array<string, mixed>>, total:int, pages:int} */
    private function search(int $viewerId, array $query = []): array
    {
        return RoutineLibraryService::search($this->filtros($query), $viewerId);
    }
}
