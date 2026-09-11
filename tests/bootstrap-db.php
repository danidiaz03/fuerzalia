<?php
/**
 * Fuerzalia - Arranque para tests de integración (tocan MySQL de verdad).
 *
 * Usa una base de datos SEPARADA de la de desarrollo para no pisar tus
 * datos: por defecto "fuerzalia_test". Puedes cambiar el nombre con la
 * variable de entorno FUERZALIA_TEST_DB, por ejemplo si tu CI ya trae una
 * base de datos con otro nombre:
 *
 *   FUERZALIA_TEST_DB=otro_nombre php tests/run.php Integration
 *
 * La primera vez que se incluye este archivo en el proceso:
 *   1. Crea la base de datos de test si no existe.
 *   2. Carga database/schema.sql entero (los DROP TABLE IF EXISTS del
 *      propio esquema garantizan que se parte de cero).
 *
 * Antes de cada test (ver DbTestCase::setUp) se truncan todas las tablas,
 * así que cada test empieza con la base de datos vacía sin tener que
 * recrear el esquema entero cada vez.
 *
 * Requiere el cliente "mysql" en el PATH (lo trae cualquier instalación
 * de MySQL/MariaDB, incluida la de Homebrew que usa este proyecto).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once __DIR__ . '/TestCase.php';

// A partir de aquí, toda la app (incluida Database::pdo(), que es un
// singleton perezoso) usa esta base de datos en vez de la de desarrollo.
$GLOBALS['fuerzalia_config']['db']['name'] = getenv('FUERZALIA_TEST_DB') ?: 'fuerzalia_test';

/**
 * Ejecuta SQL con el cliente "mysql" (admite varias sentencias separadas
 * por ";", cosa que PDO::exec() no garantiza). Se usa solo para crear la
 * base de datos y cargar el esquema; el resto de la suite habla con
 * Database/PDO como el resto de la aplicación.
 */
function fuerzalia_test_run_mysql_cli(string $sql, ?string $database = null): void
{
    $cfg = $GLOBALS['fuerzalia_config']['db'];

    $command = sprintf(
        'mysql --default-character-set=%s -h %s -P %d -u %s %s',
        escapeshellarg((string) $cfg['charset']),
        escapeshellarg((string) $cfg['host']),
        (int) $cfg['port'],
        escapeshellarg((string) $cfg['user']),
        $database !== null ? escapeshellarg($database) : ''
    );

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];

    // Solo valores escalares: $_SERVER trae claves como "argv" (un array),
    // y proc_open() no admite eso en el entorno del proceso hijo.
    $env = array_filter($_ENV + $_SERVER, static fn (mixed $v): bool => is_scalar($v));

    if (($cfg['pass'] ?? '') !== '') {
        $env['MYSQL_PWD'] = (string) $cfg['pass'];
    }

    $process = proc_open($command, $descriptors, $pipes, null, $env);

    if (!is_resource($process)) {
        throw new RuntimeException('No se pudo lanzar el cliente "mysql". ¿Está instalado y en el PATH?');
    }

    fwrite($pipes[0], $sql);
    fclose($pipes[0]);

    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        throw new RuntimeException(
            "El cliente mysql terminó con código {$exitCode}.\n" . trim($errors . "\n" . $output)
        );
    }
}

/**
 * Crea la base de datos de test (si hace falta) y carga el esquema entero.
 * Se ejecuta una sola vez por proceso (ver la comprobación estática de
 * fuerzalia_test_bootstrap_database()).
 */
function fuerzalia_test_setup_schema(): void
{
    $cfg = $GLOBALS['fuerzalia_config']['db'];
    $dbName = (string) $cfg['name'];

    fuerzalia_test_run_mysql_cli(
        sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            str_replace('`', '', $dbName)
        )
    );

    $schemaFile = DATABASE_PATH . '/schema.sql';
    $schema     = file_get_contents($schemaFile);

    if ($schema === false) {
        throw new RuntimeException("No se pudo leer {$schemaFile}.");
    }

    fuerzalia_test_run_mysql_cli($schema, $dbName);
}

/**
 * Vacía TODAS las tablas de la base de datos de test, respetando las
 * claves foráneas (se desactivan mientras dura el TRUNCATE). Se llama
 * antes de cada test de integración para que ninguno vea datos de otro.
 */
function fuerzalia_test_truncate_all(): void
{
    $dbName = (string) $GLOBALS['fuerzalia_config']['db']['name'];

    $tables = Database::fetchAll(
        'SELECT table_name AS name FROM information_schema.tables WHERE table_schema = ? AND table_type = "BASE TABLE"',
        [$dbName]
    );

    Database::query('SET FOREIGN_KEY_CHECKS = 0');

    foreach ($tables as $table) {
        Database::query('TRUNCATE TABLE `' . $table['name'] . '`');
    }

    Database::query('SET FOREIGN_KEY_CHECKS = 1');
}

/** Arranca el esquema una única vez por proceso, aunque se incluyan varios archivos de test. */
function fuerzalia_test_bootstrap_database(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    fuerzalia_test_setup_schema();
    $done = true;
}

fuerzalia_test_bootstrap_database();
