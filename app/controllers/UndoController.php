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
            if (!$result['ok']) {
                $this->jsonError($result['message'], 422);
            }

            $data = ['message' => $result['message']];

            // Una serie: la tabla del ejercicio y el resumen, para repintar
            // sin recargar (igual que al borrarla).
            if (($result['table'] ?? '') === 'workout_sets') {
                $row  = $result['row'];
                $sets = WorkoutSet::forSessionExercise((int) $row['session_id'], (int) $row['exercise_id'], (int) $user['id']);
                $data += ['sets' => $sets, 'summary' => StrengthCalculator::summarize($sets), 'exercise_id' => (int) $row['exercise_id']];
            }

            $this->jsonOk($data);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect($result['back']);
    }
}
