<?php
/**
 * Fuerzalia - Runner de tests propio, sin Composer ni PHPUnit.
 *
 * Descubre archivos tests/**\/*Test.php, instancia la clase que llevan
 * dentro (mismo nombre que el archivo) y ejecuta sus métodos test*().
 *
 * Uso:
 *   php tests/run.php                 ejecuta todo
 *   php tests/run.php Strength        solo las clases o rutas que contengan "Strength"
 *   php tests/run.php Unit            solo la carpeta tests/Unit
 *
 * Código de salida: 0 si todo pasa, 1 si algo falla o no hay tests.
 */

declare(strict_types=1);

// base_path_uri() memoriza la base con el primer url(): que sea la de una
// petición web en la raíz y no la de "php tests/run.php".
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';

require_once __DIR__ . '/TestCase.php';

// Todo el runner escribe dentro de este búfer de salida y no se envía al
// terminal hasta el final (finish(), más abajo). Así, cuando un test
// ejercita código que llama a http_response_code() o header() (por
// ejemplo, el 404 del Router), PHP no lo rechaza con "headers already
// sent": nada se ha enviado de verdad todavía.
ob_start();

/** Vuelca el búfer de salida acumulado y termina con el código dado. */
function finish(int $code): never
{
    ob_end_flush();
    exit($code);
}

$filter    = $argv[1] ?? null;
$testsRoot = __DIR__;

$colors = getenv('NO_COLOR') === false && function_exists('stream_isatty') && stream_isatty(STDOUT);

/** Envuelve un texto en un color ANSI, si la salida los admite. */
function paint(string $text, string $code, bool $enabled): string
{
    return $enabled ? "\033[{$code}m{$text}\033[0m" : $text;
}

/**
 * Busca recursivamente archivos que acaben en Test.php.
 *
 * @return string[]
 */
function discoverTestFiles(string $dir): array
{
    $found = [];

    $items = scandir($dir);
    if ($items === false) {
        return $found;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . '/' . $item;

        if (is_dir($path)) {
            $found = array_merge($found, discoverTestFiles($path));
            continue;
        }

        if (str_ends_with($item, 'Test.php')) {
            $found[] = $path;
        }
    }

    return $found;
}

$files = discoverTestFiles($testsRoot);
sort($files);

if ($filter !== null && $filter !== '') {
    $files = array_values(array_filter($files, static fn (string $f): bool => stripos($f, $filter) !== false));
}

if ($files === []) {
    echo paint('No se ha encontrado ningún test' . ($filter !== null ? " que coincida con \"{$filter}\"" : '') . ".\n", '33', $colors);
    finish(1);
}

$totalTests   = 0;
$totalAsserts = 0; // Informativo: nº de tests, no de aserciones individuales.
$failures     = []; // ['clase::metodo', mensaje, archivo]
$errors       = [];
$startedAt    = microtime(true);

foreach ($files as $file) {
    $before = get_declared_classes();
    require_once $file;
    $after = array_diff(get_declared_classes(), $before);

    // Normalmente el require solo declara una clase; si declarase varias
    // (herencia entre archivos de test), nos quedamos con la que hereda
    // de TestCase para no ejecutar clases base por accidente.
    $className = null;
    foreach ($after as $candidate) {
        if (is_subclass_of($candidate, 'TestCase')) {
            $className = $candidate;
            break;
        }
    }

    if ($className === null) {
        // Puede que la clase ya estuviera declarada (dos archivos con el
        // mismo require de una base común). Se intenta por convención:
        // el nombre de archivo es el de la clase.
        $guess = basename($file, '.php');
        if (class_exists($guess) && is_subclass_of($guess, 'TestCase')) {
            $className = $guess;
        }
    }

    if ($className === null) {
        echo paint("[AVISO] {$file} no declara ninguna clase que herede de TestCase.\n", '33', $colors);
        continue;
    }

    $methods = get_class_methods($className);
    $testMethods = array_values(array_filter($methods, static fn (string $m): bool => str_starts_with($m, 'test')));

    if ($testMethods === []) {
        continue;
    }

    $relative = str_replace($testsRoot . '/', '', $file);
    echo "\n" . paint($relative, '1;36', $colors) . "\n";

    foreach ($testMethods as $method) {
        $totalTests++;
        $label = "{$className}::{$method}";

        try {
            /** @var TestCase $instance */
            $instance = new $className();
            $instance->setUp();

            try {
                $instance->{$method}();
            } finally {
                $instance->tearDown();
            }

            echo '  ' . paint('✓', '32', $colors) . " {$method}\n";
        } catch (AssertionFailedError $e) {
            $failures[] = [$label, $e->getMessage(), $file];
            echo '  ' . paint('✗', '31', $colors) . " {$method}\n";
            echo '    ' . paint($e->getMessage(), '31', $colors) . "\n";
        } catch (Throwable $e) {
            $errors[] = [$label, $e->getMessage() . ' (' . get_class($e) . ')', $file];
            echo '  ' . paint('!', '35', $colors) . " {$method}\n";
            echo '    ' . paint(get_class($e) . ': ' . $e->getMessage(), '35', $colors) . "\n";
            if ($e->getFile() !== '') {
                echo '    ' . paint('en ' . $e->getFile() . ':' . $e->getLine(), '90', $colors) . "\n";
            }
        }
    }
}

$elapsed  = round(microtime(true) - $startedAt, 2);
$failed   = count($failures) + count($errors);
$passed   = $totalTests - $failed;

echo "\n" . str_repeat('-', 60) . "\n";
echo sprintf(
    "%s: %d ejecutados, %s, %s (%s s)\n",
    'Resumen',
    $totalTests,
    paint("{$passed} correctos", '32', $colors),
    $failed > 0 ? paint("{$failed} fallidos", '31', $colors) : paint('0 fallidos', '32', $colors),
    $elapsed
);

if ($failures !== [] || $errors !== []) {
    echo "\n" . paint('Detalle de los fallos:', '1;31', $colors) . "\n";
    foreach (array_merge($failures, $errors) as [$label, $message, $file]) {
        echo "  - {$label}\n    {$message}\n";
    }
    echo "\n";
    finish(1);
}

echo "\n" . paint('Todo correcto.', '1;32', $colors) . "\n";
finish(0);
