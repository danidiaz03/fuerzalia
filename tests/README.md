# Tests de Fuerzalia

Suite de tests propia, sin Composer ni PHPUnit: un runner casero
(`tests/run.php`, ~150 líneas) que descubre los archivos `*Test.php` y
ejecuta sus métodos `test*()`.

## Cómo ejecutarlos

```bash
# Todo (unitarios + integración + HTTP)
php tests/run.php
# o, lo mismo con un resumen final más largo:
./tests.sh

# Solo una carpeta o un nombre que contenga esa palabra
php tests/run.php Unit
php tests/run.php Integration
php tests/run.php Strength
```

Código de salida `0` si todo pasa, `1` si algo falla (o si no hay tests
que coincidan con el filtro). En rojo/verde si la terminal admite color.

## Estructura

```
tests/
  run.php              runner (discovery + ejecución + resumen)
  TestCase.php          clase base con las aserciones
  bootstrap.php          arranque para tests que NO tocan la base de datos
  bootstrap-db.php       arranque para tests de integración (crea/trunca la BD de test)
  DbTestCase.php          caso base para tests con BD (trunca antes de cada test)
  Unit/                  calculadoras, validador, cifrado, push, router, helpers...
  Integration/           modelos contra MySQL de verdad
  Http/                  humo HTTP: levanta un servidor real y navega las rutas
```

## Tests unitarios (`tests/Unit`)

No tocan la base de datos: `StrengthCalculator`, `NutritionCalculator`,
`Validator`, `Crypto`, `PushService` (incluye el vector de prueba del
apéndice A del RFC 8291, byte a byte), los helpers (`normalize_text`,
`format_grams`, `plural`, `base_path_uri`...), `Router` y el parser de
JSON de `AIService` (`parsePhotoAnalysis`, `parseLabelAnalysis`,
`parseDietPlanJson`...).

Arrancan con `require_once __DIR__ . '/../bootstrap.php'`, que carga la
app normal (mismas clases, mismo `config/config.php`) pero sin más.

## Tests de integración (`tests/Integration`)

Usan una base de datos **separada** de la de desarrollo, por defecto
`fuerzalia_test`. Se puede cambiar el nombre con la variable de entorno
`FUERZALIA_TEST_DB`:

```bash
FUERZALIA_TEST_DB=otro_nombre php tests/run.php Integration
```

La primera vez que se incluye `tests/bootstrap-db.php` en el proceso:
crea esa base de datos si no existe y carga `database/schema.sql`
entero (empieza de cero gracias a los `DROP TABLE IF EXISTS` del propio
esquema). Antes de **cada** test (`DbTestCase::setUp()`) se truncan
todas las tablas, así que el orden de los tests no importa y ninguno ve
datos de otro. También se resetea la sesión (`$_SESSION`) y la caché en
memoria de `Auth::user()`, porque todos los tests corren en el mismo
proceso PHP.

Necesita el cliente `mysql` en el PATH (lo trae cualquier instalación
de MySQL/MariaDB, incluida la de Homebrew) y una cuenta con permisos
para crear bases de datos — en local, `root` sin contraseña.

Los modelos cubiertos: `User` (alta, hash de contraseña, login),
`Routine` (crear, duplicar con días y ejercicios), `WorkoutSet`
(totales del periodo, récords personales), `MealEntry` (resumen del
día, macros), `UserAiSettings` (guardar/quitar la clave cifrada) y
`Friendship` (solicitud, aceptación, no duplicados).

## Tests de humo HTTP (`tests/Http`)

`RoutesTest.php` levanta su propio `php -S` en un puerto libre (no toca
el servidor de desarrollo que ya tengas arrancado), apuntando a la base
de datos de test mediante `tests/Http/router.php` — un router para el
servidor embebido que fuerza esa base de datos justo después de cargar
`config/bootstrap.php`, sin tocar ningún archivo de la aplicación.

Registra un usuario de verdad por HTTP, recorre **todas** las rutas GET
que declara `public/index.php` (las extrae con una expresión regular
del propio archivo) comprobando que responden 200 o 302 y que el HTML
no lleva avisos de PHP colados (`Warning`, `Fatal error`, `Deprecated`
— con `display_errors` activo en desarrollo, saldrían en mitad de la
página), y comprueba que un POST con token CSRF inválido responde 419.

## Escribir un test nuevo

1. Archivo `NombreTest.php` bajo `Unit/`, `Integration/` o `Http/`, con
   una clase del mismo nombre.
2. Hereda de `TestCase` (sin BD) o `DbTestCase` (con BD).
3. Métodos públicos que empiecen por `test`.
4. Aserciones disponibles: `assertSame`, `assertEquals` (con
   tolerancia, para floats), `assertTrue`/`assertFalse`,
   `assertNull`/`assertNotNull`, `assertContains`/`assertNotContains`,
   `assertMatches` (regex), `assertCount`, `assertGreaterThan`,
   `assertLessThan`, `expectException`.

```php
final class MiCosaTest extends TestCase
{
    public function testHaceLoQueDebe(): void
    {
        $this->assertSame(4, 2 + 2);
    }
}
```
