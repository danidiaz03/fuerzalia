<?php
/**
 * Programas de varias semanas (entrenador-y-grupos).
 *
 * Se prueba lo que de verdad puede romperse: que advance() suba UNA
 * semana y solo una vez al día, que al pasarse de la última el programa
 * se dé por terminado, y que si la relación se corta el programa no siga
 * copiando rutinas a la cuenta de alguien que ya no es cliente.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class ProgramServiceTest extends DbTestCase
{
    private int $coach = 0;
    private int $client = 0;
    private int $routine = 0;

    public function setUp(): void
    {
        parent::setUp();

        $this->coach  = $this->makeUser('coach@test.local', 'Prueba12345', 'Marta');
        $this->client = $this->makeUser('cliente@test.local', 'Prueba12345', 'Luis');

        CoachClient::invite($this->coach, 'cliente@test.local');
        $invite = CoachClient::pendingInvitesFor($this->client)[0];
        CoachClient::accept((int) $invite['id'], $this->client);

        $this->routine = Database::insert('routines', [
            'user_id' => $this->coach,
            'name'    => 'Fuerza 3 días',
        ]);
    }

    /** Programa de 4 semanas con rutina en todas, ya asignado. */
    private function makeAssignment(int $weeks = 4): int
    {
        $programId = CoachProgram::createFor($this->coach, 'Bloque de prueba', $weeks, null);

        for ($semana = 1; $semana <= $weeks; $semana++) {
            ProgramService::saveWeek($programId, $this->coach, $semana, $this->routine, null, '+2,5 kg', true);
        }

        $resultado = ProgramService::assign(
            $programId,
            $this->coach,
            $this->client,
            date('Y-m-d', strtotime('-7 days')),
            'Marta'
        );

        $this->assertTrue($resultado['ok'], $resultado['message']);

        return (int) $resultado['assignment_id'];
    }

    public function testAsignarDejaLaSemana1PuestaYLaRutinaCopiada(): void
    {
        $assignmentId = $this->makeAssignment();
        $assignment   = ProgramAssignment::find($assignmentId);

        $this->assertSame(1, (int) $assignment['current_week']);
        $this->assertSame('active', (string) $assignment['status']);

        $copias = Database::fetchAll(
            'SELECT * FROM routines WHERE user_id = ? AND assigned_by = ?',
            [$this->client, $this->coach]
        );

        $this->assertCount(1, $copias, 'al asignar se copia ya la rutina de la semana 1');
    }

    public function testSinNingunaSemanaConRutinaNoSePuedeAsignar(): void
    {
        $programId = CoachProgram::createFor($this->coach, 'Vacío', 4, null);

        $resultado = ProgramService::assign($programId, $this->coach, $this->client, today(), 'Marta');

        $this->assertFalse($resultado['ok']);
        $this->assertNull(ProgramAssignment::activeForClient($this->client));
    }

    public function testAdvanceSubeUnaSemanaYCopiaLaRutina(): void
    {
        $assignmentId = $this->makeAssignment();

        $resumen = ProgramService::advance(today());

        $this->assertSame(1, $resumen['avanzados']);
        $this->assertSame(2, (int) ProgramAssignment::find($assignmentId)['current_week']);

        $copias = (int) Database::value(
            'SELECT COUNT(*) FROM routines WHERE user_id = ? AND assigned_by = ?',
            [$this->client, $this->coach]
        );

        $this->assertSame(2, $copias, 'cada semana deja una copia nueva en la cuenta del cliente');
    }

    public function testAdvanceDosVecesElMismoDiaNoSubeDosSemanas(): void
    {
        $assignmentId = $this->makeAssignment();

        ProgramService::advance(today());
        $segunda = ProgramService::advance(today());

        $this->assertSame(0, $segunda['avanzados'], 'el cron pasa cada hora: solo la primera vez del día cuenta');
        $this->assertSame(2, (int) ProgramAssignment::find($assignmentId)['current_week']);
    }

    public function testAlPasarseDeLaUltimaSemanaElProgramaTermina(): void
    {
        $assignmentId = $this->makeAssignment(4);

        // Semanas 2, 3 y 4, un «lunes» distinto cada una.
        foreach ([1, 2, 3] as $dias) {
            ProgramService::advance(date('Y-m-d', strtotime('+' . $dias . ' days')));
        }

        $this->assertSame(4, (int) ProgramAssignment::find($assignmentId)['current_week']);

        // La siguiente pasada ya se sale del programa.
        $resumen = ProgramService::advance(date('Y-m-d', strtotime('+4 days')));

        $this->assertSame(1, $resumen['terminados']);
        $this->assertSame(0, $resumen['avanzados']);

        $assignment = ProgramAssignment::find($assignmentId);

        $this->assertSame('finished', (string) $assignment['status']);
        $this->assertSame(4, (int) $assignment['current_week'], 'la semana no se pasa del total');

        // Y ya no vuelve a tocarse nunca más.
        $this->assertSame(
            ['avanzados' => 0, 'terminados' => 0, 'cancelados' => 0],
            ProgramService::advance(date('Y-m-d', strtotime('+11 days')))
        );
    }

    public function testSiSeCortaLaRelacionElProgramaSeCancela(): void
    {
        $assignmentId = $this->makeAssignment();
        $relation     = CoachClient::between($this->coach, $this->client);

        CoachClient::end((int) $relation['id'], $this->client);

        $resumen = ProgramService::advance(date('Y-m-d', strtotime('+1 day')));

        $this->assertSame(1, $resumen['cancelados']);
        $this->assertSame(0, $resumen['avanzados']);
        $this->assertSame('cancelled', (string) ProgramAssignment::find($assignmentId)['status']);
    }

    public function testElCheckinSoloLoPuedeMandarSuDuenoYSoloUnaVezPorSemana(): void
    {
        $assignmentId = $this->makeAssignment();
        $otro         = $this->makeUser('otro@test.local', 'Prueba12345', 'Otro');

        $ajeno = ProgramService::saveCheckin($assignmentId, $otro, ['energy' => 5], []);
        $this->assertFalse($ajeno['ok'], 'nadie puede mandar el check-in de otro');

        $propio = ProgramService::saveCheckin($assignmentId, $this->client, [
            'weight_kg' => 78.4, 'energy' => 4, 'sleep' => 3, 'hunger' => 2, 'adherence' => 5,
            'notes'     => 'Semana buena.',
        ], []);

        $this->assertTrue($propio['ok']);
        $this->assertNull(ProgramService::dueCheckin($this->client), 'ya no toca: lo acaba de mandar');

        // Reenviarlo reescribe el mismo, no crea otro.
        ProgramService::saveCheckin($assignmentId, $this->client, ['energy' => 2], []);

        $this->assertCount(1, Checkin::forAssignment($assignmentId));
    }

    public function testDueCheckinSoloAparecenLasSemanasQueLoPiden(): void
    {
        $programId = CoachProgram::createFor($this->coach, 'Sin partes', 4, null);

        for ($semana = 1; $semana <= 4; $semana++) {
            ProgramService::saveWeek($programId, $this->coach, $semana, $this->routine, null, null, false);
        }

        ProgramService::assign($programId, $this->coach, $this->client, today(), 'Marta');

        $this->assertNull(ProgramService::dueCheckin($this->client));
    }
}
