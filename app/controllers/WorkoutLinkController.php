<?php
/**
 * Fuerzalia - Compartir un entreno con un QR o un enlace corto.
 *
 * Quien comparte:
 *   POST /gym/dias/{id}/compartir      un día de una rutina
 *   POST /gym/entrenos/{id}/compartir  el entreno en marcha
 *   GET  /r/{token}/qr                 la hoja como página (sin JavaScript)
 *   POST /r/{token}/nombre             enseñar o no su nombre de pila
 *   POST /r/{token}/dejar              dejar de compartir
 *
 * Quien lo abre, con o sin cuenta:
 *   GET  /r/{token}          qué entreno es
 *   POST /r/{token}/empezar  lo hace ahora
 *   POST /r/{token}/guardar  se lo guarda en sus rutinas
 */

declare(strict_types=1);

final class WorkoutLinkController extends Controller
{
    protected string $activeNav = 'gym';

    // =================================================================
    // Quien comparte
    // =================================================================

    /** POST /gym/dias/{id}/compartir */
    public function shareDay(string $id): void
    {
        $user = $this->requireRealAccount();
        $this->answerShare(WorkoutLink::forDay((int) $user['id'], (int) $id), '/gym/rutinas');
    }

    /** POST /gym/entrenos/{id}/compartir */
    public function shareSession(string $id): void
    {
        $user = $this->requireRealAccount();
        $this->answerShare(WorkoutLink::forSession((int) $user['id'], (int) $id), '/gym/entrenos/' . (int) $id);
    }

    /** @param array{ok:bool, message?:string, link?:array<string, mixed>|null} $result */
    private function answerShare(array $result, string $fallback): never
    {
        $link = $result['link'] ?? null;

        if (!$result['ok'] || $link === null) {
            $message = $result['message'] ?? 'No se ha podido compartir. Prueba otra vez.';

            if (is_json_request()) {
                $this->jsonError($message, 422);
            }

            flash('error', $message);
            back($fallback);
        }

        if (is_json_request()) {
            $this->jsonOk(['html' => $this->sheet($link)]);
        }

        redirect('/r/' . $link['token'] . '/qr');
    }

    /** GET /r/{token}/qr */
    public function qr(string $token): void
    {
        $link = $this->ownLink($token);

        $this->pageTitle = 'Compartir ' . $link['name'];
        $this->render('share/workout-qr', ['sheet' => $this->sheet($link)]);
    }

    /** POST /r/{token}/nombre */
    public function showName(string $token): void
    {
        $link = $this->ownLink($token);
        WorkoutLink::setShowName((int) $link['id'], (int) $link['user_id'], (string) input('show', '') === '1');

        if (is_json_request()) {
            $this->jsonOk();
        }

        redirect('/r/' . $link['token'] . '/qr');
    }

    /** POST /r/{token}/dejar */
    public function stop(string $token): void
    {
        $link = $this->ownLink($token);
        WorkoutLink::stop((int) $link['id'], (int) $link['user_id']);

        if (is_json_request()) {
            $this->jsonOk();
        }

        flash('success', 'Has dejado de compartir este entreno. El enlace ya no funciona.');
        redirect('/gym');
    }

    /**
     * El enlace, si es de quien ha iniciado sesión.
     *
     * @return array<string, mixed>
     */
    private function ownLink(string $token): array
    {
        $user = $this->requireAuth();
        $link = WorkoutLink::findActive($token);

        if ($link === null || (int) $link['user_id'] !== (int) $user['id']) {
            if (is_json_request()) {
                $this->jsonError('Este entreno ya no está compartido.', 404);
            }

            redirect('/r/' . rawurlencode($token));
        }

        return $link;
    }

    /** @param array<string, mixed> $link */
    private function sheet(array $link): string
    {
        $url = absolute_url('/r/' . $link['token']);
        $qr  = QrCodeService::svg($url, 'Código QR que abre ' . $link['name'] . '. Si no puedes escanearlo, usa el enlace de debajo.');

        ob_start();
        require VIEWS_PATH . '/partials/compartir-entreno.php';

        return (string) ob_get_clean();
    }

    // =================================================================
    // Quien lo abre
    // =================================================================

    /** GET /r/{token} */
    public function show(string $token): void
    {
        $link = $this->activeLink($token);
        $me   = Auth::user();

        if ($me === null) {
            // Si prefiere entrar con su cuenta, vuelve aquí.
            Session::set('_intended', url('/r/' . $link['token']));
        }

        $who  = $link['shown_name'];
        $open = $me !== null ? WorkoutSession::openToday((int) $me['id']) : null;

        $this->pageTitle = $link['name'];
        $this->render('share/workout', [
            'link'        => $link,
            'isOwner'     => $me !== null && (int) $me['id'] === (int) $link['user_id'],
            'isMember'    => $me !== null,
            'openSession' => $open,
            'isDoingIt'   => $open !== null && WorkoutLink::isCopy((int) $link['id'], $open),
            'og'          => [
                'title'       => WorkoutLink::headline($link),
                'description' => ($who !== '' ? $who . ' te pasa su entreno.' : 'Te pasan este entreno.')
                    . ' Ábrelo y hazlo con tus pesos.',
                'url'         => absolute_url('/r/' . $link['token']),
                'image'       => absolute_url('/assets/img/icon-512.png'),
            ],
        ]);
    }

    /** POST /r/{token}/empezar */
    public function start(string $token): void
    {
        $link   = $this->activeLink($token);
        $userId = $this->memberOrGuest($link);

        // Con un entreno en marcha no se empieza otro: la página pregunta.
        if (WorkoutSession::openToday($userId) !== null) {
            redirect('/r/' . $link['token']);
        }

        $copy = WorkoutLink::copyTo($link, $userId, false);

        redirect('/gym/entrenos/' . WorkoutSession::start($userId, $copy['day_id'], today(), $link['name']));
    }

    /** POST /r/{token}/guardar */
    public function save(string $token): void
    {
        $link   = $this->activeLink($token);
        $userId = $this->memberOrGuest($link);
        $open   = WorkoutSession::openToday($userId);
        $copy   = WorkoutLink::copyTo($link, $userId, true);

        // A mitad de un entreno, se guarda y se vuelve a él.
        if ($open !== null) {
            flash('success', '«' . $link['name'] . '» guardado en tus rutinas. Sigue con tu entreno.');
            redirect('/gym/entrenos/' . $open['id']);
        }

        redirect('/gym/rutinas/' . $copy['routine_id'] . '?copiada=1');
    }

    /**
     * El enlace si sigue valiendo; si no, la página de «ya no está» y fin.
     *
     * @return array<string, mixed>
     */
    private function activeLink(string $token): array
    {
        $link = WorkoutLink::findActive($token);

        if ($link !== null) {
            return $link;
        }

        http_response_code(404);
        $this->pageTitle = 'Este entreno ya no está compartido';
        $this->render('share/workout-gone');
        exit;
    }

    /**
     * Quién lo abre: su cuenta o, si no tiene, una de invitado vacía (con
     * los datos de ejemplo, los kilos sugeridos serían inventados).
     *
     * @param array<string, mixed> $link
     */
    private function memberOrGuest(array $link): int
    {
        $me = Auth::user();

        if ($me !== null) {
            if ((int) $me['id'] === (int) $link['user_id']) {
                redirect('/r/' . $link['token']);
            }

            return (int) $me['id'];
        }

        if (!GuestAccountService::isEnabled()) {
            Session::set('_intended', url('/r/' . $link['token']));
            redirect('/registro');
        }

        // En un gimnasio, todos salen por la misma IP.
        $this->enforceRateLimit('probar-entreno', 30, 3600);

        $userId = GuestAccountService::create(false);
        Logger::info('Cuenta de invitado creada desde un entreno compartido', ['user_id' => $userId]);

        Session::forget('_intended');
        Auth::login($userId);

        return $userId;
    }
}
