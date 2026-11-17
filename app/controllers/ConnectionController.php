<?php
/**
 * Fuerzalia - Perfil > Conexiones: tokens personales de la API de salud.
 *
 * Aquí se crean y se revocan los tokens con los que el iPhone (Atajos o
 * Health Auto Export) manda datos sin abrir la aplicación. El valor del
 * token se enseña UNA sola vez, justo al crearlo: después solo queda su
 * hash en la base de datos y ya no hay forma de recuperarlo.
 */

declare(strict_types=1);

final class ConnectionController extends Controller
{
    protected string $activeNav = 'profile';

    /** Clave de sesión donde viaja el token recién creado, para enseñarlo una vez. */
    private const FLASH_TOKEN = 'api_token_nuevo';

    /** GET /perfil/conexiones */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        // El token recién creado se enseña una vez y se olvida.
        $fresh = Session::get(self::FLASH_TOKEN);
        Session::forget(self::FLASH_TOKEN);

        $this->pageTitle = 'Conexiones';
        $this->render('profile/connections', [
            'tokens'     => ApiToken::listFor($userId),
            'freshToken' => is_string($fresh) ? $fresh : null,
            'testResult' => Session::get('api_token_prueba'),
            'baseUrl'    => $this->apiBaseUrl(),
            'maxActive'  => ApiToken::MAX_ACTIVE,
            'rateLimit'  => ApiToken::RATE_LIMIT_PER_HOUR,
        ]);

        Session::forget('api_token_prueba');
    }

    /** POST /perfil/conexiones/tokens */
    public function store(): void
    {
        $user   = $this->requireRealAccount();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->required('name', 'Ponle un nombre para reconocerlo («iPhone de Ana»).')
          ->maxLength('name', 60);

        if (ApiToken::activeCount($userId) >= ApiToken::MAX_ACTIVE) {
            $v->check('name', false, 'Ya tienes ' . ApiToken::MAX_ACTIVE . ' tokens activos. Revoca alguno antes de crear otro.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil/conexiones');
        }

        $issued = ApiToken::issue($userId, $v->string('name'));

        Session::set(self::FLASH_TOKEN, $issued['token']);

        Logger::info('Token de API creado', ['user_id' => $userId, 'token_id' => $issued['id']]);

        flash('success', 'Token creado. Cópialo ahora: no se vuelve a enseñar.');
        redirect('/perfil/conexiones');
    }

    /** POST /perfil/conexiones/tokens/{id}/revocar */
    public function revoke(string $id): void
    {
        $user = $this->requireAuth();

        if (ApiToken::revoke((int) $id, (int) $user['id'])) {
            flash('success', 'Token revocado. Deja de funcionar al instante.');
        } else {
            flash('info', 'Ese token ya no estaba activo.');
        }

        redirect('/perfil/conexiones');
    }

    /**
     * POST /perfil/conexiones/probar — «Probar conexión».
     *
     * Se comprueba aquí mismo, sin salir a la red: el servidor no puede
     * llamarse a sí mismo de forma fiable en un hosting compartido. Se
     * pega el token y se dice si vale, de quién es y cuánto le queda del
     * límite de esta hora.
     */
    public function test(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $value = (new Validator($_POST))->string('token');

        if ($value === '') {
            Session::set('api_token_prueba', ['ok' => false, 'message' => 'Pega el token que quieres comprobar.']);
            redirect('/perfil/conexiones');
        }

        $token = ApiToken::findActive($value);

        if ($token === null) {
            Session::set('api_token_prueba', [
                'ok'      => false,
                'message' => 'Ese token no vale: o está revocado, o se ha copiado mal (sobra un espacio o falta un trozo).',
            ]);
            redirect('/perfil/conexiones');
        }

        if ((int) $token['user_id'] !== $userId) {
            // No se dice de quién es: un token ajeno no se comenta.
            Session::set('api_token_prueba', ['ok' => false, 'message' => 'Ese token no es de esta cuenta.']);
            redirect('/perfil/conexiones');
        }

        $used      = (int) $token['window_count'];
        $remaining = max(0, ApiToken::RATE_LIMIT_PER_HOUR - $used);

        Session::set('api_token_prueba', [
            'ok'      => true,
            'message' => sprintf(
                'El token «%s» funciona. Le quedan %s de las %d de esta hora.%s',
                (string) $token['name'],
                plural($remaining, 'petición', 'peticiones'),
                ApiToken::RATE_LIMIT_PER_HOUR,
                $token['last_used_at'] === null
                    ? ' Todavía no lo ha usado ningún Atajo.'
                    : ' Última vez usado: ' . format_date((string) $token['last_used_at'], 'd/m/Y H:i') . '.'
            ),
        ]);

        redirect('/perfil/conexiones');
    }

    /** GET /perfil/conexiones/atajos — la guía paso a paso */
    public function shortcuts(): void
    {
        $this->requireAuth();

        $this->pageTitle = 'Atajos de iOS';
        $this->render('profile/shortcuts', [
            'baseUrl'   => $this->apiBaseUrl(),
            'rateLimit' => ApiToken::RATE_LIMIT_PER_HOUR,
        ]);
    }

    /**
     * URL pública de la API, la que hay que pegar en el Atajo. Sale de
     * `app.url` si está configurada; si no, se deduce de la petición.
     */
    private function apiBaseUrl(): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');

        if ($configured !== '') {
            return $configured . base_path_uri();
        }

        $scheme = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return $scheme . '://' . $host . base_path_uri();
    }
}
