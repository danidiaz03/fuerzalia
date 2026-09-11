<?php
/**
 * Fuerzalia - Batch cooking: raciones cocinadas de una receta.
 *
 * «Cociné cinco raciones de lentejas el lunes». Cada vez que esa receta
 * va al diario se descuentan raciones del lote más antiguo que siga
 * vivo, que es como se come en la vida real: lo de antes primero.
 */

declare(strict_types=1);

final class RecipeBatch extends Model
{
    protected static string $table = 'recipe_batches';

    /** A partir de aquí conviene avisar de que lleva días en la nevera. */
    public const STALE_DAYS = 4;

    // -----------------------------------------------------------------
    // Descuento (lógica pura, sin base de datos)
    // -----------------------------------------------------------------

    /**
     * Reparte un consumo de raciones entre los lotes abiertos, del más
     * antiguo al más nuevo.
     *
     * Trabaja solo con números para poder probarlo sin base de datos:
     * entra la lista de raciones que quedan en cada lote y salen las que
     * quedarán, cuánto se ha descontado de cada uno y lo que no ha
     * cabido en ningún lote (se comió algo recién hecho, por ejemplo).
     *
     * @param array<int, float> $servingsLeft raciones vivas de cada lote, en orden
     * @return array{left:array<int, float>, taken:array<int, float>, missing:float, used:float}
     */
    public static function distribute(array $servingsLeft, float $servings): array
    {
        $pending = max(0.0, round($servings, 2));
        $left    = [];
        $taken   = [];
        $used    = 0.0;

        foreach ($servingsLeft as $index => $available) {
            $available = max(0.0, (float) $available);
            $take      = min($available, $pending);

            $left[$index]  = round($available - $take, 2);
            $taken[$index] = round($take, 2);

            $pending = round($pending - $take, 2);
            $used   += $take;
        }

        return [
            'left'    => $left,
            'taken'   => $taken,
            'missing' => round(max(0.0, $pending), 2),
            'used'    => round($used, 2),
        ];
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Lotes con raciones pendientes de una receta, del más antiguo al
     * más nuevo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function openFor(int $recipeId, int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM recipe_batches
             WHERE recipe_id = ? AND user_id = ? AND servings_left > 0
             ORDER BY cooked_on ASC, id ASC',
            [$recipeId, $userId]
        );
    }

    /**
     * Resumen del lote vivo de cada receta del usuario, indexado por
     * receta: raciones que quedan, día en que se cocinó y si ya lleva
     * demasiados días.
     *
     * @return array<int, array{servings_left:float, cooked_on:string, days:int, stale:bool}>
     */
    public static function summaryFor(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT recipe_id,
                    SUM(servings_left) AS servings_left,
                    MIN(cooked_on)     AS cooked_on
             FROM recipe_batches
             WHERE user_id = ? AND servings_left > 0
             GROUP BY recipe_id',
            [$userId]
        );

        $summary = [];

        foreach ($rows as $row) {
            $cookedOn = (string) $row['cooked_on'];
            $days     = self::daysSince($cookedOn);

            $summary[(int) $row['recipe_id']] = [
                'servings_left' => round((float) $row['servings_left'], 2),
                'cooked_on'     => $cookedOn,
                'days'          => $days,
                'stale'         => $days >= self::STALE_DAYS,
            ];
        }

        return $summary;
    }

    /** Días transcurridos desde una fecha (0 si es hoy o el futuro). */
    public static function daysSince(string $date, ?string $reference = null): int
    {
        $from = strtotime($date . ' 00:00:00');
        $to   = strtotime(($reference ?? today()) . ' 00:00:00');

        if ($from === false || $to === false) {
            return 0;
        }

        return (int) max(0, floor(($to - $from) / 86400));
    }

    /**
     * Frase para el listado de recetas: «Quedan 3 raciones (cocinada el lunes)».
     *
     * @param array{servings_left:float, cooked_on:string, days:int, stale:bool} $batch
     */
    public static function describe(array $batch): string
    {
        $servings = (float) $batch['servings_left'];
        $decimals = $servings == floor($servings) ? 0 : 2;

        // «el lunes» si fue esta semana; si no, el día y el mes, que es lo
        // que hace falta para saber si todavía se puede comer.
        $cookedOn = (string) $batch['cooked_on'];
        $when     = (int) $batch['days'] < 7
            ? self::weekdayName($cookedOn)
            : 'el ' . format_date($cookedOn, 'd/m');

        return 'Quedan ' . plural($servings, 'ración', 'raciones', $decimals)
            . ' (cocinada ' . $when . ')';
    }

    /** «el lunes», «el martes»… a partir de una fecha. */
    public static function weekdayName(string $date): string
    {
        $names = ['el lunes', 'el martes', 'el miércoles', 'el jueves', 'el viernes', 'el sábado', 'el domingo'];
        $time  = strtotime($date);

        if ($time === false) {
            return 'hace poco';
        }

        return $names[((int) date('N', $time)) - 1] ?? 'hace poco';
    }

    // -----------------------------------------------------------------
    // Altas, descuentos y bajas
    // -----------------------------------------------------------------

    /**
     * Apunta una tanda cocinada.
     *
     * @return int id del lote, o 0 si la receta no es del usuario
     */
    public static function cook(int $recipeId, int $userId, string $cookedOn, float $servings): int
    {
        if (Recipe::findForUser($recipeId, $userId) === null) {
            return 0;
        }

        $servings = round(max(0.25, min(99.0, $servings)), 2);

        return Database::insert('recipe_batches', [
            'user_id'        => $userId,
            'recipe_id'      => $recipeId,
            'cooked_on'      => $cookedOn,
            'servings_total' => $servings,
            'servings_left'  => $servings,
        ]);
    }

    /**
     * Descuenta raciones de los lotes abiertos al registrar la receta en
     * el diario. Los lotes que se quedan a cero se borran: ya no aportan
     * nada y ensuciarían el listado.
     *
     * @return float raciones que se han podido descontar
     */
    public static function consume(int $recipeId, int $userId, float $servings): float
    {
        $batches = self::openFor($recipeId, $userId);

        if ($batches === [] || $servings <= 0) {
            return 0.0;
        }

        $result = self::distribute(
            array_map(static fn (array $row): float => (float) $row['servings_left'], $batches),
            $servings
        );

        Database::transaction(static function () use ($batches, $result): void {
            foreach ($batches as $index => $batch) {
                if (($result['taken'][$index] ?? 0.0) <= 0) {
                    continue;
                }

                if (($result['left'][$index] ?? 0.0) <= 0) {
                    Database::delete('recipe_batches', ['id' => (int) $batch['id']]);
                    continue;
                }

                Database::update(
                    'recipe_batches',
                    ['servings_left' => $result['left'][$index]],
                    ['id' => (int) $batch['id']]
                );
            }
        });

        return $result['used'];
    }

    /** Tira un lote (se acabó, se estropeó o se apuntó mal). */
    public static function discard(int $id, int $userId): bool
    {
        return self::deleteForUser($id, $userId) > 0;
    }

    /**
     * Lotes vivos del usuario con el nombre de la receta, para la lista
     * de recetas y el aviso de «esto lleva días hecho».
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listFor(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT b.*, r.name AS recipe_name
             FROM recipe_batches b
             INNER JOIN recipes r ON r.id = b.recipe_id
             WHERE b.user_id = ? AND b.servings_left > 0
             ORDER BY b.cooked_on ASC, b.id ASC',
            [$userId]
        );

        foreach ($rows as $index => $row) {
            $days = self::daysSince((string) $row['cooked_on']);

            $rows[$index]['days']  = $days;
            $rows[$index]['stale'] = $days >= self::STALE_DAYS;
        }

        return $rows;
    }
}
