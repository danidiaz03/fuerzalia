<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Probar sin cuenta: la cuenta de invitado.
 *
 * Se comprueba que nace llena y con caducidad, que no recibe correos ni
 * usa la clave de IA compartida, que al guardarla deja de caducar y que
 * la limpieza borra solo las caducadas.
 */
final class GuestAccountServiceTest extends DbTestCase
{
    public function testCreaUnaCuentaLlenaQueCaduca(): void
    {
        $userId = GuestAccountService::create();
        $user   = User::find($userId);

        $this->assertTrue(GuestAccountService::isGuest($user));
        $this->assertFalse(GuestAccountService::isExpired($user));
        $this->assertTrue(str_ends_with((string) $user['email'], '@' . GuestAccountService::EMAIL_DOMAIN));
        $this->assertSame(24, GuestAccountService::hoursLeft($user));
        $this->assertTrue(DemoDataService::hasDemoData($userId));

        $profile = UserProfile::forUser($userId);
        $this->assertTrue(UserProfile::isComplete($profile), 'El perfil debe salir completo, con calorías objetivo.');
        $this->assertFalse(UserProfile::needsOnboarding($profile));
        $this->assertSame(0, (int) $profile['weekly_email']);
    }

    public function testCadaInvitadoTieneSuPropioEmail(): void
    {
        $a = User::find(GuestAccountService::create());
        $b = User::find(GuestAccountService::create());

        $this->assertNotSame($a['email'], $b['email']);
    }

    public function testUnaCuentaNormalNoEsDeInvitado(): void
    {
        $userId = $this->makeUser();

        $this->assertFalse(GuestAccountService::isGuest(User::find($userId)));
        $this->assertFalse(GuestAccountService::isGuestId($userId));
        $this->assertFalse(GuestAccountService::isGuest(null));
    }

    public function testNoRecibeElResumenSemanal(): void
    {
        $guestId = GuestAccountService::create();
        $realId  = $this->makeUser();

        // Aunque alguien le encienda el resumen a mano, el filtro lo deja fuera.
        Database::query('UPDATE user_profiles SET weekly_email = 1 WHERE user_id = ?', [$guestId]);

        $ids = array_map('intval', array_column(WeeklyReportService::usersWithWeeklyEmail(), 'id'));

        $this->assertContains($realId, $ids);
        $this->assertNotContains($guestId, $ids);
    }

    public function testCaducadaDejaDeValerComoSesion(): void
    {
        $userId = GuestAccountService::create();
        Database::query('UPDATE users SET guest_expires_at = NOW() - INTERVAL 1 MINUTE WHERE id = ?', [$userId]);

        $this->assertTrue(GuestAccountService::isExpired(User::find($userId)));

        Auth::login($userId);
        $this->assertNull(Auth::user());
    }

    public function testGuardarlaLaConvierteEnUnaCuentaNormal(): void
    {
        $userId = GuestAccountService::create();

        GuestAccountService::claim($userId, 'Lucía', 'Lucia@Test.local', 'Prueba12345');

        $user = User::find($userId);
        $this->assertFalse(GuestAccountService::isGuest($user));
        $this->assertSame('Lucía', $user['name']);
        $this->assertSame('lucia@test.local', $user['email']);
        $this->assertTrue(password_verify('Prueba12345', (string) $user['password_hash']));
        $this->assertSame(1, (int) UserProfile::forUser($userId)['weekly_email']);

        // Ya se puede entrar con email y contraseña.
        $this->assertNull(Auth::attempt('lucia@test.local', 'Prueba12345'));
    }

    public function testGuardarNoTocaUnaCuentaNormal(): void
    {
        $userId = $this->makeUser('ana@test.local');

        GuestAccountService::claim($userId, 'Otra', 'otra@test.local', 'Prueba12345');

        $this->assertSame('ana@test.local', User::find($userId)['email']);
    }

    public function testLaLimpiezaBorraSoloLasCaducadas(): void
    {
        $caducada = GuestAccountService::create();
        $vigente  = GuestAccountService::create();
        $normal   = $this->makeUser();

        Database::query('UPDATE users SET guest_expires_at = NOW() - INTERVAL 1 HOUR WHERE id = ?', [$caducada]);

        $this->assertSame(1, GuestAccountService::purgeExpired());

        $this->assertNull(User::find($caducada));
        $this->assertNotNull(User::find($vigente));
        $this->assertNotNull(User::find($normal));

        // Sus datos se van con ella (ON DELETE CASCADE).
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_sessions WHERE user_id = ?', [$caducada]));
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM meal_entries WHERE user_id = ?', [$caducada]));
    }

    public function testElInvitadoNoUsaLaClaveCompartidaDeIa(): void
    {
        // AIService::connectionFor() guarda en caché por id durante todo el
        // proceso: ids altos para no cruzarse con los de otros tests.
        Database::query('ALTER TABLE users AUTO_INCREMENT = 900001');

        $guestId = GuestAccountService::create();
        $realId  = $this->makeUser();

        $previous = $GLOBALS['fuerzalia_config']['ai'] ?? [];
        $GLOBALS['fuerzalia_config']['ai'] = ['api_key' => 'sk-compartida-de-prueba', 'provider' => 'anthropic'] + $previous;

        try {
            $this->assertNull(AIService::connectionFor($guestId));
            $this->assertSame('server', AIService::connectionFor($realId)['source'] ?? null);
        } finally {
            $GLOBALS['fuerzalia_config']['ai'] = $previous;
        }
    }
}
