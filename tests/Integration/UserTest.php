<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class UserTest extends DbTestCase
{
    public function testRegisterCreaElUsuarioYSuPerfilVacio(): void
    {
        $id = User::register('Ana Prueba', 'ANA@Test.local', 'Prueba12345');

        $this->assertGreaterThan(0, (float) $id);

        $row = User::find($id);
        $this->assertNotNull($row);
        $this->assertSame('ana@test.local', $row['email'], 'el email se guarda siempre en minúsculas');
        $this->assertSame('Ana Prueba', $row['name']);
        $this->assertSame(1, (int) $row['is_active']);

        $profile = Database::fetch('SELECT * FROM user_profiles WHERE user_id = ?', [$id]);
        $this->assertNotNull($profile, 'register() debe crear también la fila de perfil');
    }

    public function testRegisterGuardaLaContraseñaHasheadaYVerificable(): void
    {
        $id  = User::register('Ana', 'ana@test.local', 'Prueba12345');
        $row = User::find($id);

        $this->assertNotSame('Prueba12345', $row['password_hash']);
        $this->assertTrue(password_verify('Prueba12345', $row['password_hash']));
        $this->assertFalse(password_verify('OtraCosa123', $row['password_hash']));
    }

    public function testEmailExistsDetectaDuplicadosSinImportarMayusculas(): void
    {
        User::register('Ana', 'ana@test.local', 'Prueba12345');

        $this->assertTrue(User::emailExists('ana@test.local'));
        $this->assertTrue(User::emailExists('ANA@TEST.LOCAL'));
        $this->assertFalse(User::emailExists('otra@test.local'));
    }

    public function testFindByEmailEsInsensibleAMayusculas(): void
    {
        $id = User::register('Ana', 'ana@test.local', 'Prueba12345');

        $row = User::findByEmail('  ANA@Test.local  ');
        $this->assertNotNull($row);
        $this->assertSame($id, (int) $row['id']);
    }

    public function testAuthAttemptConCredencialesCorrectas(): void
    {
        User::register('Ana', 'ana@test.local', 'Prueba12345');

        $error = Auth::attempt('ana@test.local', 'Prueba12345');

        $this->assertNull($error);
        $this->assertTrue(Auth::check());
        $this->assertSame('ana@test.local', Auth::user()['email']);
    }

    public function testAuthAttemptConContraseñaIncorrectaNoInicioSesion(): void
    {
        User::register('Ana', 'ana@test.local', 'Prueba12345');

        $error = Auth::attempt('ana@test.local', 'ContraseñaMala1');

        $this->assertNotNull($error);
        $this->assertFalse(Auth::check());
    }

    public function testAuthAttemptConEmailInexistenteDaElMismoMensajeQueUnaContraseñaIncorrecta(): void
    {
        $sinUsuario = Auth::attempt('nadie@test.local', 'Prueba12345');
        User::register('Ana', 'ana@test.local', 'Prueba12345');
        $conUsuario = Auth::attempt('ana@test.local', 'ContraseñaMala1');

        // Mismo mensaje: así no se puede usar el login para averiguar qué
        // correos están registrados (oráculo de enumeración de usuarios).
        $this->assertSame($sinUsuario, $conUsuario);
    }

    public function testUpdatePasswordCambiaElHashYLaMarcaDeCambio(): void
    {
        $id  = User::register('Ana', 'ana@test.local', 'Prueba12345');
        $before = User::find($id);

        // Aseguramos que el segundo cambio caiga en un segundo distinto.
        sleep(1);
        User::updatePassword($id, 'OtraPass123');

        $after = User::find($id);

        $this->assertNotSame($before['password_hash'], $after['password_hash']);
        $this->assertNotSame($before['password_changed_at'], $after['password_changed_at']);
        $this->assertTrue(password_verify('OtraPass123', $after['password_hash']));
    }

    public function testCambiarLaContraseñaCierraLasSesionesAbiertas(): void
    {
        $id = User::register('Ana', 'ana@test.local', 'Prueba12345');
        Auth::login($id);
        $this->assertTrue(Auth::check());

        User::updatePassword($id, 'OtraPass123');

        // Auth::user() cachea en memoria dentro de la misma petición; se
        // simula una petición nueva vaciando esa caché (igual que hace
        // DbTestCase::setUp() entre tests).
        $property = new ReflectionProperty(Auth::class, 'cachedUser');
        $property->setAccessible(true);
        $property->setValue(null, null);

        $this->assertFalse(Auth::check(), 'un cambio de contraseña debe invalidar la sesión abierta con la anterior');
    }
}
