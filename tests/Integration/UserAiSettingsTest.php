<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class UserAiSettingsTest extends DbTestCase
{
    public function testSaveCifraLaClaveYGuardaLaPista(): void
    {
        $userId = $this->makeUser();

        UserAiSettings::save($userId, 'anthropic', 'claude-sonnet-5', 'sk-ant-secreta-1234');

        $row = UserAiSettings::forUser($userId);

        $this->assertNotNull($row);
        $this->assertSame('anthropic', $row['provider']);
        $this->assertSame('claude-sonnet-5', $row['model']);
        $this->assertNotSame('sk-ant-secreta-1234', $row['api_key_enc'], 'la clave nunca se guarda en claro');
        $this->assertSame('1234', $row['api_key_hint']);

        $this->assertTrue(UserAiSettings::hasKey($row));
        $this->assertSame('sk-ant-secreta-1234', UserAiSettings::apiKey($row));
    }

    public function testSaveSinClaveConservaLaQueYaHabia(): void
    {
        $userId = $this->makeUser();

        UserAiSettings::save($userId, 'anthropic', 'claude-sonnet-5', 'sk-ant-original');
        UserAiSettings::save($userId, 'anthropic', 'claude-opus-5', null); // solo cambia el modelo

        $row = UserAiSettings::forUser($userId);

        $this->assertSame('claude-opus-5', $row['model']);
        $this->assertSame('sk-ant-original', UserAiSettings::apiKey($row));
    }

    public function testSaveConProveedorDesconocidoCaeAAnthropic(): void
    {
        $userId = $this->makeUser();

        UserAiSettings::save($userId, 'proveedor-inventado', 'modelo-x', 'clave');

        $row = UserAiSettings::forUser($userId);

        $this->assertSame('anthropic', $row['provider']);
    }

    public function testRemoveKeyBorraLaClaveYConservaProveedorYModelo(): void
    {
        $userId = $this->makeUser();
        UserAiSettings::save($userId, 'openai', 'gpt-5-mini', 'sk-openai-123');

        UserAiSettings::removeKey($userId);

        $row = UserAiSettings::forUser($userId);

        $this->assertFalse(UserAiSettings::hasKey($row));
        $this->assertSame('openai', $row['provider'], 'el proveedor se conserva aunque se borre la clave');
        $this->assertNull($row['verified_at']);
    }

    public function testMarkVerifiedAnotaLaFecha(): void
    {
        $userId = $this->makeUser();
        UserAiSettings::save($userId, 'anthropic', 'claude-sonnet-5', 'sk-ant-123');

        UserAiSettings::markVerified($userId);

        $row = UserAiSettings::forUser($userId);
        $this->assertNotNull($row['verified_at']);
    }

    public function testUnaClaveNuevaBorraLaVerificacionAnterior(): void
    {
        $userId = $this->makeUser();
        UserAiSettings::save($userId, 'anthropic', 'claude-sonnet-5', 'sk-ant-vieja');
        UserAiSettings::markVerified($userId);

        UserAiSettings::save($userId, 'anthropic', 'claude-sonnet-5', 'sk-ant-nueva');

        $row = UserAiSettings::forUser($userId);
        $this->assertNull($row['verified_at'], 'una clave nueva aún no se ha probado');
    }

    public function testForUserSinFilaDevuelveNull(): void
    {
        $userId = $this->makeUser();

        $this->assertNull(UserAiSettings::forUser($userId));
        $this->assertFalse(UserAiSettings::hasKey(null));
    }
}
