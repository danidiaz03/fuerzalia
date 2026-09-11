<?php
/**
 * Fuerzalia - Buscador global (experiencia).
 *
 * Un único endpoint JSON que alimenta el cuadro de búsqueda de la
 * cabecera (public/assets/js/buscador.js). Solo busca dentro de lo que
 * es tuyo o del catálogo común, nunca en datos de otras personas.
 */

declare(strict_types=1);

final class SearchController extends Controller
{
    /** GET /api/buscar?q=... */
    public function search(): void
    {
        $user  = $this->requireAuth();
        $query = mb_substr(trim((string) input('q', '')), 0, 80);

        $this->jsonOk([
            'query'  => $query,
            'groups' => SearchService::searchAll((int) $user['id'], $query),
        ]);
    }
}
