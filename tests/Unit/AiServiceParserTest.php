<?php
/**
 * Tests del parser de respuestas de la IA (AIService::parseXxx). Son
 * métodos estáticos y puros: reciben el texto que en producción vendría
 * de Anthropic u OpenAI y devuelven un array ya validado, sin tocar la
 * red ni la base de datos. Cubren el "peor caso" (markdown alrededor,
 * campos que faltan, tipos raros) porque eso es justo lo que un modelo
 * de lenguaje puede devolver.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class AiServiceParserTest extends TestCase
{
    public function testParsePhotoAnalysisConJsonLimpio(): void
    {
        $json = json_encode([
            'is_food'    => true,
            'title'      => 'Arroz con pollo',
            'confidence' => 'high',
            'notes'      => 'Estimación razonable.',
            'items'      => [
                ['name' => 'Arroz blanco', 'grams' => 180, 'kcal' => 234, 'protein_g' => 4.8, 'carbs_g' => 50.4, 'fat_g' => 0.5],
                ['name' => 'Pollo a la plancha', 'grams' => 120, 'kcal' => 198, 'protein_g' => 37.2, 'carbs_g' => 0, 'fat_g' => 4.8],
            ],
        ]);

        $result = AIService::parsePhotoAnalysis((string) $json);

        $this->assertNotNull($result);
        $this->assertTrue($result['is_food']);
        $this->assertCount(2, $result['items']);
        $this->assertEquals(234 + 198, $result['total']['kcal'], 0.5);
    }

    public function testParsePhotoAnalysisQuitaVallasDeMarkdown(): void
    {
        $texto = "```json\n" . json_encode([
            'is_food' => true, 'title' => 'Ensalada', 'confidence' => 'medium', 'notes' => '',
            'items' => [['name' => 'Lechuga', 'grams' => 50, 'kcal' => 8, 'protein_g' => 0.7, 'carbs_g' => 1.5, 'fat_g' => 0.1]],
        ]) . "\n```";

        $result = AIService::parsePhotoAnalysis($texto);

        $this->assertNotNull($result);
        $this->assertSame('Ensalada', $result['title']);
    }

    public function testParsePhotoAnalysisConTextoAlrededorUsaElPrimerYUltimaLlave(): void
    {
        $texto = 'Aquí tienes el análisis: ' . json_encode([
            'is_food' => true, 'title' => 'Fruta', 'confidence' => 'low', 'notes' => 'Difícil de ver',
            'items' => [['name' => 'Manzana', 'grams' => 150, 'kcal' => 78, 'protein_g' => 0.4, 'carbs_g' => 20.6, 'fat_g' => 0.3]],
        ]) . ' Espero que ayude.';

        $result = AIService::parsePhotoAnalysis($texto);

        $this->assertNotNull($result);
        $this->assertSame('Fruta', $result['title']);
    }

    public function testParsePhotoAnalysisSinItemsNoEsComida(): void
    {
        $json = json_encode(['is_food' => true, 'title' => 'Nada', 'confidence' => 'high', 'notes' => '', 'items' => []]);

        $result = AIService::parsePhotoAnalysis((string) $json);

        $this->assertNotNull($result);
        $this->assertFalse($result['is_food'], 'sin ítems reconocibles, no puede ser comida');
    }

    public function testParsePhotoAnalysisTextoNoDecodificableDevuelveNull(): void
    {
        $this->assertNull(AIService::parsePhotoAnalysis('esto no es json en absoluto'));
    }

    public function testParsePhotoAnalysisConfianzaInvalidaCaeAMedium(): void
    {
        $json = json_encode([
            'is_food' => true, 'title' => 'Algo', 'confidence' => 'muy-segura', 'notes' => '',
            'items' => [['name' => 'Algo', 'grams' => 10, 'kcal' => 10, 'protein_g' => 1, 'carbs_g' => 1, 'fat_g' => 1]],
        ]);

        $result = AIService::parsePhotoAnalysis((string) $json);

        $this->assertSame('medium', $result['confidence']);
    }

    public function testParsePhotoAnalysisRecortaAQuinceItems(): void
    {
        $items = [];
        for ($i = 0; $i < 20; $i++) {
            $items[] = ['name' => "Alimento {$i}", 'grams' => 10, 'kcal' => 10, 'protein_g' => 1, 'carbs_g' => 1, 'fat_g' => 1];
        }

        $json = json_encode(['is_food' => true, 'title' => 'Muchos items', 'confidence' => 'high', 'notes' => '', 'items' => $items]);

        $result = AIService::parsePhotoAnalysis((string) $json);

        $this->assertCount(15, $result['items']);
    }

    public function testParseLabelAnalysisConValoresNormales(): void
    {
        $json = json_encode([
            'is_label' => true, 'name' => 'Yogur natural', 'brand' => 'Marca X',
            'kcal_100g' => 60, 'protein_100g' => 4, 'carbs_100g' => 5, 'fat_100g' => 3,
            'confidence' => 'high', 'notes' => '',
        ]);

        $label = AIService::parseLabelAnalysis((string) $json);

        $this->assertNotNull($label);
        $this->assertTrue($label['is_label']);
        $this->assertEquals(60.0, $label['kcal_100g']);
        $this->assertSame('Marca X', $label['brand']);
    }

    public function testParseLabelAnalysisAvisaSiLosMacrosSumanMasDeCien(): void
    {
        $json = json_encode([
            'is_label' => true, 'name' => 'Producto raro',
            'protein_100g' => 50, 'carbs_100g' => 50, 'fat_100g' => 20,
            'confidence' => 'medium', 'notes' => '',
        ]);

        $label = AIService::parseLabelAnalysis((string) $json);

        $this->assertContains('suman más de 100 g', $label['notes']);
    }

    public function testParseLabelAnalysisSinNingunMacroNoEsEtiqueta(): void
    {
        $json = json_encode(['is_label' => true, 'name' => '', 'confidence' => 'low', 'notes' => 'no se ve nada']);

        $label = AIService::parseLabelAnalysis((string) $json);

        $this->assertFalse($label['is_label']);
    }

    public function testParseLabelAnalysisAcotaValoresFueraDeRango(): void
    {
        $json = json_encode([
            'is_label' => true, 'name' => 'Delirante',
            'kcal_100g' => 999999, 'protein_100g' => -5,
            'confidence' => 'low', 'notes' => '',
        ]);

        $label = AIService::parseLabelAnalysis((string) $json);

        $this->assertEquals(9000.0, $label['kcal_100g'], 0.01, 'kcal_100g se acota a 9000');
        $this->assertEquals(0.0, $label['protein_100g'], 0.01, 'los valores negativos se acotan a 0');
    }

    public function testParseDietPlanJsonConVariosDias(): void
    {
        $json = json_encode([
            'plan_name' => 'Plan de prueba',
            'notes'     => 'Notas',
            'days'      => [
                ['day_number' => 1, 'day_name' => 'Día 1', 'meals' => [
                    ['meal_type' => 'breakfast', 'title' => 'Avena', 'description' => '', 'items' => [], 'kcal' => 300, 'protein_g' => 15, 'carbs_g' => 40, 'fat_g' => 8],
                ]],
                ['day_number' => 2, 'day_name' => 'Día 2', 'meals' => [
                    ['meal_type' => 'lunch', 'title' => 'Arroz con pollo', 'description' => '', 'items' => [], 'kcal' => 600, 'protein_g' => 40, 'carbs_g' => 70, 'fat_g' => 15],
                ]],
            ],
        ]);

        $plan = AIService::parseDietPlanJson((string) $json, 7);

        $this->assertNotNull($plan);
        $this->assertCount(2, $plan['days']);
        $this->assertSame(1, $plan['days'][0]['day_number']);
        $this->assertSame('Avena', $plan['days'][0]['meals'][0]['title']);
    }

    public function testParseDietPlanJsonSinDiasDevuelveNull(): void
    {
        $json = json_encode(['plan_name' => 'Vacío', 'days' => []]);

        $this->assertNull(AIService::parseDietPlanJson((string) $json));
    }

    public function testParseDietPlanJsonIgnoraComidasSinTitulo(): void
    {
        $json = json_encode([
            'plan_name' => 'Plan', 'days' => [
                ['day_number' => 1, 'meals' => [
                    ['meal_type' => 'snack', 'title' => '', 'kcal' => 100],
                    ['meal_type' => 'snack', 'title' => 'Fruta', 'kcal' => 80, 'protein_g' => 1, 'carbs_g' => 20, 'fat_g' => 0],
                ]],
            ],
        ]);

        $plan = AIService::parseDietPlanJson((string) $json);

        $this->assertCount(1, $plan['days'][0]['meals']);
        $this->assertSame('Fruta', $plan['days'][0]['meals'][0]['title']);
    }

    public function testParseDietPlanJsonReasignaNumerosDeDiaDuplicados(): void
    {
        $json = json_encode([
            'plan_name' => 'Plan', 'days' => [
                ['day_number' => 1, 'meals' => [['meal_type' => 'snack', 'title' => 'A', 'kcal' => 1]]],
                ['day_number' => 1, 'meals' => [['meal_type' => 'snack', 'title' => 'B', 'kcal' => 1]]], // día 1 repetido
            ],
        ]);

        $plan = AIService::parseDietPlanJson((string) $json);

        $numbers = array_column($plan['days'], 'day_number');
        $this->assertCount(2, array_unique($numbers), 'los dos días deben acabar con números distintos');
    }

    public function testParseCoachJsonDevuelveNullSinJsonValido(): void
    {
        $this->assertNull(AIService::parseCoachJson('respuesta que no es json'));
    }

    public function testParseRoutineJsonDevuelveNullSinDias(): void
    {
        $json = json_encode(['routine_name' => 'Rutina vacía', 'days' => []]);

        $this->assertNull(AIService::parseRoutineJson((string) $json));
    }

    public function testModelosQueRazonanTienenSitioParaPensar(): void
    {
        // gpt-5-mini gastaba los 2.048 tokens pensando y respondía vacío.
        $params = AIService::openAiTokenParams('gpt-5-mini', 2048);
        $this->assertEquals('low', $params['reasoning_effort'] ?? null);
        $this->assertTrue($params['max_completion_tokens'] >= 10000);

        $this->assertTrue(AIService::isOpenAiReasoningModel('o4-mini'));
        $this->assertTrue(AIService::isOpenAiReasoningModel('gpt-5.1'));
        $this->assertFalse(AIService::isOpenAiReasoningModel('gpt-5-chat-latest'));
        $this->assertFalse(AIService::isOpenAiReasoningModel('gpt-4.1'));

        // Los que no razonan siguen igual: el límite tal cual y sin esfuerzo.
        $this->assertEquals(['max_completion_tokens' => 2048], AIService::openAiTokenParams('gpt-4o-mini', 2048));
    }
}
