<?php
/**
 * Fuerzalia - Cafeína y alcohol.
 *
 * Registro rápido desde el diario. Se apunta porque afecta al descanso y
 * —el alcohol— a las calorías del día, no para llevar la cuenta de nada
 * más. Los avisos van con su fuente y sin sermones.
 */

declare(strict_types=1);

final class StimulantController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** POST /nutricion/estimulantes */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('log_date') ?? today();
        $kind = (string) $v->value('kind', 'caffeine');
        $back = '/nutricion?fecha=' . $date . '#estimulantes';

        if (!isset(StimulantLog::KINDS[$kind])) {
            $this->respond(false, 'Elige si es cafeína o alcohol.', $back);
        }

        $preset = (string) $v->value('preset', '');

        if ($kind === 'caffeine') {
            $this->storeCaffeine($userId, $date, $preset, $v, $back);
        }

        $this->storeAlcohol($userId, $date, $preset, $v, $back);
    }

    /** Café, té o energética: se apuntan los mg estimados. */
    private function storeCaffeine(int $userId, string $date, string $preset, Validator $v, string $back): never
    {
        $known = StimulantLog::CAFFEINE_PRESETS[$preset] ?? null;

        $label = $known !== null ? $known['label'] : mb_substr($v->string('label'), 0, 60);
        $mg    = $known !== null ? (float) $known['mg'] : (float) ($v->float('amount') ?? 0);

        if ($label === '') {
            $label = 'Café';
        }

        if ($mg <= 0 || $mg > 2000) {
            $this->respond(false, 'Indica los miligramos de cafeína (entre 1 y 2000).', $back);
        }

        StimulantLog::addCaffeine($userId, $date, $label, $mg);

        $this->respond(true, $label . ' apuntado (' . format_number($mg, 0) . ' mg de cafeína).', $back);
    }

    /** Cerveza, vino o copa: gramos de alcohol y sus calorías al diario. */
    private function storeAlcohol(int $userId, string $date, string $preset, Validator $v, string $back): never
    {
        $known = StimulantLog::ALCOHOL_PRESETS[$preset] ?? null;

        $label   = $known !== null ? $known['label'] : mb_substr($v->string('label'), 0, 60);
        $alcohol = $known !== null ? (float) $known['alcohol_g'] : (float) ($v->float('amount') ?? 0);

        if ($label === '') {
            $label = 'Bebida alcohólica';
        }

        if ($alcohol <= 0 || $alcohol > 500) {
            $this->respond(false, 'Indica los gramos de alcohol (entre 1 y 500).', $back);
        }

        // Sin preajuste, las calorías se calculan desde el alcohol puro
        // (7 kcal por gramo). Si el usuario pone las suyas, mandan las suyas.
        $kcal = $v->float('kcal');

        if ($kcal === null || $kcal <= 0) {
            $kcal = $known !== null
                ? (float) $known['kcal']
                : round($alcohol * StimulantLog::KCAL_PER_G_ALCOHOL, 0);
        }

        StimulantLog::addAlcohol($userId, $date, $label, $alcohol, $kcal);

        $this->respond(
            true,
            $label . ' apuntado: ' . format_number($alcohol, 0) . ' g de alcohol y '
            . format_number($kcal, 0) . ' kcal, que ya suman en el diario.',
            $back
        );
    }

    /** POST /nutricion/estimulantes/{id}/borrar */
    public function destroy(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $row  = StimulantLog::findForUser((int) $id, $userId);
        $back = '/nutricion?fecha=' . ($row === null ? today() : (string) $row['log_date']) . '#estimulantes';

        if ($row === null || !StimulantLog::deleteWithEntry((int) $id, $userId)) {
            $this->respond(false, 'Ese registro ya no está.', $back);
        }

        $this->respond(true, 'Registro borrado.', $back);
    }

    /** Respuesta en el formato que corresponda. */
    private function respond(bool $ok, string $message, string $fallbackUrl): never
    {
        if (is_json_request()) {
            $ok ? $this->jsonOk(['message' => $message]) : $this->jsonError($message, 422);
        }

        flash($ok ? 'success' : 'error', $message);
        redirect($fallbackUrl);
    }
}
