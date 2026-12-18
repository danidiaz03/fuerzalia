<?php
/**
 * Tests de los protocolos de ayuno intermitente: el 14:10 («suave») se
 * guarda en users.fasting_protocol (ENUM), da 14 horas de objetivo y se
 * copia al ayuno que se empieza.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class FastingProtocolTest extends DbTestCase
{
    public function testTodosLosProtocolosTienenEtiquetaYViceversa(): void
    {
        $this->assertSame(array_keys(FastingWindow::PROTOCOLS), array_keys(FastingWindow::PROTOCOL_LABELS));
        $this->assertSame(14.0, FastingWindow::PROTOCOLS['14_10']);
        $this->assertContains('14:10', FastingWindow::PROTOCOL_LABELS['14_10']);
    }

    public function testEl1410SeGuardaYDaCatorceHoras(): void
    {
        $userId = $this->makeUser();

        User::updateFastingProtocol($userId, '14_10', null);
        $user = User::find($userId);

        $this->assertSame('14_10', $user['fasting_protocol'], 'el ENUM de la columna admite 14_10');
        $this->assertSame(14.0, FastingWindow::targetHoursFor($user));

        $windowId = FastingWindow::start($userId, (float) FastingWindow::targetHoursFor($user));
        $window   = FastingWindow::openFor($userId);

        $this->assertSame($windowId, (int) $window['id']);
        $this->assertEquals(14.0, (float) $window['target_hours']);
    }

    public function testLosDemasProtocolosSiguenIgual(): void
    {
        $this->assertSame(16.0, FastingWindow::targetHoursFor(['fasting_protocol' => '16_8']));
        $this->assertSame(18.0, FastingWindow::targetHoursFor(['fasting_protocol' => '18_6']));
        $this->assertSame(20.0, FastingWindow::targetHoursFor(['fasting_protocol' => '20_4']));
        $this->assertNull(FastingWindow::targetHoursFor(['fasting_protocol' => 'none']));
        $this->assertSame(10.0, FastingWindow::targetHoursFor(['fasting_protocol' => 'custom', 'fasting_custom_hours' => 10]));
        $this->assertNull(FastingWindow::targetHoursFor(['fasting_protocol' => '12_12']), 'un protocolo que no existe no da objetivo');
    }
}
