<?php
/**
 * Resumen de un entreno recién cerrado (rediseño «Patio»): medalla,
 * cifras del día, el récord, la comparación con la vez anterior de la
 * misma rutina y «Listo».
 *
 * El confeti lo pinta workout-summary.js solo al terminar el entreno de
 * hoy o si hay récord (y nunca si el sistema pide menos movimiento): aquí
 * solo se deja el contenedor con los datos en atributos data-*, porque la
 * CSP no permite scripts en línea.
 *
 * @var array<string, mixed> $session
 * @var array{
 *     duration:int|null, sets:int, reps:int, volume:float, best_1rm:float|null,
 *     exercises:int, previous:array<string, mixed>|null,
 *     changes:array<string, array{from:float, to:float, percent:float|null}>,
 *     records:array<int, array<string, mixed>>
 * } $summary
 */

$records  = $summary['records'];
$previous = $summary['previous'];
$week     = $week ?? null;
$streak   = (int) ($streak ?? 0);
$fresh    = (bool) ($fresh ?? false);
$nombreEntreno = trim((string) ($session['day_name'] ?? '')) !== '' ? $session['day_name'] : ($session['title'] ?: 'Entreno');

// entrenar-mejor: rutina de estiramientos que se ofrece al terminar.
$rutinaEstirar = null;
foreach ($mobilityRoutines ?? [] as $rutinaMovilidad) {
    if ($rutinaMovilidad['purpose'] === 'stretch') {
        $rutinaEstirar = $rutinaMovilidad;
        break;
    }
}

/**
 * Diferencia con la vez anterior, en llano: «+320 kg», «Igual», «−2».
 *
 * @param array{from:float, to:float, percent:float|null} $change
 * @return array{0:string, 1:bool} texto y si ha subido
 */
$diferencia = static function (array $change, string $unidad): array {
    $delta = $change['to'] - $change['from'];
    if (abs($delta) < 0.005) {
        return ['Igual', false];
    }
    $texto = ($delta > 0 ? '+' : '−') . format_number(abs($delta), 0) . ($unidad !== '' ? ' ' . $unidad : '');
    return [$texto, $delta > 0];
};

// Un récord por ejercicio (el primero, que es el más importante).
$recordPorEjercicio = [];
foreach ($records as $record) {
    $recordPorEjercicio[(int) $record['exercise_id']] ??= $record;
}
?>
<div class="sum">
    <div class="sum-confetti" data-confetti aria-hidden="true"></div>

    <div class="sum-top sub-head">
        <a class="sum-top__btn" href="<?= e(url('/')) ?>" aria-label="Cerrar el resumen"><?= icon('x') ?></a>
        <a class="sum-top__btn" href="<?= e(url('/compartir')) ?>" aria-label="Compartir el entreno"><?= icon('share') ?></a>
    </div>

    <header class="sum-hero">
        <span class="sum-medal" aria-hidden="true"><?= icon('trophy') ?></span>
        <h1 class="sum-title"><?= $records !== [] ? '¡Entreno con récord!' : '¡Entreno terminado!' ?></h1>
        <p class="sum-lead"><?= e($nombreEntreno) ?> · <?= e(format_date_long($session['session_date'])) ?></p>
        <?php if ($streak > 1) : ?>
            <p class="sum-streak"><?= icon('flame') ?> Racha de <?= e((string) $streak) ?> días</p>
        <?php endif; ?>
    </header>

    <!-- Cifras del día -->
    <dl class="sum-stats" aria-label="Cifras del entreno" data-summary-card
        data-has-records="<?= $records === [] ? '0' : '1' ?>"
        data-celebrate="<?= $fresh ? '1' : '0' ?>">
        <div class="sum-stat">
            <dt>Duración</dt>
            <dd><?= $summary['duration'] === null ? '—' : e((string) $summary['duration']) . ' min' ?></dd>
        </div>
        <div class="sum-stat">
            <dt>Series</dt>
            <dd><?= e((string) $summary['sets']) ?></dd>
        </div>
        <div class="sum-stat">
            <dt>Kilos levantados</dt>
            <dd><?= e(format_number($summary['volume'], 0)) ?></dd>
        </div>
        <?php if ($week !== null) : ?>
            <div class="sum-stat">
                <dt>Entrenos esta semana</dt>
                <dd><?= e((string) $week['trained']) ?> de <?= e((string) $week['goal']) ?></dd>
            </div>
        <?php else : ?>
            <div class="sum-stat">
                <dt>Ejercicios</dt>
                <dd><?= e((string) $summary['exercises']) ?></dd>
            </div>
        <?php endif; ?>
    </dl>

    <?php if ($records !== []) : ?>
        <section class="sum-record" aria-label="Récords de hoy">
            <span class="sum-record__kicker"><?= icon('trophy') ?> <?= count($recordPorEjercicio) === 1 ? 'Récord nuevo' : 'Récords nuevos' ?></span>
            <ul class="sum-record__list">
                <?php foreach ($recordPorEjercicio as $record) : ?>
                    <li>
                        <h2 class="sum-record__name"><?= e((string) $record['exercise_name']) ?></h2>
                        <p class="sum-record__value">
                            <?= e(format_number((float) $record['value'], 1)) ?> <?= e(PersonalRecord::kindUnit((string) $record['kind'])) ?>
                            <span class="sum-record__kind"><?= e(mb_strtolower(PersonalRecord::kindLabel((string) $record['kind']))) ?></span>
                        </p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <!-- Comparación con el entreno anterior -->
    <section class="sum-card">
        <h2 class="sum-card__title">Frente a la última vez</h2>
        <?php if ($previous === null) : ?>
            <p class="sum-card__note">
                Es el primer entreno de este día de rutina. A la próxima verás aquí si has subido.
            </p>
        <?php else : ?>
            <p class="sum-card__note">Comparado con el <?= e(format_date($previous['session_date'])) ?>.</p>
            <?php
            $filas = [
                'volume'   => ['Kilos levantados', 'kg'],
                'sets'     => ['Series', ''],
                'reps'     => ['Repeticiones', ''],
                'duration' => ['Duración', 'min'],
            ];
            ?>
            <?php foreach ($filas as $clave => [$etiqueta, $unidad]) : ?>
                <?php $cambio = $summary['changes'][$clave] ?? null; ?>
                <?php if ($cambio !== null) : ?>
                    <?php [$texto, $sube] = $diferencia($cambio, $unidad); ?>
                    <div class="sum-row">
                        <span class="sum-row__name"><?= e($etiqueta) ?></span>
                        <span class="sum-row__delta<?= $sube ? ' is-up' : '' ?>"><?= e($texto) ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- ¿Cómo te has sentido? Se guarda con el entreno (WorkoutFeelingService).
         Sin JavaScript cada opción envía el formulario; con él, se guarda sin recargar. -->
    <?php $sensacion = WorkoutFeelingService::normalize($session['feeling'] ?? null); ?>
    <section class="sum-feel" id="sensacion" aria-labelledby="sum-feel-title">
        <h2 class="sum-feel__title" id="sum-feel-title">¿Cómo te has sentido?</h2>
        <form method="post" action="<?= e(url('/gym/entrenos/' . $session['id'] . '/sensacion')) ?>"
              class="sum-feel__form" data-feeling-form>
            <?= csrf_field() ?>
            <div class="sum-feel__opts" role="group" aria-labelledby="sum-feel-title">
                <?php foreach (WorkoutFeelingService::LEVELS as $nivel => [$texto]) : ?>
                    <button type="submit" name="feeling" value="<?= e((string) $nivel) ?>" class="sum-feel__opt"
                            aria-pressed="<?= $sensacion === $nivel ? 'true' : 'false' ?>">
                        <?= WorkoutFeelingService::icon($nivel, 'sum-feel__icon') ?>
                        <span class="sum-feel__label"><?= e($texto) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="sum-feel__status" data-feeling-status role="status" aria-live="polite"<?= $sensacion === null ? ' hidden' : '' ?>>
                <?= icon('check') ?> <span data-feeling-text><?= $sensacion === null ? '' : 'Guardado con el entreno.' ?></span>
            </p>
        </form>
    </section>

    <div class="sum-actions">
        <?php if (GuestAccountService::isGuest($user ?? null)) : ?>
            <!-- Sin cuenta: este es el momento de no perderlo -->
            <p class="sum-card__note">Estás sin cuenta: este entreno se borra en <?= e(plural(GuestAccountService::hoursLeft($user), 'hora', 'horas')) ?>. Ponle tu email y se queda contigo.</p>
            <a class="btn btn--primary btn--block" href="<?= e(url('/probar/guardar')) ?>">Guardar mi cuenta</a>
            <a class="btn btn--block" href="<?= e(url('/')) ?>">Ahora no</a>
        <?php else : ?>
            <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>">Listo</a>
        <?php endif; ?>
        <a class="btn btn--block" href="<?= e(url('/compartir')) ?>"><?= icon('share') ?> Compartir mi entreno</a>
        <?php if ($rutinaEstirar !== null) : ?>
            <!-- entrenar-mejor -->
            <a class="btn btn--block" href="<?= e(url('/gym/movilidad/' . $rutinaEstirar['id'])) ?>">
                <?= icon('mobility') ?> Estirar cinco minutos
            </a>
        <?php endif; ?>
        <a class="btn btn--ghost btn--block" href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>"><?= icon('list') ?> Ver las series del entreno</a>
    </div>
</div>

<script src="<?= e(asset('js/workout-summary.js')) ?>" defer></script>
