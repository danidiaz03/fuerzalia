<?php
/**
 * Test de BackupService (sección "infraestructura"): el volcado que genera
 * (SELECT -> INSERT en gzip, sin mysqldump) se restaura de verdad en una
 * base de datos MySQL. Se restaura en una base "de usar y tirar"
 * (fuerzalia_test_restore, hermana de fuerzalia_test) para no interferir con
 * el resto de la suite, que sigue usando fuerzalia_test mientras este test
 * se ejecuta.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class BackupServiceTest extends DbTestCase
{
    private const RESTORE_DB = 'fuerzalia_test_restore';

    public function tearDown(): void
    {
        parent::tearDown();

        // Nos quitamos de encima la base de datos de restauración aunque
        // el test falle a medias.
        try {
            fuerzalia_test_run_mysql_cli('DROP DATABASE IF EXISTS `' . self::RESTORE_DB . '`;');
        } catch (Throwable) {
            // Sin mysql en el PATH esto ya habría fallado antes, en el propio test.
        }

        foreach (glob(BackupService::directory() . '/*.sql.gz') ?: [] as $file) {
            @unlink($file);
        }
    }

    public function testElVolcadoGeneradoSeRestauraYConservaLosDatos(): void
    {
        $userId = $this->makeUser('respaldo@test.local', 'Prueba12345', 'Usuario de respaldo');
        $foodId = $this->makeFood('Alimento de la copia de seguridad', 111, 22, 3, 4);

        $resultado = BackupService::run();

        $this->assertTrue(is_file($resultado['path']), 'debe dejar el .sql.gz en storage/backups/');
        $this->assertTrue($resultado['tables'] > 30, 'debe haber volcado bastantes tablas del esquema');

        $sql = BackupService::readSql($resultado['path']);

        $this->assertTrue(str_contains($sql, 'DROP TABLE IF EXISTS `users`'));
        $this->assertTrue(str_contains($sql, 'respaldo@test.local'), 'los datos del usuario deben estar en el volcado');

        // Restaurar de verdad: una base de datos nueva, vacía, y el SQL
        // completo (CREATE TABLE + INSERT de todas las tablas) encima.
        fuerzalia_test_run_mysql_cli(
            'DROP DATABASE IF EXISTS `' . self::RESTORE_DB . '`; '
            . 'CREATE DATABASE `' . self::RESTORE_DB . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
        );
        fuerzalia_test_run_mysql_cli($sql, self::RESTORE_DB);

        // Comprobamos con una conexión aparte (PDO no dependiente de
        // Database::pdo(), que sigue apuntando a fuerzalia_test).
        $cfg = $GLOBALS['fuerzalia_config']['db'];
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], self::RESTORE_DB),
            $cfg['user'],
            $cfg['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $email = $pdo->query('SELECT email FROM users WHERE id = ' . $userId)->fetchColumn();
        $this->assertSame('respaldo@test.local', $email);

        $nombreAlimento = $pdo->query('SELECT name FROM foods WHERE id = ' . $foodId)->fetchColumn();
        $this->assertSame('Alimento de la copia de seguridad', $nombreAlimento);

        $totalTablas = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . self::RESTORE_DB . "'"
        )->fetchColumn();
        $this->assertTrue($totalTablas > 30, 'la base restaurada debe tener todas las tablas del esquema');
    }

    public function testListYPathSoloAceptanNombresConElFormatoEsperado(): void
    {
        BackupService::run();

        $lista = BackupService::list();
        $this->assertTrue($lista !== []);
        $this->assertTrue(str_starts_with($lista[0]['name'], 'fuerzalia-backup-'));

        $this->assertNull(BackupService::path('../../etc/passwd'), 'nunca debe aceptar rutas fuera de storage/backups');
        $this->assertNotNull(BackupService::path($lista[0]['name']));
    }

    public function testPruneOldBorraLasCopiasMasAntiguasQueLaRetencion(): void
    {
        if (!is_dir(BackupService::directory())) {
            @mkdir(BackupService::directory(), 0755, true);
        }

        $viejo = BackupService::directory() . '/fuerzalia-backup-2000-01-01-000000.sql.gz';
        file_put_contents($viejo, gzencode('-- vacío'));
        touch($viejo, time() - (BackupService::RETENTION_DAYS + 1) * 86400);

        $borrados = BackupService::pruneOld();

        $this->assertTrue($borrados >= 1);
        $this->assertFalse(is_file($viejo));
    }
}
