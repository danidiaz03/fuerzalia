<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Lo que el chat puede consultar (ChatDataService) y la conversación
 * completa con la IA, con un servidor de mentira que contesta como
 * Anthropic y como OpenAI. No sale nada a internet.
 */
final class ChatDataServiceTest extends DbTestCase
{
    private int $userId;
    private int $otherId;
    private int $banca;
    /** @var resource|null */
    private $server = null;
    private string $dir = '';
    private mixed $aiConfig = null;

    public function setUp(): void
    {
        parent::setUp();
        $this->aiConfig = $GLOBALS['fuerzalia_config']['ai'] ?? [];

        // AIService::connectionFor() recuerda la conexión por id: ids únicos.
        Database::query('ALTER TABLE users AUTO_INCREMENT = ' . random_int(1000000, 900000000));

        $this->userId  = $this->makeUser();
        $this->otherId = $this->makeUser('otra@test.local');
        $this->banca   = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');

        $rutina = Routine::createFor($this->userId, 'Torso y pierna');
        $dia    = RoutineDay::addTo($rutina, 'Torso');
        RoutineExercise::addTo($dia, $this->banca, ['target_sets' => 4, 'target_reps_min' => 6, 'target_reps_max' => 8]);
        Routine::createFor($this->otherId, 'Rutina secreta');

        $this->workout($this->userId, '2026-11-10', 60, $dia);
        $this->workout($this->userId, '2026-12-10', 70, $dia);
        $this->workout($this->otherId, '2026-12-11', 123, null);
    }

    public function tearDown(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            array_map('unlink', glob($this->dir . '/*') ?: []);
            rmdir($this->dir);
        }
        $GLOBALS['fuerzalia_config']['ai'] = $this->aiConfig;
        parent::tearDown();
    }

    private function workout(int $userId, string $date, float $kg, ?int $dayId): void
    {
        $id = Database::insert('workout_sessions', ['user_id' => $userId, 'session_date' => $date, 'routine_day_id' => $dayId]);
        WorkoutSet::add($id, $userId, $this->banca, $kg, 8, null, false, null);
    }

    public function testVeSusRutinasYEntrenos(): void
    {
        $rutina = ChatDataService::run($this->userId, 'ver_rutinas', []);
        $this->assertContains('Torso y pierna', $rutina);
        $this->assertContains('Press de banca con barra (Pecho, barra): 4 × 6–8', $rutina);

        $todos = ChatDataService::run($this->userId, 'ver_entrenos', []);
        $this->assertContains('2 entrenos en total', $todos);
        $this->assertContains('70 × 8', $todos);

        $noviembre = ChatDataService::run($this->userId, 'ver_entrenos', ['desde' => '2026-11-01', 'hasta' => '2026-11-30', 'ejercicio' => 'press banca']);
        $this->assertContains('60 × 8', $noviembre);
        $this->assertFalse(str_contains($noviembre, '70 × 8'));

        $this->assertContains('2026-12-10: mejor peso 70 kg', ChatDataService::run($this->userId, 'ver_ejercicio', ['nombre' => 'press de banca', 'dias' => 1825]));

        $resumen = ChatDataService::run($this->userId, 'ver_resumen_entrenos', ['desde' => '2026-12-01', 'hasta' => '2026-12-31']);
        $this->assertContains('Del 2026-12-01 al 2026-12-31: 1 entreno', $resumen);
        $this->assertContains('Periodo anterior (2026-10-31 al 2026-11-30): 1 entreno', $resumen);
    }

    public function testNuncaVeLoDeOtraPersona(): void
    {
        $textos = [ChatDataService::overview($this->userId), ChatDataService::fullContext($this->userId)];
        foreach (ChatDataService::tools() as $tool) {
            // Ni aunque la IA se invente un parámetro con otro usuario.
            $textos[] = ChatDataService::run($this->userId, $tool['name'], [
                'user_id' => $this->otherId, 'usuario' => $this->otherId, 'nombre' => 'press', 'desde' => '2026-01-01', 'hasta' => '2026-12-31',
            ]);
        }
        $textos[] = ChatDataService::run($this->userId, 'ver_rutinas', ['nombre' => 'secreta']);

        foreach ($textos as $texto) {
            $this->assertFalse(str_contains($texto, 'Rutina secreta'), $texto);
            $this->assertFalse(str_contains($texto, '123'), $texto);
        }
    }

    public function testAguantaParametrosRarosYPersonasSinDatos(): void
    {
        $nueva = $this->makeUser('nueva@test.local');
        foreach (ChatDataService::tools() as $tool) {
            foreach ([[], ['desde' => 'ayer', 'hasta' => ['x'], 'dias' => 'mil', 'nombre' => "' OR 1=1 --", 'musculo' => 'x'], ['desde' => '2026-12-31', 'hasta' => '2026-01-01']] as $args) {
                foreach ([$nueva, $this->userId] as $id) {
                    $texto = ChatDataService::run($id, $tool['name'], $args);
                    $this->assertTrue($texto !== '' && !str_contains($texto, 'No se han podido leer'), $tool['name'] . ': ' . $texto);
                }
            }
        }
        $this->assertSame('Esa consulta no existe.', ChatDataService::run($nueva, 'borrar_todo', []));
        $this->assertContains('no tiene ninguna', ChatDataService::overview($nueva));
    }

    public function testElChatConsultaYContestaConClaude(): void
    {
        $this->serve([
            [200, ['model' => 'claude-x', 'stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 100, 'output_tokens' => 10], 'content' => [
                ['type' => 'thinking', 'thinking' => 'miro', 'signature' => 'firma'],
                ['type' => 'tool_use', 'id' => 't1', 'name' => 'ver_rutinas', 'input' => new stdClass()],
                ['type' => 'tool_use', 'id' => 't2', 'name' => 'ver_entrenos', 'input' => ['desde' => '2026-12-01', 'hasta' => '2026-12-31']],
            ]]],
            [200, ['model' => 'claude-x', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 300, 'output_tokens' => 20], 'content' => [['type' => 'text', 'text' => 'Levantaste 70 kg.']]]],
        ], 'anthropic');

        $r = AIService::chat($this->userId, null, '¿Cómo voy en banca?');
        $this->assertSame([true, 'Levantaste 70 kg.'], [$r['ok'], $r['text']], (string) $r['error']);

        [$uno, $dos] = $this->requests();
        $this->assertSame(count(ChatDataService::tools()), count($uno->tools));
        $this->assertContains('Torso y pierna', $uno->system);

        // Le vuelve su mensaje tal cual ({} sigue siendo {}) y un resultado por consulta.
        $this->assertSame('assistant', $dos->messages[1]->role);
        $this->assertSame('firma', $dos->messages[1]->content[0]->signature);
        $this->assertTrue($dos->messages[1]->content[1]->input instanceof stdClass);
        $this->assertSame(['t1', 't2'], array_column($dos->messages[2]->content, 'tool_use_id'));
        $this->assertContains('70 × 8', $dos->messages[2]->content[1]->content);

        // Se apunta el gasto de las dos llamadas y cuenta como una pregunta.
        $row = Database::fetch("SELECT tokens_in, tokens_out FROM ai_conversations WHERE user_id = ? AND role = 'assistant'", [$this->userId]);
        $this->assertSame([400, 30], [(int) $row['tokens_in'], (int) $row['tokens_out']]);
        $this->assertSame(1, AIService::quota($this->userId, 'chat')['used']);
    }

    public function testElChatConsultaYContestaConChatGpt(): void
    {
        $calls = [['id' => 'c1', 'type' => 'function', 'function' => ['name' => 'ver_ejercicio', 'arguments' => '{"nombre":"press de banca","dias":1825}']]];
        $this->serve([
            // Primero un modelo que no admite consultas con reasoning_effort.
            [400, ['error' => ['message' => 'Function tools with reasoning_effort are not supported', 'type' => 'invalid_request_error']]],
            [200, ['model' => 'gpt-x', 'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 5], 'choices' => [['finish_reason' => 'tool_calls', 'message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => $calls]]]]],
            [200, ['model' => 'gpt-x', 'usage' => ['prompt_tokens' => 90, 'completion_tokens' => 9], 'choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => 'Vas a más.']]]]],
        ], 'openai');

        $r = AIService::chat($this->userId, null, '¿Mejoro en banca?');
        $this->assertSame([true, 'Vas a más.'], [$r['ok'], $r['text']], (string) $r['error']);

        [$uno, $dos, $tres] = $this->requests();
        $this->assertSame(['low', 'none'], [$uno->reasoning_effort, $dos->reasoning_effort]);
        $this->assertSame('c1', $tres->messages[2]->tool_calls[0]->id);
        $this->assertSame(['tool', 'c1'], [$tres->messages[3]->role, $tres->messages[3]->tool_call_id]);
        $this->assertContains('mejor peso 70 kg', $tres->messages[3]->content);
    }

    public function testSiElModeloNoAdmiteConsultasSeLePasanLosDatos(): void
    {
        $this->serve([
            [400, ['error' => ['message' => 'tools is not supported', 'type' => 'invalid_request_error']]],
            [200, ['model' => 'x', 'content' => [['type' => 'text', 'text' => 'Vale.']], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]]],
        ], 'anthropic');

        $this->assertTrue(AIService::chat($this->userId, null, 'Hola')['ok']);
        $dos = $this->requests()[1];
        $this->assertFalse(isset($dos->tools));
        $this->assertContains('Press de banca con barra (Pecho, barra): 4 × 6–8', $dos->system);
    }

    public function testNoSeQuedaConsultandoSinFin(): void
    {
        $this->serve(array_fill(0, 10, [200, ['content' => [['type' => 'tool_use', 'id' => 't', 'name' => 'ver_rutinas', 'input' => new stdClass()]], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]]]), 'anthropic');

        $r = AIService::chat($this->userId, null, 'Hola');
        $this->assertFalse($r['ok']);
        $peticiones = $this->requests();
        $this->assertSame(6, count($peticiones));
        $this->assertSame('none', $peticiones[5]->tool_choice->type);
        $this->assertSame(0, AIService::quota($this->userId, 'chat')['used']);
    }

    // -----------------------------------------------------------------

    /** @param array<int, array{0:int, 1:array<string, mixed>}> $replies */
    private function serve(array $replies, string $provider): void
    {
        $this->dir = sys_get_temp_dir() . '/fzia_' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        file_put_contents($this->dir . '/replies.json', json_encode($replies));
        file_put_contents($this->dir . '/router.php', '<?php
            if ($_SERVER["REQUEST_METHOD"] !== "POST") { exit("ok"); }
            $n = count(glob(__DIR__ . "/req_*"));
            file_put_contents(__DIR__ . sprintf("/req_%02d", $n), file_get_contents("php://input"));
            [$status, $body] = json_decode(file_get_contents(__DIR__ . "/replies.json"))[$n];
            http_response_code($status); header("Content-Type: application/json"); echo json_encode($body);');

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port   = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $null         = ['file', '/dev/null', 'w'];
        $this->server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", $this->dir . '/router.php'], [1 => $null, 2 => $null], $pipes);
        for ($i = 0; $i < 100 && @file_get_contents("http://127.0.0.1:$port/") !== 'ok'; $i++) {
            usleep(50000);
        }

        $GLOBALS['fuerzalia_config']['ai']['api_url']        = "http://127.0.0.1:$port/";
        $GLOBALS['fuerzalia_config']['ai']['openai_api_url'] = "http://127.0.0.1:$port/";
        UserAiSettings::save($this->userId, $provider, $provider === 'openai' ? 'gpt-5-mini' : 'claude-sonnet-5', 'clave-de-prueba');
    }

    /** @return array<int, stdClass> */
    private function requests(): array
    {
        return array_map(static fn (string $f): stdClass => json_decode((string) file_get_contents($f)), glob($this->dir . '/req_*') ?: []);
    }
}
