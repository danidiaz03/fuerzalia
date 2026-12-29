<?php
/**
 * Fuerzalia - Calentamiento personalizado del entreno.
 *
 * Se deduce el tipo de día (full body, empuje, tirón, pierna, torso) por el
 * nombre del día de la rutina o, si no lo dice, por sus ejercicios. Con eso
 * se propone:
 *   1. 5 minutos de cardio suave;
 *   2. movilidad y activación propias de ese tipo de día;
 *   3. series de aproximación para los dos primeros ejercicios grandes,
 *      calculadas con el peso que te toca mover hoy en cada uno.
 * Todo es cálculo puro (sin base de datos): el controlador le pasa los
 * ejercicios con su peso de trabajo.
 */

declare(strict_types=1);

final class WarmupService
{
    public const TYPES = [
        'full_body' => 'Full body',
        'empuje'    => 'Empuje',
        'tiron'     => 'Tirón',
        'pierna'    => 'Pierna',
        'torso'     => 'Torso',
        'general'   => 'General',
    ];

    /** Movilidad y activación de cada tipo de día: [ejercicio, dosis, para qué]. */
    private const DRILLS = [
        'empuje' => [
            ['Círculos de brazos', '10 hacia delante y 10 hacia atrás', 'Hombros en marcha'],
            ['Rotación externa con goma', '2 × 15', 'Despierta el manguito rotador'],
            ['Flexiones escapulares', '10', 'Escápulas que se mueven bien'],
            ['Deslizamientos en la pared', '10', 'Brazos arriba sin arquear la espalda'],
        ],
        'tiron' => [
            ['Colgarse de la barra', '2 × 20 s', 'Hombros y agarre listos'],
            ['Face pull con goma', '15', 'Parte de atrás del hombro'],
            ['Gato-camello', '8 lentos', 'Columna que se mueve entera'],
            ['Rotación torácica a cuatro patas', '8 por lado', 'Espalda alta suelta'],
        ],
        'pierna' => [
            ['Balanceo de pierna', '10 por lado, delante-atrás y a los lados', 'Cadera en marcha'],
            ['Tobillo a la pared', '10 por lado', 'Rodilla que pasa la punta sin que suba el talón'],
            ['Puente de glúteo', '12, con 2 s arriba', 'Glúteo encendido antes de cargar'],
            ['Sentadilla sin peso con pausa', '8, con 3 s abajo', 'Encuentra tu postura'],
        ],
        'torso' => [
            ['Círculos de brazos', '10 hacia delante y 10 hacia atrás', 'Hombros en marcha'],
            ['Rotación externa con goma', '2 × 15', 'Despierta el manguito rotador'],
            ['Colgarse de la barra', '20 s', 'Hombros y agarre listos'],
            ['Flexiones escapulares', '10', 'Escápulas que se mueven bien'],
        ],
        'full_body' => [
            ['Gusano', '5', 'Isquios, hombros y core de una vez'],
            ['Zancada con giro', '5 por lado', 'Cadera y espalda alta'],
            ['Sentadilla sin peso', '10', 'Rodillas y tobillos'],
            ['Círculos de brazos', '10 hacia delante y 10 hacia atrás', 'Hombros en marcha'],
        ],
    ];

    /** Qué patrones cuentan como empuje, tirón o pierna. */
    private const REGION = [
        'empuje_horizontal' => 'push', 'empuje_vertical' => 'push', 'pecho_aislado' => 'push',
        'hombro_aislado' => 'push', 'triceps' => 'push',
        'traccion_vertical' => 'pull', 'traccion_horizontal' => 'pull', 'biceps' => 'pull', 'acarreo' => 'pull',
        'sentadilla' => 'legs', 'bisagra' => 'legs', 'zancada' => 'legs', 'gluteo' => 'legs',
        'pierna_maquina' => 'legs', 'gemelo' => 'legs',
    ];

    /** Peso de la barra olímpica, para la primera serie «barra vacía». */
    private const BAR_KG = 20.0;

    /**
     * Calentamiento de un entreno.
     *
     * @param array<int, array{exercise_id:int, name:string, muscle_group:string, equipment:string, work_kg:?float, assisted?:bool}> $exercises
     *        en el orden del entreno; work_kg es el peso que toca hoy (o null)
     * @return array{type:string, label:string, minutes:int, general:string,
     *               drills:array<int, array{name:string, dose:string, why:string}>,
     *               ramps:array<int, array{exercise_id:int, name:string, work_kg:?float, sets:array<int, array{kg:?float, reps:int, label:string}>}>}
     */
    public static function build(string $dayName, array $exercises): array
    {
        $patterns = [];
        foreach ($exercises as $i => $exercise) {
            $patterns[$i] = ExercisePatternService::classify($exercise['name'], $exercise['muscle_group']);
        }

        $type = self::dayType($dayName, array_values($patterns));
        $drillsKey = $type === 'general' ? 'full_body' : $type;

        $drills = array_map(static fn (array $d): array => [
            'name' => $d[0], 'dose' => $d[1], 'why' => $d[2],
        ], self::DRILLS[$drillsKey]);

        // Series de aproximación: los dos primeros ejercicios grandes. El
        // primero con la escalera completa; el segundo, ya caliente, con
        // una o dos series.
        $ramps = [];
        foreach ($exercises as $i => $exercise) {
            if (count($ramps) === 2) {
                break;
            }
            if (!ExercisePatternService::isCompound($patterns[$i])) {
                continue;
            }
            $work = $exercise['work_kg'] !== null && $exercise['work_kg'] > 0 ? (float) $exercise['work_kg'] : null;
            $ramps[] = [
                'exercise_id' => (int) $exercise['exercise_id'],
                'name'        => (string) $exercise['name'],
                'work_kg'     => $work,
                'sets'        => empty($exercise['assisted'])
                    ? self::rampSets($work, (string) $exercise['equipment'], $ramps === [])
                    : [['kg' => null, 'reps' => 6, 'label' => 'Con bastante más ayuda']],
            ];
        }

        $setCount = array_sum(array_map(static fn (array $r): int => count($r['sets']), $ramps));

        return [
            'type'    => $type,
            'label'   => self::TYPES[$type],
            'minutes' => (int) round(5 + count($drills) + $setCount),
            'general' => '5 minutos de cardio suave (bici, elíptica, remo o andar rápido en cuesta) hasta notar calor, sin cansarte.',
            'drills'  => $drills,
            'ramps'   => $ramps,
        ];
    }

    /**
     * Tipo de día. Manda el nombre («Día A — Empuje»); si no lo dice, el
     * reparto de ejercicios entre empuje, tirón y pierna.
     *
     * @param array<int, string> $patterns
     */
    public static function dayType(string $dayName, array $patterns): string
    {
        $n = ExercisePatternService::normalize($dayName);

        $byName = [
            'full_body' => ['full', 'cuerpo completo', 'fullbody'],
            'empuje'    => ['empuje', 'push'],
            'tiron'     => ['tiron', 'jalon', 'traccion', 'pull'],
            'pierna'    => ['pierna', 'leg', 'inferior', 'gluteo'],
            'torso'     => ['torso', 'superior', 'upper'],
        ];
        foreach ($byName as $type => $words) {
            foreach ($words as $word) {
                if (str_contains($n, $word)) {
                    return $type;
                }
            }
        }

        $count = ['push' => 0, 'pull' => 0, 'legs' => 0];
        foreach ($patterns as $pattern) {
            if (isset(self::REGION[$pattern])) {
                $count[self::REGION[$pattern]]++;
            }
            if ($pattern === 'potencia') {
                $count['push']++;
                $count['pull']++;
                $count['legs']++;
            }
        }

        $total = array_sum($count);
        if ($total === 0) {
            return 'general';
        }

        $legShare = $count['legs'] / $total;
        if ($legShare >= 0.7) {
            return 'pierna';
        }
        if ($legShare <= 0.15) {
            $upper = $count['push'] + $count['pull'];
            if ($count['push'] / $upper >= 0.75) {
                return 'empuje';
            }
            if ($count['pull'] / $upper >= 0.75) {
                return 'tiron';
            }

            return 'torso';
        }

        return 'full_body';
    }

    /**
     * Escalera de aproximación hasta el peso de trabajo. Ninguna serie llega
     * al peso de trabajo ni cansa: pocas repeticiones a medida que sube.
     *
     * @return array<int, array{kg:?float, reps:int, label:string}>
     */
    public static function rampSets(?float $workKg, string $equipment, bool $first = true): array
    {
        // Sin peso de referencia (primera vez o peso corporal).
        if ($workKg === null) {
            return $first
                ? [
                    ['kg' => null, 'reps' => 10, 'label' => 'Muy ligero'],
                    ['kg' => null, 'reps' => 5, 'label' => 'Algo más, aún cómodo'],
                ]
                : [['kg' => null, 'reps' => 5, 'label' => 'Ligero']];
        }

        $step = match ($equipment) {
            'barbell'  => 2.5,
            'dumbbell', 'kettlebell' => 2.0,
            'machine', 'cable' => 5.0,
            default    => 2.5,
        };

        $scheme = $first ? [[0.4, 8], [0.6, 5], [0.8, 3]] : [[0.6, 5], [0.8, 2]];
        if (!$first && $workKg < 40) {
            $scheme = [[0.6, 5]];
        }
        if ($first && $workKg < 30) {
            $scheme = [[0.5, 8], [0.75, 4]];
        }

        $sets = [];
        $isBar = $equipment === 'barbell';

        if ($first && $isBar && $workKg >= 40) {
            $sets[] = ['kg' => self::BAR_KG, 'reps' => 10, 'label' => 'Barra vacía'];
        }

        foreach ($scheme as [$percent, $reps]) {
            $kg = floor($workKg * $percent / $step) * $step;
            if ($isBar) {
                $kg = max($kg, self::BAR_KG);
            }
            $kg = round(max($kg, $step), 2);

            $previous = $sets === [] ? 0.0 : (float) end($sets)['kg'];
            if ($kg <= $previous || $kg >= $workKg) {
                continue;
            }
            $sets[] = ['kg' => $kg, 'reps' => $reps, 'label' => (int) round($percent * 100) . ' %'];
        }

        return $sets;
    }
}
