<?php
/**
 * Tests del Router. Se usan closures como handler (Router admite
 * callables) para no depender de ningún controlador real ni de la
 * base de datos: currentPath()/dispatch() son lógica pura de
 * coincidencia de rutas.
 *
 * Se fuerza siempre $_GET['r'] para que currentPath() no dependa de
 * base_path_uri() (que memoriza su resultado la primera vez que se
 * llama en el proceso): así el test es estable sin importar qué otro
 * test se haya ejecutado antes.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class RouterTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    private function dispatchTo(Router $router, string $path, string $method = 'GET'): string
    {
        $_GET['r'] = $path;
        $_SERVER['REQUEST_METHOD'] = $method;

        ob_start();
        $router->dispatch();

        return (string) ob_get_clean();
    }

    public function testCoincideConUnaRutaSinParametros(): void
    {
        $router = new Router();
        $router->get('/gym/rutinas', static function (): void {
            echo 'lista de rutinas';
        });

        $this->assertSame('lista de rutinas', $this->dispatchTo($router, '/gym/rutinas'));
    }

    public function testCoincideConParametrosDinamicosEnElOrdenCorrecto(): void
    {
        $router = new Router();
        $router->get('/gym/rutinas/{id}/dias/{diaId}', static function (string $id, string $diaId): void {
            echo "rutina={$id} dia={$diaId}";
        });

        $this->assertSame('rutina=7 dia=3', $this->dispatchTo($router, '/gym/rutinas/7/dias/3'));
    }

    public function testDistingueGetDePost(): void
    {
        $router = new Router();
        $router->get('/perfil', static function (): void {
            echo 'ver';
        });
        $router->post('/perfil', static function (): void {
            echo 'guardar';
        });

        $this->assertSame('ver', $this->dispatchTo($router, '/perfil', 'GET'));
        $this->assertSame('guardar', $this->dispatchTo($router, '/perfil', 'POST'));
    }

    public function testAnyRegistraGetYPost(): void
    {
        $router = new Router();
        $router->any('/formulario', static function (): void {
            echo 'ok';
        });

        $this->assertSame('ok', $this->dispatchTo($router, '/formulario', 'GET'));
        $this->assertSame('ok', $this->dispatchTo($router, '/formulario', 'POST'));
    }

    public function testRutaNoRegistradaDevuelve404(): void
    {
        $router = new Router();
        $router->get('/gym', static function (): void {
            echo 'gym';
        });

        // Sin vista de error montada (VIEWS_PATH real sí existe en este
        // proyecto), así que se comprueba por el código HTTP.
        $this->dispatchTo($router, '/esto-no-existe');

        $this->assertSame(404, http_response_code());
    }

    public function testNormalizaBarrasSobrantes(): void
    {
        $router = new Router();
        $router->get('/gym/rutinas', static function (): void {
            echo 'ok';
        });

        $this->assertSame('ok', $this->dispatchTo($router, '/gym/rutinas/'));
        $this->assertSame('ok', $this->dispatchTo($router, 'gym/rutinas'));
    }

    public function testRaizSeNormalizaComoUnaSolaBarra(): void
    {
        $router = new Router();
        $router->get('/', static function (): void {
            echo 'inicio';
        });

        $this->assertSame('inicio', $this->dispatchTo($router, ''));
        $this->assertSame('inicio', $this->dispatchTo($router, '/'));
    }

    public function testHandlerMalFormadoLanzaExcepcion(): void
    {
        $router = new Router();
        $router->get('/roto', 'SinArroba');

        $this->expectException(InvalidArgumentException::class, function () use ($router): void {
            $this->dispatchTo($router, '/roto');
        });
    }

    public function testControladorInexistenteLanzaExcepcion(): void
    {
        $router = new Router();
        $router->get('/roto', 'ControladorQueNoExiste@accion');

        $this->expectException(RuntimeException::class, function () use ($router): void {
            $this->dispatchTo($router, '/roto');
        }, 'No existe el controlador');
    }
}
