<?php
/**
 * Compartir un entreno con un QR, de punta a punta y con dos móviles:
 * el de quien comparte y el de un compañero que no tiene cuenta.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class CompartirEntrenoTest extends DbTestCase
{
    /** @var resource|null */
    private $server = null;
    private string $base = '';
    private string $sessions = '';
    /** @var array<string, CurlHandle> */
    private array $phones = [];

    public function setUp(): void
    {
        parent::setUp();
        $this->sessions = sys_get_temp_dir() . '/fuerzalia-test-sesiones-' . bin2hex(random_bytes(4));
        mkdir($this->sessions, 0700);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port   = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $this->base = 'http://127.0.0.1:' . $port;

        $env = array_filter($_ENV + $_SERVER, static fn (mixed $v): bool => is_scalar($v));
        $env['FUERZALIA_TEST_DB'] = (string) $GLOBALS['fuerzalia_config']['db']['name'];
        $null = ['file', '/dev/null', 'w'];
        $this->server = proc_open(
            [PHP_BINARY, '-d', 'session.save_path=' . $this->sessions, '-S', '127.0.0.1:' . $port, '-t', BASE_PATH . '/public', __DIR__ . '/router.php'],
            [0 => ['file', '/dev/null', 'r'], 1 => $null, 2 => $null],
            $pipes,
            BASE_PATH,
            $env
        );
        for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) {
            usleep(50_000);
        }
    }

    public function tearDown(): void
    {
        $this->phones = [];
        proc_terminate($this->server);
        proc_close($this->server);
        array_map('unlink', glob($this->sessions . '/*') ?: []);
        @rmdir($this->sessions);
        parent::tearDown();
    }

    public function testDelQrAlEntrenoDelCompaneroSinCuenta(): void
    {
        [$owner, $day, $path] = $this->compartido();

        // Vista previa para WhatsApp, sin sesión y sin nada de su cuenta.
        $page = $this->pide('pablo', $path);
        $this->assertSame(200, $page['status']);
        $this->assertContains('property="og:title" content="Día C · Pierna · 1 ejercicio"', $page['body']);
        $this->assertContains('Lucía te pasa su entreno', $page['body']);
        $this->assertContains('4 series de 6 a 8', $page['body']);
        $this->assertContains('name="robots" content="noindex', $page['body']);
        $this->assertFalse(str_contains($page['body'], 'Pérez'));

        // «Hacer este entreno ahora»: entra en el entreno sin crear cuenta.
        $workout = $this->pide('pablo', $path . '/empezar', ['_token' => $this->token($page['body'])]);
        $this->assertSame(1, preg_match('#/gym/entrenos/(\d+)$#', $workout['url'], $m), $workout['url']);
        $this->assertContains('Press de banca con barra', $workout['body']);
        $guest = (int) Database::value('SELECT user_id FROM workout_sessions WHERE id = ?', [$m[1]]);
        $this->assertTrue($guest !== $owner && GuestAccountService::isGuestId($guest));

        // Lo abre otra vez: sigue donde lo dejó.
        $this->assertContains('Ya estás haciendo este entreno', $this->pide('pablo', $path)['body']);

        // Con otro entreno en marcha: no empieza este, pregunta y conserva el suyo.
        $m[1]  = (string) WorkoutSession::start($guest, null, today(), 'El mío');
        $again = $this->pide('pablo', $path);
        $this->assertContains('Tienes un entreno en marcha', $again['body']);
        $this->assertFalse(str_contains($again['body'], $path . '/empezar'));
        $forced = $this->pide('pablo', $path . '/empezar', ['_token' => $this->token($again['body'])]);
        $this->assertContains('Tienes un entreno en marcha', $forced['body']);
        $saved = $this->pide('pablo', $path . '/guardar', ['_token' => $this->token($again['body'])]);
        $this->assertContains('/gym/entrenos/' . $m[1], $saved['url']);
        $this->assertSame([2, 1], [
            (int) Database::value('SELECT COUNT(*) FROM workout_sessions WHERE user_id = ?', [$guest]),
            (int) Database::value('SELECT COUNT(*) FROM routines WHERE user_id = ?', [$guest]),
        ]);

        // Al terminar se le ofrece guardar la cuenta.
        $end = $this->pide('pablo', '/gym/entrenos/' . $m[1] . '/finalizar', ['_token' => $this->token($saved['body'])]);
        $this->assertContains('Guardar mi cuenta', $end['body']);
        $claim = $this->pide('pablo', '/probar/guardar');
        $this->assertFalse(str_contains($claim['body'], 'datos de ejemplo'));

        // Deja de compartir: página amable, y solo puede hacerlo ella.
        $this->pide('pablo', $path . '/dejar', ['_token' => $this->token($claim['body'])]);
        $this->assertSame(200, $this->pide('pablo', $path)['status']);
        $qr = $this->pide('lucia', $path . '/qr');
        $this->assertContains('<svg', $qr['body']);
        $this->pide('lucia', $path . '/dejar', ['_token' => $this->token($qr['body'])]);
        $gone = $this->pide('marta', $path);
        $this->assertSame(404, $gone['status']);
        $this->assertContains('Este entreno ya no está compartido', $gone['body']);
        $this->assertNotNull(Database::fetch('SELECT id FROM workout_sessions WHERE id = ?', [$m[1]]));
    }

    public function testGuardarEnMisRutinasYElDuenoNoSeCopiaASiMismo(): void
    {
        [$owner, , $path] = $this->compartido();

        $page  = $this->pide('pablo', $path);
        $saved = $this->pide('pablo', $path . '/guardar', ['_token' => $this->token($page['body'])]);
        $this->assertContains('?copiada=1', $saved['url']);
        $this->assertContains('Rutina copiada', $saved['body']);

        // Un invitado no comparte: eso ya sale hacia otras personas.
        $suDia = (int) Database::value('SELECT d.id FROM routine_days d JOIN routines r ON r.id = d.routine_id WHERE r.user_id <> ?', [$owner]);
        $no = $this->pide('pablo', '/gym/dias/' . $suDia . '/compartir', ['_token' => $this->token($saved['body'])]);
        $this->assertContains('/probar/guardar', $no['url']);

        $own = $this->pide('lucia', $path);
        $this->assertContains('Así lo ve tu compañero', $own['body']);
        $this->pide('lucia', $path . '/empezar', ['_token' => $this->token($this->pide('lucia', '/perfil')['body'])]);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_sessions WHERE user_id = ?', [$owner]));
    }

    /** @return array{0:int, 1:int, 2:string} dueña, día y ruta del enlace */
    private function compartido(): array
    {
        $this->pide('lucia', '/registro', [
            '_token' => $this->token($this->pide('lucia', '/registro')['body']), 'name' => 'Lucía Pérez',
            'email' => 'lucia@test.local', 'password' => 'Prueba12345', 'password_confirm' => 'Prueba12345',
        ]);
        $owner = (int) Database::value('SELECT id FROM users WHERE email = ?', ['lucia@test.local']);
        $day   = RoutineDay::addTo(Routine::createFor($owner, 'Mi plan'), 'Día C · Pierna');
        RoutineExercise::addTo($day, $this->makeExercise('Press de banca con barra', 'chest', 'barbell'), ['target_sets' => 4, 'target_reps_min' => 6, 'target_reps_max' => 8]);

        $token  = $this->token($this->pide('lucia', '/perfil')['body']);
        $answer = json_decode($this->pide('lucia', '/gym/dias/' . $day . '/compartir', ['_token' => $token], true)['body'], true);
        $this->assertTrue($answer['ok']);
        $this->assertSame(1, preg_match('#href="[^"]+(/r/[A-Za-z0-9]{12})"#', $answer['html'], $m));

        return [$owner, $day, $m[1]];
    }

    private function token(string $html): string
    {
        $this->assertSame(1, preg_match('/name="_token" value="([^"]+)"/', $html, $m), 'la página lleva token');

        return $m[1];
    }

    /**
     * Cada móvil tiene sus cookies; las redirecciones se siguen.
     *
     * @param array<string, string>|null $post
     * @return array{status:int, body:string, url:string}
     */
    private function pide(string $phone, string $path, ?array $post = null, bool $json = false): array
    {
        $ch = $this->phones[$phone] ??= curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->base . $path,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEFILE     => '',
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => $json ? ['Accept: application/json'] : ['Accept: text/html'],
        ]);
        $post === null ? curl_setopt($ch, CURLOPT_HTTPGET, true) : curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));

        return [
            'body'   => (string) curl_exec($ch),
            'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'url'    => (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
        ];
    }
}
