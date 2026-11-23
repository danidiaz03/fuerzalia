<?php
/**
 * Resumen de un entreno recién cerrado: cifras del día, comparación con
 * el entreno anterior de la misma rutina y récords conseguidos.
 *
 * La animación de confeti la pinta workout-summary.js solo si hay algún
 * récord (y nunca si el sistema pide menos movimiento): aquí únicamente
 * se deja el contenedor con los datos en atributos data-*, porque la CSP
 * no permite scripts en línea.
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

// entrenar-mejor: rutina de estiramientos que se ofrece al terminar.
$rutinaEstirar = null;
foreach ($mobilityRoutines ?? [] as $rutinaMovilidad) {
    if ($rutinaMovilidad['purpose'] === 'stretch') {
        $rutinaEstirar = $rutinaMovilidad;
        break;
    }
}

/**
 * Flecha de comparación con el entreno anterior. Sin porcentaje (porque
 * la cifra anterior era cero) se muestra solo la flecha.
 *
 * @param array{from:float, to:float, percent:float|null}|null $change
 */
$comparativa = static function (?array $change): string {
    if ($change === null) {
        return '';
    }

    $percent = $change['percent'];
    $sube    = $change['to'] > $change['from'];
    $igual   = abs($change['to'] - $change['from']) < 0.005;

    if ($igual) {
        return '<span class="trend trend--flat">= igual que el anterior</span>';
    }

    $texto = $percent === null
        ? ($sube ? 'más que el anterior' : 'menos que el anterior')
        : format_number(abs($percent), 1) . ' %';

    return '<span class="trend trend--' . ($sube ? 'up' : 'down') . '">'
        . ($sube ? '↑' : '↓') . ' ' . e($texto) . '</span>';
};
?>
<?php
$week   = $week ?? null;
$streak = (int) ($streak ?? 0);
$fresh  = (bool) ($fresh ?? false);
$nombreEntreno = trim((string) ($session['day_name'] ?? '')) !== '' ? $session['day_name'] : ($session['title'] ?: 'Entreno');
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/entrenos/' . $session['id'], 'Ver el entreno') ?>
    </div>
</div>

<!-- Celebración: lo primero que se ve al terminar -->
<section class="celebrate" aria-labelledby="celebrate-title">
    <div class="confetti" data-confetti aria-hidden="true"></div>
    <span class="celebrate__badge" aria-hidden="true"><?= icon('check') ?></span>
    <h1 id="celebrate-title" class="celebrate__title">
        <?= $records !== [] ? '¡Entreno con récord!' : '¡Entreno completado!' ?>
    </h1>
    <p class="celebrate__lead">
        <?= e($nombreEntreno) ?> · <?= e(format_date_long($session['session_date'])) ?>
    </p>

    <?php if ($week !== null) : ?>
        <?php $quedan = max(0, (int) $week['goal'] - (int) $week['trained']); ?>
        <p class="celebrate__week">
            <?php if ($quedan === 0) : ?>
                <strong>Semana cumplida:</strong> <?= e(plural((int) $week['trained'], 'entreno', 'entrenos')) ?> de <?= e((string) $week['goal']) ?>.
            <?php else : ?>
                Llevas <strong><?= e((string) $week['trained']) ?> de <?= e(plural((int) $week['goal'], 'entreno', 'entrenos')) ?></strong> esta semana.
                <?= $quedan === 1 ? 'Te queda uno.' : 'Te quedan ' . e((string) $quedan) . '.' ?>
            <?php endif; ?>
        </p>
        <ol class="week-strip week-strip--light" aria-label="Días entrenados esta semana">
            <?php foreach ($week['days'] as $dia) : ?>
                <li class="week-strip__day<?= $dia['trained'] ? ' is-trained' : '' ?><?= $dia['today'] ? ' is-today' : '' ?><?= $dia['future'] ? ' is-future' : '' ?>"
                    aria-label="<?= e(format_date((string) $dia['date']) . ($dia['trained'] ? ': entrenaste' : '')) ?>">
                    <span class="week-strip__letter" aria-hidden="true"><?= e($dia['letter']) ?></span>
                    <span class="week-strip__dot" aria-hidden="true"><?= $dia['trained'] ? icon('check') : '' ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($streak > 1) : ?>
        <p class="celebrate__streak"><?= icon('flame') ?> <?= e((string) $streak) ?> días seguidos. ¡No la rompas!</p>
    <?php endif; ?>

    <div class="celebrate__actions">
        <a class="hoy__cta" href="<?= e(url('/')) ?>"><?= icon('home') ?> Volver al inicio</a>
    </div>
</section>

<!-- Cifras del día -->
<section class="card summary-card" data-summary-card
         data-has-records="<?= $records === [] ? '0' : '1' ?>"
         data-celebrate="<?= $fresh ? '1' : '0' ?>">

    <div class="stats">
        <div class="stat">
            <span class="stat__label">Duración</span>
            <span class="stat__value"><?= $summary['duration'] === null ? '—' : e((string) $summary['duration']) ?></span>
            <span class="stat__unit">min</span>
            <?= $comparativa($summary['changes']['duration'] ?? null) ?>
        </div>
        <div class="stat">
            <span class="stat__label">Series</span>
            <span class="stat__value"><?= e((string) $summary['sets']) ?></span>
            <span class="stat__unit">efectivas</span>
            <?= $comparativa($summary['changes']['sets'] ?? null) ?>
        </div>
        <div class="stat stat--highlight">
            <span class="stat__label">Kilos levantados</span>
            <span class="stat__value"><?= e(format_number($summary['volume'], 0)) ?></span>
            <span class="stat__unit">kg</span>
            <?= $comparativa($summary['changes']['volume'] ?? null) ?>
        </div>
        <div class="stat">
            <span class="stat__label">Fuerza estimada</span>
            <span class="stat__value">
                <?= $summary['best_1rm'] === null ? '—' : e(format_number($summary['best_1rm'], 1)) ?>
            </span>
            <span class="stat__unit">kg</span>
        </div>
    </div>

    <p class="card__note">
        <?= e(plural($summary['exercises'], 'ejercicio', 'ejercicios')) ?>
        · <?= e(plural($summary['reps'], 'repetición', 'repeticiones')) ?> en total.
        Kilos levantados = peso × repeticiones de cada serie, sin el calentamiento.
        Fuerza estimada: el peso que podrías mover una vez, calculado con tu mejor serie.
    </p>
</section>

<!-- Comparación con el entreno anterior -->
<section class="card">
    <h2 class="card__title"><?= icon('chart') ?> Comparado con la vez anterior</h2>

    <?php if ($previous === null) : ?>
        <p class="empty-state empty-state--sm">
            Es el primer entreno de este día de rutina, así que todavía no hay
            con qué compararlo. A la próxima verás aquí si has subido.
        </p>
    <?php else : ?>
        <p class="card__note">
            Frente al <?= e(format_date($previous['session_date'])) ?><?php
                if (!empty($previous['title'])) : ?> · <?= e($previous['title']) ?><?php endif; ?>.
        </p>

        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Dato</th>
                    <th scope="col">Antes</th>
                    <th scope="col">Hoy</th>
                    <th scope="col">Cambio</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $filas = [
                    'volume' => ['Kilos levantados', 0],
                    'sets'   => ['Series', 0],
                    'reps'   => ['Repeticiones', 0],
                ];
                if (isset($summary['changes']['duration'])) {
                    $filas['duration'] = ['Duración (min)', 0];
                }
                ?>
                <?php foreach ($filas as $clave => [$etiqueta, $decimales]) : ?>
                    <?php $cambio = $summary['changes'][$clave] ?? null; ?>
                    <?php if ($cambio !== null) : ?>
                        <tr>
                            <td><?= e($etiqueta) ?></td>
                            <td><?= e(format_number($cambio['from'], $decimales)) ?></td>
                            <td><strong><?= e(format_number($cambio['to'], $decimales)) ?></strong></td>
                            <td><?= $comparativa($cambio) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- Récords -->
<section class="card">
    <h2 class="card__title"><?= icon('trophy') ?> Récords de hoy</h2>

    <?php if ($records === []) : ?>
        <p class="empty-state empty-state--sm">
            Hoy no ha caído ningún récord. No pasa nada: la mayoría de los
            entrenos son de mantener el rumbo, no de batir marcas.
        </p>
    <?php else : ?>
        <ul class="list list--compact record-list">
            <?php foreach ($records as $record) : ?>
                <li class="list__item record-item">
                    <div>
                        <span class="list__title">
                            <?= icon('trophy') ?> <?= e($record['exercise_name']) ?>
                        </span>
                        <p class="list__meta">
                            <?= e(PersonalRecord::kindLabel((string) $record['kind'])) ?>
                            <?php if (RepRecordService::isRangeKind((string) $record['kind'])) : ?>
                                <!-- entrenar-mejor: los récords por rango se explican solos -->
                                · nunca habías levantado tanto a esas repeticiones
                            <?php endif; ?>
                            · <?= e(Exercise::groupLabel((string) $record['muscle_group'])) ?>
                        </p>
                    </div>
                    <span class="record-item__value">
                        <?= e(format_number((float) $record['value'], 1)) ?>
                        <small><?= e(PersonalRecord::kindUnit((string) $record['kind'])) ?></small>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Qué hacer ahora -->
<section class="card">
    <div class="actions-row">
        <a class="btn btn--primary" href="<?= e(url('/compartir')) ?>">
            <?= icon('share') ?> Compartir
        </a>
        <?php if ($rutinaEstirar !== null) : ?>
            <!-- entrenar-mejor -->
            <a class="btn btn--secondary" href="<?= e(url('/gym/movilidad/' . $rutinaEstirar['id'])) ?>">
                <?= icon('timer') ?> Estirar
            </a>
        <?php endif; ?>
        <a class="btn btn--secondary" href="<?= e(url('/gym')) ?>">
            <?= icon('dumbbell') ?> Volver al gimnasio
        </a>
    </div>
</section>

<script src="<?= e(asset('js/workout-summary.js')) ?>" defer></script>
