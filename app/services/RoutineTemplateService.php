<?php
/**
 * Fuerzalia - Plantillas de rutina para empezar.
 *
 * Tres estructuras clásicas con series, repeticiones y descansos
 * razonables para alguien que empieza. Los ejercicios se buscan en el
 * catálogo global por su nombre exacto: si alguno no estuviera (una
 * instalación con seeds recortados), se salta y se avisa, en vez de
 * fallar toda la rutina.
 *
 * Cada ejercicio es [nombre, series, reps mínimas, reps máximas, descanso en segundos].
 */

declare(strict_types=1);

final class RoutineTemplateService
{
    /**
     * @var array<string, array{name:string, days_label:string, summary:string, for:string,
     *      days:array<int, array{name:string, exercises:array<int, array{0:string,1:int,2:int,3:int,4:int}>}>}>
     */
    public const TEMPLATES = [
        'fullbody3' => [
            'name'       => 'Full body · 3 días',
            'days_label' => '3 días por semana',
            'summary'    => 'Todo el cuerpo en cada sesión. Lo más eficaz para empezar: aprendes los básicos y progresas rápido con poco tiempo.',
            'for'        => 'Si puedes entrenar 3 días o llevas menos de un año',
            'days'       => [
                ['name' => 'Día A · Full body', 'exercises' => [
                    ['Sentadilla trasera',            3, 6, 8, 150],
                    ['Press de banca con barra',      3, 6, 8, 120],
                    ['Remo con barra',                3, 8, 10, 90],
                    ['Press militar con mancuernas',  2, 10, 12, 90],
                    ['Crunch abdominal',              3, 12, 15, 60],
                ]],
                ['name' => 'Día B · Full body', 'exercises' => [
                    ['Peso muerto convencional',      3, 5, 6, 180],
                    ['Press inclinado con mancuernas', 3, 8, 10, 90],
                    ['Jalón al pecho',                3, 8, 12, 90],
                    ['Zancadas con mancuernas',       2, 10, 12, 90],
                    ['Curl con mancuernas',           2, 10, 12, 60],
                ]],
                ['name' => 'Día C · Full body', 'exercises' => [
                    ['Prensa de piernas',             3, 10, 12, 120],
                    ['Press de banca con mancuernas', 3, 8, 10, 90],
                    ['Remo en polea baja',            3, 10, 12, 90],
                    ['Hip thrust',                    3, 8, 12, 90],
                    ['Elevaciones laterales',         3, 12, 15, 60],
                    ['Extensión de tríceps en polea', 2, 10, 12, 60],
                ]],
            ],
        ],
        'torsopierna4' => [
            'name'       => 'Torso / Pierna · 4 días',
            'days_label' => '4 días por semana',
            'summary'    => 'Dos días de torso y dos de pierna. Más volumen por grupo muscular que el full body y cada músculo se trabaja dos veces por semana.',
            'for'        => 'Si puedes entrenar 4 días y ya conoces los básicos',
            'days'       => [
                ['name' => 'Torso A', 'exercises' => [
                    ['Press de banca con barra',       4, 6, 8, 120],
                    ['Remo con barra',                 4, 6, 8, 120],
                    ['Press militar con mancuernas',   3, 8, 10, 90],
                    ['Jalón al pecho',                 3, 10, 12, 90],
                    ['Curl con barra',                 2, 10, 12, 60],
                    ['Extensión de tríceps con cuerda', 2, 10, 12, 60],
                ]],
                ['name' => 'Pierna A', 'exercises' => [
                    ['Sentadilla trasera',             4, 6, 8, 150],
                    ['Peso muerto rumano',             3, 8, 10, 120],
                    ['Prensa de piernas',              3, 10, 12, 90],
                    ['Curl femoral tumbado',           3, 10, 12, 75],
                    ['Elevación de talones de pie',    4, 12, 15, 60],
                ]],
                ['name' => 'Torso B', 'exercises' => [
                    ['Press inclinado con mancuernas', 4, 8, 10, 90],
                    ['Dominadas',                      4, 6, 10, 120],
                    ['Press militar con barra',        3, 6, 8, 120],
                    ['Remo en polea baja',             3, 10, 12, 90],
                    ['Elevaciones laterales',          3, 12, 15, 60],
                    ['Curl martillo',                  2, 10, 12, 60],
                ]],
                ['name' => 'Pierna B', 'exercises' => [
                    ['Peso muerto convencional',       3, 4, 6, 180],
                    ['Sentadilla frontal',             3, 6, 8, 150],
                    ['Hip thrust',                     3, 8, 12, 90],
                    ['Extensión de cuádriceps',        3, 12, 15, 60],
                    ['Elevación de talones sentado',   3, 12, 15, 60],
                    ['Crunch en polea',                3, 12, 15, 60],
                ]],
            ],
        ],
        'ppl6' => [
            'name'       => 'Empuje / Tirón / Pierna · 6 días',
            'days_label' => '6 días por semana',
            'summary'    => 'Empuje (pecho, hombro, tríceps), tirón (espalda, bíceps) y pierna, dos vueltas por semana. Mucho volumen: exige constancia y descanso.',
            'for'        => 'Si entrenas casi a diario y ya tienes experiencia',
            'days'       => [
                ['name' => 'Empuje A', 'exercises' => [
                    ['Press de banca con barra',       4, 5, 8, 150],
                    ['Press militar con mancuernas',   3, 8, 10, 90],
                    ['Press inclinado con mancuernas', 3, 8, 12, 90],
                    ['Elevaciones laterales',          3, 12, 15, 60],
                    ['Extensión de tríceps en polea',  3, 10, 12, 60],
                ]],
                ['name' => 'Tirón A', 'exercises' => [
                    ['Peso muerto convencional',       3, 4, 6, 180],
                    ['Dominadas',                      3, 6, 10, 120],
                    ['Remo con barra',                 3, 8, 10, 90],
                    ['Face pull',                      3, 12, 15, 60],
                    ['Curl con barra',                 3, 8, 12, 60],
                ]],
                ['name' => 'Pierna A', 'exercises' => [
                    ['Sentadilla trasera',             4, 6, 8, 150],
                    ['Peso muerto rumano',             3, 8, 10, 120],
                    ['Prensa de piernas',              3, 10, 12, 90],
                    ['Curl femoral tumbado',           3, 10, 12, 75],
                    ['Elevación de talones de pie',    4, 12, 15, 60],
                ]],
                ['name' => 'Empuje B', 'exercises' => [
                    ['Press militar con barra',        4, 5, 8, 150],
                    ['Press de banca con mancuernas',  3, 8, 12, 90],
                    ['Fondos en paralelas',            3, 8, 12, 90],
                    ['Elevaciones laterales en polea', 3, 12, 15, 60],
                    ['Press francés',                  3, 10, 12, 60],
                ]],
                ['name' => 'Tirón B', 'exercises' => [
                    ['Remo Pendlay',                   4, 6, 8, 120],
                    ['Jalón al pecho',                 3, 10, 12, 90],
                    ['Remo con mancuerna a una mano',  3, 10, 12, 75],
                    ['Pájaros (deltoides posterior)',  3, 12, 15, 60],
                    ['Curl con mancuernas',            3, 10, 12, 60],
                ]],
                ['name' => 'Pierna B', 'exercises' => [
                    ['Sentadilla frontal',             3, 6, 8, 150],
                    ['Hip thrust',                     4, 8, 12, 90],
                    ['Sentadilla búlgara',             3, 10, 12, 90],
                    ['Curl femoral sentado',           3, 10, 12, 75],
                    ['Elevación de talones sentado',   3, 12, 15, 60],
                ]],
            ],
        ],
    ];

    /** ¿Existe esa plantilla? */
    public static function exists(string $key): bool
    {
        return isset(self::TEMPLATES[$key]);
    }

    /**
     * Crea la rutina de una plantilla para el usuario, con sus días y
     * ejercicios. Todo en una transacción: o se crea entera o nada.
     *
     * @param string $origin de dónde sale, para la descripción («desde la bienvenida», «desde la biblioteca»)
     * @return array{routine_id:int, skipped:string[]} id de la rutina y
     *         nombres de ejercicios que no estaban en el catálogo
     * @throws InvalidArgumentException si la plantilla no existe
     */
    public static function create(int $userId, string $key, string $origin = 'desde la bienvenida'): array
    {
        if (!self::exists($key)) {
            throw new InvalidArgumentException('Esa plantilla no existe.');
        }

        $template = self::TEMPLATES[$key];
        $catalog  = self::catalogIds($template);
        $skipped  = [];

        $routineId = Database::transaction(static function () use ($userId, $template, $catalog, $origin, &$skipped): int {
            $routineId = Routine::createFor(
                $userId,
                $template['name'],
                $template['summary'] . ' Creada ' . $origin . ': cámbiale lo que quieras.'
            );

            foreach ($template['days'] as $day) {
                $dayId = RoutineDay::addTo($routineId, $day['name']);

                foreach ($day['exercises'] as [$name, $sets, $repsMin, $repsMax, $rest]) {
                    if (!isset($catalog[$name])) {
                        $skipped[] = $name;

                        continue;
                    }

                    RoutineExercise::addTo($dayId, $catalog[$name], [
                        'target_sets'     => $sets,
                        'target_reps_min' => $repsMin,
                        'target_reps_max' => $repsMax,
                        'target_rest_sec' => $rest,
                    ]);
                }
            }

            return $routineId;
        });

        return ['routine_id' => $routineId, 'skipped' => array_values(array_unique($skipped))];
    }

    /**
     * Ids de los ejercicios globales que usa la plantilla, por nombre exacto.
     * Una sola consulta con IN en vez de una por ejercicio.
     *
     * @param array<string, mixed> $template
     * @return array<string, int> nombre => id
     */
    private static function catalogIds(array $template): array
    {
        $names = [];

        foreach ($template['days'] as $day) {
            foreach ($day['exercises'] as $exercise) {
                $names[$exercise[0]] = true;
            }
        }

        $names = array_keys($names);

        if ($names === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($names), '?'));

        $rows = Database::fetchAll(
            'SELECT id, name FROM exercises WHERE user_id IS NULL AND name IN (' . $placeholders . ')',
            $names
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['name']] = (int) $row['id'];
        }

        return $map;
    }
}
