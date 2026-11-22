<?php
/**
 * Tests de JobQueue (sección "infraestructura"): push/reserve, bloqueo
 * optimista, reintentos con espera exponencial y fallo definitivo.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class JobQueueTest extends DbTestCase
{
    public function testPushYReserveDevuelveElTrabajoConSuPayload(): void
    {
        $id = JobQueue::push('demo', ['mensaje' => 'hola']);

        $this->assertTrue($id > 0);

        $job = JobQueue::reserve('demo');

        $this->assertNotNull($job);
        $this->assertSame('demo', $job['queue']);
        $this->assertSame(['mensaje' => 'hola'], json_decode((string) $job['payload'], true));
        $this->assertNotNull($job['reserved_at']);
    }

    public function testReserveNoDevuelveDosVecesElMismoTrabajo(): void
    {
        JobQueue::push('demo', ['n' => 1]);

        $primero  = JobQueue::reserve('demo');
        $segundo  = JobQueue::reserve('demo');

        $this->assertNotNull($primero);
        $this->assertNull($segundo, 'ya no queda nada libre para reservar');
    }

    public function testReserveIgnoraColasDistintasYTrabajosNoDisponiblesAun(): void
    {
        JobQueue::push('otra-cola', ['n' => 1]);
        JobQueue::push('demo', ['n' => 2], date('Y-m-d H:i:s', time() + 3600)); // disponible dentro de una hora

        $this->assertNull(JobQueue::reserve('demo'), 'el único trabajo de "demo" no está disponible todavía');
        $this->assertNotNull(JobQueue::reserve('otra-cola'));
    }

    public function testCompleteMarcaElTrabajoComoTerminado(): void
    {
        JobQueue::push('demo', []);
        $job = JobQueue::reserve('demo');

        JobQueue::complete((int) $job['id']);

        $fila = Database::fetch('SELECT * FROM jobs WHERE id = ?', [$job['id']]);
        $this->assertNotNull($fila['completed_at']);
        $this->assertNull($fila['failed_at']);
    }

    public function testFailReprogramaConEsperaExponencialHastaElTercerIntento(): void
    {
        JobQueue::push('demo', []);
        $job = JobQueue::reserve('demo');

        JobQueue::fail((int) $job['id'], 'fallo 1');

        $fila = Database::fetch('SELECT * FROM jobs WHERE id = ?', [$job['id']]);
        $this->assertSame(1, (int) $fila['attempts']);
        $this->assertNull($fila['failed_at'], 'con 1 intento todavía no se da por vencido');
        $this->assertNull($fila['reserved_at'], 'se libera para poder reintentarlo');
        $this->assertTrue(strtotime((string) $fila['available_at']) > time(), 'espera antes de poder reintentarlo');
    }

    public function testFailAlTercerIntentoDaElTrabajoPorFallidoDefinitivamente(): void
    {
        $id = JobQueue::push('demo', []);

        for ($i = 0; $i < JobQueue::MAX_ATTEMPTS; $i++) {
            // Forzamos que esté disponible ya (el reintento anterior lo
            // habría dejado con un available_at en el futuro).
            Database::query('UPDATE jobs SET available_at = NOW(), reserved_at = NULL WHERE id = ?', [$id]);

            $job = JobQueue::reserve('demo');
            $this->assertNotNull($job, "intento " . ($i + 1) . " debería poder reservarse");

            JobQueue::fail((int) $job['id'], 'fallo ' . ($i + 1));
        }

        $fila = Database::fetch('SELECT * FROM jobs WHERE id = ?', [$id]);
        $this->assertSame(JobQueue::MAX_ATTEMPTS, (int) $fila['attempts']);
        $this->assertNotNull($fila['failed_at']);
    }

    public function testWorkProcesaHastaElLimiteYCuentaAciertosYFallos(): void
    {
        JobQueue::push('demo', ['n' => 1]);
        JobQueue::push('demo', ['n' => 2]);
        JobQueue::push('demo', ['n' => 3]);

        $resultado = JobQueue::work('demo', 2, static function (array $payload): void {
            if ((int) $payload['n'] === 2) {
                throw new RuntimeException('el trabajo 2 falla a propósito');
            }
        });

        $this->assertSame(2, $resultado['procesados'], 'el límite corta en 2, aunque haya 3 pendientes');
        $this->assertSame(1, $resultado['ok']);
        $this->assertSame(1, $resultado['fallidos']);
    }

    public function testPendingCountsYRecentFailuresParaElPanelDeAdministracion(): void
    {
        JobQueue::push('cola-a', []);
        JobQueue::push('cola-a', []);
        JobQueue::push('cola-b', []);

        $pendientes = JobQueue::pendingCounts();
        $porCola    = array_column($pendientes, 'pendientes', 'queue');

        $this->assertSame(2, (int) $porCola['cola-a']);
        $this->assertSame(1, (int) $porCola['cola-b']);

        $id = JobQueue::push('cola-c', []);
        for ($i = 0; $i < JobQueue::MAX_ATTEMPTS; $i++) {
            Database::query('UPDATE jobs SET available_at = NOW(), reserved_at = NULL WHERE id = ?', [$id]);
            $job = JobQueue::reserve('cola-c');
            JobQueue::fail((int) $job['id'], 'siempre falla');
        }

        $fallos = JobQueue::recentFailures(10);
        $this->assertCount(1, $fallos);
        $this->assertSame('cola-c', $fallos[0]['queue']);
    }

    public function testLaBaseDeDatosVaALaMismaHoraQuePhp(): void
    {
        // En Hostinger MariaDB va en UTC: sin igualar la zona de la conexión,
        // un trabajo encolado con date() no estaba disponible para NOW().
        $mysql = strtotime((string) Database::pdo()->query('SELECT NOW()')->fetchColumn());

        $this->assertLessThan(5, abs($mysql - time()), 'NOW() de MySQL y la hora de PHP no coinciden');

        JobQueue::push('reloj', []);
        $this->assertNotNull(JobQueue::reserve('reloj'), 'un trabajo recién encolado tiene que estar disponible ya');
    }
}
