<?php
/**
 * Fuerzalia - Ayuno intermitente.
 *
 * Un botón grande para empezar/terminar el ayuno abierto, con un
 * temporizador circular en JS (ayuno.js) que calcula horas transcurridas
 * frente al objetivo del protocolo elegido en el perfil. Funciona también
 * sin JavaScript: los botones son formularios POST normales.
 */

declare(strict_types=1);

final class FastingController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion/ayuno */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $protocol = (string) ($user['fasting_protocol'] ?? 'none');
        $target   = FastingWindow::targetHoursFor($user);

        $this->pageTitle = 'Ayuno intermitente';
        $this->render('nutrition/ayuno', [
            'protocol'      => $protocol,
            'protocolLabel' => FastingWindow::PROTOCOL_LABELS[$protocol] ?? FastingWindow::PROTOCOL_LABELS['none'],
            'target'        => $target,
            'open'          => FastingWindow::openFor($userId),
            'history'       => FastingWindow::history($userId, 14),
        ]);
    }

    /** POST /nutricion/ayuno/empezar */
    public function start(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $target = FastingWindow::targetHoursFor($user);

        if ($target === null) {
            flash('error', 'Elige antes un protocolo de ayuno en tu perfil.');
            redirect('/perfil#ayuno');
        }

        FastingWindow::start($userId, $target);

        flash('success', 'Ayuno empezado. ¡Suerte!');
        redirect('/nutricion/ayuno');
    }

    /** POST /nutricion/ayuno/terminar */
    public function finish(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $window = FastingWindow::finishOpen($userId);

        if ($window === null) {
            flash('error', 'No tenías ningún ayuno en marcha.');
            redirect('/nutricion/ayuno');
        }

        $hours = FastingWindow::elapsedHours($window);
        $met   = FastingWindow::metGoal($window);

        flash(
            $met ? 'success' : 'info',
            sprintf(
                'Ayuno terminado: %s horas. %s',
                rtrim(rtrim(number_format($hours, 1, ',', ''), '0'), ','),
                $met ? '¡Objetivo cumplido!' : 'No llegaste al objetivo esta vez, a por la próxima.'
            )
        );
        redirect('/nutricion/ayuno');
    }
}
