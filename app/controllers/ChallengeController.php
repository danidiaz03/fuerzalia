<?php
/**
 * Fuerzalia - Retos con amigos.
 *
 * Un reto se crea con una meta (tipo + número) y un periodo, e invita a
 * amigos aceptados. El ranking se calcula al vuelo con
 * ChallengeService::progress() a partir de los datos reales de cada
 * participante: nadie puede "hacer trampa" tocando un número a mano.
 */

declare(strict_types=1);

final class ChallengeController extends Controller
{
    protected string $activeNav = 'friends';

    /** GET /retos */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $all      = Challenge::forUser($userId);
        $invited  = array_values(array_filter($all, static fn (array $c): bool => $c['my_status'] === 'invited'));
        $accepted = array_values(array_filter($all, static fn (array $c): bool => $c['my_status'] === 'accepted'));

        $active   = [];
        $finished = [];

        foreach ($accepted as $challenge) {
            $ranking = ChallengeService::progress($challenge);
            $entry   = $challenge + [
                'ranking'   => $ranking,
                'winner'    => ChallengeService::winnerOf($ranking),
                'days_left' => ChallengeService::daysLeft($challenge),
            ];

            if (ChallengeService::isFinished($challenge)) {
                $finished[] = $entry;
            } else {
                $active[] = $entry;
            }
        }

        $this->pageTitle = 'Retos';
        $this->render('challenges/index', [
            'friends'  => Friendship::friendsOf($userId),
            'invited'  => $invited,
            'active'   => $active,
            'finished' => $finished,
            'templates' => ChallengeService::TEMPLATES,
            'kinds'     => Challenge::KINDS,
            'units'     => Challenge::UNITS,
        ]);
    }

    /**
     * POST /retos
     *
     * Se puede crear con una de las plantillas rápidas (campo "template")
     * o a mano (template=custom): en ese caso se leen título, tipo, meta
     * y fechas del propio formulario.
     */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $templateKey = $v->string('template', 'custom');
        $template    = null;

        foreach (ChallengeService::TEMPLATES as $candidate) {
            if ($candidate['key'] === $templateKey) {
                $template = $candidate;
                break;
            }
        }

        if ($template !== null) {
            $title    = $template['title'];
            $kind     = $template['kind'];
            $goal     = $template['goal'];
            $startsOn = today();
            $endsOn   = date('Y-m-d', strtotime($startsOn . ' +' . ($template['days'] - 1) . ' days'));
        } else {
            $v->required('title', 'Ponle un nombre al reto.')->maxLength('title', 150);
            $v->required('kind', 'Elige qué se mide.')->in('kind', array_keys(Challenge::KINDS), 'Ese tipo de meta no existe.');
            $v->required('goal', 'Pon una meta a alcanzar.')->numericBetween('goal', 1, 1000000);
            $v->required('starts_on', 'Elige cuándo empieza.')->validDate('starts_on');
            $v->required('ends_on', 'Elige cuándo termina.')->validDate('ends_on');

            if ($v->fails()) {
                $this->backWithErrors($v->errors(), '/retos');
            }

            $title    = $v->string('title');
            $kind     = $v->string('kind');
            $goal     = (int) $v->float('goal');
            $startsOn = $v->string('starts_on');
            $endsOn   = $v->string('ends_on');

            if ($endsOn < $startsOn) {
                $this->backWithErrors(['ends_on' => 'La fecha de fin no puede ser anterior a la de inicio.'], '/retos');
            }
        }

        $friendIds = array_map('intval', (array) ($_POST['friends'] ?? []));

        $challengeId = ChallengeService::createWithInvites(
            $userId,
            $title,
            $kind,
            $goal,
            $startsOn,
            $endsOn,
            $friendIds
        );

        $challenge = Challenge::find($challengeId);

        foreach (ChallengeParticipant::pendingInvitesForChallenge($challengeId) as $invitee) {
            PushService::sendToUser((int) $invitee['user_id'], [
                'title' => 'Nuevo reto: «' . (string) $challenge['title'] . '»',
                'body'  => $user['name'] . ' te ha invitado a un reto. Toca para verlo.',
                'url'   => '/retos',
                'tag'   => 'fuerzalia-reto-invitacion',
            ]);
        }

        flash('success', 'Reto creado. Ya puedes ver el ranking cuando tus amigos acepten.');
        redirect('/retos');
    }

    /** POST /retos/{id}/aceptar */
    public function accept(string $id): void
    {
        $user = $this->requireAuth();

        if (ChallengeParticipant::accept((int) $id, (int) $user['id'])) {
            flash('success', 'Te has apuntado al reto.');
        } else {
            flash('error', 'Esa invitación ya no está disponible.');
        }

        redirect('/retos');
    }

    /** POST /retos/{id}/rechazar */
    public function decline(string $id): void
    {
        $user = $this->requireAuth();

        ChallengeParticipant::decline((int) $id, (int) $user['id']);

        flash('success', 'Invitación rechazada.');
        redirect('/retos');
    }

    /** POST /retos/{id}/abandonar */
    public function leave(string $id): void
    {
        $user = $this->requireAuth();

        if (ChallengeParticipant::leave((int) $id, (int) $user['id'])) {
            flash('success', 'Has abandonado el reto.');
        } else {
            flash('error', 'No se ha podido abandonar.');
        }

        redirect('/retos');
    }
}
