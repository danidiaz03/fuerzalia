<?php
/**
 * Fuerzalia - Informe mensual (/informes).
 *
 * Tres formatos del mismo contenido:
 *   - /informes            lista de meses disponibles
 *   - /informes/{aaaa-mm}  página pensada para imprimir/guardar como PDF
 *                          desde el navegador (CSS @media print)
 *   - /informes/{aaaa-mm}/pdf  el mismo contenido como PDF de verdad,
 *                          generado en PHP puro con PdfWriter
 *
 * Y un enlace para mandárselo al entrenador, si el usuario tiene uno
 * activo: se apunta en `shared_reports` y el entrenador lo ve en la
 * ficha del cliente (TrainerController@show ya lo consulta).
 */

declare(strict_types=1);

final class ReportController extends Controller
{
    protected string $activeNav = 'informes';
    protected string $pageTitle = 'Informe mensual';

    /** GET /informes */
    public function index(): void
    {
        $user = $this->requireAuth();

        $userId = (int) $user['id'];
        $months = ReportService::availableMonths($userId);

        // El mes que se ve (?mes=aaaa-mm): uno de los que tienen datos;
        // si no se pide ninguno, el más reciente. Se compara con el anterior.
        $month = (string) input('mes', '');
        if (!in_array($month, $months, true)) {
            $month = $months[0] ?? '';
        }

        $report = $previous = null;
        if ($month !== '') {
            $report = ReportService::buildFor($userId, $month);
            $previous = ReportService::buildFor($userId, date('Y-m', strtotime($month . '-01 -1 month')));
        }

        $this->pageTitle = 'Informes';
        $this->render('reports/index', [
            'months'   => $months,
            'month'    => $month,
            'report'   => $report,
            'previous' => $previous,
            'coaches'  => $month === '' ? [] : CoachClient::coachesOf($userId),
        ]);
    }

    /** GET /informes/{mes} */
    public function show(string $mes): void
    {
        $user = $this->requireAuth();
        $this->assertValidMonth($mes);

        $report = ReportService::buildFor((int) $user['id'], $mes);
        $coaches = CoachClient::coachesOf((int) $user['id']);

        $this->pageTitle = 'Informe de ' . $report['label'];
        $this->render('reports/show', [
            'report'  => $report,
            'coaches' => $coaches,
            'isCoachView' => false,
        ], false);
    }

    /** GET /informes/{mes}/pdf */
    public function pdf(string $mes): void
    {
        $user = $this->requireAuth();
        $this->assertValidMonth($mes);

        $report = ReportService::buildFor((int) $user['id'], $mes);
        $bytes = ReportPdfService::render((string) $user['name'], $report);

        $this->streamPdf($bytes, 'fuerzalia-informe-' . $mes . '.pdf');
    }

    /** POST /informes/{mes}/entrenador */
    public function shareWithCoach(string $mes): void
    {
        $user = $this->requireAuth();
        $this->assertValidMonth($mes);

        $coaches = CoachClient::coachesOf((int) $user['id']);

        if ($coaches === []) {
            flash('error', 'No tienes ningún entrenador activo.');
            redirect('/informes/' . $mes);
        }

        foreach ($coaches as $coach) {
            Database::query(
                'INSERT INTO shared_reports (user_id, coach_id, report_month) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE shared_at = NOW()',
                [(int) $user['id'], (int) $coach['coach_id'], $mes]
            );
        }

        flash('success', 'Informe enviado a tu entrenador.');
        redirect('/informes?mes=' . $mes);
    }

    /** GET /entrenador/clientes/{id}/informes/{mes}: lo que ve el entrenador. */
    public function showForClient(string $id, string $mes): void
    {
        $user = $this->requireCoach();
        $clientId = (int) $id;
        $client = $this->requireCoachOf($clientId);
        $this->assertValidMonth($mes);

        $shared = Database::value(
            'SELECT COUNT(*) FROM shared_reports WHERE user_id = ? AND coach_id = ? AND report_month = ?',
            [$clientId, (int) $user['id'], $mes]
        ) > 0;

        if (!$shared) {
            flash('error', 'Ese cliente no te ha compartido el informe de ese mes.');
            redirect('/entrenador/clientes/' . $clientId);
        }

        $report = ReportService::buildFor($clientId, $mes);

        $this->pageTitle = 'Informe de ' . $client['name'] . ' · ' . $report['label'];
        $this->render('reports/show', [
            'report'  => $report,
            'coaches' => [],
            'isCoachView' => true,
            'client'  => $client,
        ], false);
    }

    // -----------------------------------------------------------------

    private function assertValidMonth(string $mes): void
    {
        if (!ReportService::isValidMonth($mes)) {
            flash('error', 'Ese mes no es válido.');
            redirect('/informes');
        }
    }

    private function streamPdf(string $bytes, string $filename): never
    {
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Length: ' . strlen($bytes));
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');
        }

        echo $bytes;
        exit;
    }
}
