<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/** Compartir un entreno con un QR o un enlace (WorkoutLink). */
final class WorkoutLinkTest extends DbTestCase
{
    private int $owner;
    private int $friend;
    private int $routine;
    private int $day;
    private int $press;
    private int $own;

    public function setUp(): void
    {
        parent::setUp();
        $this->owner  = $this->makeUser('lucia@test.local');
        $this->friend = $this->makeUser('pablo@test.local');
        Database::query("UPDATE users SET name = 'Lucía Pérez Gil' WHERE id = ?", [$this->owner]);

        $this->press = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');
        $this->own   = Database::insert('exercises', ['user_id' => $this->owner, 'name' => 'Remo de mi garaje', 'muscle_group' => 'back', 'equipment' => 'other', 'is_custom' => 1, 'notes' => 'me duele el hombro']);

        $this->routine = Routine::createFor($this->owner, 'Mi plan secreto');
        $this->day     = RoutineDay::addTo($this->routine, 'Día C · Pierna', 'nota privada');
        RoutineExercise::addTo($this->day, $this->press, ['target_sets' => 4, 'target_reps_min' => 6, 'target_reps_max' => 8, 'target_rest_sec' => 120, 'notes' => 'con 80 kg']);
        RoutineExercise::addTo($this->day, $this->own, ['target_sets' => 3, 'target_reps_min' => 10, 'target_reps_max' => 10]);
    }

    private function share(): array
    {
        $result = WorkoutLink::forDay($this->owner, $this->day);
        $this->assertTrue($result['ok'], (string) ($result['message'] ?? ''));

        return $result['link'];
    }

    public function testElEnlaceNoLlevaNadaPersonal(): void
    {
        $link = $this->share();

        $this->assertSame(1, preg_match('/^[A-Za-z0-9]{12}$/', $link['token']));
        $this->assertSame('Día C · Pierna · 2 ejercicios', WorkoutLink::headline($link));
        $this->assertSame('Lucía', $link['shown_name']);

        $todo = (string) json_encode($link, JSON_UNESCAPED_UNICODE);
        foreach (['Pérez', 'secreto', 'privada', '80 kg', 'hombro', 'lucia@'] as $privado) {
            $this->assertFalse(str_contains($todo, $privado), $privado);
        }

        WorkoutLink::setShowName((int) $link['id'], $this->friend, false);
        $this->assertSame('Lucía', WorkoutLink::findActive($link['token'])['shown_name']);
        WorkoutLink::setShowName((int) $link['id'], $this->owner, false);
        $this->assertSame('', WorkoutLink::findActive($link['token'])['shown_name']);
    }

    public function testVolverACompartirDaElMismoEnlaceAlDia(): void
    {
        $uno = $this->share();
        RoutineExercise::addTo($this->day, $this->makeExercise('Sentadilla trasera', 'legs', 'barbell'), []);
        $dos = $this->share();

        $this->assertSame($uno['token'], $dos['token']);
        $this->assertSame(3, count($dos['exercises']));
    }

    public function testSoloSeComparteLoPropio(): void
    {
        $this->assertFalse(WorkoutLink::forDay($this->friend, $this->day)['ok']);

        $session = WorkoutSession::start($this->owner, $this->day, today(), 'X');
        $this->assertFalse(WorkoutLink::forSession($this->friend, $session)['ok']);

        $vacio = RoutineDay::addTo($this->routine, 'Vacío');
        $this->assertFalse(WorkoutLink::forDay($this->owner, $vacio)['ok']);
    }

    public function testDejarDeCompartirYCaducar(): void
    {
        $link = $this->share();
        WorkoutLink::stop((int) $link['id'], $this->friend);
        $this->assertNotNull(WorkoutLink::findActive($link['token']));
        WorkoutLink::stop((int) $link['id'], $this->owner);
        $this->assertNull(WorkoutLink::findActive($link['token']));

        $otro = $this->share();
        $this->assertTrue($otro['token'] !== $link['token']);
        $dias = (strtotime((string) $otro['expires_at']) - time()) / 86400;
        $this->assertTrue($dias > 29.9 && $dias <= 30.1);

        Database::query('UPDATE workout_links SET expires_at = NOW() - INTERVAL 1 MINUTE');
        $this->assertNull(WorkoutLink::findActive($otro['token']));
        $nuevo = $this->share();
        $this->assertTrue($nuevo['token'] !== $otro['token'], 'uno caducado no revive');

        Database::query('UPDATE workout_links SET expires_at = NOW() - INTERVAL 1 MINUTE');
        $this->assertSame(1, WorkoutLink::purgeExpired());
    }

    public function testElTokenDistingueMayusculas(): void
    {
        $link = $this->share();
        Database::query("UPDATE workout_links SET token = 'abcdefghjkmn'");
        $this->assertNotNull(WorkoutLink::findActive('abcdefghjkmn'));
        foreach (['ABCDEFGHJKMN', 'abc', "abcdefghjkm'", ''] as $malo) {
            $this->assertNull(WorkoutLink::findActive($malo), $malo);
        }
    }

    public function testLimiteDeEnlacesNuevos(): void
    {
        for ($i = 0; $i < WorkoutLink::MAX_PER_HOUR; $i++) {
            WorkoutLink::stop((int) $this->share()['id'], $this->owner);
        }
        $this->assertFalse(WorkoutLink::forDay($this->owner, $this->day)['ok']);
    }

    public function testElEntrenoEnMarchaVaComoEstaHoy(): void
    {
        $session = WorkoutSession::start($this->owner, $this->day, today(), 'X');
        $extra   = $this->makeExercise('Curl con barra', 'biceps', 'barbell');
        WorkoutSet::add($session, $this->owner, $extra, 32.5, 11, null, false, null);
        WorkoutRemovalService::remove($this->owner, $session, $this->own);

        $link = WorkoutLink::forSession($this->owner, $session)['link'];
        $this->assertSame(['Press de banca con barra', 'Curl con barra'], array_column($link['exercises'], 'name'));
        $this->assertSame([3, 11], [$link['exercises'][1]['target_sets'], $link['exercises'][1]['target_reps_max']]);
        $this->assertFalse(str_contains((string) $link['payload'], '32.5'));

        $libre = WorkoutSession::start($this->owner, null, today(), 'Entreno libre');
        $this->assertFalse(WorkoutLink::forSession($this->owner, $libre)['ok'], 'sin ejercicios no hay nada que pasar');
        WorkoutSet::add($libre, $this->owner, $extra, 30, 8, null, false, null);
        $this->assertSame('Entreno libre', WorkoutLink::forSession($this->owner, $libre)['link']['name']);
    }

    public function testCopiarNoDuplicaNiCambiaLoQueTocaAlCompanero(): void
    {
        $suya = Routine::createFor($this->friend, 'La de Pablo');
        RoutineDay::addTo($suya, 'Día 1');
        $link = $this->share();

        $uno = WorkoutLink::copyTo($link, $this->friend, false);
        $dos = WorkoutLink::copyTo($link, $this->friend, false);
        $this->assertSame($uno, $dos);

        $copia = Routine::withDays($uno['routine_id'], $this->friend);
        $this->assertSame('Día C · Pierna (de Lucía)', $copia['name']);
        $this->assertSame(0, (int) $copia['is_active']);
        $this->assertNull($copia['days'][0]['notes']);

        $press = $copia['days'][0]['exercises'][0];
        $this->assertSame([4, 6, 8, 120, null], [(int) $press['target_sets'], (int) $press['target_reps_min'], (int) $press['target_reps_max'], (int) $press['target_rest_sec'], $press['notes']]);

        // El ejercicio propio se copia a su catálogo sin la nota.
        $adoptado = Exercise::find((int) $copia['days'][0]['exercises'][1]['exercise_id']);
        $this->assertSame([$this->friend, null], [(int) $adoptado['user_id'], $adoptado['notes']]);

        WorkoutSession::start($this->friend, $uno['day_id'], today(), 'X');
        $this->assertSame($suya, (int) Routine::suggestNextDay($this->friend)['routine_id'], 'Inicio le sigue proponiendo la suya');

        // «Guardar en mis rutinas» la activa, sin otra copia.
        $this->assertSame($uno, WorkoutLink::copyTo($link, $this->friend, true));
        $this->assertSame(1, (int) Routine::findForUser($uno['routine_id'], $this->friend)['is_active']);

        // Dejar de compartir no le quita nada.
        WorkoutLink::stop((int) $link['id'], $this->owner);
        $this->assertNotNull(Routine::findForUser($uno['routine_id'], $this->friend));
    }

    public function testElInvitadoDeUnEnlaceEmpiezaVacio(): void
    {
        $guest = GuestAccountService::create(false);
        $this->assertFalse(DemoDataService::hasDemoData($guest));
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE user_id = ?', [$guest]));

        $copia = WorkoutLink::copyTo($this->share(), $guest, false);
        $this->assertSame(1, (int) Routine::findForUser($copia['routine_id'], $guest)['is_active']);
        $this->assertNull(WorkoutSet::lastPerformance($guest, $this->press));
    }
}
