<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class FriendshipTest extends DbTestCase
{
    public function testRequestByEmailCreaUnaSolicitudPendiente(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        $result = Friendship::requestByEmail($ana, 'bea@test.local');

        $this->assertTrue($result['ok']);
        $this->assertCount(1, Friendship::outgoing($ana));
        $this->assertCount(1, Friendship::incoming($bea));
        $this->assertFalse(Friendship::areFriends($ana, $bea));
    }

    public function testRequestByEmailAUnEmailInexistenteNoRevelaNada(): void
    {
        $ana = $this->makeUser('ana@test.local');

        $result = Friendship::requestByEmail($ana, 'nadie@test.local');

        // Misma respuesta genérica que si existiera: no debe poder usarse
        // para averiguar qué correos están registrados.
        $this->assertTrue($result['ok']);
        $this->assertCount(0, Friendship::outgoing($ana));
    }

    public function testAcceptConvierteLaSolicitudEnAmistad(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local');
        $incoming = Friendship::incoming($bea);
        $friendshipId = (int) $incoming[0]['id'];

        $accepted = Friendship::accept($friendshipId, $bea);

        $this->assertTrue($accepted);
        $this->assertTrue(Friendship::areFriends($ana, $bea));
        $this->assertCount(1, Friendship::friendsOf($ana));
        $this->assertCount(1, Friendship::friendsOf($bea));
    }

    public function testAcceptSoloLoPuedeHacerQuienRecibioLaSolicitud(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local');
        $friendshipId = (int) Friendship::incoming($bea)[0]['id'];

        // El propio solicitante no puede aceptar su solicitud.
        $this->assertFalse(Friendship::accept($friendshipId, $ana));
        $this->assertFalse(Friendship::areFriends($ana, $bea));
    }

    public function testSolicitarDosVecesNoDuplicaLaFila(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local');
        Friendship::requestByEmail($ana, 'bea@test.local'); // repetida

        $this->assertCount(1, Friendship::outgoing($ana));
    }

    public function testSiElOtroYaHabiaEscritoPrimeroLaSolicitudSeAceptaSola(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local'); // Ana -> Bea, pendiente
        $result = Friendship::requestByEmail($bea, 'ana@test.local'); // Bea "solicita" a Ana

        $this->assertTrue($result['ok']);
        $this->assertTrue(Friendship::areFriends($ana, $bea), 'si Bea ya tenía una solicitud de Ana, escribirle vale como aceptar');
    }

    public function testDeclineBorraLaSolicitud(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local');
        $friendshipId = (int) Friendship::incoming($bea)[0]['id'];

        $this->assertTrue(Friendship::decline($friendshipId, $bea));
        $this->assertNull(Friendship::between($ana, $bea));
    }

    public function testRemoveDeshaceLaAmistad(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local');

        Friendship::requestByEmail($ana, 'bea@test.local');
        $friendshipId = (int) Friendship::incoming($bea)[0]['id'];
        Friendship::accept($friendshipId, $bea);

        $this->assertTrue(Friendship::remove($friendshipId, $ana));
        $this->assertFalse(Friendship::areFriends($ana, $bea));
    }

    public function testUnUsuarioNuncaEsAmigoDeSiMismo(): void
    {
        $ana = $this->makeUser('ana@test.local');

        $this->assertFalse(Friendship::areFriends($ana, $ana));
    }
}
