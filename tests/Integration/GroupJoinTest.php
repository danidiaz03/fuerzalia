<?php
/**
 * Unirse a un grupo por el enlace de invitación (entrenador-y-grupos).
 *
 * Código inválido, grupo cerrado, ya eres miembro y grupo lleno: los
 * cuatro caminos por los que se puede ir la unión.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class GroupJoinTest extends DbTestCase
{
    public function testUnirseConUnCodigoValidoTeMeteEnElGrupo(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        $group   = Group::find($groupId);

        $resultado = GroupService::joinByCode((string) $group['invite_code'], $bea);

        $this->assertTrue($resultado['ok']);
        $this->assertSame((string) $group['slug'], $resultado['slug']);
        $this->assertTrue(GroupMember::isMember($groupId, $bea));
        $this->assertSame(2, GroupMember::countOf($groupId));
    }

    public function testUnCodigoInvalidoNoMeteANadie(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');

        foreach (['', 'no-existe', '000000000000'] as $codigo) {
            $resultado = GroupService::joinByCode($codigo, $bea);

            $this->assertFalse($resultado['ok'], "el código «{$codigo}» no debería valer");
        }

        $this->assertFalse(GroupMember::isMember($groupId, $bea));
        $this->assertSame(1, GroupMember::countOf($groupId));
    }

    public function testSiYaEresMiembroNoSeDuplicaNadaYNoEsUnError(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        $code    = (string) Group::find($groupId)['invite_code'];

        GroupService::joinByCode($code, $bea);
        $segunda = GroupService::joinByCode($code, $bea);

        $this->assertTrue($segunda['ok'], 'volver a abrir el enlace no es un error');
        $this->assertSame(2, GroupMember::countOf($groupId));
        $this->assertCount(1, Group::listForUser($bea));
    }

    public function testElDuenoQueAbreSuPropioEnlaceSigueSiendoElDueno(): void
    {
        $ana = $this->makeUser('ana@test.local');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        $code    = (string) Group::find($groupId)['invite_code'];

        GroupService::joinByCode($code, $ana);

        $this->assertSame('owner', (string) GroupMember::of($groupId, $ana)['role']);
        $this->assertSame(1, GroupMember::countOf($groupId));
    }

    public function testEnUnGrupoCerradoElEnlaceNoAbreLaPuerta(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Solo invitados', null, 'private');
        $code    = (string) Group::find($groupId)['invite_code'];

        $resultado = GroupService::joinByCode($code, $bea);

        $this->assertFalse($resultado['ok']);
        $this->assertFalse(GroupMember::isMember($groupId, $bea));
    }

    public function testRegenerarElCodigoInvalidaElEnlaceAnterior(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        $viejo   = (string) Group::find($groupId)['invite_code'];
        $nuevo   = Group::regenerateCode($groupId);

        $this->assertNotSame($viejo, $nuevo);
        $this->assertFalse(GroupService::joinByCode($viejo, $bea)['ok']);
        $this->assertTrue(GroupService::joinByCode($nuevo, $bea)['ok']);
    }

    public function testQuienEntraDespuesSeApuntaALosRetosEnMarchaDelGrupo(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');

        $challengeId = ChallengeService::createForGroup(
            $groupId,
            $ana,
            '20 entrenos este mes',
            'workouts',
            20,
            today(),
            date('Y-m-d', strtotime('+29 days'))
        );

        GroupService::joinByCode((string) Group::find($groupId)['invite_code'], $bea);

        $this->assertTrue(Challenge::involves($challengeId, $bea));
        $this->assertCount(2, ChallengeParticipant::acceptedOf($challengeId));
    }

    public function testNoSeVeNadaDeUnGrupoDelQueNoEresMiembro(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        $slug    = (string) Group::find($groupId)['slug'];

        $this->assertNull(GroupService::forMember($slug, $bea));
        $this->assertNotNull(GroupService::forMember($slug, $ana));
        $this->assertSame([], Group::listForUser($bea));
    }

    public function testAlDuenoNoSeLePuedeExpulsar(): void
    {
        $ana = $this->makeUser('ana@test.local');
        $bea = $this->makeUser('bea@test.local', 'Prueba12345', 'Bea');

        $groupId = Group::createFor($ana, 'Los del gym de las 7', null, 'link');
        GroupService::joinByCode((string) Group::find($groupId)['invite_code'], $bea);

        $this->assertFalse(GroupMember::remove($groupId, $ana));
        $this->assertTrue(GroupMember::remove($groupId, $bea));
        $this->assertSame(1, GroupMember::countOf($groupId));
    }
}
