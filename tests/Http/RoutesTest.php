<?php
/**
 * Fuerzalia - Prueba de humo HTTP.
 *
 * Levanta un `php -S` de verdad (puerto libre, base de datos de test),
 * registra un usuario, inicia sesión guardando las cookies de sesión y
 * recorre TODAS las rutas GET declaradas en public/index.php comprobando
 * que responden 200 o 302 y que el HTML no lleva avisos de PHP colados
 * (Warning/Fatal/Deprecated), que con "display_errors" activo saldrían
 * en mitad de la página. También comprueba que un POST con token CSRF
 * inválido siempre responde 419.
 *
 * Requiere el binario "php" en el PATH y el cliente "mysql" (ya hace
 * falta para el resto de tests de integración).
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class RoutesTest extends DbTestCase
{
    private const HOST = '127.0.0.1';

    /** @var resource|null */
    private $serverProcess = null;

    private int $port = 0;
    private string $cookieJar = '';

    public function setUp(): void
    {
        parent::setUp(); // Trunca la BD de test y resetea Auth/$_SESSION.
        $this->cookieJar = tempnam(sys_get_temp_dir(), 'fuerzalia-test-cookies-');
        $this->startServer();
    }

    public function tearDown(): void
    {
        $this->stopServer();

        if ($this->cookieJar !== '' && is_file($this->cookieJar)) {
            unlink($this->cookieJar);
        }

        parent::tearDown();
    }

    public function testRecorreTodasLasRutasGetSinErroresDePhp(): void
    {
        $this->registerAndLogin('smoke-http@test.local', 'Prueba12345');

        $routes = $this->extractGetRoutes();
        $this->assertGreaterThan(10, (float) count($routes), 'se esperaban bastantes rutas GET en public/index.php');

        // Los endpoints JSON de /api que exigen parámetros de consulta
        // (un id de ejercicio, un código de barras...) responden con un
        // error de validación (404/422) cuando se piden "en seco", como
        // aquí: es el comportamiento correcto de la API, no un fallo.
        $extraAcceptable = [
            '/api/gym/stats/ejercicio' => [404],
            '/api/gym/ultima-vez'      => [404],
            '/api/nutricion/codigo'    => [422],
            // Recursos que no existen para un usuario recién creado: una foto
            // de progreso ajena o inexistente y un perfil público con slug «1».
            '/cuerpo/fotos/{id}/ver'   => [404],
            '/u/{slug}'                => [404],
            // Entreno compartido: un enlace que no existe.
            '/r/{token}'               => [404],
            '/u/{slug}/tarjeta.png'    => [404],
            // Alta de entrenador: el enlace de un entrenador que no existe.
            '/e/{slug}'                => [404],
            '/e/{slug}/foto'           => [404],
            // Foto de perfil: un usuario recién creado no tiene.
            '/perfil/foto/{id}'        => [404],
            // entrenador-y-grupos: el sondeo del chat responde en JSON, y
            // una conversación que no es tuya es un 403 correcto.
            '/api/chat/{relacion}/desde/{id}' => [403],
            // cardio-y-salud: la API de salud no usa sesión, sino un token
            // personal en la cabecera Authorization. Sin ella, 401 es la
            // respuesta correcta.
            '/api/v1/salud/ping'       => [401],
            // comer-mejor: sin ?alimento= no hay alimento que consultar.
            '/api/nutricion/porciones'  => [404],
        ];

        $failures = [];

        foreach ($routes as $route) {
            $path     = $this->fillPlaceholders($route);
            $response = $this->request('GET', $path);

            $acceptable = array_merge([200, 302], $extraAcceptable[$route] ?? []);

            if (!in_array($response['status'], $acceptable, true)) {
                $failures[] = "{$path} -> HTTP {$response['status']}";
                continue;
            }

            foreach (['Warning', 'Fatal error', 'Deprecated'] as $needle) {
                if (str_contains($response['body'], $needle)) {
                    $failures[] = "{$path} -> el HTML contiene \"{$needle}\"";
                }
            }
        }

        $this->assertSame([], $failures, "rutas con problemas:\n" . implode("\n", $failures));
    }

    public function testPostConTokenCsrfInvalidoDevuelve419(): void
    {
        $this->registerAndLogin('smoke-csrf@test.local', 'Prueba12345');

        // Con cabecera de petición fetch/AJAX: is_json_request() responde
        // en JSON con el código real (419). Un formulario normal, en
        // cambio, redirige con un flash (302) y por eso no sirve para
        // comprobar el código de estado.
        $response = $this->request('POST', '/perfil', ['name' => 'Otro nombre', '_token' => 'token-a-proposito-invalido'], true);

        $this->assertSame(419, $response['status']);
    }

    public function testMarcarFavoritoSinTokenCsrfValidoDevuelve419(): void
    {
        $this->registerAndLogin('smoke-fav@test.local', 'Prueba12345');

        $foodId = $this->makeFood('Avena de la prueba');

        $response = $this->request('POST', '/nutricion/alimentos/' . $foodId . '/favorito', ['favorito' => '1', '_token' => 'token-a-proposito-invalido'], true);

        $this->assertSame(419, $response['status']);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM food_favorites'));
    }

    /**
     * «Lía analiza»: el bloque sale en la rutina y en el entreno terminado;
     * pedir el análisis exige token, solo vale con lo propio y, sin clave de
     * IA, avisa sin gastar nada.
     */
    public function testLiaAnalizaEntrenoYRutina(): void
    {
        $this->registerAndLogin('analisis@test.local', 'Prueba12345');
        $userId = (int) Database::value('SELECT id FROM users WHERE email = ?', ['analisis@test.local']);
        $otro   = $this->makeUser('ajena-an@test.local');

        $routineId = Routine::createFor($userId, 'Mi rutina');
        $dayId     = RoutineDay::addTo($routineId, 'Día A · Empuje');
        $banca     = $this->makeExercise('Press de banca an');
        RoutineExercise::addTo($dayId, $banca);
        $ajena = Routine::createFor($otro, 'Ajena');
        RoutineDay::addTo($ajena, 'Día X');

        $sessionId = Database::insert('workout_sessions', [
            'user_id' => $userId, 'session_date' => today(), 'routine_day_id' => $dayId,
            'started_at' => date('Y-m-d H:i:s', time() - 3600), 'finished_at' => date('Y-m-d H:i:s'),
        ]);
        WorkoutSet::add($sessionId, $userId, $banca, 60, 8, null, false, null);

        $editor = $this->request('GET', '/gym/rutinas/' . $routineId);
        $this->assertContains('Lía analiza esta rutina', $editor['body']);
        $detalle = $this->request('GET', '/gym/entrenos/' . $sessionId);
        $this->assertContains('Lía analiza este entreno', $detalle['body']);
        $token = $this->extractCsrfToken($detalle['body']);

        $this->assertSame(419, $this->request('POST', '/gym/rutinas/' . $routineId . '/analizar', [], true)['status']);

        $ajenaResp = $this->request('POST', '/gym/rutinas/' . $ajena . '/analizar', ['_token' => $token]);
        $this->assertSame(302, $ajenaResp['status']);

        $propia = $this->request('POST', '/gym/entrenos/' . $sessionId . '/analizar', ['_token' => $token]);
        $this->assertSame(302, $propia['status']);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM ai_training_analyses'));
    }

    /**
     * rutinas-f: la rutina para imprimir o guardar en PDF y el orden de
     * los ejercicios por arrastrar, con una rutina de verdad (la recorrida
     * de arriba solo prueba /gym/rutinas/1/imprimir, que no es suya).
     */
    public function testRutinaImprimirYOrdenarEjercicios(): void
    {
        $this->registerAndLogin('rutinas-f@test.local', 'Prueba12345');
        $userId = (int) Database::value('SELECT id FROM users WHERE email = ?', ['rutinas-f@test.local']);
        $otro   = $this->makeUser('ajena-f@test.local');

        $routineId = Routine::createFor($userId, 'Torso «fuerte» y pierna');
        $dayId     = RoutineDay::addTo($routineId, 'Día A · Empuje');
        $a = RoutineExercise::addTo($dayId, $this->makeExercise('Press inclinado'));
        $b = RoutineExercise::addTo($dayId, $this->makeExercise('Fondos en paralelas'));

        $ajena    = Routine::createFor($otro, 'Rutina ajena');
        $ajenaDia = RoutineDay::addTo($ajena, 'Día X');
        $x = RoutineExercise::addTo($ajenaDia, $this->makeExercise('Remo ajeno'));
        $y = RoutineExercise::addTo($ajenaDia, $this->makeExercise('Curl ajeno'));

        // Imprimir: la propia se ve con su contenido; la ajena, no.
        $print = $this->request('GET', '/gym/rutinas/' . $routineId . '/imprimir');
        $this->assertSame(200, $print['status']);
        $this->assertContains('Descargar PDF', $print['body']);
        $this->assertContains('Fondos en paralelas', $print['body']);
        $this->assertContains('Torso «fuerte» y pierna', $print['body']);
        $this->assertSame(302, $this->request('GET', '/gym/rutinas/' . $ajena . '/imprimir')['status']);

        // El menú de la rutina enlaza a la página de imprimir.
        $editor = $this->request('GET', '/gym/rutinas/' . $routineId);
        $this->assertContains('/gym/rutinas/' . $routineId . '/imprimir', $editor['body']);
        $token = $this->extractCsrfToken($editor['body']);

        // Ordenar: sin token, 419; con token, se guarda.
        $sinToken = $this->request('POST', '/gym/dias/' . $dayId . '/orden', ['orden' => [$b, $a]], true);
        $this->assertSame(419, $sinToken['status']);

        $ok = $this->request('POST', '/gym/dias/' . $dayId . '/orden', ['_token' => $token, 'orden' => [$b, $a]], true);
        $this->assertSame(200, $ok['status']);
        $this->assertSame(
            [$b, $a],
            array_map('intval', array_column(RoutineExercise::forDay($dayId), 'id'))
        );

        // El día de otra persona: 404 y su orden sigue igual.
        $intruso = $this->request('POST', '/gym/dias/' . $ajenaDia . '/orden', ['_token' => $token, 'orden' => [$y, $x]], true);
        $this->assertSame(404, $intruso['status']);
        $this->assertSame(
            [$x, $y],
            array_map('intval', array_column(RoutineExercise::forDay($ajenaDia), 'id'))
        );

        // Mezclar un ejercicio ajeno en mi día: 422.
        $mezcla = $this->request('POST', '/gym/dias/' . $dayId . '/orden', ['_token' => $token, 'orden' => [$a, $x]], true);
        $this->assertSame(422, $mezcla['status']);
    }

    // -----------------------------------------------------------------
    // Arranque y parada del servidor de pruebas
    // -----------------------------------------------------------------

    private function startServer(): void
    {
        $this->port = $this->findFreePort();

        $publicDir = BASE_PATH . '/public';
        $router    = __DIR__ . '/router.php';

        $command = sprintf(
            '%s -S %s:%d -t %s %s',
            escapeshellarg(PHP_BINARY),
            self::HOST,
            $this->port,
            escapeshellarg($publicDir),
            escapeshellarg($router)
        );

        $env = array_filter($_ENV + $_SERVER, static fn (mixed $v): bool => is_scalar($v));
        $env['FUERZALIA_TEST_DB'] = (string) $GLOBALS['fuerzalia_config']['db']['name'];

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process     = proc_open($command, $descriptors, $pipes, BASE_PATH, $env);

        if (!is_resource($process)) {
            $this->fail('No se pudo arrancar "php -S" para los tests HTTP.');
        }

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $this->serverProcess = $process;

        $this->waitUntilServerResponds();
    }

    private function stopServer(): void
    {
        if ($this->serverProcess === null) {
            return;
        }

        $status = proc_get_status($this->serverProcess);

        if ($status['running'] ?? false) {
            proc_terminate($this->serverProcess);
            // Da un instante a que el proceso se cierre antes de seguir.
            for ($i = 0; $i < 20; $i++) {
                if (!(proc_get_status($this->serverProcess)['running'] ?? false)) {
                    break;
                }
                usleep(50_000);
            }
        }

        proc_close($this->serverProcess);
        $this->serverProcess = null;
    }

    private function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://' . self::HOST . ':0', $errno, $errstr);

        if ($socket === false) {
            $this->fail("No se pudo reservar un puerto libre: {$errstr}");
        }

        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        $port = (int) substr((string) $name, strrpos((string) $name, ':') + 1);

        if ($port <= 0) {
            $this->fail('No se pudo determinar el puerto libre reservado.');
        }

        return $port;
    }

    private function waitUntilServerResponds(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $conn = @fsockopen(self::HOST, $this->port, $errno, $errstr, 0.2);

            if (is_resource($conn)) {
                fclose($conn);

                return;
            }

            usleep(50_000);
        }

        $this->fail("El servidor de pruebas no respondió en {$this->port} tras varios intentos.");
    }

    // -----------------------------------------------------------------
    // Cliente HTTP mínimo (con cURL, que ya usa el propio PushService)
    // -----------------------------------------------------------------

    /**
     * @param array<string, string> $post
     * @return array{status:int, body:string}
     */
    private function request(string $method, string $path, array $post = [], bool $asFetch = false): array
    {
        $url = "http://" . self::HOST . ':' . $this->port . $path;

        $headers = $asFetch ? ['X-Requested-With: XMLHttpRequest'] : [];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $this->cookieJar,
            CURLOPT_COOKIEFILE     => $this->cookieJar,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        unset($ch);

        if ($body === false) {
            $this->fail("La petición {$method} {$path} falló: {$error}");
        }

        return ['status' => $status, 'body' => (string) $body];
    }

    private function registerAndLogin(string $email, string $password): void
    {
        // Se registra por HTTP de verdad (no con User::register()) para
        // probar también el formulario de alta, no solo el modelo.
        $tokenResponse = $this->request('GET', '/registro');
        $token         = $this->extractCsrfToken($tokenResponse['body']);

        $register = $this->request('POST', '/registro', [
            '_token'           => $token,
            'name'             => 'Prueba HTTP',
            'email'            => $email,
            'password'         => $password,
            'password_confirm' => $password,
        ]);

        // El registro deja la sesión ya iniciada (Auth::login() dentro del
        // propio controlador) y redirige a la bienvenida.
        $this->assertSame(302, $register['status'], 'el registro debería redirigir tras darse de alta');
    }

    private function extractCsrfToken(string $html): string
    {
        if (preg_match('/name="_token" value="([^"]+)"/', $html, $m) !== 1) {
            $this->fail('No se ha encontrado el campo _token en el formulario.');
        }

        return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // -----------------------------------------------------------------
    // Extracción de rutas GET de public/index.php
    // -----------------------------------------------------------------

    /** @return string[] */
    private function extractGetRoutes(): array
    {
        $source = (string) file_get_contents(BASE_PATH . '/public/index.php');

        preg_match_all('/\$router->get\(\s*\'([^\']+)\'/', $source, $matches);

        $routes = array_unique($matches[1]);
        sort($routes);

        return $routes;
    }

    /** Sustituye {id}, {diaId}... por un valor de prueba fijo. */
    private function fillPlaceholders(string $route): string
    {
        return (string) preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\}/', '1', $route);
    }
}
