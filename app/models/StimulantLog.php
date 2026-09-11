<?php
/**
 * Fuerzalia - Cafeína y alcohol.
 *
 * Registro rápido desde el diario, con los valores habituales ya
 * puestos. No es una tabla de «vicios»: se apunta porque afecta al
 * descanso, al peso del día siguiente y —en el caso del alcohol— a las
 * calorías. Los avisos son informativos y con su fuente, sin juzgar a
 * nadie.
 */

declare(strict_types=1);

final class StimulantLog extends Model
{
    protected static string $table = 'stimulant_logs';

    /** Calorías por gramo de alcohol puro (etanol). */
    public const KCAL_PER_G_ALCOHOL = 7.0;

    /** A partir de aquí la EFSA deja de considerar la dosis diaria segura. */
    public const CAFFEINE_DAILY_LIMIT_MG = 400;

    /** Hora a partir de la cual la cafeína suele pesar en el sueño. */
    public const LATE_CAFFEINE_HOUR = 16;

    /**
     * Bebidas con cafeína que se ofrecen de un toque, con los mg
     * habituales de una taza o una lata.
     *
     * @var array<string, array{label:string, mg:int}>
     */
    public const CAFFEINE_PRESETS = [
        'espresso' => ['label' => 'Café solo',   'mg' => 80],
        'coffee'   => ['label' => 'Café con leche', 'mg' => 90],
        'tea'      => ['label' => 'Té',          'mg' => 45],
        'energy'   => ['label' => 'Energética',  'mg' => 80],
        'cola'     => ['label' => 'Refresco de cola', 'mg' => 35],
    ];

    /**
     * Bebidas alcohólicas habituales: gramos de alcohol puro y calorías
     * totales (el alcohol a 7 kcal/g más los azúcares de la bebida).
     *
     * @var array<string, array{label:string, alcohol_g:float, kcal:int}>
     */
    public const ALCOHOL_PRESETS = [
        'beer'       => ['label' => 'Caña de cerveza (200 ml)', 'alcohol_g' => 8.0,  'kcal' => 90],
        'beer_third' => ['label' => 'Tercio de cerveza (330 ml)', 'alcohol_g' => 13.0, 'kcal' => 145],
        'wine'       => ['label' => 'Copa de vino (150 ml)',  'alcohol_g' => 15.0, 'kcal' => 125],
        'spirit'     => ['label' => 'Copa (60 ml)',           'alcohol_g' => 20.0, 'kcal' => 145],
        'vermouth'   => ['label' => 'Vermut (100 ml)',        'alcohol_g' => 12.0, 'kcal' => 145],
    ];

    /** Etiqueta legible de cada tipo. */
    public const KINDS = ['caffeine' => 'Cafeína', 'alcohol' => 'Alcohol'];

    // -----------------------------------------------------------------
    // Registrar
    // -----------------------------------------------------------------

    /**
     * Apunta una bebida con cafeína. No suma calorías al diario: un café
     * solo no tiene, y las de un café con leche ya se apuntan como leche
     * si el usuario quiere.
     */
    public static function addCaffeine(int $userId, string $date, string $label, float $mg, ?string $loggedAt = null): int
    {
        return Database::insert('stimulant_logs', [
            'user_id'   => $userId,
            'log_date'  => $date,
            'logged_at' => $loggedAt ?? date('Y-m-d H:i:s'),
            'kind'      => 'caffeine',
            'label'     => mb_substr(trim($label), 0, 60) ?: 'Café',
            'amount'    => round(max(0.0, min(2000.0, $mg)), 2),
            'unit'      => 'mg',
            'kcal'      => 0,
        ]);
    }

    /**
     * Apunta una bebida alcohólica. Además del registro crea una entrada
     * en el diario con sus calorías (el alcohol también alimenta), y las
     * dos quedan unidas por meal_entry_id para que borrar una borre la otra.
     */
    public static function addAlcohol(
        int $userId,
        string $date,
        string $label,
        float $alcoholGrams,
        float $kcal,
        ?string $loggedAt = null
    ): int {
        $label        = mb_substr(trim($label), 0, 60) ?: 'Bebida alcohólica';
        $alcoholGrams = round(max(0.0, min(500.0, $alcoholGrams)), 2);
        $kcal         = round(max(0.0, min(5000.0, $kcal)), 2);

        return (int) Database::transaction(static function () use ($userId, $date, $label, $alcoholGrams, $kcal, $loggedAt): int {
            $entryId = MealEntry::addEstimated(
                $userId,
                $date,
                MealEntry::mealTypeForHour((int) date('G')),
                $label,
                null,
                ['kcal' => $kcal, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0],
                'quick'
            );

            return Database::insert('stimulant_logs', [
                'user_id'       => $userId,
                'log_date'      => $date,
                'logged_at'     => $loggedAt ?? date('Y-m-d H:i:s'),
                'kind'          => 'alcohol',
                'label'         => $label,
                'amount'        => $alcoholGrams,
                'unit'          => 'g',
                'kcal'          => $kcal,
                'meal_entry_id' => $entryId,
            ]);
        });
    }

    /** Borra un registro y, si tenía calorías en el diario, también la entrada. */
    public static function deleteWithEntry(int $id, int $userId): bool
    {
        $row = self::findForUser($id, $userId);

        if ($row === null) {
            return false;
        }

        Database::transaction(static function () use ($row, $userId): void {
            if ($row['meal_entry_id'] !== null) {
                Database::delete('meal_entries', ['id' => (int) $row['meal_entry_id'], 'user_id' => $userId]);
            }

            Database::delete('stimulant_logs', ['id' => (int) $row['id'], 'user_id' => $userId]);
        });

        return true;
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Lo registrado en un día, con los totales de cada tipo.
     *
     * @return array{rows:array<int, array<string, mixed>>, caffeine_mg:float,
     *               alcohol_g:float, kcal:float, late_caffeine:bool}
     */
    public static function forDay(int $userId, string $date): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM stimulant_logs
             WHERE user_id = ? AND log_date = ?
             ORDER BY logged_at ASC, id ASC',
            [$userId, $date]
        );

        $caffeine = 0.0;
        $alcohol  = 0.0;
        $kcal     = 0.0;
        $late     = false;

        foreach ($rows as $row) {
            if ((string) $row['kind'] === 'caffeine') {
                $caffeine += (float) $row['amount'];

                if ((int) date('G', (int) strtotime((string) $row['logged_at'])) >= self::LATE_CAFFEINE_HOUR) {
                    $late = true;
                }

                continue;
            }

            $alcohol += (float) $row['amount'];
            $kcal    += (float) $row['kcal'];
        }

        return [
            'rows'          => $rows,
            'caffeine_mg'   => round($caffeine, 1),
            'alcohol_g'     => round($alcohol, 1),
            'kcal'          => round($kcal, 1),
            'late_caffeine' => $late,
        ];
    }

    /**
     * Avisos del día: suaves, con su fuente y sin moraleja. Solo salen
     * cuando hay algo registrado que los justifique.
     *
     * @param array{caffeine_mg:float, alcohol_g:float, late_caffeine:bool} $day
     * @return array<int, array{text:string, source:string, tone:string}>
     */
    public static function notesFor(array $day): array
    {
        $notes = [];

        if (($day['late_caffeine'] ?? false) === true) {
            $notes[] = [
                'text'   => 'Has tomado cafeína después de las '
                    . self::LATE_CAFFEINE_HOUR . ':00: puede acortar tu sueño profundo esta noche.',
                'source' => 'Journal of Clinical Sleep Medicine, 2013: 400 mg seis horas antes de acostarse reducen el sueño total.',
                'tone'   => 'info',
            ];
        }

        if ((float) ($day['caffeine_mg'] ?? 0) > self::CAFFEINE_DAILY_LIMIT_MG) {
            $notes[] = [
                'text'   => 'Llevas ' . format_number((float) $day['caffeine_mg'], 0)
                    . ' mg de cafeína hoy, por encima de los ' . self::CAFFEINE_DAILY_LIMIT_MG . ' mg diarios.',
                'source' => 'EFSA, 2015: hasta 400 mg al día no plantean problemas de seguridad en una persona adulta sana.',
                'tone'   => 'warn',
            ];
        }

        if ((float) ($day['alcohol_g'] ?? 0) > 0) {
            $notes[] = [
                'text'   => 'Esta noche recuperas peor y mañana el peso puede subir por agua; no es grasa.',
                'source' => 'El alcohol reduce el sueño REM y altera el equilibrio de líquidos (Ebrahim et al., 2013).',
                'tone'   => 'info',
            ];
        }

        return $notes;
    }

    /**
     * Cafeína y alcohol de los últimos días, por fecha, para el resumen
     * semanal.
     *
     * @return array<string, array{caffeine_mg:float, alcohol_g:float, kcal:float}>
     */
    public static function totalsBetween(int $userId, string $from, string $to): array
    {
        $rows = Database::fetchAll(
            "SELECT log_date,
                    COALESCE(SUM(CASE WHEN kind = 'caffeine' THEN amount ELSE 0 END), 0) AS caffeine_mg,
                    COALESCE(SUM(CASE WHEN kind = 'alcohol'  THEN amount ELSE 0 END), 0) AS alcohol_g,
                    COALESCE(SUM(kcal), 0) AS kcal
             FROM stimulant_logs
             WHERE user_id = ? AND log_date BETWEEN ? AND ?
             GROUP BY log_date
             ORDER BY log_date ASC",
            [$userId, $from, $to]
        );

        $totals = [];

        foreach ($rows as $row) {
            $totals[(string) $row['log_date']] = [
                'caffeine_mg' => round((float) $row['caffeine_mg'], 1),
                'alcohol_g'   => round((float) $row['alcohol_g'], 1),
                'kcal'        => round((float) $row['kcal'], 1),
            ];
        }

        return $totals;
    }
}
