<?php
/**
 * El gimnasio con mala cobertura (fallo del 22-12-2026).
 *
 * La sesión cambiaba de identificador cada 30 minutos y borraba el
 * anterior. Si esa respuesta no llegaba al móvil, el móvil seguía con el
 * identificador viejo: el servidor no lo conocía y rechazaba con 419 todas
 * las series siguientes. Aquí se pierde esa respuesta a propósito.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class SesionGimnasioTest extends DbTestCase
{
    /** @var resource|null */
    private $server = null;
    private int $port = 0;
    private string $sessions = '';

    /** Cookies del «móvil»: solo cambian si la respuesta le llega. @var array<string, string> */
    private array $cookies = [];

    public function setUp(): void
    {
        parent::setUp();
        $this->cookies  = [];
        $this->sessions = sys_get_temp_dir() . '/fuerzalia-test-sesiones-' . bin2hex(random_bytes(4));
        mkdir($this->sessions, 0700);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->port = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $env = array_filter($_ENV + $_SERVER, static fn (mixed $v): bool => is_scalar($v));
        $env['FUERZALIA_TEST_DB'] = (string) $GLOBALS['fuerzalia_config']['db']['name'];

        $this->server = proc_open(
            [PHP_BINARY, '-d', 'session.save_path=' . $this->sessions, '-S', '127.0.0.1:' . $this->port, '-t', BASE_PATH . '/public', __DIR__ . '/router.php'],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            BASE_PATH,
            $env
        );

        for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $this->port); $i++) {
            usleep(50_000);
        }
    }

    public function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
        array_map('unlink', glob($this->sessions . '/*') ?: []);
        @rmdir($this->sessions);
        parent::tearDown();
    }

    public function testSiSePierdeUnaRespuestaLasSeriesSiguientesSeGuardan(): void
    {
        [$sessionId, $exerciseId, $token] = $this->entrar();
        $path  = '/gym/entrenos/' . $sessionId . '/series';
        $serie = ['exercise_id' => $exerciseId, 'weight_kg' => 5, 'reps' => 12];

        $this->envejecerSesion();

        // El servidor la guarda, pero la respuesta no llega al móvil.
        $this->assertSame(200, $this->pide('POST', $path, $serie, $token, true)['status']);

        $siguiente = $this->pide('POST', $path, $serie, $token);
        $this->assertSame(200, $siguiente['status'], 'la serie siguiente se tiene que guardar');
        $this->assertSame(2, (int) Database::value('SELECT COUNT(*) FROM workout_sets'));
    }

    public function testRenovarLaCookieNoCambiaElIdentificador(): void
    {
        $this->entrar();
        $antes = $this->cookies;
        $this->envejecerSesion();

        $respuesta = $this->pide('GET', '/perfil');
        $this->assertSame(200, $respuesta['status']);
        $this->assertTrue($respuesta['cookies'] !== [], 'la cookie se vuelve a mandar para alargarla');
        $this->assertSame($antes, $this->cookies);
    }

    public function testEntrarSiCambiaElIdentificador(): void
    {
        $html  = $this->pide('GET', '/registro')['body'];
        $antes = $this->cookies;
        $this->pide('POST', '/registro', [
            '_token' => $this->token($html), 'name' => 'Otra', 'email' => 'otra@test.local',
            'password' => 'Prueba12345', 'password_confirm' => 'Prueba12345',
        ]);
        $this->assertTrue($antes !== $this->cookies, 'al entrar, identificador nuevo');
    }

    public function testLaMismaSerieReenviadaNoSeApuntaDosVeces(): void
    {
        [$sessionId, $exerciseId, $token] = $this->entrar();
        $path  = '/gym/entrenos/' . $sessionId . '/series';
        $serie = ['exercise_id' => $exerciseId, 'weight_kg' => 5, 'reps' => 12, 'ref' => 'pend-uno'];

        $this->pide('POST', $path, $serie, $token, true);
        $repetida = $this->pide('POST', $path, $serie, $token);

        $this->assertSame(200, $repetida['status']);
        $this->assertSame(1, count(json_decode($repetida['body'], true)['sets']));
        $this->assertSame(200, $this->pide('POST', $path, ['ref' => 'pend-dos'] + $serie, $token)['status']);
        $this->assertSame(2, (int) Database::value('SELECT COUNT(*) FROM workout_sets'));
    }

    public function testLaSesionDiceQuienEstaDentroYSuToken(): void
    {
        $fuera = json_decode($this->pide('GET', '/api/sesion')['body'], true);
        $this->assertTrue($fuera['user'] === null);

        [, , $token] = $this->entrar();
        $dentro = json_decode($this->pide('GET', '/api/sesion')['body'], true);
        $this->assertSame((int) Database::value('SELECT id FROM users WHERE email = ?', ['gym@test.local']), $dentro['user']);
        $this->assertSame($token, $dentro['csrf']);
    }

    /** @return array{0:int, 1:int, 2:string} entreno, ejercicio y token CSRF */
    private function entrar(): array
    {
        $html = $this->pide('GET', '/registro')['body'];
        $this->pide('POST', '/registro', [
            '_token' => $this->token($html), 'name' => 'Gimnasio', 'email' => 'gym@test.local',
            'password' => 'Prueba12345', 'password_confirm' => 'Prueba12345',
        ]);
        $userId = (int) Database::value('SELECT id FROM users WHERE email = ?', ['gym@test.local']);

        return [
            $this->makeWorkoutSession($userId),
            $this->makeExercise('Elevaciones laterales en polea', 'shoulders'),
            $this->token($this->pide('GET', '/perfil')['body']),
        ];
    }

    private function token(string $html): string
    {
        $this->assertSame(1, preg_match('/name="_token" value="([^"]+)"/', $html, $m), 'la página lleva token');

        return $m[1];
    }

    /** Como si la sesión llevara abierta más de media hora. */
    private function envejecerSesion(): void
    {
        foreach (glob($this->sessions . '/sess_*') ?: [] as $file) {
            $data = (string) file_get_contents($file);
            file_put_contents($file, preg_replace('/(_(?:regenerated|renewed)_at\|i:)\d+/', '${1}' . (time() - 3600), $data));
        }
    }

    /**
     * @param array<string, mixed> $post
     * @return array{status:int, body:string, cookies:array<string, string>}
     */
    private function pide(string $method, string $path, array $post = [], string $csrf = '', bool $sePierde = false): array
    {
        $recibidas = [];
        $headers   = $csrf === '' ? [] : ['X-CSRF-Token: ' . $csrf, 'Accept: application/json', 'Content-Type: application/json'];
        $ch = curl_init('http://127.0.0.1:' . $this->port . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_COOKIE         => http_build_query($this->cookies, '', '; '),
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$recibidas): int {
                if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $line, $m) === 1) {
                    $recibidas[$m[1]] = $m[2];
                }

                return strlen($line);
            },
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $csrf === '' ? http_build_query($post) : json_encode($post));
        }
        $body   = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (!$sePierde) {
            $this->cookies = array_merge($this->cookies, $recibidas);
        }

        return ['status' => $status, 'body' => $body, 'cookies' => $recibidas];
    }
}
