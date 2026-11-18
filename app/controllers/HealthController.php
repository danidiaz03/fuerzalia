<?php
/**
 * Fuerzalia - Sueño, recuperación y ciclo menstrual.
 *
 * Tres cosas que cambian cómo rindes hoy y que la aplicación no miraba:
 *
 *   /salud/sueno   cuánto duermes, con gráfica de 30 días y media
 *   /salud/ciclo   inicio y fin de la regla (solo si se activa en Perfil)
 *
 * El registro rápido de la mañana (a qué hora te acostaste, a qué hora
 * te levantaste y cómo te has levantado) se envía desde la tarjeta de
 * recuperación del inicio a POST /salud/sueno.
 */

declare(strict_types=1);

final class HealthController extends Controller
{
    protected string $activeNav = 'dashboard';

    // =================================================================
    // Sueño
    // =================================================================

    /** GET /salud/sueno */
    public function sleep(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $history = SleepLog::history($userId, 30);

        $this->pageTitle = 'Sueño';
        $this->render('health/sleep', [
            'history'   => array_reverse($history),
            'lastNight' => SleepLog::lastNight($userId),
            'average7'  => SleepLog::averageHours($userId, 7),
            'average30' => SleepLog::averageHours($userId, 30),
            'nights30'  => count($history),
            'recovery'  => RecoveryService::score($userId),
        ]);
    }

    /**
     * POST /salud/sueno
     *
     * Acepta las dos formas de anotarlo: las horas de acostarse y
     * levantarse (lo rápido, desde el inicio) o los minutos exactos (lo
     * que da un reloj).
     */
    public function storeSleep(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);

        $v->validDate('sleep_date');
        $date = $v->date('sleep_date') ?? today();

        if ($date > today()) {
            $v->check('sleep_date', false, 'No puedes anotar una noche que aún no ha pasado.');
        }

        $quality = $v->int('quality');
        if ($quality !== null && ($quality < 1 || $quality > 5)) {
            $v->check('quality', false, 'La sensación va de 1 a 5.');
        }

        $asleep = $v->int('asleep_min');
        $inBed  = $v->int('in_bed_min');

        // Camino rápido: «me acosté a las 23:30 y me levanté a las 7:00».
        if ($asleep === null && $inBed === null) {
            $from = $v->string('bedtime');
            $to   = $v->string('wakeup');

            $minutes = ($from !== '' && $to !== '') ? SleepLog::minutesBetween($from, $to) : null;

            if ($minutes === null) {
                $v->check('bedtime', false, 'Dime a qué hora te acostaste y a qué hora te levantaste.');
            } else {
                $inBed  = $minutes;
                // Nadie duerme todo el rato que está en la cama: se
                // descuenta un 8 %, que es lo que suele tardarse en caer
                // y lo que se pasa despierto sin enterarse.
                $asleep = (int) round($minutes * 0.92);
            }
        }

        if ($asleep !== null && ($asleep < 0 || $asleep > 1440)) {
            $v->check('asleep_min', false, 'Los minutos dormidos deben estar entre 0 y 1440.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/salud/sueno');
        }

        SleepLog::record($userId, $date, [
            'in_bed_min' => $inBed ?? $asleep ?? 0,
            'asleep_min' => $asleep ?? $inBed ?? 0,
            'deep_min'   => $v->int('deep_min'),
            'rem_min'    => $v->int('rem_min'),
            'quality'    => $quality,
            'source'     => 'manual',
        ]);

        flash('success', 'Noche anotada: ' . SleepLog::durationLabel($asleep ?? $inBed ?? 0) . '.');
        back('/salud/sueno');
    }

    /** POST /salud/sueno/{id}/borrar */
    public function destroySleep(string $id): void
    {
        $user = $this->requireAuth();

        $row = SleepLog::findForUser((int) $id, (int) $user['id']);

        if ($row !== null && SleepLog::deleteForUser((int) $id, (int) $user['id']) > 0) {
            UndoService::remember('sleep_logs', $row);
        }

        flash('success', 'Noche borrada.');
        redirect('/salud/sueno');
    }

    /** GET /api/salud/sueno — serie para la gráfica de 30 días */
    public function sleepSeries(): void
    {
        $user = $this->requireAuth();

        $rows = SleepLog::history((int) $user['id'], (int) input('dias', 30));

        $this->jsonOk([
            'labels' => array_map(static fn (array $r): string => (string) $r['sleep_date'], $rows),
            'series' => [
                'hours'   => array_map(static fn (array $r): float => round(((int) $r['asleep_min']) / 60, 2), $rows),
                'in_bed'  => array_map(static fn (array $r): float => round(((int) $r['in_bed_min']) / 60, 2), $rows),
                'quality' => array_map(
                    static fn (array $r): ?int => $r['quality'] === null ? null : (int) $r['quality'],
                    $rows
                ),
            ],
            'average' => SleepLog::averageHours((int) $user['id'], (int) input('dias', 30)),
        ]);
    }

    // =================================================================
    // Ciclo menstrual (opcional: hay que activarlo en Perfil > Salud)
    // =================================================================

    /** GET /salud/ciclo */
    public function cycle(): void
    {
        $user = $this->requireAuth();

        if (!CycleLog::isEnabledFor($user)) {
            flash('info', 'Activa el seguimiento del ciclo en tu perfil para usar esta página.');
            redirect('/perfil#salud');
        }

        $userId  = (int) $user['id'];
        $periods = CycleLog::listFor($userId, 24);

        $this->pageTitle = 'Ciclo';
        $this->render('health/cycle', [
            'periods'  => $periods,
            'estimate' => CycleService::estimate(today(), $periods),
            'open'     => ($periods !== [] && $periods[0]['period_end'] === null) ? $periods[0] : null,
        ]);
    }

    /** POST /salud/ciclo/empezar */
    public function startPeriod(): void
    {
        $user = $this->requireAuth();

        if (!CycleLog::isEnabledFor($user)) {
            $this->denyAccess('El seguimiento del ciclo no está activado.');
        }

        $v = new Validator($_POST);
        $v->validDate('period_start');

        $date = $v->date('period_start') ?? today();

        if ($date > today()) {
            $v->check('period_start', false, 'No puedes anotar una fecha futura.');
        }

        $v->maxLength('notes', 255);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/salud/ciclo');
        }

        CycleLog::start((int) $user['id'], $date, $v->string('notes') ?: null);

        flash('success', 'Anotado el inicio de la regla.');
        redirect('/salud/ciclo');
    }

    /** POST /salud/ciclo/terminar */
    public function finishPeriod(): void
    {
        $user = $this->requireAuth();

        if (!CycleLog::isEnabledFor($user)) {
            $this->denyAccess('El seguimiento del ciclo no está activado.');
        }

        $v = new Validator($_POST);
        $v->validDate('period_end');

        $date = $v->date('period_end') ?? today();

        if ($date > today()) {
            $v->check('period_end', false, 'No puedes anotar una fecha futura.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/salud/ciclo');
        }

        if (!CycleLog::finish((int) $user['id'], $date)) {
            flash('info', 'No hay ninguna regla abierta que cerrar.');
            redirect('/salud/ciclo');
        }

        flash('success', 'Anotado el final de la regla.');
        redirect('/salud/ciclo');
    }

    /** POST /salud/ciclo/{id}/borrar */
    public function destroyPeriod(string $id): void
    {
        $user = $this->requireAuth();

        if (!CycleLog::isEnabledFor($user)) {
            $this->denyAccess('El seguimiento del ciclo no está activado.');
        }

        CycleLog::deleteForUser((int) $id, (int) $user['id']);

        flash('success', 'Registro borrado.');
        redirect('/salud/ciclo');
    }
}
