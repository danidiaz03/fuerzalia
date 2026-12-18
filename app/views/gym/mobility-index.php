<?php
/**
 * Movilidad (rediseño «Patio»): la sesión que te viene bien hoy, las
 * demás y tus últimas sesiones (entrenar-mejor).
 *
 * @var array<int, array<string, mixed>> $routines
 * @var array<string, mixed>|null        $suggested
 * @var bool                             $trainedToday
 * @var array<int, array<string, mixed>> $recent
 * @var string                           $backTo   a dónde volver al terminar
 */

require_once __DIR__ . '/_helpers.php';

$volver    = $backTo !== '' ? '?volver=' . rawurlencode($backTo) : '';
$suggested = $suggested ?? null;
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link($backTo !== '' ? $backTo : '/gym', $backTo !== '' ? 'Volver al entreno' : 'Gym') ?>
        <h1 class="page-title">Movilidad</h1>
    </div>
</div>

<div class="gy-page gy-narrow">
    <?php if ($suggested !== null) : ?>
        <section class="gy-hero gy-mob-hero" aria-labelledby="gy-mob-today">
            <p class="gy-kicker"><?= icon('mobility') ?> <?= $trainedToday ? 'Después del entreno de hoy' : 'Te viene bien hoy' ?></p>
            <h2 id="gy-mob-today"><?= e($suggested['name']) ?></h2>
            <p class="gy-hero__sub">
                <?= e(plural((int) $suggested['poses_count'], 'estiramiento', 'estiramientos')) ?>
                · <?= e(MobilityRoutine::durationLabel((int) $suggested['total_sec'])) ?> · sin material
            </p>
            <a class="btn btn--primary gy-hero__btn" href="<?= e(url('/gym/movilidad/' . $suggested['id'] . $volver)) ?>"><?= icon('play') ?> Empezar</a>
        </section>
    <?php endif; ?>

    <section class="gy-sec" aria-labelledby="gy-mob-all">
        <h2 class="gy-sec__title" id="gy-mob-all">Todas las sesiones</h2>
        <div class="gy-list">
            <?php foreach ($routines as $routine) : ?>
                <a class="gy-row" href="<?= e(url('/gym/movilidad/' . $routine['id'] . $volver)) ?>">
                    <span class="gy-row__main">
                        <span class="gy-row__t"><?= e($routine['name']) ?></span>
                        <span class="gy-row__s">
                            <?= e(MobilityRoutine::durationLabel((int) $routine['total_sec'])) ?>
                            · <?= e(mb_strtolower(MobilityRoutine::PURPOSES[$routine['purpose']] ?? 'Movilidad')) ?>
                            · <?= e(plural((int) $routine['poses_count'], 'postura', 'posturas')) ?>
                        </span>
                    </span>
                    <span class="gy-row__chev"><?= icon('chevron-right') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="gy-sec" aria-labelledby="gy-mob-recent">
        <h2 class="gy-sec__title" id="gy-mob-recent">Tus últimas sesiones</h2>
        <?php if ($recent === []) : ?>
            <p class="gy-empty">Todavía no has hecho ninguna. Cuando termines una se guarda aquí y en tu historial, sin contar como entreno de fuerza.</p>
        <?php else : ?>
            <div class="gy-list">
                <?php foreach ($recent as $session) : ?>
                    <div class="gy-row">
                        <span class="gy-row__main">
                            <span class="gy-row__t"><?= e($session['title'] ?: 'Movilidad') ?></span>
                            <span class="gy-row__s"><?= e(gy_when((string) $session['session_date'])) ?></span>
                        </span>
                        <span class="gy-flag gy-flag--ok gy-row__end"><?= icon('check') ?> Hecha</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
