<?php
/**
 * Tests de PdfWriter: el generador de PDF en PHP puro del informe
 * mensual. Comprueba lo mínimo que hace a un archivo "un PDF válido":
 * cabecera %PDF, un %%EOF al final, tantos objetos /Page como páginas
 * pedidas, y una tabla xref con tantas entradas como objetos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class PdfWriterTest extends TestCase
{
    public function testUnDocumentoVacioEmpiezaConUnaCabeceraPdf14(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();

        $bytes = $pdf->output();

        $this->assertSame('%PDF-1.4', substr($bytes, 0, 8));
    }

    public function testElArchivoTerminaEnEof(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();
        $pdf->text(50, 50, 'Hola');

        $bytes = $pdf->output();

        $this->assertSame('%%EOF', substr($bytes, -5));
    }

    public function testPageCountCoincideConLasPaginasAnadidas(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();
        $pdf->addPage();
        $pdf->addPage();

        $this->assertSame(3, $pdf->pageCount());

        $bytes = $pdf->output();
        $this->assertSame(3, preg_match_all('/\/Type\s*\/Page\b(?!s)/', $bytes));
    }

    public function testSinNingunaPaginaSeCreaUnaAlGenerarElDocumento(): void
    {
        $pdf = new PdfWriter();

        $bytes = $pdf->output();

        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b(?!s)/', $bytes));
    }

    public function testLaTablaXrefTieneUnaEntradaPorCadaObjeto(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();
        $pdf->text(10, 10, 'Una línea');
        $pdf->line(0, 0, 100, 100);
        $pdf->rect(0, 0, 50, 20, [232, 89, 12]);

        $bytes = $pdf->output();

        // "xref\n0 N\n" declara N entradas (incluida la de cabecera "f").
        preg_match('/xref\n0 (\d+)\n/', $bytes, $header);
        $this->assertNotNull($header[1] ?? null, 'El documento debe traer una sección xref con su recuento.');

        $declared = (int) $header[1];

        // Cada entrada ocupa una línea completa de 20 bytes: 10 dígitos
        // de offset, 5 de generación y la letra n/f, en modo multilínea.
        $actual = preg_match_all('/^\d{10} \d{5} [nf] $/m', $bytes);

        $this->assertSame($declared, $actual, 'El número de entradas de la xref debe coincidir con lo declarado.');
    }

    public function testStartxrefApuntaAUnaPosicionQueEmpiezaPorXref(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();
        $pdf->text(10, 10, 'Contenido');

        $bytes = $pdf->output();

        preg_match('/startxref\n(\d+)\n/', $bytes, $m);
        $this->assertNotNull($m[1] ?? null);

        $offset = (int) $m[1];
        $this->assertSame('xref', substr($bytes, $offset, 4));
    }

    public function testElTextoConTildesYEneSeEscapaSinRomperElFlujoPdf(): void
    {
        $pdf = new PdfWriter();
        $pdf->addPage();
        $pdf->text(10, 10, 'Añadió (paréntesis) y una barra \\ al texto: áéíóúñ');

        $bytes = $pdf->output();

        // El documento sigue siendo válido: header y EOF intactos.
        $this->assertSame('%PDF-1.4', substr($bytes, 0, 8));
        $this->assertSame('%%EOF', substr($bytes, -5));

        $stream = $this->extractStreamText($bytes);

        // Los paréntesis y la barra invertida del texto deben ir escapados
        // (si no, romperían la sintaxis "(...)" de la cadena PDF).
        $this->assertContains('\\(par' . "\xE9" . 'ntesis\\)', $stream);
        $this->assertContains('\\\\', $stream);
    }

    /** Extrae el primer stream de contenido (entre 'stream' y 'endstream'), tal cual, en bytes. */
    private function extractStreamText(string $bytes): string
    {
        $start = strpos($bytes, "stream\n");
        $end   = strpos($bytes, 'endstream');

        if ($start === false || $end === false) {
            return '';
        }

        return substr($bytes, $start + 7, $end - ($start + 7));
    }
}
