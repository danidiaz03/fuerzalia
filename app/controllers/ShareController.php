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

        $this->pageTitle = 'Compartir tu semana';
        $this->render('share/index', [
            'gdAvailable' => ShareCardService::isAvailable(),
            'parts'       => self::parts(),
        ]);
    }

    /**
     * GET /compartir/semana.png
     *
     * La imagen se guarda en caché una hora (storage/share-cards/): si no
     * está o ha caducado, se encola un trabajo 'share_card' y se procesa
     * en el momento para no hacer esperar a quien la pidió (la misma cola
     * que usa database/cron/trabajos.php si hiciera falta reintentarlo).
     */
    public function image(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (!ShareCardService::isAvailable()) {
            http_response_code(501);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Este hosting no tiene la extensión GD de PHP instalada: no se puede generar la imagen.\n";

            return;
        }

        // Con otros datos u otro color que los de siempre se dibuja al
        // momento (la caché es solo para la tarjeta por defecto).
        $parts  = self::parts();
        $accent = (string) input('acento', 'azul');
        if (!isset(ShareCardService::ACCENTS[$accent])) {
            $accent = 'azul';
        }
        if ($parts !== ShareCardService::DEFAULT_PARTS || $accent !== 'azul') {
            header('Content-Type: image/png');
            header('Content-Disposition: inline; filename="fuerzalia-semana.png"');
            header('Cache-Control: private, max-age=0, no-store');
            echo ShareCardService::render(ShareCardService::weeklyData($userId), $parts, $accent);

            return;
        }

        if (!ShareCardService::isCacheFresh($userId)) {
            JobQueue::push('share_card', ['user_id' => $userId]);
            JobQueue::work('share_card', 1, static function (array $payload): void {
                ShareCardService::generateAndCache((int) $payload['user_id']);
            });
        }

        $path = ShareCardService::cachePath($userId);

        header('Content-Type: image/png');
        header('Content-Disposition: inline; filename="fuerzalia-semana.png"');
        // Depende de datos personales que cambian a diario: nunca en caché compartida.
        header('Cache-Control: private, max-age=0, no-store');

        if (is_file($path)) {
            readfile($path);

            return;
        }

        // Última red de seguridad: si por lo que sea la cola no ha podido
        // dejar el archivo (disco lleno, permisos...), se genera al vuelo
        // para no dejar al usuario sin su imagen.
        echo ShareCardService::render(ShareCardService::weeklyData($userId));
    }

    /**
     * Qué datos lleva la tarjeta (?ver=entrenos,kilos…). Sin el parámetro,
     * los de siempre; solo se aceptan los conocidos.
     *
     * @return array<int, string>
     */
    private static function parts(): array
    {
        $raw = $_GET['ver'] ?? null;
        if (is_array($raw)) {
            $raw = implode(',', array_map('strval', $raw));
        }
        if (!is_string($raw)) {
            return ShareCardService::DEFAULT_PARTS;
        }

        $asked = array_map('trim', explode(',', $raw));

        return array_values(array_filter(array_keys(ShareCardService::PARTS), static fn (string $k): bool => in_array($k, $asked, true)));
    }
}
