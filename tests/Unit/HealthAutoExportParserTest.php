<?php
/**
 * Lector del JSON de Health Auto Export.
 *
 * La app ha cambiado de formato varias veces: estos tests fijan lo que
 * sabemos aguantar (horas o minutos, km o millas, kcal o kJ, campos con
 * nombres distintos) para que una versión nueva no rompa la importación
 * sin que nos enteremos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class HealthAutoExportParserTest extends TestCase
{
    /** Fecha de ayer, para que los tests no caduquen (no se admiten futuras). */
    private function ayer(string $hora = '07:00:00'): string
    {
        return date('Y-m-d', strtotime('-1 day')) . ' ' . $hora . ' +0200';
    }

    private function fechaAyer(): string
    {
        return date('Y-m-d', strtotime('-1 day'));
    }

    public function testDetectaElFormato(): void
    {
        $this->assertTrue(HealthAutoExportParser::looksLikeHae(['data' => ['workouts' => []]]));
        $this->assertTrue(HealthAutoExportParser::looksLikeHae(['data' => ['metrics' => []]]));

        // El JSON sencillo nuestro NO es de Health Auto Export.
        $this->assertFalse(HealthAutoExportParser::looksLikeHae(['tipo' => 'run', 'minutos' => 30]));
        $this->assertFalse(HealthAutoExportParser::looksLikeHae(['data' => 'texto']));
        $this->assertFalse(HealthAutoExportParser::looksLikeHae([]));
    }

    public function testEntrenoDeCardioConDistanciaYCalorias(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'workouts' => [[
                    'id'                 => 'UUID-1',
                    'name'               => 'Running',
                    'start'              => $this->ayer('07:00:00'),
                    'end'                => $this->ayer('07:30:00'),
                    'distance'           => ['qty' => 5.5, 'units' => 'km'],
                    'activeEnergyBurned' => ['qty' => 410, 'units' => 'kcal'],
                    'avgHeartRate'       => 152,
                ]],
            ],
        ]);

        $this->assertCount(1, $resultado['activities']);
        $this->assertCount(0, $resultado['workouts']);

        $actividad = $resultado['activities'][0];

        $this->assertSame('run', $actividad['kind']);
        $this->assertSame($this->fechaAyer(), $actividad['activity_date']);
        $this->assertSame(1800, $actividad['duration_sec']);
        $this->assertSame(5500, $actividad['distance_m']);
        $this->assertSame(410, $actividad['kcal']);
        $this->assertSame(152, $actividad['avg_hr']);
        $this->assertSame('UUID-1', $actividad['external_id']);
    }

    public function testLaFuerzaEntraComoEntrenoNoComoCardio(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'workouts' => [[
                    'name'     => 'Traditional Strength Training',
                    'start'    => $this->ayer('18:00:00'),
                    'end'      => $this->ayer('19:00:00'),
                ]],
            ],
        ]);

        $this->assertCount(0, $resultado['activities']);
        $this->assertCount(1, $resultado['workouts']);
        $this->assertSame(60, $resultado['workouts'][0]['minutes']);
    }

    public function testMillasYKilojulios(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'workouts' => [[
                    'name'               => 'Cycling',
                    'start'              => $this->ayer('08:00:00'),
                    'end'                => $this->ayer('09:00:00'),
                    'distance'           => ['qty' => 10, 'units' => 'mi'],
                    'activeEnergyBurned' => ['qty' => 2092, 'units' => 'kJ'],
                ]],
            ],
        ]);

        $actividad = $resultado['activities'][0];

        $this->assertSame('bike', $actividad['kind']);
        $this->assertSame(16093, $actividad['distance_m']); // 10 millas
        $this->assertSame(500, $actividad['kcal']);         // 2092 kJ / 4,184
    }

    public function testSinIdentificadorSeFabricaUnoEstable(): void
    {
        $entrada = [
            'data' => [
                'workouts' => [[
                    'name'  => 'Walking',
                    'start' => $this->ayer('10:00:00'),
                    'end'   => $this->ayer('10:45:00'),
                ]],
            ],
        ];

        $primero  = HealthAutoExportParser::parse($entrada)['activities'][0]['external_id'];
        $segundo  = HealthAutoExportParser::parse($entrada)['activities'][0]['external_id'];

        $this->assertNotNull($primero);
        // Leer dos veces lo mismo debe dar el mismo id: así no se duplica.
        $this->assertSame($primero, $segundo);
    }

    public function testDuracionEnMinutosCuandoNoHayFechaDeFin(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'workouts' => [[
                    'name'     => 'Rowing',
                    'start'    => $this->ayer('09:00:00'),
                    'duration' => 25, // un número pequeño solo puede ser minutos
                ]],
            ],
        ]);

        $this->assertSame(1500, $resultado['activities'][0]['duration_sec']);
    }

    public function testSuenoEnHorasDecimales(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'metrics' => [[
                    'name' => 'sleep_analysis',
                    'data' => [[
                        'date'   => $this->ayer('07:00:00'),
                        'asleep' => 7.5,
                        'inBed'  => 8.0,
                        'deep'   => 1.25,
                        'rem'    => 1.5,
                    ]],
                ]],
            ],
        ]);

        $this->assertCount(1, $resultado['sleep']);

        $noche = $resultado['sleep'][0];

        $this->assertSame($this->fechaAyer(), $noche['sleep_date']);
        $this->assertSame(450, $noche['asleep_min']); // 7,5 h
        $this->assertSame(480, $noche['in_bed_min']); // 8 h
        $this->assertSame(75, $noche['deep_min']);
        $this->assertSame(90, $noche['rem_min']);
    }

    public function testSuenoEnMinutos(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'metrics' => [[
                    'name' => 'sleep_analysis',
                    'data' => [[
                        'date'   => $this->ayer('07:00:00'),
                        'asleep' => 430,
                        'inBed'  => 470,
                    ]],
                ]],
            ],
        ]);

        $this->assertSame(430, $resultado['sleep'][0]['asleep_min']);
        $this->assertSame(470, $resultado['sleep'][0]['in_bed_min']);
    }

    public function testPesoEnKilosYEnLibras(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'metrics' => [
                    [
                        'name'  => 'body_mass',
                        'units' => 'kg',
                        'data'  => [['date' => $this->ayer(), 'qty' => 80.4]],
                    ],
                    [
                        'name'  => 'body_mass',
                        'units' => 'lb',
                        'data'  => [['date' => $this->ayer('08:00:00'), 'qty' => 176.4]],
                    ],
                ],
            ],
        ]);

        $this->assertCount(2, $resultado['weights']);
        $this->assertEquals(80.4, $resultado['weights'][0]['kg']);
        $this->assertEquals(80.01, $resultado['weights'][1]['kg'], 0.02);
    }

    public function testLoQueNoSeEntiendeSeDescartaSinRomper(): void
    {
        $resultado = HealthAutoExportParser::parse([
            'data' => [
                'workouts' => ['esto no es un objeto', ['name' => 'Running']], // sin fechas
                'metrics'  => [
                    ['name' => 'step_count', 'data' => [['date' => $this->ayer(), 'qty' => 9000]]],
                    'tampoco esto',
                ],
            ],
        ]);

        $this->assertCount(0, $resultado['activities']);
        $this->assertCount(0, $resultado['sleep']);
        $this->assertCount(0, $resultado['weights']);
    }

    public function testFechasImposibles(): void
    {
        $this->assertNull(HealthAutoExportParser::date(''));
        $this->assertNull(HealthAutoExportParser::date('no soy una fecha'));
        $this->assertNull(HealthAutoExportParser::date('1998-01-01'));                 // demasiado antigua
        $this->assertNull(HealthAutoExportParser::date(date('Y-m-d', strtotime('+2 day'))));
        $this->assertSame($this->fechaAyer(), HealthAutoExportParser::date($this->ayer()));
    }
}
