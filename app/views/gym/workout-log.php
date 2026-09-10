<?php
/**
 * Registro de un entreno: series por ejercicio.
 *
 * Funciona sin JavaScript (formularios POST normales). Si hay JS,
 * workout.js envía por fetch a la misma ruta y actualiza la tabla.
 *
 * @var array<string, mixed>              $session
 * @var array<int, array<string, mixed>>  $blocks
 * @var array<int, array|null>            $lastPerformance
 * @var array<string, array<int, array<string, mixed>>> $groupedExercises
 */

$isFinished = $session['finished_at'] !== null;
$sessionUrl = url('/gym/entrenos/' . $session['id']);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/historial', 'Historial') ?>
        <h1 class="page-title"><?= e($session['title'] ?: 'Entreno') ?></h1>
        <p class="page-lead">
            <?= e(format_date_long($session['session_date'])) ?>
            <?php if (!empty($session['routine_name'])) : ?>
                · <?= e($session['routine_name']) ?>
            <?php endif; ?>
            <?php if ($isFinished) : ?>
                · <span class="tag tag--success">finalizado</span>
            <?php else : ?>
                · <span class="tag tag--warning">en curso</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- Resumen -->
<section class="card card--compact">
    <div class="stats">
        <div class="stat">
            <span class="stat__label">Series</span>
            <span class="stat__value" data-summary="sets"><?= e((string) $session['summary']['sets']) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Repeticiones</span>
            <span class="stat__value" data-summary="reps"><?= e((string) $session['summary']['reps']) ?></span>
        </div>
        <div class="stat stat--highlight">
            <span class="stat__label">Volumen</span>
            <span class="stat__value" data-summary="volume"><?= e(format_number($session['summary']['volume'], 0)) ?></span>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">Mejor 1RM est.</span>
            <span class="stat__value" data-summary="best_1rm">
                <?= $session['summary']['best_1rm'] === null ? '—' : e(format_number($session['summary']['best_1rm'], 1)) ?>
            </span>
            <span class="stat__unit">kg</span>
        </div>
    </div>
</section>

<?php if ($blocks === []) : ?>
    <section class="card">
        <p class="empty-state">
            Este entreno no tiene ejercicios todavía. Añade uno con el selector del final.
        </p>
    </section>
<?php endif; ?>

<!-- Bloques de ejercicio -->
<?php foreach ($blocks as $block) : ?>
    <?php
    $exerciseId = (int) $block['exercise_id'];
    $last       = $lastPerformance[$exerciseId] ?? null;
    $target     = $block['target'];
    ?>
    <section class="card exercise-block" id="ej-<?= e((string) $exerciseId) ?>"
             data-exercise-id="<?= e((string) $exerciseId) ?>">

        <div class="card__header">
            <h2 class="card__title"><?= e($block['exercise_name']) ?></h2>
            <span class="tag tag--muted"><?= e(Exercise::groupLabel($block['muscle_group'])) ?></span>
        </div>

        <?php if ($target !== null) : ?>
            <p class="card__note">
                Objetivo: <?= e((string) $target['target_sets']) ?> ×
                <?= e((string) $target['target_reps_min']) ?>-<?= e((string) $target['target_reps_max']) ?> reps
                · descanso <?= e((string) $target['target_rest_sec']) ?> s
                <?php if (!empty($target['notes'])) : ?>
                    · <?= e($target['notes']) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <!-- Qué hizo la última vez -->
        <?php if ($last !== null && $last['sets'] !== []) : ?>
            <div class="last-time">
                <span class="last-time__label">Última vez (<?= e(format_date($last['date'])) ?>):</span>
                <span class="last-time__sets">
                    <?php foreach ($last['sets'] as $set) : ?>
                        <span class="pill">
                            <?= e(format_number((float) $set['weight_kg'], 1)) ?> kg × <?= e((string) $set['reps']) ?>
                            <?php if ($set['rpe'] !== null) : ?>
                                <small>@<?= e(format_number((float) $set['rpe'], 1)) ?></small>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                </span>
            </div>
        <?php else : ?>
            <p class="card__note">Primera vez que registras este ejercicio.</p>
        <?php endif; ?>

        <!-- Series de hoy -->
        <div data-sets-container>
            <?php if ($block['sets'] === []) : ?>
                <p class="empty-state empty-state--sm">Sin series todavía.</p>
            <?php else : ?>
                <table class="sets-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Peso</th>
                            <th scope="col">Reps</th>
                            <th scope="col">RPE</th>
                            <th scope="col">1RM est.</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($block['sets'] as $set) : ?>
                            <tr class="<?= (int) $set['is_warmup'] === 1 ? 'is-warmup' : '' ?>">
                                <td>
                                    <?= e((string) $set['set_number']) ?>
                                    <?php if ((int) $set['is_warmup'] === 1) : ?>
                                        <span class="tag tag--muted">cal.</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(format_number((float) $set['weight_kg'], 1)) ?> kg</td>
                                <td><?= e((string) $set['reps']) ?></td>
                                <td><?= $set['rpe'] === null ? '—' : e(format_number((float) $set['rpe'], 1)) ?></td>
                                <td><?= $set['estimated_1rm'] === null ? '—' : e(format_number((float) $set['estimated_1rm'], 1)) ?></td>
                                <td class="sets-table__actions">
                                    <?php if (!$isFinished) : ?>
                                        <form method="post" action="<?= e(url('/gym/series/' . $set['id'] . '/borrar')) ?>"
                                              class="inline-form" data-delete-set>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar serie">×</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Añadir serie -->
        <?php if (!$isFinished) : ?>
            <?php
            // Prellenamos con la última serie de hoy o, si no hay, con la de la sesión anterior.
            $reference = $block['sets'] !== [] ? end($block['sets']) : ($last['sets'][0] ?? null);
            $prefWeight = $reference === null ? '' : rtrim(rtrim(number_format((float) $reference['weight_kg'], 2, '.', ''), '0'), '.');
            $prefReps   = $reference === null ? ($target['target_reps_min'] ?? '') : $reference['reps'];
            ?>
            <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="set-form" data-set-form>
                <?= csrf_field() ?>
                <input type="hidden" name="exercise_id" value="<?= e((string) $exerciseId) ?>">

                <div class="field">
                    <label for="w-<?= e((string) $exerciseId) ?>">Peso (kg)</label>
                    <input type="number" id="w-<?= e((string) $exerciseId) ?>" name="weight_kg"
                           min="0" max="1000" step="0.5" inputmode="decimal"
                           value="<?= e((string) $prefWeight) ?>">
                </div>

                <div class="field">
                    <label for="r-<?= e((string) $exerciseId) ?>">Reps</label>
                    <input type="number" id="r-<?= e((string) $exerciseId) ?>" name="reps"
                           min="0" max="1000" step="1" inputmode="numeric" required
                           value="<?= e((string) $prefReps) ?>">
                </div>

                <div class="field">
                    <label for="rpe-<?= e((string) $exerciseId) ?>">RPE</label>
                    <input type="number" id="rpe-<?= e((string) $exerciseId) ?>" name="rpe"
                           min="1" max="10" step="0.5" inputmode="decimal" placeholder="—">
                </div>

                <div class="field field--check">
                    <label class="switch">
                        <input type="checkbox" name="is_warmup" value="1">
                        <span>Calentamiento</span>
                    </label>
                </div>

                <div class="field field--actions">
                    <button type="submit" class="btn btn--primary">Añadir serie</button>
                </div>

                <p class="field__error" data-set-error hidden></p>
            </form>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<!-- Añadir otro ejercicio al entreno -->
<?php if (!$isFinished) : ?>
    <section class="card">
        <h2 class="card__title">Añadir otro ejercicio</h2>
        <p class="card__note">
            Registra una primera serie y el ejercicio aparecerá arriba con su historial.
        </p>

        <div data-exercise-picker>
        <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="target-form" novalidate>
            <?= csrf_field() ?>

            <div class="field field--wide">
                <label for="extra-exercise">Ejercicio</label>
                <select id="extra-exercise" name="exercise_id" required>
                    <option value="">Elige uno…</option>
                    <?php foreach ($groupedExercises as $groupKey => $groupExercises) : ?>
                        <optgroup label="<?= e(Exercise::groupLabel($groupKey)) ?>" data-group="<?= e($groupKey) ?>">
                            <?php foreach ($groupExercises as $option) : ?>
                                <option value="<?= e((string) $option['id']) ?>"><?= e($option['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="extra-weight">Peso (kg)</label>
                <input type="number" id="extra-weight" name="weight_kg" min="0" max="1000" step="0.5" value="0">
            </div>

            <div class="field">
                <label for="extra-reps">Reps</label>
                <input type="number" id="extra-reps" name="reps" min="0" max="1000" step="1" required value="10">
            </div>

            <div class="field field--actions">
                <button type="submit" class="btn btn--secondary">Añadir</button>
            </div>
        </form>

        <?php
        $quickId  = 'entreno';
        $returnTo = '/gym/entrenos/' . $session['id'] . '#extra-exercise';
        require VIEWS_PATH . '/partials/exercise-quick-create.php';
        ?>
        </div>
    </section>
<?php endif; ?>

<!-- Cerrar el entreno -->
<section class="card">
    <?php if ($isFinished) : ?>
        <h2 class="card__title">Entreno finalizado</h2>

        <?php $duration = WorkoutSession::durationMinutes($session); ?>
        <?php if ($duration !== null) : ?>
            <p class="card__note">Duración: <?= e((string) $duration) ?> minutos.</p>
        <?php endif; ?>

        <?php if (!empty($session['notes'])) : ?>
            <p><?= nl2br(e($session['notes'])) ?></p>
        <?php endif; ?>

        <div class="actions-row">
            <form method="post" action="<?= e($sessionUrl . '/reabrir') ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary">Reabrir para editar</button>
            </form>

            <a class="btn btn--ghost" href="<?= e(url('/gym/historial')) ?>">Ver historial</a>
        </div>
    <?php else : ?>
        <h2 class="card__title">Terminar</h2>

        <form method="post" action="<?= e($sessionUrl . '/finalizar') ?>">
            <?= csrf_field() ?>

            <div class="field">
                <label for="notes">Notas del entreno (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000"
                          placeholder="Sensaciones, molestias, ajustes para la próxima…"><?= e($session['notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary">Finalizar entreno</button>
        </form>
    <?php endif; ?>

    <form method="post" action="<?= e($sessionUrl . '/borrar') ?>" class="mt-md"
          data-confirm="Se borrará el entreno completo con todas sus series. Esta acción no se puede deshacer. ¿Continuar?">
        <?= csrf_field() ?>
        <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar este entreno</button>
    </form>
</section>

<script src="<?= e(asset('js/workout.js')) ?>" defer></script>
<script src="<?= e(asset('js/exercises.js')) ?>" defer></script>
