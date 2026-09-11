<?php
/**
 * Fuerzalia - Caso de prueba base para tests de integración (con MySQL).
 *
 * Antes de CADA test se vacían todas las tablas (fuerzalia_test_truncate_all),
 * así que cada método test* arranca con la base de datos limpia y no le
 * importa el orden en que se ejecuten.
 *
 * Incluye fábricas pequeñas para no repetir en cada test el alta de un
 * usuario o de un ejercicio.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap-db.php';

abstract class DbTestCase extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        fuerzalia_test_truncate_all();
        $this->resetAuthAndSessionState();
    }

    /**
     * Todos los tests de esta clase corren en el MISMO proceso PHP (el
     * runner no lanza uno nuevo por test), así que hay que limpiar a mano
     * el estado que vive fuera de la base de datos: la sesión ($_SESSION)
     * y la caché en memoria de Auth::user(). Si no, un login hecho en un
     * test anterior "se cuela" en el siguiente aunque la base de datos ya
     * esté vacía.
     */
    private function resetAuthAndSessionState(): void
    {
        $_SESSION = [];

        $property = new ReflectionProperty(Auth::class, 'cachedUser');
        $property->setAccessible(true);
        $property->setValue(null, null);
    }

    /** Da de alta un usuario de prueba y devuelve su ID. */
    protected function makeUser(string $email = 'ana@test.local', string $password = 'Prueba12345', string $name = 'Ana Prueba'): int
    {
        return User::register($name, $email, $password);
    }

    /** Da de alta un ejercicio global (sin dueño) y devuelve su ID. */
    protected function makeExercise(string $name = 'Press de banca', string $muscleGroup = 'chest', string $equipment = 'barbell'): int
    {
        return Database::insert('exercises', [
            'user_id'      => null,
            'name'         => $name,
            'muscle_group' => $muscleGroup,
            'equipment'    => $equipment,
        ]);
    }

    /** Da de alta un alimento global y devuelve su ID. */
    protected function makeFood(
        string $name = 'Pechuga de pollo',
        float $kcal = 165.0,
        float $protein = 31.0,
        float $carbs = 0.0,
        float $fat = 3.6
    ): int {
        return Database::insert('foods', [
            'user_id'        => null,
            'name'           => $name,
            'brand'          => null,
            'kcal_100g'      => $kcal,
            'protein_100g'   => $protein,
            'carbs_100g'     => $carbs,
            'fat_100g'       => $fat,
            'fiber_100g'     => 0,
            'sugar_100g'     => 0,
            'saturated_100g' => 0,
            'salt_100g'      => 0,
        ]);
    }

    /** Crea una sesión de entrenamiento (sin día de rutina) y devuelve su ID. */
    protected function makeWorkoutSession(int $userId, ?string $date = null): int
    {
        return Database::insert('workout_sessions', [
            'user_id'      => $userId,
            'session_date' => $date ?? today(),
        ]);
    }
}
