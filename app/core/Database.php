<?php
/**
 * Fuerzalia - Conexión PDO única (patrón singleton) y atajos de consulta.
 *
 * TODAS las consultas usan sentencias preparadas. Nunca se concatena
 * un valor procedente del usuario dentro del SQL.
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    /** Clase estática: no se instancia. */
    private function __construct()
    {
    }

    /**
     * Devuelve la conexión PDO, creándola en la primera llamada.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) config('db.host', 'localhost'),
            (int) config('db.port', 3306),
            (string) config('db.name', ''),
            (string) config('db.charset', 'utf8mb4')
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                (string) config('db.user', ''),
                (string) config('db.pass', ''),
                [
                    // Los errores se lanzan como excepciones.
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Filas como arrays asociativos.
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Preparadas REALES en el servidor: la mejor defensa contra inyección.
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    // Mantener los enteros como enteros donde el driver lo permita.
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]
            );

            // La misma hora en PHP y en MySQL. PHP escribe fechas con date()
            // en app.timezone (Europe/Madrid) y muchas consultas comparan con
            // NOW() o CURDATE(); en Hostinger el servidor de base de datos va
            // en UTC, así que sin esto un trabajo encolado «para ya» no estaba
            // disponible hasta una o dos horas después. Se usa el desfase
            // (+01:00 / +02:00) y no el nombre de la zona porque MariaDB no
            // siempre tiene cargadas las tablas de zonas horarias.
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            Logger::error('No se pudo conectar a la base de datos: ' . $e->getMessage());

            throw new RuntimeException(
                'No se pudo conectar a la base de datos. Revisa config/config.php.',
                0,
                $e
            );
        }

        return self::$pdo;
    }

    /**
     * Ejecuta una consulta preparada y devuelve la sentencia.
     *
     * @param array<string|int, mixed> $params
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Primera fila del resultado, o null si no hay ninguna.
     *
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Todas las filas del resultado.
     *
     * @param array<string|int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Primer valor de la primera fila (útil para COUNT, SUM, MAX...).
     *
     * @param array<string|int, mixed> $params
     */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * Inserta una fila y devuelve el ID generado.
     *
     * @param array<string, mixed> $data columna => valor
     */
    public static function insert(string $table, array $data): int
    {
        $columns      = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );

        self::query($sql, self::bindKeys($data));

        return (int) self::pdo()->lastInsertId();
    }

    /**
     * Actualiza filas y devuelve cuántas se han visto afectadas.
     *
     * @param array<string, mixed> $data  columna => nuevo valor
     * @param array<string, mixed> $where columna => valor (se unen con AND)
     */
    public static function update(string $table, array $data, array $where): int
    {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = sprintf('`%s` = :set_%s', $column, $column);
        }

        $conditions = [];
        foreach (array_keys($where) as $column) {
            $conditions[] = sprintf('`%s` = :where_%s', $column, $column);
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE %s',
            $table,
            implode(', ', $sets),
            implode(' AND ', $conditions)
        );

        $params = [];
        foreach ($data as $column => $value) {
            $params['set_' . $column] = $value;
        }
        foreach ($where as $column => $value) {
            $params['where_' . $column] = $value;
        }

        return self::query($sql, $params)->rowCount();
    }

    /**
     * Borra filas y devuelve cuántas se han eliminado.
     *
     * @param array<string, mixed> $where
     */
    public static function delete(string $table, array $where): int
    {
        $conditions = [];
        foreach (array_keys($where) as $column) {
            $conditions[] = sprintf('`%s` = :%s', $column, $column);
        }

        $sql = sprintf('DELETE FROM `%s` WHERE %s', $table, implode(' AND ', $conditions));

        return self::query($sql, self::bindKeys($where))->rowCount();
    }

    // -----------------------------------------------------------------
    // Transacciones
    // -----------------------------------------------------------------

    /**
     * Ejecuta una función dentro de una transacción.
     * Si lanza una excepción se hace ROLLBACK y se relanza.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();

            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Prefija las claves con ':' para usarlas como parámetros nombrados.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function bindKeys(array $data): array
    {
        $params = [];
        foreach ($data as $key => $value) {
            $params[(string) $key] = $value;
        }

        return $params;
    }
}
