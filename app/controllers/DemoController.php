<?php
/**
 * Fuerzalia - Datos de ejemplo (experiencia).
 *
 * Dos acciones y ya: cargar una semana de ejemplo y borrarla. Toda la
 * lógica está en DemoDataService; aquí solo se comprueba la sesión y se
 * cuenta en pantalla lo que ha pasado.
 */

declare(strict_types=1);

final class DemoController extends Controller
{
    protected string $activeNav = 'dashboard';

    /** POST /demo/cargar */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (DemoDataService::hasDemoData($userId)) {
            flash('info', 'Ya tenías datos de ejemplo cargados.');
            redirect('/');
        }

        $created = DemoDataService::generate($userId);

        Logger::info('Datos de ejemplo cargados', ['user_id' => $userId]);

        flash('success', sprintf(
            'Listo: %s, %s y %s de ejemplo. Míralo todo y bórralo cuando quieras.',
            plural((int) ($created['workout_sessions'] ?? 0), 'entreno', 'entrenos'),
            plural((int) ($created['meal_entries'] ?? 0), 'comida', 'comidas'),
            plural((int) ($created['body_weights'] ?? 0), 'pesaje', 'pesajes')
        ));

        redirect('/');
    }

    /** POST /demo/borrar */
    public function destroy(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $deleted = DemoDataService::remove($userId);

        Logger::info('Datos de ejemplo borrados', ['user_id' => $userId, 'filas' => $deleted]);

        flash(
            'success',
            $deleted > 0
                ? 'Se han borrado los datos de ejemplo. Lo que hayas registrado tú sigue donde estaba.'
                : 'No quedaban datos de ejemplo que borrar.'
        );

        redirect('/');
    }
}
