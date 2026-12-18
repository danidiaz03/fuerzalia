<?php
/**
 * Fuerzalia - Compartir rutinas con amigos y copiarlas a las propias.
 *
 * Compartir da acceso de lectura; no duplica nada. Quien la recibe decide
 * si la copia, y la copia ya es suya.
 */

declare(strict_types=1);

final class RoutineShareController extends Controller
{
    protected string $activeNav = 'friends';

    /** GET /rutinas-compartidas */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Rutinas compartidas';
        $this->render('social/shared-routines', [
            'received' => RoutineShare::receivedBy($userId),
            'sent'     => RoutineShare::sentBy($userId),
        ]);
    }

    /** GET /rutinas-compartidas/{id} — ver una rutina que te han pasado */
    public function show(string $id): void
    {
        $user   = $this->requireAuth();
        $shared = RoutineShare::viewShared((int) $id, (int) $user['id']);

        if ($shared === null) {
            flash('error', 'Esa rutina ya no está compartida contigo.');
            redirect('/rutinas-compartidas');
        }

        $this->pageTitle = $shared['name'];
        $this->render('social/shared-routine-show', ['shared' => $shared]);
    }

    /**
     * POST /gym/rutinas/{id}/compartir
     *
     * El destinatario llega como friend_id y se comprueba en el modelo que
     * sea amigo de verdad: sin eso, cualquiera podría compartir con
     * cualquier usuario poniendo un id a mano.
     */
    public function share(string $id): void
    {
        $user      = $this->requireAuth();
        $routineId = (int) $id;

        $v = new Validator($_POST);
        $v->required('friend_id', 'Elige con quién quieres compartirla.');
        $v->maxLength('message', 255);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas/' . $routineId);
        }

        $result = RoutineShare::share(
            (int) $user['id'],
            $routineId,
            (int) $v->int('friend_id'),
            $v->string('message') ?: null
        );

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/gym/rutinas/' . $routineId);
    }

    /** POST /rutinas-compartidas/{id}/copiar */
    public function copy(string $id): void
    {
        $user = $this->requireAuth();

        try {
            $result = RoutineShare::copyToOwn((int) $id, (int) $user['id']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/rutinas-compartidas');
        }

        $mensaje = 'Rutina copiada a las tuyas. Cámbiale lo que quieras: no afecta a la original.';

        if ($result['adopted'] > 0) {
            $mensaje .= ' Se han añadido a tu catálogo '
                . plural($result['adopted'], 'ejercicio suyo', 'ejercicios suyos') . '.';
        }

        flash('success', $mensaje);
        redirect('/gym/rutinas/' . $result['routine_id'] . '?copiada=1');
    }

    /** POST /rutinas-compartidas/{id}/quitar */
    public function revoke(string $id): void
    {
        $user = $this->requireAuth();

        if (RoutineShare::revoke((int) $id, (int) $user['id'])) {
            flash('success', 'Rutina retirada.');
        } else {
            flash('error', 'No se ha podido retirar.');
        }

        back('/rutinas-compartidas');
    }
}
