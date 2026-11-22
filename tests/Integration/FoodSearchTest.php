<?php
/**
 * Tests del buscador de alimentos (sección "infraestructura"):
 * relevancia con el índice FULLTEXT, la caída a LIKE cuando la consulta
 * no tiene palabras "buscables", y la caché de 24h de FoodApiService (sin
 * llegar a salir a la red: eso lo comprueba database/diagnostico.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class FoodSearchTest extends DbTestCase
{
    public function testSearchOrdenaPorRelevanciaFullText(): void
    {
        // "Yogur griego" debería ganar a un alimento que solo menciona
        // "griego" de pasada en la marca.
        $this->makeFood('Yogur griego natural', 120, 8, 5, 6);
        $this->makeFood('Ensalada estilo griego', 90, 3, 8, 4);
        $this->makeFood('Pan de molde', 250, 8, 45, 3);

        $resultados = Food::search(1, 'yogur griego', 10);

        $this->assertTrue($resultados !== [], 'debería haber al menos un resultado');
        $this->assertSame('Yogur griego natural', $resultados[0]['name']);
    }

    public function testElNombreExactoYLuegoElQueEmpiezaAsiVanDelante(): void
    {
        // Con una sola palabra todos empatan en puntuación: antes mandaba
        // el orden alfabético y «Actimel fresa plátano» salía primero.
        $this->makeFood('Actimel fresa plátano', 67, 3, 10, 2);
        $this->makeFood('¡mi fruta! plátano y fresa', 64, 1, 14, 0);
        $this->makeFood('Plátano de Canarias', 95, 1, 23, 0);
        $this->makeFood('Plátano', 89, 1, 23, 0);

        $nombres = array_column(Food::search(1, 'platano', 10), 'name');

        $this->assertSame('Plátano', $nombres[0], 'sin tilde también encuentra el nombre exacto');
        $this->assertSame('Plátano de Canarias', $nombres[1]);
    }

    public function testSearchAlimentosPropiosSalenAntesQueLosGlobales(): void
    {
        $this->makeFood('Arroz blanco', 130, 2, 28, 0);

        $userId = $this->makeUser();
        Database::insert('foods', [
            'user_id'      => $userId,
            'source'       => 'custom',
            'name'         => 'Arroz blanco integral casero',
            'kcal_100g'    => 140,
            'protein_100g' => 3,
            'carbs_100g'   => 30,
            'fat_100g'     => 1,
        ]);

        $resultados = Food::search($userId, 'arroz', 10);

        $this->assertSame('Arroz blanco integral casero', $resultados[0]['name'], 'lo propio del usuario va primero');
    }

    public function testSearchNoDevuelveAlimentosPropiosDeOtroUsuario(): void
    {
        $otro = $this->makeUser('otro@test.local');
        Database::insert('foods', [
            'user_id'      => $otro,
            'source'       => 'custom',
            'name'         => 'Batido secreto de otro',
            'kcal_100g'    => 200,
            'protein_100g' => 10,
            'carbs_100g'   => 20,
            'fat_100g'     => 5,
        ]);

        $userId = $this->makeUser();
        $resultados = Food::search($userId, 'batido secreto', 10);

        $this->assertSame([], $resultados);
    }

    public function testSearchCaeALikeCuandoLaConsultaNoTienePalabrasBuscables(): void
    {
        // "té" tiene 2 letras: FULLTEXT (min_token_size por defecto 3 en
        // InnoDB) no la indexa como palabra buscable, así que
        // toBooleanQuery() la descarta y search() debe caer a LIKE.
        $this->makeFood('Té verde', 1, 0, 0, 0);
        $this->makeFood('Café solo', 2, 0, 0, 0);

        $resultados = Food::search(1, 'té', 10);

        $this->assertCount(1, $resultados);
        $this->assertSame('Té verde', $resultados[0]['name']);
    }

    public function testSearchPorCodigoDeBarrasEsExacta(): void
    {
        Database::insert('foods', [
            'user_id'     => null,
            'source'      => 'off',
            'off_barcode' => '8410000000017',
            'name'        => 'Producto con código',
            'kcal_100g'   => 100,
        ]);

        $resultados = Food::search(1, '8410000000017', 10);

        $this->assertCount(1, $resultados);
        $this->assertSame('Producto con código', $resultados[0]['name']);
    }

    public function testSearchAndCacheUsaLaCacheDe24HorasSinSalirALaRed(): void
    {
        $foodId = $this->makeFood('Alimento ya cacheado');
        $query  = 'consulta repetida de prueba';
        $hash   = sha1(mb_strtolower(trim($query)));

        Database::insert('food_search_cache', [
            'query_hash'   => $hash,
            'query_text'   => $query,
            'results_json' => json_encode([$foodId]),
        ]);

        $ids = FoodApiService::searchAndCache($query);

        $this->assertSame([$foodId], $ids, 'debe devolver los IDs de la caché sin llamar a Open Food Facts');
    }

    public function testRecordSearchResolutionAgregaPorDiaParaElPanelDeAdministracion(): void
    {
        FoodApiService::recordSearchResolution(false);
        FoodApiService::recordSearchResolution(false);
        FoodApiService::recordSearchResolution(true);

        $fila = Database::fetch('SELECT * FROM food_search_stats WHERE stat_date = CURDATE()');

        $this->assertNotNull($fila);
        $this->assertSame(2, (int) $fila['local_count']);
        $this->assertSame(1, (int) $fila['network_count']);

        $stats = AdminService::foodSearchStats(30);
        $this->assertSame(2, $stats['local']);
        $this->assertSame(1, $stats['network']);
        $this->assertSame(3, $stats['total']);
        $this->assertEquals(66.7, $stats['percent'], 0.1);
    }
}
