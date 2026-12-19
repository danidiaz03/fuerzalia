<?php
/**
 * Entreno ya terminado visto desde el historial (DetalleEntreno). Misma
 * ruta que el registro (/gym/entrenos/{id}); workout-log.php lo incluye
 * cuando la sesión está cerrada. Modo foco: la cabecera es la de esta
 * vista (volver al historial, compartir y el menú con reabrir o borrar).
 *
 * @var array<string, mixed>             $session
 * @var array<int, array<string, mixed>> $records  récords conseguidos en este entreno
 * @var string                           $nombreEntreno
 * @var string                           $sessionUrl
 */

$records   = $records ?? [];
$conRecord = [];
foreach ($records as $record) {
    $conRecord[(int) $record['exercise_id']] = true;
}

$startedTs  = strtotime((string) ($session['started_at'] ?? '')) ?: null;
$finishedTs = strtotime((string) ($session['finished_at'] ?? '')) ?: null;
$duration   = WorkoutSession::durationMinutes($session);

$cuando = format_date_long((string) $session['session_date']);
if ($startedTs !== null && $finishedTs !== null && date('Y-m-d', $startedTs) === date('Y-m-d', $finishedTs)) {
    $cuando .= ' · de ' . date('H:i', $startedTs) . ' a ' . date('H:i', $finishedTs);
}
?>
<div class="wkd">
    <header class="wkd-head">
        <?= back_link('/gym/historial', 'Historial') ?>
        <span class="wkd-head__space"></span>
        <a class="wkd-head__btn" href="<?= e(url('/compartir')) ?>" aria-label="Compartir el entreno"><?= icon('share') ?></a>
        <details class="wkd-menu">
            <summary class="wkd-head__btn" aria-label="Más opciones: editar o borrar"><?= icon('more') ?></summary>
            <div class="wkd-menu__panel">
                <a class="wkd-menu__item" href="<?= e($sessionUrl . '/resumen') ?>"><?= icon('trophy') ?> Ver el resumen</a>
                <form method="post" action="<?= e($sessionUrl . '/reabrir') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="wkd-menu__item"><?= icon('edit') ?> Reabrir para editar</button>
                </form>
                <form method="post" action="<?= e($sessionUrl . '/borrar') ?>"
                      data-confirm="Se borrará el entreno completo con todas sus series. Esta acción no se puede deshacer. ¿Continuar?">
                    <?= csrf_field() ?>
                    <button type="submit" class="wkd-menu__item wkd-menu__item--danger"><?= icon('trash') ?> Borrar este entreno</button>
                </form>
            </div>
        </details>
    </header>

    <div class="wkd-title">
        <h1 class="wkd-title__h"><?= e($nombreEntreno) ?></h1>
        <p class="wkd-title__when"><?= e($cuando) ?><?php if (!empty($session['routine_name'])) : ?> · <?= e((string) $session['routine_name']) ?><?php endif; ?></p>
    </div>

    <dl class="wkd-stats">
        <div class="wkd-stat">
            <dt>duración</dt>
            <dd><?= $duration === null ? '—' : e((string) $duration) . ' min' ?></dd>
        </div>
        <div class="wkd-stat">
            <dt>series</dt>
            <dd><?= e((string) $session['summary']['sets']) ?></dd>
        </div>
        <div class="wkd-stat">
            <dt>levantados</dt>
            <dd><?= e(format_number((float) $session['summary']['volume'], 0)) ?> kg</dd>
        </div>
    </dl>

    <?php $sensacion = WorkoutFeelingService::normalize($session['feeling'] ?? null); ?>
    <?php if ($sensacion !== null) : ?>
        <p class="wkd-feel">
            <?= WorkoutFeelingService::icon($sensacion, 'wkd-feel__icon') ?>
            <span>Cómo te sentiste: <strong><?= e(WorkoutFeelingService::label($sensacion)) ?></strong></span>
        </p>
    <?php endif; ?>

    <?php if ($session['exercises'] === []) : ?>
        <p class="wkd-empty">En este entreno no se apuntó ninguna serie.</p>
    <?php endif; ?>

    <?php foreach ($session['exercises'] as $ejercicio) : ?>
        <section class="wkd-ex">
            <div class="wkd-ex__head">
                <h2 class="wkd-ex__name"><?= e((string) $ejercicio['exercise_name']) ?></h2>
                <?php if (isset($conRecord[(int) $ejercicio['exercise_id']])) : ?>
                    <span class="wkd-ex__pr"><?= icon('trophy') ?> Récord</span>
                <?php endif; ?>
            </div>
            <ol class="wkd-sets">
                <?php $n = 0; ?>
                <?php foreach ($ejercicio['sets'] as $set) : ?>
                    <?php $calienta = (int) $set['is_warmup'] === 1; $n += $calienta ? 0 : 1; ?>
                    <li class="wkd-set<?= $calienta ? ' is-warmup' : '' ?>">
                        <span class="wkd-set__n"><?= $calienta ? 'C' : e((string) $n) ?></span>
                        <span class="wkd-set__v"><?= e(format_number((float) $set['weight_kg'], 1)) ?> kg × <?= e((string) $set['reps']) ?></span>
                        <span class="wkd-set__e">
                            <?php if ($calienta) : ?>calentamiento<?php elseif ($set['rpe'] !== null) : ?>esfuerzo <?= e(format_number((float) $set['rpe'], 1)) ?><?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endforeach; ?>

    <?php if (!empty($session['notes'])) : ?>
        <section class="wkd-note">
            <span class="wkd-note__label">Tu nota del entreno</span>
            <p class="wkd-note__text">«<?= nl2br(e((string) $session['notes'])) ?>»</p>
        </section>
    <?php endif; ?>

    <?php if (!empty($session['exercises'])) : ?>
        <?php $aiKind = 'session'; $aiTargetId = (int) $session['id']; require VIEWS_PATH . '/partials/ai-analysis.php'; ?>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/gym/entrenar')) ?>" class="wkd-again">
        <?= csrf_field() ?>
        <?php if (!empty($session['routine_day_id'])) : ?>
            <input type="hidden" name="routine_day_id" value="<?= e((string) $session['routine_day_id']) ?>">
        <?php else : ?>
            <input type="hidden" name="routine_day_id" value="0">
            <input type="hidden" name="title" value="<?= e((string) ($session['title'] ?? '')) ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn--primary btn--block"><?= icon('repeat') ?> Repetir este entreno</button>
    </form>
</div>
