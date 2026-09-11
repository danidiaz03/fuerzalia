<?php
/**
 * Fuerzalia - Cola de trabajos en segundo plano (sección "infraestructura").
 *
 * Mueve fuera de la petición web lo que tarda: generar la tarjeta PNG de
 * compartir, empaquetar una exportación grande en ZIP, mandar el resumen
 * semanal por correo y la copia de seguridad diaria de la base de datos.
 *
 * Una tabla, `jobs`, hace de cola: cada fila es un trabajo pendiente con
 * su carga (payload, en JSON), cuántas veces se ha intentado y cuándo
 * vuelve a estar disponible. No hay ningún proceso siempre encendido (esto
 * es hosting compartido sin Composer): un cron (database/cron/trabajos.php,
 * o su versión web public/cron-trabajos.php) pasa cada pocos minutos y
 * reclama trabajos pendientes con un UPDATE optimista.
 *
 * BLOQUEO OPTIMISTA: reserve() primero busca un candidato con SELECT y
 * luego intenta reservarlo con un UPDATE que solo tiene efecto si sigue
 * libre (`WHERE id = ? AND reserved_at IS NULL`). Si dos procesos cron se
 * solapasen (no debería pasar, pero por si acaso), como mucho uno de los
 * dos se queda con cada trabajo: el otro ve 0 filas afectadas y prueba
 * con el siguiente.
 *
 * REINTENTOS: hasta 3 intentos con espera exponencial (2, 8 y 32 minutos
 * tras cada fallo). Al tercer fallo se marca `failed_at` y se queda visible
 * en /admin para quien administre la instalación.
 */

declare(strict_types=1);

final class JobQueue
{
    /** Intentos máximos antes de dar un trabajo por fallido de verdad. */
    public const MAX_ATTEMPTS = 3;

    /**
     * Añade un trabajo a la cola.
     *
     * @param array<string, mixed> $payload datos del trabajo, se guardan como JSON
     */
    public static function push(string $queue, array $payload, ?string $availableAt = null): int
    {
        $id = Database::insert('jobs', [
            'queue'        => mb_substr($queue, 0, 60),
            'payload'      => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'attempts'     => 0,
            'available_at' => $availableAt ?? date('Y-m-d H:i:s'),
        ]);

        // Limpieza periódica de trabajos terminados o fallidos ya viejos
        // (1 de cada 30 inserciones), para que la tabla no crezca sin fin.
        if (random_int(1, 30) === 1) {
            Database::query(
                'DELETE FROM jobs
                 WHERE (completed_at IS NOT NULL AND completed_at < (NOW() - INTERVAL 30 DAY))
                    OR (failed_at IS NOT NULL AND failed_at < (NOW() - INTERVAL 30 DAY))'
            );
        }

        return $id;
    }

    /**
     * Reserva el siguiente trabajo disponible de una cola (el más antiguo
     * primero). Devuelve null si no hay ninguno libre.
     *
     * @return array<string, mixed>|null
     */
    public static function reserve(string $queue): ?array
    {
        // Hasta 5 candidatos: si otro proceso se adelanta a reservar uno,
        // probamos con el siguiente en vez de rendirnos.
        for ($i = 0; $i < 5; $i++) {
            $candidate = Database::fetch(
                'SELECT id FROM jobs
                 WHERE queue = ? AND reserved_at IS NULL AND completed_at IS NULL AND failed_at IS NULL
                   AND available_at <= NOW()
                 ORDER BY id ASC
                 LIMIT 1',
                [$queue]
            );

            if ($candidate === null) {
                return null;
            }

            $jobId = (int) $candidate['id'];

            $affected = Database::query(
                'UPDATE jobs SET reserved_at = NOW() WHERE id = ? AND reserved_at IS NULL',
                [$jobId]
            )->rowCount();

            if ($affected === 1) {
                return Database::fetch('SELECT * FROM jobs WHERE id = ?', [$jobId]);
            }

            // Otro proceso lo reservó justo antes: probamos el siguiente candidato.
        }

        return null;
    }

    /** Marca un trabajo como terminado con éxito. */
    public static function complete(int $jobId): void
    {
        Database::update('jobs', ['completed_at' => date('Y-m-d H:i:s'), 'error' => null], ['id' => $jobId]);
    }

    /**
     * Marca un intento fallido. Si quedan intentos, lo reprograma con
     * espera exponencial; si no, lo da por fallido definitivamente.
     */
    public static function fail(int $jobId, string $error): void
    {
        $job = Database::fetch('SELECT * FROM jobs WHERE id = ?', [$jobId]);

        if ($job === null) {
            return;
        }

        $attempts = (int) $job['attempts'] + 1;
        $error    = mb_substr($error, 0, 2000);

        if ($attempts >= self::MAX_ATTEMPTS) {
            Database::update('jobs', [
                'attempts'   => $attempts,
                'failed_at'  => date('Y-m-d H:i:s'),
                'error'      => $error,
            ], ['id' => $jobId]);

            Logger::error('Trabajo en cola fallido definitivamente', [
                'job_id' => $jobId,
                'queue'  => $job['queue'],
                'error'  => $error,
            ]);

            return;
        }

        // Espera exponencial: 2, 8, 32 minutos (4^intento * 2).
        $backoffMinutes = (4 ** $attempts) * 2;

        Database::update('jobs', [
            'attempts'     => $attempts,
            'reserved_at'  => null,
            'available_at' => date('Y-m-d H:i:s', time() + $backoffMinutes * 60),
            'error'        => $error,
        ], ['id' => $jobId]);

        Logger::warning('Trabajo en cola reintentará más tarde', [
            'job_id'   => $jobId,
            'queue'    => $job['queue'],
            'intento'  => $attempts,
            'error'    => $error,
        ]);
    }

    /**
     * Procesa hasta $limit trabajos de una cola con el callback dado.
     * El callback recibe el payload decodificado y debe lanzar una
     * excepción si el trabajo falla (se captura aquí y cuenta como fallo).
     *
     * @param callable(array<string, mixed>): void $handler
     * @return array{procesados:int, ok:int, fallidos:int}
     */
    public static function work(string $queue, int $limit, callable $handler): array
    {
        $procesados = 0;
        $ok         = 0;
        $fallidos   = 0;

        for ($i = 0; $i < $limit; $i++) {
            $job = self::reserve($queue);

            if ($job === null) {
                break;
            }

            $procesados++;
            $payload = json_decode((string) $job['payload'], true);
            $payload = is_array($payload) ? $payload : [];

            try {
                $handler($payload);
                self::complete((int) $job['id']);
                $ok++;
            } catch (Throwable $e) {
                self::fail((int) $job['id'], $e->getMessage());
                $fallidos++;
            }
        }

        return ['procesados' => $procesados, 'ok' => $ok, 'fallidos' => $fallidos];
    }

    // -----------------------------------------------------------------
    // Consulta para /admin
    // -----------------------------------------------------------------

    /** Trabajos pendientes (sin reservar ni terminar), por cola. */
    public static function pendingCounts(): array
    {
        return Database::fetchAll(
            'SELECT queue, COUNT(*) AS pendientes
             FROM jobs
             WHERE completed_at IS NULL AND failed_at IS NULL
             GROUP BY queue
             ORDER BY queue ASC'
        );
    }

    /** Últimos trabajos fallidos definitivamente, para el panel de administración. */
    public static function recentFailures(int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::fetchAll(
            'SELECT * FROM jobs WHERE failed_at IS NOT NULL ORDER BY failed_at DESC LIMIT ' . $limit
        );
    }

    /** Trabajos completados en las últimas 24 horas (para el resumen del panel). */
    public static function completedLastDay(): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM jobs WHERE completed_at IS NOT NULL AND completed_at > (NOW() - INTERVAL 1 DAY)"
        );
    }
}
