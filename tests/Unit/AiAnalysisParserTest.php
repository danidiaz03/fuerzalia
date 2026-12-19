<?php
/**
 * Tests del formato del análisis de entreno o rutina con IA
 * (AIService::parseAnalysisJson): qué se acepta y cómo se recorta.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class AiAnalysisParserTest extends TestCase
{
    public function testAnalisisCompleto(): void
    {
        $json = json_encode([
            'summary' => 'Buen día de pierna: subiste 2,5 kg en sentadilla.',
            'good'    => ['Sentadilla +2,5 kg', 'Todas las series en rango'],
            'improve' => [['title' => 'Anota el esfuerzo', 'why' => 'Sin él no se puede ajustar el peso']],
            'next'    => ['Sentadilla 82,5 kg × 5'],
            'warning' => '',
        ]);

        $a = AIService::parseAnalysisJson((string) $json);

        $this->assertNotNull($a);
        $this->assertSame('Buen día de pierna: subiste 2,5 kg en sentadilla.', $a['summary']);
        $this->assertCount(2, $a['good']);
        $this->assertSame('Anota el esfuerzo', $a['improve'][0]['title']);
        $this->assertSame(['Sentadilla 82,5 kg × 5'], $a['next']);
        $this->assertSame('', $a['warning']);
    }

    public function testAceptaVallasDeCodigoYRecortaListasLargas(): void
    {
        $json = "```json\n" . json_encode([
            'summary' => 'Resumen',
            'good'    => ['a', 'b', 'c', 'd', 'e'],
            'improve' => ['Frase suelta', ['title' => '', 'why' => 'sin título se descarta'], 'Otra', 'Y otra', 'Sobra'],
            'next'    => [],
        ]) . "\n```";

        $a = AIService::parseAnalysisJson($json);

        $this->assertNotNull($a);
        $this->assertCount(3, $a['good']);
        $this->assertCount(3, $a['improve']);
        $this->assertSame('Frase suelta', $a['improve'][0]['title']);
        $this->assertSame('', $a['improve'][0]['why']);
        $this->assertSame('', $a['warning'], 'warning ausente queda vacío');
    }

    public function testSinResumenOSinJsonNoVale(): void
    {
        $this->assertNull(AIService::parseAnalysisJson('{"summary": "", "good": []}'));
        $this->assertNull(AIService::parseAnalysisJson('Lo siento, no puedo.'));
    }
}
