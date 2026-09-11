<?php
/**
 * Fuerzalia - Generador de PDF en PHP puro, sin librerías ni Composer.
 *
 * Implementa el subconjunto mínimo de PDF 1.4 que hace falta para un
 * informe de una página con texto, líneas y rectángulos de color
 * (barras): objetos indirectos, un árbol de páginas, las dos fuentes
 * estándar (Helvetica y Helvetica-Bold, sin incrustar: cualquier lector
 * las trae de serie) y una tabla xref clásica al final del archivo.
 *
 * Las coordenadas que recibe cada método son "de pantalla": (0,0) arriba
 * a la izquierda, con la Y creciendo hacia abajo, igual que
 * ShareCardService con GD. Por dentro se convierten al sistema de PDF
 * (Y creciendo hacia arriba) para no tener que pensar al revés al llamar.
 */

declare(strict_types=1);

final class PdfWriter
{
    /** A4 en puntos (1/72 de pulgada). */
    public const PAGE_WIDTH  = 595.28;
    public const PAGE_HEIGHT = 841.89;

    /** @var array<int, string> contenido (operadores) de cada página */
    private array $pages = [];

    private int $current = -1;

    /** Empieza una página nueva. Hace falta llamarla antes de dibujar nada. */
    public function addPage(): self
    {
        $this->pages[] = '';
        $this->current++;

        return $this;
    }

    /** Cuántas páginas lleva el documento hasta ahora. */
    public function pageCount(): int
    {
        return count($this->pages);
    }

    /**
     * Escribe una línea de texto con una fuente estándar.
     *
     * @param array{0:int,1:int,2:int} $color RGB 0-255
     */
    public function text(float $x, float $y, string $text, float $size = 10, array $color = [0, 0, 0], bool $bold = false): self
    {
        $font = $bold ? 'F2' : 'F1';
        [$r, $g, $b] = self::colorFractions($color);
        $py = self::PAGE_HEIGHT - $y;

        $this->append(sprintf(
            'BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET',
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $py,
            self::escape($text)
        ));

        return $this;
    }

    /**
     * Línea recta.
     *
     * @param array{0:int,1:int,2:int} $color
     */
    public function line(float $x1, float $y1, float $x2, float $y2, float $width = 1.0, array $color = [0, 0, 0]): self
    {
        [$r, $g, $b] = self::colorFractions($color);

        $this->append(sprintf(
            '%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S',
            $r,
            $g,
            $b,
            $width,
            $x1,
            self::PAGE_HEIGHT - $y1,
            $x2,
            self::PAGE_HEIGHT - $y2
        ));

        return $this;
    }

    /**
     * Rectángulo relleno de color (las barras del informe).
     *
     * @param array{0:int,1:int,2:int} $color
     */
    public function rect(float $x, float $y, float $width, float $height, array $color): self
    {
        [$r, $g, $b] = self::colorFractions($color);
        $py = self::PAGE_HEIGHT - $y - $height;

        $this->append(sprintf('%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f', $r, $g, $b, $x, $py, $width, $height));

        return $this;
    }

    private function append(string $operator): void
    {
        if ($this->current < 0) {
            $this->addPage();
        }

        $this->pages[$this->current] .= $operator . "\n";
    }

    /** @param array{0:int,1:int,2:int} $color */
    private static function colorFractions(array $color): array
    {
        return [
            max(0, min(255, $color[0])) / 255,
            max(0, min(255, $color[1])) / 255,
            max(0, min(255, $color[2])) / 255,
        ];
    }

    /**
     * Las fuentes estándar solo entienden WinAnsiEncoding (Latin-1): sin
     * esto, las tildes y la eñe saldrían como basura o en blanco.
     */
    private static function escape(string $text): string
    {
        $converted = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        if (!is_string($converted) || $converted === '') {
            $converted = $text;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }

    // =================================================================
    // Serialización
    // =================================================================

    /** Genera los bytes completos del PDF. */
    public function output(): string
    {
        if ($this->pages === []) {
            $this->addPage();
        }

        $pagesObjNum = 2;
        $fontF1Num   = 3;
        $fontF2Num   = 4;
        $nextObjNum  = 5;

        $pageObjNums    = [];
        $contentObjNums = [];

        foreach ($this->pages as $i => $content) {
            $pageObjNums[$i]    = $nextObjNum++;
            $contentObjNums[$i] = $nextObjNum++;
        }

        /** @var array<int, string> $objects número de objeto => cuerpo completo */
        $objects = [];

        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages {$pagesObjNum} 0 R >>\nendobj\n";

        $kids = implode(' ', array_map(static fn (int $n): string => "{$n} 0 R", $pageObjNums));
        $objects[$pagesObjNum] = "{$pagesObjNum} 0 obj\n<< /Type /Pages /Kids [{$kids}] /Count " . count($this->pages) . " >>\nendobj\n";

        $objects[$fontF1Num] = "{$fontF1Num} 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";
        $objects[$fontF2Num] = "{$fontF2Num} 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

        foreach ($this->pages as $i => $content) {
            $pageNum    = $pageObjNums[$i];
            $contentNum = $contentObjNums[$i];

            $objects[$pageNum] = "{$pageNum} 0 obj\n<< /Type /Page /Parent {$pagesObjNum} 0 R "
                . '/MediaBox [0 0 ' . self::PAGE_WIDTH . ' ' . self::PAGE_HEIGHT . '] '
                . "/Resources << /Font << /F1 {$fontF1Num} 0 R /F2 {$fontF2Num} 0 R >> >> "
                . "/Contents {$contentNum} 0 R >>\nendobj\n";

            $length = strlen($content);
            $objects[$contentNum] = "{$contentNum} 0 obj\n<< /Length {$length} >>\nstream\n{$content}endstream\nendobj\n";
        }

        ksort($objects);

        // Comentario binario justo tras la cabecera: convención habitual
        // para que cualquier transporte que "limpie" texto detecte que
        // el archivo lleva bytes no imprimibles y lo trate como binario.
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";

        $offsets = [];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $body;
        }

        $xrefStart = strlen($pdf);
        $maxNum    = max(array_keys($objects));

        $pdf .= "xref\n0 " . ($maxNum + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($n = 1; $n <= $maxNum; $n++) {
            $pdf .= isset($offsets[$n])
                ? sprintf("%010d 00000 n \n", $offsets[$n])
                : "0000000000 00000 f \n";
        }

        $pdf .= "trailer\n<< /Size " . ($maxNum + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefStart}\n%%EOF";

        return $pdf;
    }
}
