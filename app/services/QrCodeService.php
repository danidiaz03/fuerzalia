<?php
/**
 * Fuerzalia - Códigos QR, sin librerías ni servicios de fuera.
 *
 * Genera el QR de un texto corto (un enlace) como SVG. Se hace aquí
 * porque mandar el enlace a un generador de terceros sería enseñárselo.
 *
 * Solo lo que hace falta: modo byte, corrección de errores M (se lee
 * aunque se tape un 15 %) y versiones 1 a 10, que llegan a 213 bytes.
 * Sigue la norma ISO/IEC 18004.
 */

declare(strict_types=1);

final class QrCodeService
{
    /** Margen blanco obligatorio alrededor, en módulos. */
    private const QUIET = 4;

    /** Codewords en total de cada versión (datos + corrección). */
    private const TOTAL = [1 => 26, 44, 70, 100, 134, 172, 196, 242, 292, 346];

    /** Codewords de corrección por bloque, nivel M. */
    private const ECC = [1 => 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];

    /** Número de bloques, nivel M. */
    private const BLOCKS = [1 => 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    /** Centros de los patrones de alineación. */
    private const ALIGN = [
        1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34],
        [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50],
    ];

    /**
     * El QR en SVG, negro sobre blanco (también en tema oscuro: así lo
     * leen todas las cámaras) y con su margen.
     */
    public static function svg(string $text, string $label): string
    {
        $matrix = self::matrix($text);
        $side   = count($matrix) + 2 * self::QUIET;
        $path   = '';

        foreach ($matrix as $y => $row) {
            for ($x = 0, $n = count($row); $x < $n; $x++) {
                if (!$row[$x]) {
                    continue;
                }

                // Los módulos seguidos, en un solo trazo.
                $start = $x;
                while ($x + 1 < $n && $row[$x + 1]) {
                    $x++;
                }
                $width = $x - $start + 1;
                $path .= 'M' . ($start + self::QUIET) . ' ' . ($y + self::QUIET) . 'h' . $width . 'v1h-' . $width . 'z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $side . ' ' . $side . '" role="img" aria-label="' . e($label)
            . '" shape-rendering="crispEdges"><rect width="' . $side . '" height="' . $side . '" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }

    /**
     * La cuadrícula del QR: true = módulo negro. Sin el margen.
     *
     * @return array<int, array<int, bool>>
     * @throws InvalidArgumentException si el texto no cabe
     */
    public static function matrix(string $text): array
    {
        $version = self::versionFor(strlen($text));
        $bits    = self::interleave(self::dataCodewords($text, $version), $version);
        $best    = null;
        $lowest  = PHP_INT_MAX;

        // La norma pide probar las 8 máscaras y quedarse con la más legible.
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::draw($bits, $version, $mask);
            $penalty   = self::penalty($candidate);

            if ($penalty < $lowest) {
                $lowest = $penalty;
                $best   = $candidate;
            }
        }

        return $best ?? [];
    }

    // =================================================================
    // Datos y corrección de errores
    // =================================================================

    private static function versionFor(int $bytes): int
    {
        foreach (self::TOTAL as $version => $total) {
            $capacity = $total - self::ECC[$version] * self::BLOCKS[$version];

            // 4 bits de modo y 8 o 16 de longitud.
            if (4 + ($version < 10 ? 8 : 16) + $bytes * 8 <= $capacity * 8) {
                return $version;
            }
        }

        throw new InvalidArgumentException('El texto es demasiado largo para el QR.');
    }

    /** @return array<int, int> */
    private static function dataCodewords(string $text, int $version): array
    {
        $capacity = self::TOTAL[$version] - self::ECC[$version] * self::BLOCKS[$version];

        $bits = '0100' . str_pad(decbin(strlen($text)), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (unpack('C*', $text) ?: [] as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        $data = array_map('bindec', str_split($bits, 8));

        for ($pad = 0xEC; count($data) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        return $data;
    }

    /**
     * Reparte en bloques, añade la corrección y los intercala.
     *
     * @param array<int, int> $data
     */
    private static function interleave(array $data, int $version): string
    {
        $blocks  = self::BLOCKS[$version];
        $eccLen  = self::ECC[$version];
        $short   = intdiv(count($data), $blocks);
        $longs   = count($data) % $blocks;
        $divisor = self::divisor($eccLen);

        $parts  = [];
        $eccs   = [];
        $offset = 0;
        for ($i = 0; $i < $blocks; $i++) {
            // Los bloques cortos van primero.
            $length  = $short + ($i >= $blocks - $longs ? 1 : 0);
            $parts[] = $part = array_slice($data, $offset, $length);
            $eccs[]  = self::remainder($part, $divisor);
            $offset += $length;
        }

        $bits = '';
        foreach ([[$parts, $short + 1], [$eccs, $eccLen]] as [$rows, $length]) {
            for ($i = 0; $i < $length; $i++) {
                foreach ($rows as $row) {
                    if (isset($row[$i])) {
                        $bits .= str_pad(decbin($row[$i]), 8, '0', STR_PAD_LEFT);
                    }
                }
            }
        }

        return $bits;
    }

    /** Producto en GF(2^8) con el polinomio del QR (0x11D). */
    private static function multiply(int $a, int $b): int
    {
        $result = 0;
        for ($i = 7; $i >= 0; $i--) {
            $result = ($result << 1) ^ (($result >> 7) * 0x11D);
            $result ^= (($b >> $i) & 1) * $a;
        }

        return $result;
    }

    /** @return array<int, int> */
    private static function divisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root) ^ ($result[$j + 1] ?? 0);
            }
            $root = self::multiply($root, 2);
        }

        return $result;
    }

    /**
     * @param array<int, int> $data
     * @param array<int, int> $divisor
     * @return array<int, int>
     */
    private static function remainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);

        foreach ($data as $byte) {
            $factor   = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coefficient) {
                $result[$i] ^= self::multiply($coefficient, $factor);
            }
        }

        return $result;
    }

    // =================================================================
    // Dibujo
    // =================================================================

    /** @return array<int, array<int, bool>> */
    private static function draw(string $bits, int $version, int $mask): array
    {
        $size  = 17 + 4 * $version;
        $grid  = array_fill(0, $size, array_fill(0, $size, false));
        $fixed = $grid; // módulos de función: ni datos ni máscara

        $set = static function (int $x, int $y, bool $dark) use (&$grid, &$fixed, $size): void {
            if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
                $grid[$y][$x]  = $dark;
                $fixed[$y][$x] = true;
            }
        };

        // Líneas de sincronización.
        for ($i = 0; $i < $size; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }

        // Los tres cuadrados de las esquinas, con su borde blanco.
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $distance = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $distance !== 2 && $distance !== 4);
                }
            }
        }

        // Alineación, salvo donde ya están las esquinas.
        $centers = self::ALIGN[$version];
        $last    = count($centers) - 1;
        foreach ($centers as $i => $cy) {
            foreach ($centers as $j => $cx) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        self::drawFormat($set, $size, $mask);
        self::drawVersion($set, $size, $version);

        // Los datos, en zigzag de dos en dos columnas desde abajo a la derecha.
        $index  = 0;
        $length = strlen($bits);
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = (($right + 1) & 2) === 0 ? $size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if ($fixed[$y][$x]) {
                        continue;
                    }
                    $dark         = $index < $length && $bits[$index++] === '1';
                    $grid[$y][$x] = $dark !== self::masked($mask, $x, $y);
                }
            }
        }

        return $grid;
    }

    private static function masked(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
            5 => $x * $y % 2 + $x * $y % 3 === 0,
            6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
            default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
        };
    }

    /** Nivel de corrección y máscara, por duplicado. */
    private static function drawFormat(callable $set, int $size, int $mask): void
    {
        $data = $mask; // nivel M = 00
        $rest = $data;
        for ($i = 0; $i < 10; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rest) ^ 0x5412;
        $bit  = static fn (int $i): bool => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $bit($i));
        }
        $set(8, 7, $bit(6));
        $set(8, 8, $bit(7));
        $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $bit($i));
        }
        $set(8, $size - 8, true);
    }

    /** Número de versión: solo a partir de la 7. */
    private static function drawVersion(callable $set, int $size, int $version): void
    {
        if ($version < 7) {
            return;
        }

        $rest = $version;
        for ($i = 0; $i < 12; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rest;

        for ($i = 0; $i < 18; $i++) {
            $dark = (($bits >> $i) & 1) === 1;
            $a    = $size - 11 + $i % 3;
            $b    = intdiv($i, 3);
            $set($a, $b, $dark);
            $set($b, $a, $dark);
        }
    }

    /**
     * Cuánto cuesta leerlo: rachas del mismo color, bloques de 2×2,
     * dibujos que parecen una esquina y desequilibrio entre blanco y negro.
     *
     * @param array<int, array<int, bool>> $grid
     */
    private static function penalty(array $grid): int
    {
        $size    = count($grid);
        $penalty = 0;
        $dark    = 0;
        $lines   = [];

        for ($i = 0; $i < $size; $i++) {
            $row = '';
            $col = '';
            for ($j = 0; $j < $size; $j++) {
                $row .= $grid[$i][$j] ? '1' : '0';
                $col .= $grid[$j][$i] ? '1' : '0';
                if ($i > 0 && $j > 0 && $grid[$i][$j] === $grid[$i - 1][$j]
                    && $grid[$i][$j] === $grid[$i][$j - 1] && $grid[$i][$j] === $grid[$i - 1][$j - 1]) {
                    $penalty += 3;
                }
            }
            $dark   += substr_count($row, '1');
            $lines[] = $row;
            $lines[] = $col;
        }

        foreach ($lines as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $penalty += strlen($run) - 2;
            }
            $penalty += 40 * (preg_match_all('/(?=10111010000)/', $line) + preg_match_all('/(?=00001011101)/', $line));
        }

        return $penalty + 10 * (int) floor(abs($dark * 100 / ($size * $size) - 50) / 5);
    }
}
