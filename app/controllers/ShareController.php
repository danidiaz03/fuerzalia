<?php
/**
 * Fuerzalia - Tarjeta de progreso semanal para compartir.
 */

declare(strict_types=1);

final class ShareController extends Controller
{
    protected string $activeNav = 'dashboard';

    /** GET /compartir */
    public function index(): void
    {
        $this->requireAuth();

        $this->pageTitle = 'Compartir mi semana';
        $this->render('share/index', [
            'gdAvailable' => ShareCardService::isAvailable(),
        ]);
    }

    /** GET /compartir/semana.png */
    public function image(): void
    {
        $user = $this->requireAuth();

        if (!ShareCardService::isAvailable()) {
            http_response_code(501);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Este hosting no tiene la extensión GD de PHP instalada: no se puede generar la imagen.\n";

            return;
        }

        $data = ShareCardService::weeklyData((int) $user['id']);
        $png  = ShareCardService::render($data);

        header('Content-Type: image/png');
        header('Content-Disposition: inline; filename="fuerzalia-semana.png"');
        // Depende de datos personales que cambian a diario: nunca en caché compartida.
        header('Cache-Control: private, max-age=0, no-store');
        echo $png;
    }
}
