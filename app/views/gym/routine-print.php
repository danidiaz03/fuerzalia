<?php
/**
 * La rutina en papel o en PDF (/gym/rutinas/{id}/imprimir).
 *
 * Una página limpia con todos los días y sus ejercicios. «Descargar PDF»
 * abre el cuadro de imprimir del navegador, donde se elige «Guardar como
 * PDF»; el CSS de @media print (patio-gym.css, bloque «Rutina para
 * imprimir») quita la navegación, los botones y los colores de fondo.
 *
 * @var array<string, mixed> $routine incluye 'days', y cada día 'exercises'
 */

$routineId = (int) $routine['id'];
$days      = $routine['days'];

$totalEjercicios = 0;
foreach ($days as $day) {
    $totalEjercicios += count($day['exercises']);
}

$descanso = static function (int $seconds): string {
    if ($seconds <= 0) {
        return 'sin descanso';
    }
    if ($seconds < 60) {
        return $seconds . ' s';
    }
    $min = intdiv($seconds, 60);
    $sec = $seconds % 60;

    return $sec === 0 ? $min . ' min' : $min . ' min ' . $sec . ' s';
};

$repeticiones = static function (int $min, int $max): string {
    return $min === $max ? (string) $min : $min . '–' . $max;
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas/' . $routineId, 'Rutina') ?>
        <h1 class="page-title">Rutina en PDF</h1>
    </div>
</div>

<div class="gy-print">
    <div class="gy-print__bar">
        <button type="button" class="btn btn--primary" data-gy-print hidden><?= icon('download') ?> Descargar PDF</button>
        <p class="gy-print__tip">
            Se abre el cuadro de imprimir: elige «Guardar como PDF» para descargarla o tu impresora para llevarla en papel.
            <noscript>Usa la opción Imprimir de tu navegador.</noscript>
        </p>
    </div>

    <article class="gy-print__sheet" aria-labelledby="gy-print-title">
        <header class="gy-print__head">
            <p class="gy-print__brand">Fuerzalia · rutina</p>
            <h2 class="gy-print__title" id="gy-print-title"><?= e($routine['name']) ?></h2>
            <?php if (!empty($routine['description'])) : ?>
                <p class="gy-print__desc"><?= nl2br(e((string) $routine['description'])) ?></p>
            <?php endif; ?>
            <p class="gy-print__meta">
                <?= e(plural(count($days), 'día', 'días')) ?> · <?= e(plural($totalEjercicios, 'ejercicio', 'ejercicios')) ?>
                · <?= e(format_date_long(today(), false)) ?>
            </p>
        </header>

        <?php if ($days === []) : ?>
            <p class="gy-print__empty">Esta rutina todavía no tiene días.</p>
        <?php endif; ?>

        <?php foreach ($days as $day) : ?>
            <?php $exercises = RoutineExercise::withSupersetInfo($day['exercises']); ?>
            <section class="gy-print__day" aria-labelledby="gy-print-day-<?= e((string) $day['id']) ?>">
                <h3 class="gy-print__dayname" id="gy-print-day-<?= e((string) $day['id']) ?>"><?= e($day['name']) ?></h3>
                <?php if (!empty($day['notes'])) : ?>
                    <p class="gy-print__daynote"><?= e($day['notes']) ?></p>
                <?php endif; ?>

                <?php if ($exercises === []) : ?>
                    <p class="gy-print__empty">Sin ejercicios en este día.</p>
                <?php else : ?>
                    <div class="gy-print__cols" aria-hidden="true">
                        <span></span><span>Ejercicio</span><span>Series</span><span>Repeticiones</span><span>Descanso</span>
                    </div>
                    <ol class="gy-print__list">
                        <?php foreach ($exercises as $n => $item) : ?>
                            <?php
                            $ss      = (int) $item['superset_size'] > 1;
                            $seguido = $ss && !$item['superset_last'];
                            ?>
                            <li class="gy-print__ex<?= $seguido ? ' is-linked' : '' ?>">
                                <span class="gy-print__n" aria-hidden="true"><?= e((string) ($n + 1)) ?></span>
                                <span class="gy-print__name">
                                    <strong><?= e($item['name']) ?></strong>
                                    <?php if ($ss) : ?>
                                        <small>Superserie <?= e((string) $item['superset_group']) ?> · <?= e((string) $item['superset_index']) ?> de <?= e((string) $item['superset_size']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($item['notes'])) : ?>
                                        <small><?= e($item['notes']) ?></small>
                                    <?php endif; ?>
                                </span>
                                <span class="gy-print__vals">
                                    <span class="gy-print__v"><span class="gy-print__k">Series </span><?= e((string) $item['target_sets']) ?></span>
                                    <span class="gy-print__v"><span class="gy-print__k">Repeticiones </span><?= e($repeticiones((int) $item['target_reps_min'], (int) $item['target_reps_max'])) ?></span>
                                    <span class="gy-print__v"><span class="gy-print__k">Descanso </span><?= e($seguido ? 'sin descanso' : $descanso((int) $item['target_rest_sec'])) ?></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </article>
</div>

<script src="<?= e(asset('js/gym-patio.js')) ?>" defer></script>
