<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class QrCodeServiceTest extends TestCase
{
    /** Este dibujo se comprobó con un lector de QR de verdad (CIDetector de macOS). */
    public function testDibujoComprobadoConUnLector(): void
    {
        $filas = array_map(static fn (array $r): string => implode('', array_map('intval', $r)), QrCodeService::matrix('https://fuerzalia.danieldiaz.es/r/aB3dE5fG7hJ9'));
        $this->assertSame(33, count($filas));
        $this->assertSame('5de5f68ddbceb4262decd82f8255ddd087d236d8', sha1(implode("\n", $filas)));
    }

    public function testTamanosYLimite(): void
    {
        foreach ([14 => 21, 15 => 25, 62 => 33, 63 => 37, 122 => 45, 213 => 57] as $bytes => $lado) {
            $this->assertSame($lado, count(QrCodeService::matrix(str_repeat('a', $bytes))), (string) $bytes);
        }

        $falla = false;
        try { QrCodeService::matrix(str_repeat('a', 214)); } catch (InvalidArgumentException) { $falla = true; }
        $this->assertTrue($falla);
    }

    public function testSvgNegroSobreBlancoYConTextoAlternativo(): void
    {
        $svg = QrCodeService::svg('hola', 'Código "QR"');
        $this->assertContains('fill="#fff"', $svg);
        $this->assertContains('fill="#000"', $svg);
        $this->assertContains('role="img" aria-label="Código &quot;QR&quot;"', $svg);
    }
}
