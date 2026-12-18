<?php
/**
 * Fuerzalia - Amigos: buscar por email, solicitudes y lista.
 *
 * Formularios POST normales, sin depender de JavaScript, igual que el
 * resto de la aplicación.
 */

declare(strict_types=1);

final class FriendController extends Controller
{
    protected string $activeNav = 'friends';

    /** GET /amigos */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $friends = Friendship::friendsOf($userId);

        // Rediseño: la fila de un amigo abre su perfil público si lo tiene
        // activado (no se enseña nada que él no haya hecho público).
        $ids     = array_map(static fn (array $f): int => (int) $f['id'], $friends);
        $publics = [];

        if ($ids !== []) {
            $marks = implode(',', array_fill(0, count($ids), '?'));

            foreach (Database::fetchAll(
                "SELECT id, public_slug FROM users
                 WHERE id IN ($marks) AND public_enabled = 1 AND public_slug IS NOT NULL",
                $ids
            ) as $row) {
                $publics[(int) $row['id']] = (string) $row['public_slug'];
            }
        }

        $this->pageTitle = 'Amigos';
        $this->render('social/friends', [
            'publics'  => $publics,
            'friends'  => $friends,
            'incoming' => Friendship::incoming($userId),
            'outgoing' => Friendship::outgoing($userId),
            'received' => RoutineShare::receivedBy($userId),
        ]);
    }

    /** POST /amigos/solicitar */
    public function sendRequest(): void
    {
        $user = $this->requireRealAccount();

        $v = new Validator($_POST);
        $v->required('email', 'Escribe el email de tu amigo.')->email('email');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/amigos');
        }

        $result = Friendship::requestByEmail((int) $user['id'], mb_strtolower($v->string('email')));

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/amigos');
    }

    /** POST /amigos/solicitudes/{id}/aceptar */
    public function accept(string $id): void
    {
        $user = $this->requireAuth();

        if (Friendship::accept((int) $id, (int) $user['id'])) {
            flash('success', 'Solicitud aceptada. Ya podéis compartir rutinas.');
        } else {
            flash('error', 'Esa solicitud ya no está disponible.');
        }

        redirect('/amigos');
    }

    /** POST /amigos/solicitudes/{id}/rechazar */
    public function decline(string $id): void
    {
        $user = $this->requireAuth();

        Friendship::decline((int) $id, (int) $user['id']);

        flash('success', 'Solicitud rechazada.');
        redirect('/amigos');
    }

    /** POST /amigos/solicitudes/{id}/cancelar */
    public function cancel(string $id): void
    {
        $user = $this->requireAuth();

        Friendship::cancel((int) $id, (int) $user['id']);

        flash('success', 'Solicitud cancelada.');
        redirect('/amigos');
    }

    /** POST /amigos/{id}/eliminar */
    public function remove(string $id): void
    {
        $user = $this->requireAuth();

        if (Friendship::remove((int) $id, (int) $user['id'])) {
            flash('success', 'Ya no sois amigos. Las rutinas que os hubierais compartido dejan de verse; las copias que hicierais siguen siendo vuestras.');
        } else {
            flash('error', 'No se ha podido eliminar.');
        }

        redirect('/amigos');
    }
}
