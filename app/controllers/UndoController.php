<?php
/**
 * Fuerzalia - POST /deshacer: recupera la última fila borrada. Ver UndoService.
 */

declare(strict_types=1);

final class UndoController extends Controller
{
    /** POST /deshacer */
    public function restore(): void
    {
        $user   = $this->requireAuth();
        $result = UndoService::restore((int) $user['id']);

        if (is_json_request()) {
            $result['ok'] ? $this->jsonOk(['message' => $result['message']]) : $this->jsonError($result['message'], 422);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect($result['back']);
    }
}
