<?php
/**
 * Permisos del chat entrenador–cliente (entrenador-y-grupos).
 *
 * Lo importante aquí no es que los mensajes se guarden, sino que NADIE
 * más pueda leerlos: ni un tercero, ni el propio entrenador cuando la
 * relación deja de estar activa.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class ChatPermissionsTest extends DbTestCase
{
    /** @return array{coach:int, client:int, relation:int} */
    private function makeRelation(): array
    {
        $coach  = $this->makeUser('coach@test.local', 'Prueba12345', 'Marta');
        $client = $this->makeUser('cliente@test.local', 'Prueba12345', 'Luis');

        CoachClient::invite($coach, 'cliente@test.local');
        $invite = CoachClient::pendingInvitesFor($client)[0];
        CoachClient::accept((int) $invite['id'], $client);

        $relation = CoachClient::between($coach, $client);

        return ['coach' => $coach, 'client' => $client, 'relation' => (int) $relation['id']];
    }

    public function testLosDosDeLaRelacionAbrenLaMismaConversacion(): void
    {
        $r = $this->makeRelation();

        $comoEntrenador = ChatService::relationFor($r['relation'], $r['coach']);
        $comoCliente    = ChatService::relationFor($r['relation'], $r['client']);

        $this->assertNotNull($comoEntrenador);
        $this->assertNotNull($comoCliente);
        $this->assertSame('coach', $comoEntrenador['role']);
        $this->assertSame('client', $comoCliente['role']);
        $this->assertSame($r['client'], $comoEntrenador['other_id']);
        $this->assertSame($r['coach'], $comoCliente['other_id']);
    }

    public function testUnTerceroNoPuedeLeerLaConversacion(): void
    {
        $r       = $this->makeRelation();
        $tercero = $this->makeUser('curioso@test.local', 'Prueba12345', 'Curioso');

        ChatService::send(ChatService::relationFor($r['relation'], $r['coach']), $r['coach'], 'Esto es privado.');

        $this->assertNull(
            ChatService::relationFor($r['relation'], $tercero),
            'un tercero no puede abrir la conversación de otros dos'
        );

        $this->assertSame([], ChatService::conversationsFor($tercero));
        $this->assertSame(0, CoachMessage::unreadCountFor($tercero));
    }

    public function testAlCortarLaRelacionSeCierraElChatParaLosDos(): void
    {
        $r = $this->makeRelation();

        ChatService::send(ChatService::relationFor($r['relation'], $r['coach']), $r['coach'], 'Hola.');

        CoachClient::end($r['relation'], $r['client']);

        $this->assertNull(ChatService::relationFor($r['relation'], $r['coach']));
        $this->assertNull(ChatService::relationFor($r['relation'], $r['client']));
    }

    public function testLosMensajesSeGuardanConQuienLosEscribeYSeMarcanLeidos(): void
    {
        $r        = $this->makeRelation();
        $relation = ChatService::relationFor($r['relation'], $r['coach']);

        ChatService::send($relation, $r['coach'], 'Sube 2,5 kg esta semana.');
        ChatService::send($relation, $r['client'], 'Hecho.');

        $mensajes = ChatService::messages($relation);

        $this->assertCount(2, $mensajes);
        $this->assertSame($r['coach'], (int) $mensajes[0]['sender_id']);
        $this->assertSame($r['client'], (int) $mensajes[1]['sender_id']);

        // Al entrenador le falta por leer lo del cliente, y viceversa.
        $this->assertSame(1, CoachMessage::unreadCountFor($r['coach']));
        $this->assertSame(1, CoachMessage::unreadCountFor($r['client']));

        CoachMessage::markConversationRead($r['coach'], $r['client'], $r['coach']);

        $this->assertSame(0, CoachMessage::unreadCountFor($r['coach']));
        $this->assertSame(1, CoachMessage::unreadCountFor($r['client']), 'leer no marca lo que has escrito tú');
    }

    public function testNoSePuedeAdjuntarLoQueNoEsTuyo(): void
    {
        $r        = $this->makeRelation();
        $relation = ChatService::relationFor($r['relation'], $r['coach']);

        // Un entreno del CLIENTE, que el entrenador intenta adjuntar como suyo.
        $sesion = $this->makeWorkoutSession($r['client']);

        $resultado = ChatService::send($relation, $r['coach'], 'Mira esto', 'workout', $sesion);

        $this->assertFalse($resultado['ok']);
        $this->assertSame([], ChatService::messages($relation));
    }

    public function testUnMensajeVacioSinAdjuntoNoSeGuarda(): void
    {
        $r        = $this->makeRelation();
        $relation = ChatService::relationFor($r['relation'], $r['coach']);

        $resultado = ChatService::send($relation, $r['coach'], '   ');

        $this->assertFalse($resultado['ok']);
        $this->assertSame([], ChatService::messages($relation));
    }

    public function testSoloSeAvisaUnaVezCada10MinutosPorConversacion(): void
    {
        $r        = $this->makeRelation();
        $relation = ChatService::relationFor($r['relation'], $r['coach']);

        ChatService::send($relation, $r['coach'], 'Uno');
        $primero = Database::value('SELECT last_push_at FROM coach_clients WHERE id = ?', [$r['relation']]);

        ChatService::send($relation, $r['coach'], 'Dos');
        ChatService::send($relation, $r['coach'], 'Tres');
        $despues = Database::value('SELECT last_push_at FROM coach_clients WHERE id = ?', [$r['relation']]);

        $this->assertNotNull($primero, 'el primer mensaje sí marca el aviso');
        $this->assertSame($primero, $despues, 'los siguientes mensajes seguidos no vuelven a avisar');
    }
}
