<?php
/**
 * Fuerzalia - Copia de seguridad diaria de la base de datos.
 *
 * Vuelca cada tabla en PHP puro (SHOW CREATE TABLE + SELECT * -> INSERT),
 * sin depender de mysqldump (en hosting compartido no siempre está
 * disponible, o el usuario de la base de datos no tiene permiso para
 * lanzar procesos). El volcado se comprime al vuelo con la extensión zlib
 * (de serie en cualquier PHP) y se guarda en storage/backups/, FUERA de
 * /public y con su propio .htaccess: nadie puede descargarlo con una URL
 * directa, solo desde /admin (que exige ser administrador).
 *
 * Se lee tabla a tabla con un cursor (fetch() en el propio PDOStatement,
 * sin fetchAll()) para no cargar en memoria una tabla entera de golpe.
 *
 * Retención: 7 días. Lo llama database/cron/copia-seguridad.php a través
 * de la cola de trabajos (JobQueue), una vez al día.
 */

declare(strict_types=1);

final class BackupService
{
    /** Días que se conservan las copias antes de borrarse solas. */
    public const RETENTION_DAYS = 7;

    /** Filas por INSERT, para no generar una sola sentencia gigantesca. */
    private const BATCH_SIZE = 200;

    public static function directory(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    /**
     * Genera la copia de seguridad y la deja comprimida en storage/backups/.
     *
     * @return array{file: string, path: string, size: int, tables: int}
     */
    public static function run(): array
    {
        if (!extension_loaded('zlib')) {
            throw new RuntimeException('Este servidor no tiene la extensión zlib de PHP: no se puede comprimir la copia.');
        }

        self::ensureDirectory();

        $filename = 'fuerzalia-backup-' . date('Y-m-d-His') . '.sql.gz';
        $path     = self::directory() . '/' . $filename;

        $gz = gzopen($path, 'wb9');

        if ($gz === false) {
            throw new RuntimeException('No se pudo crear el archivo de copia de seguridad.');
        }

        try {
            gzwrite($gz, "-- Fuerzalia - copia de seguridad generada el " . date('c') . "\n");
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tables = Database::fetchAll('SHOW TABLES');
            $count  = 0;

            foreach ($tables as $row) {
                $table = (string) array_values($row)[0];

                // Nunca falta, pero por seguridad: solo nombres de tabla "normales".
                if (preg_match('/^[A-Za-z0-9_]+$/', $table) !== 1) {
                    continue;
                }

                self::dumpTable($gz, $table);
                $count++;
            }

            gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            gzclose($gz);
        }

        self::pruneOld();

        Logger::info('Copia de seguridad generada', ['archivo' => $filename, 'tablas' => $count ?? 0, 'bytes' => filesize($path) ?: 0]);

        return [
            'file'   => $filename,
            'path'   => $path,
            'size'   => filesize($path) ?: 0,
            'tables' => $count ?? 0,
        ];
    }

    /** @param resource $gz */
    private static function dumpTable($gz, string $table): void
    {
        $createRow = Database::fetch('SHOW CREATE TABLE `' . $table . '`');
        $createSql = (string) ($createRow['Create Table'] ?? $createRow['Create View'] ?? '');

        gzwrite($gz, "-- Tabla `{$table}`\nDROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

        $pdo   = Database::pdo();
        $stmt  = Database::query('SELECT * FROM `' . $table . '`');
        $batch = [];

        while (($row = $stmt->fetch()) !== false) {
            $values = [];

            foreach ($row as $value) {
                $values[] = self::quote($pdo, $value);
            }

            $batch[] = '(' . implode(',', $values) . ')';

            if (count($batch) >= self::BATCH_SIZE) {
                gzwrite($gz, 'INSERT INTO `' . $table . '` VALUES ' . implode(',', $batch) . ";\n");
                $batch = [];
            }
        }

        if ($batch !== []) {
            gzwrite($gz, 'INSERT INTO `' . $table . '` VALUES ' . implode(',', $batch) . ";\n");
        }

        gzwrite($gz, "\n");
    }

    private static function quote(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    /**
     * Copias disponibles, la más reciente primero. Se listan en /admin.
     *
     * @return array<int, array{name:string, size:int, created_at:string}>
     */
    public static function list(): array
    {
        $files = glob(self::directory() . '/*.sql.gz') ?: [];
        rsort($files, SORT_STRING);

        $out = [];

        foreach ($files as $file) {
            $out[] = [
                'name'       => basename($file),
                'size'       => filesize($file) ?: 0,
                'created_at' => date('Y-m-d H:i:s', filemtime($file) ?: time()),
            ];
        }

        return $out;
    }

    /** Ruta absoluta de una copia, o null si el nombre no es válido o no existe. */
    public static function path(string $filename): ?string
    {
        if (preg_match('/^fuerzalia-backup-[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{6}\.sql\.gz$/', $filename) !== 1) {
            return null;
        }

        $path = self::directory() . '/' . $filename;

        return is_file($path) ? $path : null;
    }

    /** Borra las copias más antiguas que la retención. Devuelve cuántas ha borrado. */
    public static function pruneOld(): int
    {
        $cutoff  = time() - self::RETENTION_DAYS * 86400;
        $removed = 0;

        foreach (glob(self::directory() . '/*.sql.gz') ?: [] as $file) {
            $mtime = filemtime($file);

            if ($mtime !== false && $mtime < $cutoff) {
                @unlink($file);
                $removed++;
            }
        }

        return $removed;
    }

    /** Descomprime una copia y devuelve el SQL en texto (para restaurar o inspeccionar). */
    public static function readSql(string $path): string
    {
        $handle = gzopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('No se pudo leer la copia de seguridad.');
        }

        $sql = '';

        while (!gzeof($handle)) {
            $sql .= gzread($handle, 1024 * 1024);
        }

        gzclose($handle);

        return $sql;
    }

    private static function ensureDirectory(): void
    {
        if (!is_dir(self::directory())) {
            @mkdir(self::directory(), 0755, true);
        }
    }
}
