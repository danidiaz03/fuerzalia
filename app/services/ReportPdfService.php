<?php
/**
 * Fuerzalia - El informe mensual en PDF de verdad (botón «Descargar PDF»).
 *
 * Mismo contenido que la vista de imprimir (reports/show.php), pero en
 * un formato sencillo pensado para PDF: sin depender de CSS, con
 * cabeceras, líneas separadoras y rectángulos de color para las barras
 * de macros. Usa PdfWriter, así que no hace falta ninguna librería.
 */

declare(strict_types=1);

final class ReportPdfService
{
    private const MARGIN = 50.0;
    private const BOTTOM = 780.0;

    private const BRAND = [232, 89, 12];
    private const DARK  = [30, 30, 35];
    private const MUTED = [110, 110, 118];

    /** @param array<string, mixed> $report lo que devuelve ReportService::buildFor() */
    public static function render(string $userName, array $report): string
    {
        $pdf = new PdfWriter();
        $pdf->addPage();

        $y = self::MARGIN;

        $y = self::header($pdf, $report['label'], $y);
        $y = self::summarySection($pdf, $report['summary'], $y);
        $y = self::recordsSection($pdf, $report['records'], $y);
        $y = self::weightSection($pdf, $report, $y);

        $y = self::ensureSpace($pdf, $y, 140);
        $y = self::nutritionSection($pdf, $report['nutrition'], $report['water'], $report['sleep'], $y);

        $y = self::ensureSpace($pdf, $y, 100);
        $y = self::achievementsSection($pdf, $report['achievements'], $y);

        $y = self::ensureSpace($pdf, $y, 100);
        self::goalsSection($pdf, $report['goals'], $y);

        self::footerOnAllPages($pdf, $userName);

        return $pdf->output();
    }

    /** Si no cabe lo que viene, salta de página y devuelve el cursor reiniciado. */
    private static function ensureSpace(PdfWriter $pdf, float $y, float $needed): float
    {
        if ($y + $needed > self::BOTTOM) {
            $pdf->addPage();

            return self::MARGIN;
        }

        return $y;
    }

    private static function header(PdfWriter $pdf, string $monthLabel, float $y): float
    {
        $pdf->text(self::MARGIN, $y + 20, 'Fuerzalia', 22, self::BRAND, true);
        $pdf->text(self::MARGIN, $y + 42, 'Informe de ' . $monthLabel, 14, self::DARK, true);
        $pdf->line(self::MARGIN, $y + 54, PdfWriter::PAGE_WIDTH - self::MARGIN, $y + 54, 1.2, self::BRAND);

        return $y + 74;
    }

    /** @param array{sessions:int,days:int,sets:int,volume:float,minutes:int,adherence:int|null} $summary */
    private static function summarySection(PdfWriter $pdf, array $summary, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Resumen del mes', 13, self::DARK, true);
        $y += 20;

        $lines = [
            $summary['sessions'] . ' entrenos en ' . $summary['days'] . ' días',
            $summary['sets'] . ' series · ' . number_format($summary['volume'], 0, ',', '.') . ' kg levantados',
            $summary['minutes'] . ' minutos entrenados',
        ];

        if ($summary['adherence'] !== null) {
            $lines[] = 'Adherencia a la rutina: ' . $summary['adherence'] . '%';
        }

        foreach ($lines as $line) {
            $pdf->text(self::MARGIN, $y, $line, 10, self::DARK);
            $y += 15;
        }

        return $y + 12;
    }

    /** @param array<int, array<string, mixed>> $records */
    private static function recordsSection(PdfWriter $pdf, array $records, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Récords del mes', 13, self::DARK, true);
        $y += 20;

        if ($records === []) {
            $pdf->text(self::MARGIN, $y, 'Sin récords nuevos este mes.', 10, self::MUTED);

            return $y + 24;
        }

        foreach (array_slice($records, 0, 10) as $record) {
            $line = $record['exercise_name'] . ' (' . PersonalRecord::kindLabel($record['kind']) . '): '
                . number_format((float) $record['value'], 1, ',', '.') . ' kg';
            $pdf->text(self::MARGIN, $y, $line, 10, self::DARK);
            $y += 15;
        }

        return $y + 12;
    }

    /** @param array<string, mixed> $report */
    private static function weightSection(PdfWriter $pdf, array $report, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Peso y medidas', 13, self::DARK, true);
        $y += 20;

        $weight = $report['weight'];

        if ($weight['first'] === null) {
            $pdf->text(self::MARGIN, $y, 'No anotaste tu peso este mes.', 10, self::MUTED);
            $y += 15;
        } else {
            $sign = $weight['change'] > 0 ? '+' : '';
            $pdf->text(
                self::MARGIN,
                $y,
                'Peso: ' . number_format($weight['first'], 1, ',', '.') . ' -> ' . number_format($weight['last'], 1, ',', '.')
                    . ' kg (' . $sign . number_format($weight['change'], 2, ',', '.') . ')',
                10,
                self::DARK
            );
            $y += 15;
        }

        foreach ($report['measurements'] as $field => $data) {
            $sign = $data['change'] > 0 ? '+' : '';
            $pdf->text(
                self::MARGIN,
                $y,
                BodyMeasurement::label($field) . ': ' . number_format($data['first'], 1, ',', '.') . ' -> '
                    . number_format($data['last'], 1, ',', '.') . ' cm (' . $sign . number_format($data['change'], 1, ',', '.') . ')',
                10,
                self::DARK
            );
            $y += 15;
        }

        return $y + 12;
    }

    /**
     * @param array{avg_kcal:float,avg_protein:float,avg_carbs:float,avg_fat:float,days_logged:int,total_days:int} $nutrition
     * @param array{avg_ml:int,days_logged:int}|null $water
     * @param array{avg_hours:float,days_logged:int}|null $sleep
     */
    private static function nutritionSection(PdfWriter $pdf, array $nutrition, ?array $water, ?array $sleep, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Nutrición', 13, self::DARK, true);
        $y += 20;

        if ($nutrition['days_logged'] === 0) {
            $pdf->text(self::MARGIN, $y, 'No registraste comidas este mes.', 10, self::MUTED);

            return $y + 24;
        }

        $pdf->text(self::MARGIN, $y, 'Media diaria: ' . number_format($nutrition['avg_kcal'], 0, ',', '.') . ' kcal', 10, self::DARK);
        $y += 15;

        // Barras de macros: proteína, hidratos y grasa, a escala relativa
        // entre ellas (no en gramos absolutos, para que quepan siempre).
        $macros = [
            'Proteína' => $nutrition['avg_protein'],
            'Hidratos' => $nutrition['avg_carbs'],
            'Grasa'    => $nutrition['avg_fat'],
        ];
        $max = max(1.0, max($macros));
        $barMaxWidth = 220.0;

        foreach ($macros as $label => $grams) {
            $pdf->text(self::MARGIN, $y + 8, $label . ' ' . number_format($grams, 0, ',', '.') . ' g', 9, self::DARK);
            $barWidth = max(2.0, ($grams / $max) * $barMaxWidth);
            $pdf->rect(self::MARGIN + 130, $y, $barWidth, 10, self::BRAND);
            $y += 16;
        }

        $pdf->text(
            self::MARGIN,
            $y,
            'Días con comidas registradas: ' . $nutrition['days_logged'] . ' de ' . $nutrition['total_days'],
            10,
            self::MUTED
        );
        $y += 18;

        if ($water !== null) {
            $pdf->text(self::MARGIN, $y, 'Agua: media de ' . $water['avg_ml'] . ' ml/día (' . $water['days_logged'] . ' días registrados)', 10, self::DARK);
            $y += 15;
        }

        if ($sleep !== null) {
            $pdf->text(self::MARGIN, $y, 'Sueño: media de ' . number_format($sleep['avg_hours'], 1, ',', '.') . ' h/noche', 10, self::DARK);
            $y += 15;
        }

        return $y + 10;
    }

    /** @param array<int, array<string, mixed>> $achievements */
    private static function achievementsSection(PdfWriter $pdf, array $achievements, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Logros conseguidos', 13, self::DARK, true);
        $y += 20;

        if ($achievements === []) {
            $pdf->text(self::MARGIN, $y, 'Ningún logro nuevo este mes.', 10, self::MUTED);

            return $y + 24;
        }

        foreach ($achievements as $achievement) {
            $def = AchievementService::DEFINITIONS[$achievement['code']] ?? null;

            if ($def === null) {
                continue;
            }

            $pdf->text(self::MARGIN, $y, $def['title'] . ' (' . date('d/m/Y', strtotime((string) $achievement['earned_at'])) . ')', 10, self::DARK);
            $y += 15;
        }

        return $y + 12;
    }

    /** @param array{active: array<int, array<string, mixed>>, achieved: array<int, array<string, mixed>>} $goals */
    private static function goalsSection(PdfWriter $pdf, array $goals, float $y): float
    {
        $pdf->text(self::MARGIN, $y, 'Metas', 13, self::DARK, true);
        $y += 20;

        if ($goals['achieved'] !== []) {
            foreach ($goals['achieved'] as $goal) {
                $pdf->text(self::MARGIN, $y, 'Cumplida: ' . GoalService::goalTitle($goal), 10, self::DARK);
                $y += 15;
            }
        }

        if ($goals['active'] === []) {
            $pdf->text(self::MARGIN, $y, 'Sin metas activas ahora mismo.', 10, self::MUTED);

            return $y + 15;
        }

        foreach ($goals['active'] as $row) {
            $goal = $row['goal'];
            $progress = $row['progress'];
            $current = $progress['current'] === null ? '—' : number_format($progress['current'], 1, ',', '.');

            $pdf->text(
                self::MARGIN,
                $y,
                GoalService::goalTitle($goal) . ': ' . $current . ' / ' . number_format((float) $goal['target_value'], 1, ',', '.') . ' ' . $goal['unit'],
                10,
                self::DARK
            );
            $y += 15;
        }

        return $y + 10;
    }

    private static function footerOnAllPages(PdfWriter $pdf, string $userName): void
    {
        // PdfWriter no permite volver a una página ya cerrada, así que el
        // pie se añade en cada sección justo antes de decidir si hace
        // falta una página nueva no sería exacto: en su lugar, escribimos
        // un pie sencillo solo en la ÚLTIMA página, con el nombre y la
        // fecha de generación, que es lo que de verdad hace falta.
        $pdf->text(
            self::MARGIN,
            PdfWriter::PAGE_HEIGHT - 30,
            'Fuerzalia · informe de ' . $userName . ' · generado el ' . date('d/m/Y'),
            8,
            self::MUTED
        );
    }
}
