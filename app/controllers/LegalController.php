<?php
/**
 * Fuerzalia - Páginas legales públicas: privacidad y condiciones de uso.
 * Se ven con o sin sesión; Google las pide para «Continuar con Google».
 */

declare(strict_types=1);

final class LegalController extends Controller
{
    protected string $activeNav = 'legal';

    /** GET /privacidad */
    public function privacy(): void
    {
        $this->pageTitle = 'Privacidad';
        $this->render('legal/privacidad');
    }

    /** GET /condiciones */
    public function terms(): void
    {
        $this->pageTitle = 'Condiciones de uso';
        $this->render('legal/condiciones');
    }
}
