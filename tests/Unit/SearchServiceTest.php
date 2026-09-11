<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/**
 * experiencia: búsqueda de pantallas del buscador global.
 *
 * Es la parte que no toca la base de datos, así que se puede probar
 * entera aquí: que encuentra por título, por sinónimo, que respeta el
 * máximo por grupo y que no devuelve ruido.
 */
final class SearchServiceTest extends TestCase
{
    public function testEncuentraPorTituloExacto(): void
    {
        $resultados = SearchService::searchScreens('Rutinas');

        $this->assertGreaterThan(0, count($resultados));
        $this->assertSame('Rutinas', $resultados[0]['title']);
        $this->assertSame('/gym/rutinas', $resultados[0]['url']);
    }

    public function testEncuentraPorSinonimoBascula(): void
    {
        $urls = array_column(SearchService::searchScreens('báscula'), 'url');

        $this->assertContains('/gym/peso', $urls);
    }

    public function testSinonimoSinTildeTambienVale(): void
    {
        $urls = array_column(SearchService::searchScreens('bascula'), 'url');

        $this->assertContains('/gym/peso', $urls);
    }

    public function testPesoEncuentraLaPantallaDePesoCorporal(): void
    {
        $urls = array_column(SearchService::searchScreens('peso'), 'url');

        $this->assertContains('/gym/peso', $urls);
    }

    public function testElTituloQueEmpiezaPorLoBuscadoVaAntesQueElSinonimo(): void
    {
        $resultados = SearchService::searchScreens('amigos');

        $this->assertSame('Amigos', $resultados[0]['title']);
    }

    public function testBusquedaDemasiadoCortaNoDevuelveNada(): void
    {
        $this->assertSame([], SearchService::searchScreens('a'));
        $this->assertSame([], SearchService::searchScreens(''));
        $this->assertSame([], SearchService::searchScreens('   '));
    }

    public function testNoDevuelveMasDeSeisResultadosPorGrupo(): void
    {
        // "a" no vale (muy corta), pero "de" aparece en medio catálogo.
        $resultados = SearchService::searchScreens('de');

        $this->assertLessThan(SearchService::PER_GROUP + 1, count($resultados));
    }

    public function testRespetaUnLimiteMasPequeno(): void
    {
        $this->assertCount(2, SearchService::searchScreens('de', 2));
    }

    public function testNoInventaResultados(): void
    {
        $this->assertSame([], SearchService::searchScreens('zzzzquenoexiste'));
    }

    public function testTodasLasPantallasDelIndiceSonRutasInternas(): void
    {
        foreach (SearchService::screens() as $pantalla) {
            $this->assertTrue(
                str_starts_with($pantalla['url'], '/'),
                'La ruta de «' . $pantalla['title'] . '» debería empezar por /'
            );
            $this->assertTrue($pantalla['title'] !== '');
            $this->assertTrue($pantalla['section'] !== '');
        }
    }

    public function testLosSinonimosEstanNormalizados(): void
    {
        // Si a alguien se le cuela una tilde o una mayúscula en 'words',
        // ese sinónimo nunca casaría: normalize_text() los deja limpios.
        foreach (SearchService::screens() as $pantalla) {
            $this->assertSame(
                normalize_text($pantalla['words']),
                $pantalla['words'],
                'Los sinónimos de «' . $pantalla['title'] . '» deben ir en minúsculas y sin tildes'
            );
        }
    }

    public function testBuscaMacrosYLlevaAlPerfil(): void
    {
        $urls = array_column(SearchService::searchScreens('macros'), 'url');

        $this->assertContains('/perfil#macros', $urls);
    }

    public function testBuscaAcentoYLlevaAApariencia(): void
    {
        $urls = array_column(SearchService::searchScreens('acento'), 'url');

        $this->assertContains('/perfil#apariencia', $urls);
    }
}
