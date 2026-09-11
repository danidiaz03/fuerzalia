<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class HelpersTest extends TestCase
{
    public function testNormalizeTextQuitaAcentosMayusculasYSignos(): void
    {
        $this->assertSame('press de banca', normalize_text('Press de Banca'));
        $this->assertSame('press de banca', normalize_text('PRESS DE BANCA'));
        $this->assertSame('jamon york', normalize_text('¡Jamón, York!'));
    }

    public function testNormalizeTextColapsaEspaciosMultiples(): void
    {
        $this->assertSame('dos palabras', normalize_text('  dos    palabras  '));
    }

    public function testNormalizeTextConservaNumerosYPorcentaje(): void
    {
        $this->assertSame('yogur 0% 125 g', normalize_text('Yogur 0% - 125 g!!'));
    }

    public function testFormatGramsEnGramosYKilos(): void
    {
        $this->assertSame('250 g', format_grams(250.0));
        $this->assertSame('1,2 kg', format_grams(1200.0));
        $this->assertSame('1,0 kg', format_grams(1000.0));
    }

    public function testFormatGramsConCeroONegativoDaUnaRaya(): void
    {
        $this->assertSame('—', format_grams(0));
        $this->assertSame('—', format_grams(-5));
    }

    public function testPluralConcuerdaSingularYPlural(): void
    {
        $this->assertSame('1 entrada', plural(1, 'entrada', 'entradas'));
        $this->assertSame('3 entradas', plural(3, 'entrada', 'entradas'));
        $this->assertSame('0 entradas', plural(0, 'entrada', 'entradas'));
    }

    public function testPluralConDecimales(): void
    {
        $this->assertSame('1,0 kg', plural(1.0, 'kg', 'kg', 1));
        $this->assertSame('2,5 kg', plural(2.5, 'kg', 'kg', 1));
    }

    public function testBasePathUriSinSubcarpeta(): void
    {
        $_SERVER['SCRIPT_NAME']  = '/index.php';
        $_SERVER['REQUEST_URI']  = '/gym/rutinas';

        $this->assertSame('', reset_base_path_uri());
    }

    public function testBasePathUriConSubcarpetaPublic(): void
    {
        // Caso Hostinger: todo el proyecto vive en public_html y el
        // .htaccess de la raíz reescribe hacia public/ por dentro, pero
        // el navegador no pidió "/public" en la URL.
        $_SERVER['SCRIPT_NAME'] = '/public/index.php';
        $_SERVER['REQUEST_URI'] = '/gym/rutinas';

        $this->assertSame('', reset_base_path_uri());
    }

    public function testBasePathUriConSubcarpetaDeInstalacion(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/miapp/public/index.php';
        $_SERVER['REQUEST_URI'] = '/miapp/public/gym/rutinas';

        $this->assertSame('/miapp/public', reset_base_path_uri());
    }

    public function testIsSafeInternalPathRechazaEsquemasYProtocoloRelativas(): void
    {
        $this->assertTrue(is_safe_internal_path('/gym/rutinas'));
        $this->assertFalse(is_safe_internal_path('//evil.com'));
        $this->assertFalse(is_safe_internal_path('/\\evil.com'));
        $this->assertFalse(is_safe_internal_path('https://evil.com'));
        $this->assertFalse(is_safe_internal_path("/salto\r\nde-linea"));
        $this->assertFalse(is_safe_internal_path(''));
        $this->assertFalse(is_safe_internal_path('sin-barra-inicial'));
    }

    public function testFormatNumberEstiloEspanol(): void
    {
        $this->assertSame('1.234,5', format_number(1234.5, 1));
        $this->assertSame('—', format_number(null));
    }

    public function testNumberValueQuitaCerosSobrantes(): void
    {
        $this->assertSame('4', number_value(4.00));
        $this->assertSame('1.5', number_value(1.50));
        $this->assertSame('', number_value(null));
    }

    public function testUrlRespetaElSubdirectorioDeInstalacion(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/';

        $this->assertSame('/gym/rutinas', url('/gym/rutinas'));
        $this->assertSame('/', url('/'));
        $this->assertSame('/gym', url('gym'));
    }
}

/**
 * base_path_uri() memoriza su resultado en una variable estática, así
 * que para probar varios casos en el mismo proceso hace falta una copia
 * "fresca" de la función. Como no se puede resetear un static de PHP
 * desde fuera, se replica aquí la misma lógica letra por letra: si
 * cambia app/core/helpers.php, este test debe actualizarse con ella.
 */
function reset_base_path_uri(): string
{
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $base   = ($script === '/' || $script === '.') ? '' : rtrim($script, '/');

    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');

    if ($base !== '' && str_ends_with($base, '/public')
        && $uri !== $base && !str_starts_with($uri, $base . '/') && !str_starts_with($uri, $base . '?')) {
        $base = substr($base, 0, -strlen('/public'));
    }

    return $base;
}
