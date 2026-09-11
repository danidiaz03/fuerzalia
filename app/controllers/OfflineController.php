<?php
/**
 * Fuerzalia - Página de respaldo cuando no hay conexión.
 *
 * El service worker la guarda en caché al instalarse y la enseña cuando
 * una navegación falla por falta de red.
 *
 * No lleva sesión ni layout a propósito: se sirve desde la caché, así que
 * tiene que poder pintarse igual para cualquiera y sin consultar nada.
 * Por eso tampoco muestra ningún dato del usuario: cachear una página
 * autenticada sería guardar en el disco del navegador algo que puede ver
 * cualquiera que abra ese perfil.
 */

declare(strict_types=1);

final class OfflineController extends Controller
{
    /** GET /offline */
    public function show(): void
    {
        $this->pageTitle = 'Sin conexión';
        $this->render('offline/index', [], false);
    }
}
