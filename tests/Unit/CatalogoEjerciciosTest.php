<?php
/**
 * El catálogo: cada ejercicio añadido tiene su propia técnica, y cae en la
 * familia de movimiento que le toca.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class CatalogoEjerciciosTest extends TestCase
{
    /** @return array<string, array{0:string, 1:string}> nombre => grupo y material */
    private function filas(string $archivo): array
    {
        preg_match_all("/^\(NULL, '([^']+)',\s*'(\w+)',\s*'(\w+)',/mu", (string) file_get_contents(BASE_PATH . '/database' . $archivo), $m, PREG_SET_ORDER);
        $filas = [];
        foreach ($m as [, $nombre, $grupo, $material]) {
            $this->assertTrue(!isset($filas[$nombre]), $nombre . ' está repetido');
            $filas[$nombre] = [$grupo, $material];
        }

        return $filas;
    }

    public function testCadaEjercicioNuevoTieneSuTecnicaYEstaEnLosDatosIniciales(): void
    {
        $nuevos   = $this->filas('/migrations/2026-12-29-mas-ejercicios.sql');
        $iniciales = $this->filas('/seeds.sql');
        $tecnicas = require APP_PATH . '/data/tecnica-ejercicios.php';

        $this->assertTrue(count($nuevos) > 40);
        $this->assertSame([], array_keys(array_diff_key($nuevos, $tecnicas)), 'nuevos sin técnica');
        $this->assertSame([], array_keys(array_diff_key($tecnicas, $iniciales)), 'técnicas sin ejercicio');

        foreach ($nuevos as $nombre => $datos) {
            $this->assertSame($datos, $iniciales[$nombre] ?? null, $nombre . ' en seeds.sql');
            $this->assertTrue(isset(Exercise::MUSCLE_GROUPS[$datos[0]], Exercise::EQUIPMENT[$datos[1]]), $nombre);
            $guia = ExercisePatternService::guideFor($nombre, $datos[0]);
            $this->assertSame($tecnicas[$nombre]['pasos'], $guia['pasos'], $nombre . ' enseña su técnica');
            $this->assertTrue($guia['titulo'] === '' && $guia['frase'] !== '' && $guia['respira'] !== '' && count($guia['errores']) >= 2, $nombre);
        }
    }

    public function testTodoElCatalogoTieneTecnicaPropiaOLaDeSuTipoEsJustoLaSuya(): void
    {
        // En estos, la guía del tipo está escrita para ese ejercicio.
        $deTipo = ['Sentadilla trasera', 'Hip thrust', 'Press de banca con barra', 'Press militar con barra', 'Remo con barra',
            'Aperturas con mancuernas', 'Elevaciones laterales', 'Curl con barra', 'Elevación de talones de pie'];
        $tecnicas = require APP_PATH . '/data/tecnica-ejercicios.php';
        $sinTecnica = array_keys(array_diff_key($this->filas('/seeds.sql'), $tecnicas));

        sort($deTipo);
        sort($sinTecnica);
        $this->assertSame($deTipo, $sinTecnica);
    }

    public function testLaRutinaDeEjemploNoInventaEjercicios(): void
    {
        // Si un nombre no está en el catálogo, se crearía uno repetido.
        $deEjemplo = (new ReflectionClassConstant(DemoDataService::class, 'EXERCISES'))->getValue();
        $this->assertSame([], array_values(array_diff(array_column($deEjemplo, 'name'), array_keys($this->filas('/seeds.sql')))));
    }

    public function testSeFiltraPorMaterialMusculoYPalabras(): void
    {
        $jalon = ['name' => 'Jalón al pecho', 'muscle_group' => 'back', 'equipment' => 'cable'];
        $goblet = ['name' => 'Sentadilla goblet', 'muscle_group' => 'legs', 'equipment' => 'dumbbell'];

        // Material y músculo, solos y juntos.
        $this->assertTrue(Exercise::matches($jalon, '', null, 'cable'));
        $this->assertFalse(Exercise::matches($jalon, '', null, 'machine'));
        $this->assertTrue(Exercise::matches($jalon, '', 'back', 'cable'));
        $this->assertFalse(Exercise::matches($jalon, '', 'chest', 'cable'));

        // Palabras sueltas, sin acentos, en cualquier orden y con plurales.
        foreach (['jalon', 'PECHO jalón', 'espalda polea', 'jalones polea' => false, 'poleas', 'jalon con polea', ''] as $clave => $busca) {
            [$texto, $esperado] = is_string($clave) ? [$clave, $busca] : [$busca, true];
            $this->assertSame($esperado, Exercise::matches($jalon, $texto), $texto);
        }
        $this->assertTrue(Exercise::matches($goblet, 'sentadillas con mancuernas'));
        $this->assertFalse(Exercise::matches($goblet, 'sentadilla barra'));
    }

    public function testLosNuevosCaenEnSuFamilia(): void
    {
        foreach ([
            ['Pec deck', 'chest', 'pecho_aislado'], ['Pájaros en máquina', 'shoulders', 'hombro_aislado'], ['Remo al mentón', 'shoulders', 'hombro_aislado'],
            ['Press Pallof', 'core', 'core'], ['Elevación de rodillas en silla romana', 'core', 'core'], ['Curl nórdico', 'hamstrings', 'pierna_maquina'],
            ['Extensión lumbar en máquina', 'back', 'bisagra'], ['Fondos de tríceps en máquina', 'triceps', 'triceps'], ['Aductores en máquina', 'legs', 'pierna_maquina'],
            ['Abducción de cadera en polea', 'glutes', 'pierna_maquina'], ['Esquí ergómetro', 'cardio', 'cardio'], ['Remo en barra T', 'back', 'traccion_horizontal'],
        ] as [$nombre, $grupo, $tipo]) {
            $this->assertSame($tipo, ExercisePatternService::classify($nombre, $grupo), $nombre);
        }
    }

    public function testSinTecnicaPropiaSeUsaLaDeSuTipo(): void
    {
        $this->assertSame(ExercisePatternService::guide('empuje_horizontal'), ExercisePatternService::guideFor('Press de banca con barra', 'chest'));
    }
}
