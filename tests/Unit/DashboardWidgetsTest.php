<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/**
 * experiencia: orden y visibilidad de las tarjetas del inicio, y los
 * ajustes de apariencia. Las dos cosas leen un JSON que puede venir de
 * cualquier manera (antiguo, a medias o directamente basura), así que lo
 * que se prueba sobre todo es que nada de eso rompe la pantalla.
 */
final class DashboardWidgetsTest extends TestCase
{
    public function testSinNadaGuardadoSaleElOrdenPorDefectoCompleto(): void
    {
        $layout = DashboardWidgets::normalize(null);

        $this->assertSame(DashboardWidgets::keys(), $layout['order']);
        $this->assertSame(DashboardWidgets::DEFAULT_HIDDEN, $layout['hidden'], 'Lo que no es del día a día empieza oculto');
        $this->assertNotContains('calorias', $layout['hidden']);
        $this->assertNotContains('entreno', $layout['hidden']);
    }

    public function testUnaConfiguracionGuardadaSinOcultasLasEnsenaTodas(): void
    {
        $layout = DashboardWidgets::normalize('{"order":["agua"],"hidden":[]}');

        $this->assertSame([], $layout['hidden']);
    }

    public function testRespetaElOrdenGuardadoYAnadeLoQueFalteAlFinal(): void
    {
        $layout = DashboardWidgets::normalize(['order' => ['peso', 'calorias']]);

        $this->assertSame('peso', $layout['order'][0]);
        $this->assertSame('calorias', $layout['order'][1]);
        $this->assertCount(count(DashboardWidgets::keys()), $layout['order']);
    }

    public function testTiraLasClavesDesconocidasYLasRepetidas(): void
    {
        $layout = DashboardWidgets::normalize([
            'order'  => ['peso', 'peso', 'inventada', 42, null],
            'hidden' => ['retos', 'otra-inventada'],
        ]);

        $this->assertSame('peso', $layout['order'][0]);
        $this->assertNotContains('inventada', $layout['order']);
        $this->assertSame(['retos'], $layout['hidden']);
    }

    public function testAceptaElJsonTalCualLlegaDeLaBaseDeDatos(): void
    {
        $layout = DashboardWidgets::normalize('{"order":["agua"],"hidden":["logros"]}');

        $this->assertSame('agua', $layout['order'][0]);
        $this->assertSame(['logros'], $layout['hidden']);
    }

    public function testUnJsonCorruptoNoRompeNada(): void
    {
        $layout = DashboardWidgets::normalize('{esto no es json');

        $this->assertSame(DashboardWidgets::keys(), $layout['order']);
    }

    public function testTodasLasTarjetasTienenEtiqueta(): void
    {
        foreach (DashboardWidgets::keys() as $key) {
            $this->assertNotSame($key, DashboardWidgets::label($key));
        }
    }

    // -----------------------------------------------------------------
    // Apariencia
    // -----------------------------------------------------------------

    public function testAparienciaPorDefectoEsNaranjaYNormal(): void
    {
        $settings = AppearanceService::normalize(null);

        $this->assertSame('naranja', $settings['accent']);
        $this->assertSame('normal', $settings['font_size']);
        $this->assertFalse($settings['contrast']);
        $this->assertSame('', AppearanceService::htmlAttributes($settings));
    }

    public function testUnAcentoDesconocidoCaeAlDeSerie(): void
    {
        $settings = AppearanceService::normalize(['accent' => 'fucsia', 'font_size' => 'enorme']);

        $this->assertSame('naranja', $settings['accent']);
        $this->assertSame('normal', $settings['font_size']);
    }

    public function testLosAtributosSoloSalenCuandoSeApartanDeLoNormal(): void
    {
        $settings = AppearanceService::normalize([
            'accent'    => 'verde',
            'font_size' => 'grande',
            'contrast'  => true,
        ]);

        $atributos = AppearanceService::htmlAttributes($settings);

        $this->assertContains('data-accent="verde"', $atributos);
        $this->assertContains('data-font-size="grande"', $atributos);
        $this->assertContains('data-contrast="alto"', $atributos);
    }

    public function testElColorDeLaBarraSigueAlAcento(): void
    {
        $this->assertSame(
            AppearanceService::ACCENTS['azul']['swatch'],
            AppearanceService::themeColor(AppearanceService::normalize(['accent' => 'azul']))
        );
    }
}
