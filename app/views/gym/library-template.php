<?php
/**
 * Una plantilla de Fuerzalia antes de copiarla (rediseño «Patio»): para
 * quién es, sus días con los ejercicios y el botón de copiar.
 *
 * @var string               $key
 * @var array<string, mixed> $template RoutineTemplateService::TEMPLATES[$key]
 */

require_once __DIR__ . '/_helpers.php';

$tplDays  = count($template['days']);
$tplLevel = $tplDays <= 3 ? 'para empezar' : ($tplDays <= 4 ? 'nivel intermedio' : 'nivel avanzado');

// Cada ejercicio de la plantilla enlaza a su técnica y ficha (los del catálogo).
$tplNames = [];
foreach ($template['days'] as $tplDay) {
    foreach ($tplDay['exercises'] as $tplEx) {
        $tplNames[(string) $tplEx[0]] = true;
    }
}
$tplIds = [];
if ($tplNames !== []) {
    foreach (Database::fetchAll(
        'SELECT id, name FROM exercises WHERE user_id IS NULL AND name IN (' . implode(',', array_fill(0, count($tplNames), '?')) . ')',
        array_keys($tplNames)
    ) as $tplRow) {
        $tplIds[(string) $tplRow['name']] = (int) $tplRow['id'];
    }
}
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/biblioteca', 'Rutinas listas') ?>
        <div class="gy-titleblock">
            <span class="gy-sheet__kicker">Rutina de Fuerzalia · <?= e($tplLevel) ?></span>
            <h1 class="page-title"><?= e($template['name']) ?></h1>
        </div>
    </div>
</div>

<div class="gy-page gy-routine-view">
    <section class="gy-card" aria-labelledby="gy-for">
        <h2 class="gy-card__title" id="gy-for">Para quién es</h2>
        <p class="gy-body"><?= e($template['for']) ?>. <?= e($template['summary']) ?></p>
        <p class="gy-note"><?= e($template['days_label']) ?></p>
        <?= gy_week_strip($tplDays) ?>
    </section>

    <div class="gy-dayscards">
        <?php foreach ($template['days'] as $day) : ?>
            <section class="gy-card" aria-label="<?= e($day['name']) ?>">
                <h2 class="gy-card__title"><?= e($day['name']) ?></h2>
                <ul class="gy-exrows">
                    <?php foreach ($day['exercises'] as [$name, $sets, $min, $max, $rest]) : ?>
                        <li>
                            <span class="gy-exrows__n">
                                <?php if (isset($tplIds[$name])) : ?>
                                    <a class="gy-exrows__link" href="<?= e(url('/gym/ejercicios/' . $tplIds[$name]) . '?volver=' . rawurlencode('/gym/biblioteca/plantillas/' . $key)) ?>"><?= e($name) ?></a>
                                <?php else : ?>
                                    <?= e($name) ?>
                                <?php endif; ?>
                            </span>
                            <span class="gy-exrows__v"><?= e((string) $sets) ?> × <?= e($min === $max ? (string) $min : $min . '–' . $max) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>

    <form method="post" action="<?= e(url('/gym/biblioteca/plantillas/' . $key)) ?>" class="gy-cta">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--primary btn--block"><?= icon('copy') ?> Copiar a mis rutinas</button>
        <p class="gy-note">Después puedes cambiar lo que quieras de tu copia.</p>
    </form>
</div>
