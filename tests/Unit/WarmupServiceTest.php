<?php
/**
 * Tests del tipo de movimiento de cada ejercicio (ExercisePatternService)
 * y del calentamiento personalizado del entreno (WarmupService).
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class WarmupServiceTest extends TestCase
{
    /** @return array{exercise_id:int, name:string, muscle_group:string, equipment:string, work_kg:?float} */
    private function ex(int $id, string $name, string $group, string $equipment, ?float $kg): array
    {
        return ['exercise_id' => $id, 'name' => $name, 'muscle_group' => $group, 'equipment' => $equipment, 'work_kg' => $kg];
    }

    public function testCadaVideoDeLiaEsSoloDeSuEjercicioYSuMaterial(): void
    {
        $this->assertTrue(ExercisePatternService::video('Sentadilla sin peso', 'legs', 'bodyweight') !== null);

        // El vídeo sin peso no se presta a las que llevan barra o mancuerna.
        $sinPeso = ExercisePatternService::videos()['sentadilla-sin-peso']['movimiento']['src'];
        foreach ([['Sentadilla trasera', 'barbell'], ['Sentadilla frontal', 'barbell'], ['Sentadilla con barra', 'barbell'], ['Sentadilla goblet', 'dumbbell'],
            ['Sentadilla búlgara', 'dumbbell'], ['Hack squat', 'machine'], ['Sentadilla', 'barbell']] as [$name, $equipment]) {
            $video = ExercisePatternService::video($name, 'legs', $equipment);
            $this->assertTrue(($video['movimiento']['src'] ?? null) !== $sinPeso, $name . ' no enseña el vídeo sin peso');
        }

        $vistos = [];
        foreach (ExercisePatternService::videos() as $clave => $video) {
            foreach ($video['nombres'] as $nombre) {
                $this->assertSame(ExercisePatternService::normalize($nombre), $nombre, 'nombre normalizado en ' . $clave);
            }
            foreach ([$video['movimiento']['src'], $video['movimiento']['poster'], $video['movimiento']['mini'], $video['explicacion']['src'], $video['explicacion']['poster']] as $ruta) {
                $this->assertTrue(is_file(BASE_PATH . '/public/assets/' . $ruta), 'existe ' . $ruta);
                $this->assertTrue(!isset($vistos[$ruta]), $ruta . ' es de un solo ejercicio');
                $vistos[$ruta] = true;
            }
        }
    }

    public function testLiaSustituyeAlVideoDelCatalogoPeroNoAlEnlacePropio(): void
    {
        $fila = ['name' => 'Sentadilla sin peso', 'muscle_group' => 'legs', 'equipment' => 'bodyweight', 'user_id' => null, 'video_url' => 'https://www.youtube.com/watch?v=PbrlKe246E8'];

        $this->assertTrue(ExercisePatternService::replacesVideo($fila), 'catálogo: Lía');
        $this->assertTrue(!ExercisePatternService::replacesVideo(['user_id' => 7] + $fila), 'propio con enlace: el suyo');
        $this->assertTrue(ExercisePatternService::replacesVideo(['user_id' => 7, 'video_url' => null] + $fila), 'propio sin enlace: Lía');
        $this->assertTrue(!ExercisePatternService::replacesVideo(['name' => 'Peso muerto'] + $fila), 'sin vídeo de Lía: YouTube');
    }

    public function testLiaQuitaLasFotosAjenasPeroNoLasQueSubeLaPersona(): void
    {
        $fila = ['name' => 'Sentadilla sin peso', 'muscle_group' => 'legs', 'equipment' => 'bodyweight', 'user_id' => null, 'video_url' => null,
            'media_url' => '/uploads/x.jpg', 'media_credit' => 'Free Exercise DB (dominio público)'];

        $this->assertSame('video/lia/sentadilla-mini.jpg', ExercisePatternService::thumbnail($fila), 'catálogo: Lía');
        $this->assertSame('video/lia/sentadilla-mini.jpg', ExercisePatternService::thumbnail(['user_id' => 7] + $fila), 'copia del catálogo: Lía');
        $this->assertTrue(ExercisePatternService::thumbnail(['user_id' => 7, 'media_credit' => null] + $fila) === null, 'foto propia: la suya');
        $this->assertTrue(ExercisePatternService::thumbnail(['name' => 'Peso muerto'] + $fila) === null, 'sin vídeo de Lía: su foto');
    }

    public function testClasificaLosEjerciciosDelCatalogo(): void
    {
        $casos = [
            ['Sentadilla trasera', 'legs', 'sentadilla'],
            ['Prensa de piernas', 'legs', 'sentadilla'],
            ['Peso muerto rumano con mancuernas', 'hamstrings', 'bisagra'],
            ['Sentadilla búlgara', 'legs', 'zancada'],
            ['Hip thrust', 'glutes', 'gluteo'],
            ['Press de banca con barra', 'chest', 'empuje_horizontal'],
            ['Press militar con mancuernas', 'shoulders', 'empuje_vertical'],
            ['Jalón al pecho', 'back', 'traccion_vertical'],
            ['Remo con mancuerna a una mano', 'back', 'traccion_horizontal'],
            ['Remo ergómetro', 'cardio', 'cardio'],
            ['Cruces en polea', 'chest', 'pecho_aislado'],
            ['Elevaciones laterales en polea', 'shoulders', 'hombro_aislado'],
            ['Face pull', 'shoulders', 'hombro_aislado'],
            ['Curl martillo', 'biceps', 'biceps'],
            ['Curl femoral tumbado', 'hamstrings', 'pierna_maquina'],
            ['Curl de muñeca con barra', 'forearms', 'acarreo'],
            ['Press francés', 'triceps', 'triceps'],
            ['Extensión sobre la cabeza con mancuerna', 'triceps', 'triceps'],
            ['Elevación de talones sentado', 'calves', 'gemelo'],
            ['Elevación de piernas colgado', 'core', 'core'],
            ['Clean and press', 'full_body', 'potencia'],
            ['Mi ejercicio raro', 'back', 'traccion_horizontal'],
        ];
        foreach ($casos as [$nombre, $grupo, $esperado]) {
            $this->assertSame($esperado, ExercisePatternService::classify($nombre, $grupo), $nombre);
        }
    }

    public function testCadaTipoTieneSuGuiaDeTecnica(): void
    {
        foreach (['sentadilla', 'bisagra', 'zancada', 'gluteo', 'empuje_horizontal', 'empuje_vertical',
            'traccion_vertical', 'traccion_horizontal', 'pecho_aislado', 'hombro_aislado', 'biceps', 'triceps',
            'pierna_maquina', 'gemelo', 'core', 'acarreo', 'potencia', 'cardio'] as $tipo) {
            $guia = ExercisePatternService::guide($tipo);
            $this->assertNotNull($guia, $tipo);
            $this->assertTrue(count($guia['pasos']) >= 3, "$tipo: pasos");
            $this->assertTrue(count($guia['errores']) >= 2, "$tipo: errores");
            $this->assertTrue((string) $guia['frase'] !== '' && (string) $guia['respira'] !== '', "$tipo: frase y respira");
        }
    }

    public function testElNombreDelDiaMandaSobreLosEjercicios(): void
    {
        $this->assertSame('empuje', WarmupService::dayType('Día A — Empuje', ['sentadilla']));
        $this->assertSame('tiron', WarmupService::dayType('Tirón', []));
        $this->assertSame('pierna', WarmupService::dayType('Día C — Pierna', []));
        $this->assertSame('full_body', WarmupService::dayType('Día B — Full body', []));
        $this->assertSame('torso', WarmupService::dayType('Torso', []));
    }

    public function testSinNombreSeDeducePorLosEjercicios(): void
    {
        $this->assertSame('empuje', WarmupService::dayType('Día 1', ['empuje_horizontal', 'empuje_vertical', 'triceps', 'core']));
        $this->assertSame('tiron', WarmupService::dayType('Día 2', ['traccion_vertical', 'traccion_horizontal', 'biceps']));
        $this->assertSame('pierna', WarmupService::dayType('Día 3', ['sentadilla', 'bisagra', 'gemelo', 'core']));
        $this->assertSame('torso', WarmupService::dayType('Día 4', ['empuje_horizontal', 'traccion_horizontal']));
        $this->assertSame('full_body', WarmupService::dayType('Lunes', ['sentadilla', 'empuje_horizontal', 'traccion_horizontal']));
        $this->assertSame('general', WarmupService::dayType('Libre', ['cardio']));
    }

    public function testEscaleraConBarraHastaElPesoDeHoy(): void
    {
        $sets = WarmupService::rampSets(100.0, 'barbell', true);

        $this->assertSame([20.0, 40.0, 60.0, 80.0], array_map(static fn (array $s): float => $s['kg'], $sets));
        $this->assertSame([10, 8, 5, 3], array_map(static fn (array $s): int => $s['reps'], $sets));
        $this->assertSame('Barra vacía', $sets[0]['label']);
    }

    public function testNingunaSerieLlegaAlPesoDeTrabajoYSiempreSube(): void
    {
        foreach ([[22.5, 'barbell'], [45.0, 'barbell'], [61.0, 'barbell'], [14.0, 'dumbbell'], [32.0, 'dumbbell'], [55.0, 'machine'], [8.0, 'cable']] as [$kg, $eq]) {
            foreach ([true, false] as $first) {
                $previo = 0.0;
                foreach (WarmupService::rampSets($kg, $eq, $first) as $s) {
                    $this->assertTrue($s['kg'] < $kg, "$kg $eq: {$s['kg']} por debajo");
                    $this->assertTrue($s['kg'] > $previo, "$kg $eq: sube");
                    $previo = $s['kg'];
                }
            }
        }
    }

    public function testMancuernasRedondeanADosKilos(): void
    {
        $sets = WarmupService::rampSets(30.0, 'dumbbell', true);

        $this->assertSame([12.0, 18.0, 24.0], array_map(static fn (array $s): float => $s['kg'], $sets));
    }

    public function testSinPesoDeReferenciaSeIndicaPorSensaciones(): void
    {
        $sets = WarmupService::rampSets(null, 'barbell', true);

        $this->assertCount(2, $sets);
        $this->assertNull($sets[0]['kg']);
        $this->assertSame(10, $sets[0]['reps']);
    }

    public function testCalentamientoDeUnDiaDeEmpuje(): void
    {
        $w = WarmupService::build('Día A — Empuje', [
            $this->ex(29, 'Elevaciones laterales', 'shoulders', 'dumbbell', 8.0),
            $this->ex(1, 'Press de banca con barra', 'chest', 'barbell', 80.0),
            $this->ex(27, 'Press militar con mancuernas', 'shoulders', 'dumbbell', 20.0),
            $this->ex(26, 'Press militar con barra', 'shoulders', 'barbell', 50.0),
            $this->ex(42, 'Extensión de tríceps en polea', 'triceps', 'cable', 25.0),
        ]);

        $this->assertSame('empuje', $w['type']);
        $this->assertSame('Empuje', $w['label']);
        $this->assertCount(4, $w['drills']);
        $this->assertCount(2, $w['ramps'], 'solo los dos primeros ejercicios grandes');
        $this->assertSame(1, $w['ramps'][0]['exercise_id'], 'el aislamiento no lleva aproximación');
        $this->assertSame(27, $w['ramps'][1]['exercise_id']);
        $this->assertSame([20.0, 30.0, 47.5, 62.5], array_map(static fn (array $s): float => $s['kg'], $w['ramps'][0]['sets']));
        $this->assertCount(1, $w['ramps'][1]['sets'], 'el segundo, ya caliente, con menos series');
        $this->assertTrue($w['minutes'] >= 10);
    }

    public function testUnDiaSoloDeAislamientoNoTieneAproximacion(): void
    {
        $w = WarmupService::build('Brazos', [
            $this->ex(35, 'Curl con barra', 'biceps', 'barbell', 30.0),
            $this->ex(42, 'Extensión de tríceps en polea', 'triceps', 'cable', 25.0),
        ]);

        $this->assertSame('torso', $w['type']);
        $this->assertSame([], $w['ramps']);
    }
}
