<?php
/**
 * Fuerzalia - Semana de descarga.
 *
 * Tres botones: empezarla, «ahora no» y terminarla antes. La regla de
 * cuándo se propone y lo que cambia mientras dura viven en DeloadService.
 */

declare(strict_types=1);

final class DeloadController extends Controller
{
    protected string $activeNav = 'gym';

    /** POST /gym/descarga */
    public function start(): void
    {
        $user = $this->requireAuth();

        DeloadService::start((int) $user['id']);

        flash('success', 'Semana de descarga en marcha: siete días con el 90 % del peso y la mitad de series. '
            . 'Las sugerencias del entreno ya lo tienen en cuenta.');
        back('/gym');
    }

    /** POST /gym/descarga/posponer */
    public function snooze(): void
    {
        $user = $this->requireAuth();

        DeloadService::snooze((int) $user['id']);

        flash('info', 'De acuerdo, sigue con tu plan. Te lo volvemos a proponer dentro de una semana.');
        back('/gym');
    }

    /** POST /gym/descarga/terminar */
    public function finish(): void
    {
        $user = $this->requireAuth();

        DeloadService::finish((int) $user['id']);

        flash('success', 'Descarga terminada. Desde hoy vuelven las cargas de tu plan.');
        back('/gym');
    }
}
