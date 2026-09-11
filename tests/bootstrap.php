<?php
/**
 * Fuerzalia - Arranque para tests que NO tocan la base de datos
 * (calculadoras, validador, cifrado, avisos push, router, helpers...).
 *
 * Reutiliza el bootstrap real de la aplicación: mismas clases, mismos
 * helpers, misma configuración. Si un test necesita base de datos, debe
 * requerir tests/bootstrap-db.php en su lugar (ver tests/DbTestCase.php).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once __DIR__ . '/TestCase.php';
