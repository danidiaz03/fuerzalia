<?php
/**
 * Los días de una rutina en solo lectura, como tarjetas (biblioteca y
 * rutinas compartidas). Espera $gyDays: los días con sus 'exercises'.
 *
 * @var array<int, array<string, mixed>> $gyDays
 */

// Cada ejercicio enlaza a su técnica y ficha; «volver» trae aquí.
$gyTecnicaVolver = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if (base_path_uri() !== '' && str_starts_with($gyTecnicaVolver, base_path_uri())) {
    $gyTecnicaVolver = substr($gyTecnicaVolver, strlen(base_path_uri()));
}
?>
<?php if ($gyDays === []) : ?>
    <p class="gy-empty">Esta rutina todavía no tiene días.</p>
<?php else : ?>
    <div class="gy-dayscards">
        <?php foreach ($gyDays as $day) : ?>
            <section class="gy-card" aria-label="<?= e($day['name']) ?>">
                <div class="gy-card__head">
                    <h2 class="gy-card__title"><?= e($day['name']) ?></h2>
                    <span class="gy-sec__sub"><?= e(plural(count($day['exercises']), 'ejercicio', 'ejercicios')) ?></span>
                </div>
                <?php if (!empty($day['notes'])) : ?>
                    <p class="gy-note"><?= e($day['notes']) ?></p>
                <?php endif; ?>
                <?php if ($day['exercises'] === []) : ?>
                    <p class="gy-note">Sin ejercicios en este día.</p>
                <?php else : ?>
                    <ul class="gy-exrows">
                        <?php foreach (RoutineExercise::withSupersetInfo($day['exercises']) as $exercise) : ?>
                            <?php
                            $min = (int) $exercise['target_reps_min'];
                            $max = (int) $exercise['target_reps_max'];
                            $ss  = (int) ($exercise['superset_size'] ?? 0) > 1;
                            ?>
                            <li>
                                <span class="gy-exrows__main">
                                    <span class="gy-exrows__n">
                                        <?php if (isset($exercise['exercise_id']) && Exercise::findAvailable((int) $exercise['exercise_id'], (int) (Auth::user()['id'] ?? 0)) !== null) : ?>
                                            <a class="gy-exrows__link" href="<?= e(url('/gym/ejercicios/' . (int) $exercise['exercise_id']) . '?volver=' . rawurlencode($gyTecnicaVolver)) ?>"><?= e($exercise['name']) ?></a>
                                        <?php else : ?>
                                            <?= e($exercise['name']) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="gy-exrows__s">
                                        <?php if ($ss) : ?>
                                            <span class="gy-flag gy-flag--acc"><?= icon('repeat') ?> Superserie <?= e((string) $exercise['superset_group']) ?></span> ·
                                        <?php endif; ?>
                                        <?= e(Exercise::groupLabel((string) $exercise['muscle_group'])) ?>
                                        · descanso <?= e((string) $exercise['target_rest_sec']) ?> s
                                        <?php if (!empty($exercise['notes'])) : ?> · <?= e($exercise['notes']) ?><?php endif; ?>
                                    </span>
                                </span>
                                <span class="gy-exrows__v"><?= e((string) $exercise['target_sets']) ?> × <?= e($min === $max ? (string) $min : $min . '–' . $max) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
