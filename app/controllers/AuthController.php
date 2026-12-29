<?php
/**
 * Fuerzalia - Registro, acceso, salida y recuperación de contraseña.
 */

declare(strict_types=1);

final class AuthController extends Controller
{
    protected string $activeNav = 'auth';

    // =================================================================
    // Registro
    // =================================================================

    /**
     * GET /api/sesion — quién está dentro y el token CSRF de ahora. Lo pide
     * offline.js (y sw.js) para reenviar lo pendiente tras volver a entrar.
     */
    public function status(): void
    {
        $user = Auth::user();

        header('Cache-Control: no-store');
        $this->jsonOk(['user' => $user === null ? null : (int) $user['id'], 'csrf' => csrf_token()]);
    }

    /** GET /registro */
    public function showRegister(): void
    {
        $this->requireGuest();

        $this->pageTitle = 'Crear cuenta';
        $this->render('auth/register');
    }

    /** POST /registro */
    public function register(): void
    {
        $this->requireGuest();

        // 10 intentos cada 15 minutos por IP: frena a quien crea cuentas
        // en bucle (spam, abuso de las cuotas de IA que trae cada cuenta nueva).
        $this->enforceRateLimit('registro', 10, 15 * 60);

        $v = new Validator($_POST);
        $v->required('name', 'Dinos cómo te llamas.')->maxLength('name', 100);
        $v->required('email', 'El email es obligatorio.')->email('email')->maxLength('email', 190);
        $v->required('password', 'La contraseña es obligatoria.')->password('password');
        $v->matches('password_confirm', 'password', 'Las dos contraseñas no coinciden.');

        $email = mb_strtolower($v->string('email'));

        if ($v->passes() && User::emailExists($email)) {
            $v->check('email', false, 'Ya existe una cuenta con este email.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/registro');
        }

        $userId = User::register($v->string('name'), $email, (string) $v->value('password'));

        Logger::info('Usuario registrado', ['user_id' => $userId]);

        // Desde «¿Eres entrenador? Empieza aquí»: el paso «¿Para qué vas a
        // usar Fuerzalia?» sale ya marcado.
        $this->rememberUsage($userId, (string) input('uso', ''));

        Auth::login($userId);

        flash('success', '¡Cuenta creada! Vamos a configurar lo básico.');
        redirect('/bienvenida');
    }

    // =================================================================
    // Acceso
    // =================================================================

    /** GET /login */
    public function showLogin(): void
    {
        $this->requireGuest();

        $this->pageTitle = 'Iniciar sesión';
        $this->render('auth/login');
    }

    /** POST /login */
    public function login(): void
    {
        $this->requireGuest();

        // 10 intentos cada 15 minutos por IP. Es un freno adicional al de
        // Auth::isLockedOut() (por email+IP): este cuenta TODAS las
        // peticiones a /login, acierten o no, y frena a quien prueba
        // muchas cuentas distintas desde la misma IP.
        $this->enforceRateLimit('login', 10, 15 * 60);

        $v = new Validator($_POST);
        $v->required('email')->email('email');
        $v->required('password');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/login');
        }

        $error = Auth::attempt($v->string('email'), (string) $v->value('password'));

        if ($error !== null) {
            $this->backWithErrors(['email' => $error], '/login');
        }

        // Volvemos a donde el usuario quería ir antes de que le pidiéramos entrar.
        $intended = Session::get('_intended');
        Session::forget('_intended');

        flash('success', '¡Hola de nuevo!');

        // is_safe_internal_path() rechaza "//otro-dominio.com" y las
        // URLs con esquema: sin eso, esto sería una redirección abierta.
        if (is_string($intended) && is_safe_internal_path($intended)) {
            if (!headers_sent()) {
                header('Location: ' . $intended, true, 302);
            }
            exit;
        }

        redirect('/');
    }

    // =================================================================
    // Entrar con Google
    // =================================================================

    /** GET /auth/google — manda a Google a elegir cuenta. */
    public function googleRedirect(): void
    {
        $this->requireGuest();

        if (!GoogleAuthService::isEnabled()) {
            redirect('/login');
        }

        // Registro de entrenador con Google: se recuerda para la vuelta.
        $uso = (string) input('uso', '');
        if (in_array($uso, self::USAGE_MODES, true)) {
            Session::set('signup_usage', $uso);
        } else {
            Session::forget('signup_usage');
        }

        if (!headers_sent()) {
            header('Location: ' . GoogleAuthService::authorizationUrl(), true, 302);
        }
        exit;
    }

    /**
     * GET /auth/google/callback — vuelta de Google.
     *
     * La cuenta se busca por su identificador de Google; si no hay ninguna
     * enlazada pero existe una con el mismo email (y Google dice que ese
     * email es suyo y está verificado), se enlaza a esa; si no, se crea una
     * nueva y se pasa por la bienvenida.
     */
    public function googleCallback(): void
    {
        $this->requireGuest();
        $this->enforceRateLimit('google', 20, 15 * 60);

        if (!GoogleAuthService::isEnabled()) {
            redirect('/login');
        }

        $result = GoogleAuthService::handleCallback($_GET);

        if (!$result['ok']) {
            flash('error', (string) $result['error']);
            redirect('/login');
        }

        $sub      = (string) $result['sub'];
        $email    = (string) $result['email'];
        $verified = (bool) $result['email_verified'];
        $isNew    = false;

        $user = User::findByGoogleSub($sub);

        if ($user === null) {
            if ($email === '' || !$verified) {
                flash('error', 'Tu cuenta de Google no tiene un email verificado. Entra con email y contraseña o crea una cuenta.');
                redirect('/login');
            }

            $user = User::findByEmail($email);

            if ($user !== null) {
                if (!empty($user['google_sub'])) {
                    flash('error', 'Ese email ya está enlazado con otra cuenta de Google.');
                    redirect('/login');
                }

                User::linkGoogle((int) $user['id'], $sub);
                Audit::log((int) $user['id'], (int) $user['id'], 'google_linked', 'user', (int) $user['id']);
            } else {
                $userId = User::registerWithGoogle((string) $result['name'], $email, $sub);
                $this->rememberUsage($userId, (string) Session::get('signup_usage', ''));
                $user   = User::find($userId);
                $isNew  = true;
                Logger::info('Usuario registrado con Google', ['user_id' => $userId]);
            }
        }

        if ($user === null || (int) $user['is_active'] !== 1) {
            flash('error', 'Esta cuenta está desactivada.');
            redirect('/login');
        }

        Session::forget('signup_usage');
        Auth::login((int) $user['id']);
        Audit::log((int) $user['id'], (int) $user['id'], 'login_success', 'user', (int) $user['id'], ['via' => 'google']);

        if ($isNew) {
            flash('success', '¡Cuenta creada con Google! Vamos a configurar lo básico.');
            redirect('/bienvenida');
        }

        $intended = Session::get('_intended');
        Session::forget('_intended');
        flash('success', '¡Hola de nuevo!');

        if (is_string($intended) && is_safe_internal_path($intended)) {
            if (!headers_sent()) {
                header('Location: ' . $intended, true, 302);
            }
            exit;
        }

        redirect('/');
    }

    /** POST /logout */
    public function logout(): void
    {
        // Probar sin cuenta: nadie conoce la contraseña de una cuenta de
        // invitado, así que tras salir no se podría volver a entrar. Se
        // borra ya en vez de esperar a que caduque.
        $user = Auth::user();

        if (GuestAccountService::isGuest($user)) {
            AccountDeletionService::delete((int) $user['id'], 'guest_logout', (int) $user['id']);
        }

        Auth::logout();
        redirect('/login');
    }

    // =================================================================
    // Recuperación de contraseña
    // =================================================================

    /** GET /recuperar */
    public function showForgot(): void
    {
        $this->requireGuest();

        $this->pageTitle = 'Recuperar contraseña';
        $this->render('auth/forgot', [
            'sent'       => (string) input('enviado', '') === '1',
            'ttlMinutes' => (int) config('security.reset_token_ttl', 60),
        ]);
    }

    /** POST /recuperar */
    public function sendResetLink(): void
    {
        $this->requireGuest();

        // 5 peticiones por hora y por IP: evita el bombardeo de buzones
        // (además del límite propio por cuenta de PasswordReset::tooManyRequests()).
        $this->enforceRateLimit('recuperar', 5, 60 * 60);

        $v = new Validator($_POST);
        $v->required('email')->email('email');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/recuperar');
        }

        $email = mb_strtolower($v->string('email'));
        $user  = User::findByEmail($email);

        // Respondemos siempre lo mismo exista o no la cuenta: así nadie
        // puede usar este formulario para averiguar qué emails hay registrados.
        // Por el mismo motivo, si se ha superado el límite tampoco se dice:
        // simplemente no se envía nada.
        if ($user !== null
            && (int) $user['is_active'] === 1
            && !PasswordReset::tooManyRequests((int) $user['id'])
        ) {
            $token = PasswordReset::createFor((int) $user['id']);
            $link  = rtrim((string) config('app.url'), '/') . url('/restablecer') . '?token=' . urlencode($token);

            $minutes = (int) config('security.reset_token_ttl', 60);

            $body = '<p>Hola ' . e($user['name']) . ',</p>'
                . '<p>Has pedido restablecer tu contraseña de Fuerzalia. Pulsa el botón para elegir una nueva:</p>'
                . '<p style="margin:24px 0;"><a href="' . e($link) . '" '
                . 'style="background:#0369A1;color:#fff;padding:12px 22px;border-radius:8px;'
                . 'text-decoration:none;display:inline-block;">Restablecer contraseña</a></p>'
                . '<p style="font-size:13px;color:#52606d;">El enlace caduca en ' . $minutes . ' minutos. '
                . 'Si no has sido tú, ignora este correo: tu contraseña no cambiará.</p>'
                . '<p style="font-size:12px;color:#7b8794;word-break:break-all;">Si el botón no funciona, copia esta dirección en tu navegador:<br>' . e($link) . '</p>';

            MailService::send(
                $email,
                'Restablecer tu contraseña de Fuerzalia',
                MailService::layout('Restablecer contraseña', $body)
            );
        }

        // Se vuelve a la misma pantalla, que lo dice en línea («Enviado…»).
        redirect('/recuperar?enviado=1');
    }

    /** GET /restablecer?token=... */
    public function showReset(): void
    {
        $this->requireGuest();

        $token = (string) input('token', '');
        $reset = PasswordReset::findValid($token);

        if ($reset === null) {
            flash('error', 'Ese enlace no es válido o ya ha caducado. Pide uno nuevo.');
            redirect('/recuperar');
        }

        $this->pageTitle = 'Nueva contraseña';
        $this->render('auth/reset', ['token' => $token]);
    }

    /** POST /restablecer */
    public function resetPassword(): void
    {
        $this->requireGuest();

        $v = new Validator($_POST);
        $v->required('token');
        $v->required('password')->password('password');
        $v->matches('password_confirm', 'password', 'Las dos contraseñas no coinciden.');

        $token = (string) $v->value('token', '');

        if ($v->fails()) {
            Session::setErrors($v->errors());
            redirect('/restablecer?token=' . urlencode($token));
        }

        $reset = PasswordReset::findValid($token);

        if ($reset === null) {
            flash('error', 'Ese enlace no es válido o ya ha caducado. Pide uno nuevo.');
            redirect('/recuperar');
        }

        Database::transaction(static function () use ($reset, $v): void {
            User::updatePassword((int) $reset['user_id'], (string) $v->value('password'));
            PasswordReset::markUsed((int) $reset['id']);
        });

        Logger::info('Contraseña restablecida', ['user_id' => $reset['user_id']]);

        flash('success', 'Contraseña actualizada. Ya puedes iniciar sesión.');
        redirect('/login');
    }

    /** Valores de user_profiles.usage_mode. */
    private const USAGE_MODES = ['self', 'coach', 'both'];

    /** Guarda para qué va a usar la app quien se registra con ?uso=… */
    private function rememberUsage(int $userId, string $usage): void
    {
        if (in_array($usage, self::USAGE_MODES, true)) {
            UserProfile::forUser($userId);
            UserProfile::saveFor($userId, ['usage_mode' => $usage]);
        }
    }
}
