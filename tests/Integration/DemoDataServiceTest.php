<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * experiencia: la semana de datos de ejemplo.
 *
 * Se comprueba que crea lo prometido, que TODO queda marcado con
 * is_demo = 1, que no se duplica si ya estaba, que borrarla se lleva
 * solo lo suyo y que lo de ejemplo no cuenta para logros ni retos.
 */
final class DemoDataServiceTest extends DbTestCase
{
    public function testCreaLaSemanaDeEjemploCompleta(): void
    {
        $userId = $this->makeUser();

        $creado = DemoDataService::generate($userId);

        $this->assertSame(1, $creado['routines']);
        $this->assertSame(5, $creado['workout_sessions']);
        $this->assertSame(4, $creado['body_weights']);
        $this->assertSame(1, $creado['fasting_windows']);
        $this->assertGreaterThan(0, (float) $creado['meal_entries']);
        $this->assertGreaterThan(0, (float) $creado['water_logs']);
    }

    public function testLaRutinaDeEjemploTieneTresDiasConEjercicios(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        $routineId = (int) Database::value(
            'SELECT id FROM routines WHERE user_id = ? AND is_demo = 1',
            [$userId]
        );

        $this->assertGreaterThan(0, (float) $routineId);

        $dias = (int) Database::value('SELECT COUNT(*) FROM routine_days WHERE routine_id = ?', [$routineId]);
        $this->assertSame(3, $dias);

        $ejercicios = (int) Database::value(
            'SELECT COUNT(*) FROM routine_exercises re
              INNER JOIN routine_days d ON d.id = re.routine_day_id
              WHERE d.routine_id = ?',
            [$routineId]
        );
        $this->assertSame(9, $ejercicios);
    }

    public function testLosEntrenosTienenSeriesConUnRmCalculado(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        $series = (int) Database::value(
            'SELECT COUNT(*) FROM workout_sets ws
              INNER JOIN workout_sessions s ON s.id = ws.session_id
              WHERE s.user_id = ? AND s.is_demo = 1',
            [$userId]
        );

        $this->assertGreaterThan(30, (float) $series);

        // Las series de trabajo con peso llevan su 1RM estimado. Las de
        // peso corporal (dominadas, fondos) no: sin carga no hay fórmula.
        $sinRm = (int) Database::value(
            'SELECT COUNT(*) FROM workout_sets ws
              INNER JOIN workout_sessions s ON s.id = ws.session_id
              WHERE s.user_id = ? AND ws.is_warmup = 0 AND ws.weight_kg > 0
                AND ws.estimated_1rm IS NULL',
            [$userId]
        );

        $this->assertSame(0, $sinRm);
    }

    public function testLasComidasApuntanAAlimentosDelCatalogo(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        $sinAlimento = (int) Database::value(
            'SELECT COUNT(*) FROM meal_entries WHERE user_id = ? AND is_demo = 1 AND food_id IS NULL',
            [$userId]
        );

        $this->assertSame(0, $sinAlimento);

        // Siete días con comidas, ni uno menos.
        $dias = (int) Database::value(
            'SELECT COUNT(DISTINCT entry_date) FROM meal_entries WHERE user_id = ? AND is_demo = 1',
            [$userId]
        );

        $this->assertSame(7, $dias);
    }

    public function testTodoQuedaMarcadoComoDatosDeEjemplo(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        foreach (['workout_sessions', 'meal_entries', 'body_weights', 'water_logs', 'fasting_windows', 'routines'] as $tabla) {
            $sinMarcar = (int) Database::value(
                'SELECT COUNT(*) FROM `' . $tabla . '` WHERE user_id = ? AND is_demo = 0',
                [$userId]
            );

            $this->assertSame(0, $sinMarcar, 'Quedan filas sin marcar en ' . $tabla);
        }
    }

    public function testHasDemoDataDetectaLaSemanaDeEjemplo(): void
    {
        $userId = $this->makeUser();

        $this->assertFalse(DemoDataService::hasDemoData($userId));

        DemoDataService::generate($userId);

        $this->assertTrue(DemoDataService::hasDemoData($userId));
    }

    public function testNoDuplicaSiYaEstabaCargada(): void
    {
        $userId = $this->makeUser();

        DemoDataService::generate($userId);
        $antes = DemoDataService::counts($userId);

        DemoDataService::generate($userId);
        $despues = DemoDataService::counts($userId);

        $this->assertSame($antes, $despues);
    }

    public function testBorrarSeLlevaTodoLoDeEjemplo(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        $borradas = DemoDataService::remove($userId);

        $this->assertGreaterThan(0, (float) $borradas);
        $this->assertFalse(DemoDataService::hasDemoData($userId));

        // Las series se van con la sesión (ON DELETE CASCADE).
        $series = (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE user_id = ?', [$userId]);
        $this->assertSame(0, $series);

        // Y los días de la rutina, con la rutina.
        $dias = (int) Database::value('SELECT COUNT(*) FROM routine_days', []);
        $this->assertSame(0, $dias);
    }

    public function testBorrarNoTocaLoQueHaRegistradoLaPersona(): void
    {
        $userId = $this->makeUser();

        // Datos de verdad: un peso de hace 10 días y una comida de hoy.
        $miPeso = date('Y-m-d', strtotime('-10 days'));
        BodyWeight::record($userId, $miPeso, 80.0);

        $foodId = $this->makeFood('Mi alimento de prueba');
        MealEntry::addFood($userId, today(), 'lunch', Food::find($foodId), 100.0);

        $miSesion = $this->makeWorkoutSession($userId, today());

        DemoDataService::generate($userId);
        DemoDataService::remove($userId);

        $this->assertSame(1, (int) Database::value(
            'SELECT COUNT(*) FROM body_weights WHERE user_id = ? AND measured_on = ?',
            [$userId, $miPeso]
        ));
        $this->assertSame(1, (int) Database::value(
            'SELECT COUNT(*) FROM meal_entries WHERE user_id = ?',
            [$userId]
        ));
        $this->assertSame(1, (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND id = ?',
            [$userId, $miSesion]
        ));
    }

    public function testUnPesoDelMismoDiaNoSePisa(): void
    {
        $userId = $this->makeUser();
        $dia    = date('Y-m-d', strtotime('-3 days'));

        BodyWeight::record($userId, $dia, 91.5);

        DemoDataService::generate($userId);

        $this->assertEquals(91.5, (float) Database::value(
            'SELECT weight_kg FROM body_weights WHERE user_id = ? AND measured_on = ?',
            [$userId, $dia]
        ));
    }

    public function testLosDatosDeEjemploNoDesbloqueanLogros(): void
    {
        $userId = $this->makeUser();

        DemoDataService::generate($userId);

        foreach (['workout_set', 'workout_finish', 'meal', 'weight'] as $evento) {
            AchievementService::check($userId, $evento);
        }

        $logros = (int) Database::value('SELECT COUNT(*) FROM achievements WHERE user_id = ?', [$userId]);

        $this->assertSame(0, $logros);
    }

    public function testLosDatosDeEjemploNoCuentanParaLosRetos(): void
    {
        $userId = $this->makeUser();
        DemoDataService::generate($userId);

        $desde = date('Y-m-d', strtotime('-6 days'));
        $hasta = today();

        $metodo = new ReflectionMethod(ChallengeService::class, 'valueFor');
        $metodo->setAccessible(true);

        $this->assertEquals(0.0, (float) $metodo->invoke(null, $userId, 'workouts', $desde, $hasta));
        $this->assertEquals(0.0, (float) $metodo->invoke(null, $userId, 'meals_logged', $desde, $hasta));
        $this->assertEquals(0.0, (float) $metodo->invoke(null, $userId, 'weight_logs', $desde, $hasta));
        $this->assertEquals(0.0, (float) $metodo->invoke(null, $userId, 'volume_kg', $desde, $hasta));
    }
}
