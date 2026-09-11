<?php
/**
 * Movilidad y estiramientos: las cuatro rutinas guiadas (entrenar-mejor).
 *
 * @var array<int, array<string, mixed>> $routines
 * @var array<int, array<string, mixed>> $recent
 * @var string                           $backTo   a dónde volver al terminar
 */

$volver = $backTo !== '' ? '?volver=' . rawurlencode($backTo) : '';
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link($backTo !== '' ? $backTo : '/gym', $backTo !== '' ? 'Volver al entreno' : 'Gimnasio') ?>
        <h1 class="page-title">Movilidad y estiramientos</h1>
        <p class="page-lead">
            Cuatro sesiones cortas y guiadas: el móvil te va diciendo la postura, el tiempo
            y cuándo cambiar de lado. No hace falta que sepas nada de antemano.
        </p>
    </div>
</div>

<div class="grid grid--cards">
    <?php foreach ($routines as $routine) : ?>
        <section class="card mobility-card">
            <div class="card__header">
                <h2 class="card__title"><?= e($routine['name']) ?></h2>
                <span class="tag tag--muted"><?= e(MobilityRoutine::PURPOSES[$routine['purpose']] ?? 'Movilidad') ?></span>
            </div>

            <p class="mobility-card__meta">
                <?= icon('clock') ?> <?= e(MobilityRoutine::durationLabel((int) $routine['total_sec'])) ?>
                · <?= e(plural((int) $routine['poses_count'], 'postura', 'posturas')) ?>
            </p>

            <p><?= e($routine['description']) ?></p>

            <a class="btn btn--primary" href="<?= e(url('/gym/movilidad/' . $routine['id'] . $volver)) ?>">
                <?= icon('timer') ?> Empezar
            </a>
        </section>
    <?php endforeach; ?>
</div>

<section class="card">
    <h2 class="card__title"><?= icon('calendar') ?> Tus últimas sesiones de movilidad</h2>

    <?php if ($recent === []) : ?>
        <p class="empty-state empty-state--sm">
            Todavía no has hecho ninguna. Cuando termines una, se guarda aquí y en tu
            historial, pero sin contar como entreno de fuerza.
        </p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($recent as $session) : ?>
                <li class="list__item">
                    <span><?= e($session['title'] ?: 'Movilidad') ?></span>
                    <span class="list__meta"><?= e(format_date($session['session_date'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
