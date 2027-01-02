<?php
/**
 * Fuerzalia - Probar sin cuenta.
 *
 *   POST /probar          crea una cuenta de invitado llena y entra con ella
 *   GET  /probar/guardar  formulario para convertirla en una cuenta normal
 *   POST /probar/guardar  la guarda con nombre, email y contraseña
 *
 * La lógica vive en GuestAccountService; aquí solo hay permisos,
 * validación y mensajes.
 */

declare(strict_types=1);

final class GuestController extends Controller
{
    protected string $activeNav = 'profile';

    /** POST /probar */
    public function start(): void
    {
        $this->requireGuest();

        if (!GuestAccountService::isEnabled()) {
            redirect('/registro');
        }

        // Cada cuenta de prueba trae una semana de datos: 5 por hora y
        // por IP es de sobra para quien prueba y frena a quien automatiza.
        $this->enforceRateLimit('probar', 5, 3600);

        $userId = GuestAccountService::create();

        Logger::info('Cuenta de invitado creada', ['user_id' => $userId]);

        Auth::login($userId);

        flash('success', sprintf(
            'Estás dentro con una cuenta de prueba llena de datos de ejemplo. Toca lo que quieras: se borra sola en %s.',
            plural(GuestAccountService::lifetimeHours(), 'hora', 'horas')
        ));
        redirect('/');
    }

    /** GET /probar/guardar */
    public function showClaim(): void
    {
        $user = $this->requireAuth();

        if (!GuestAccountService::isGuest($user)) {
            redirect('/perfil');
        }

        $this->pageTitle = 'Guardar mi cuenta';
        $this->render('guest/claim', [
            'hoursLeft' => GuestAccountService::hoursLeft($user),
            'hasDemo'   => DemoDataService::hasDemoData((int) $user['id']),
        ]);
    }

    /** POST /probar/guardar */
    public function claim(): void
    {
        $user = $this->requireAuth();

        if (!GuestAccountService::isGuest($user)) {
            redirect('/perfil');
        }

        $this->enforceRateLimit('registro', 10, 15 * 60);

        $v = new Validator($_POST);
        $v->required('name', 'Dinos cómo te llamas.')->maxLength('name', 100);
        $v->required('email', 'El email es obligatorio.')->email('email')->maxLength('email', 190);
        $v->required('password', 'La contraseña es obligatoria.')->password('password');
        $v->matches('password_confirm', 'password', 'Las dos contraseñas no coinciden.');

        $email = mb_strtolower($v->string('email'));

        if ($v->passes() && str_ends_with($email, '@' . GuestAccountService::EMAIL_DOMAIN)) {
            $v->check('email', false, 'Escribe un email de verdad: es por donde recuperarás la contraseña.');
        }

        if ($v->passes() && User::emailExists($email)) {
            $v->check('email', false, 'Ya existe una cuenta con este email.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/probar/guardar');
        }

        $userId = (int) $user['id'];
        $keep   = $v->bool('keep_demo');
        $demo   = DemoDataService::hasDemoData($userId);

        GuestAccountService::claim($userId, $v->string('name'), $email, (string) $v->value('password'));

        // La contraseña acaba de cambiar: sin esto, la propia sesión se
        // daría por caducada en la siguiente petición.
        Auth::refreshPasswordStamp($userId);

        if (!$keep) {
            DemoDataService::remove($userId);
        }

        Logger::info('Cuenta de invitado guardada', ['user_id' => $userId, 'conserva_ejemplo' => $keep]);

        // Llegó por un entreno compartido: no había nada de ejemplo.
        if (!$demo) {
            flash('success', 'Cuenta guardada, con todo lo que has apuntado. Completa tu perfil para calcular tus calorías.');
            redirect('/perfil');
        }

        flash('success', $keep
            ? 'Cuenta guardada. Ya no caduca; los datos de ejemplo siguen ahí hasta que los borres.'
            : 'Cuenta guardada y datos de ejemplo borrados: empiezas de cero. Completa tu perfil para afinar las calorías.');

        redirect($keep ? '/' : '/perfil');
    }
}
