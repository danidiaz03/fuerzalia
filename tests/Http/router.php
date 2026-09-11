<?php
/**
 * Fuerzalia - Router para el servidor `php -S` que arranca RoutesTest.
 *
 * Solo lo usan los tests de humo HTTP: arranca el front controller de
 * siempre (public/index.php) pero forzando antes la base de datos de
 * test, sin tocar config/config.php ni ningún archivo de la aplicación.
 *
 * El servidor embebido de PHP ejecuta este router para CADA petición; si
 * no devuelve false, se da la petición por atendida (no intenta servir
 * ningún archivo estático).
 */

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

// Arranca la app exactamente igual que public/index.php (mismo require,
// misma ruta absoluta: PHP no la vuelve a ejecutar una segunda vez).
require_once $projectRoot . '/config/bootstrap.php';

// A partir de aquí, cualquier consulta habla con la base de datos de test.
$GLOBALS['fuerzalia_config']['db']['name'] = getenv('FUERZALIA_TEST_DB') ?: 'fuerzalia_test';

require $projectRoot . '/public/index.php';
