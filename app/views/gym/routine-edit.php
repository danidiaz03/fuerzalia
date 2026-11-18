<?php
/**
 * Editor de una rutina: días y ejercicios.
 *
 * @var array<string, mixed> $routine  incluye 'days', y cada día 'exercises'
 * @var array<string, array<int, array<string, mixed>>> $groupedExercises
 * @var array<int, array<string, mixed>> $friends amigos con los que se puede compartir
 * @var array<int, array<string, mixed>> $shares  con quién está compartida ya
 * @var string|null                      $publishProblem por qué no se puede publicar (null = se puede)
 * @var string                           $authorName     nombre con el que saldría en la biblioteca
 * @var bool                             $isGuest
 */

$publicada = !empty($routine['published_at']);

$days      = $routine['days'];
$lastIndex = count($days) - 1;

// Amigos a los que todavía no se les ha pasado esta rutina.
$yaCompartida = array_map('intval', array_column($shares, 'friend_id'));
$disponibles  = array_values(array_filter(
    $friends,
    static fn (array $friend): bool => !in_array((int) $friend['id'], $yaCompartida, true)
));
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas', 'Todas las rutinas') ?>
        <h1 class="page-title"><?= e($routine['name']) ?></h1>
        <p class="page-lead">
            <?= e((string) count($days)) ?> día<?= count($days) === 1 ? '' : 's' ?>
            · <?= (int) $routine['is_active'] === 1 ? '<span class="tag tag--success">activa</span>' : '<span class="tag tag--muted">inactiva</span>' ?>
            <?php if (!empty($routine['description'])) : ?>
                · <?= e($routine['description']) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary btn--sm" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Entrenar</a>
    </div>
</div>

<!-- Datos de la rutina -->
<section class="card">
    <details>
        <summary class="details-summary">Nombre, descripción y estado</summary>

        <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>" class="mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="120" required value="<?= e($routine['name']) ?>">
            </div>

            <div class="field">
                <label for="description">Descripción</label>
                <textarea id="description" name="description" rows="2" maxlength="1000"><?= e($routine['description'] ?? '') ?></textarea>
            </div>

            <label class="switch">
                <input type="checkbox" name="is_active" value="1" <?= (int) $routine['is_active'] === 1 ? 'checked' : '' ?>>
                <span>Rutina activa (aparece al empezar un entreno)</span>
            </label>

            <div class="mt-md">
                <button type="submit" class="btn btn--primary">Guardar</button>
            </div>
        </form>
    </details>
</section>

<!-- Compartir con amigos -->
<section class="card">
    <details<?= $shares !== [] ? ' open' : '' ?>>
        <summary class="details-summary">
            <?= icon('share') ?> Compartir con un amigo
            <?php if ($shares !== []) : ?>
                <span class="tag tag--success"><?= e((string) count($shares)) ?></span>
            <?php endif; ?>
        </summary>

        <?php if ($friends === []) : ?>
            <p class="empty-state mt-md">
                Todavía no tienes amigos en Fuerzalia.
                <a href="<?= e(url('/amigos')) ?>">Añade a alguien</a> y podrás pasarle esta rutina.
            </p>
        <?php elseif ($disponibles === []) : ?>
            <p class="card__note mt-md">Ya la has compartido con todos tus amigos.</p>
        <?php else : ?>
            <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/compartir')) ?>" class="mt-md">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="friend_id">¿Con quién?</label>
                    <select id="friend_id" name="friend_id" required>
                        <?php foreach ($disponibles as $friend) : ?>
                            <option value="<?= e((string) $friend['id']) ?>"><?= e($friend['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="share_message">Nota (opcional)</label>
                    <input type="text" id="share_message" name="message" maxlength="255"
                           placeholder="Prueba esta, a mí me va muy bien">
                </div>

                <p class="field__hint">
                    Verá la rutina y podrá copiarla, pero no cambiar la tuya.
                    No accede a tus entrenos, tu peso ni tu diario.
                </p>

                <button type="submit" class="btn btn--primary">Compartir</button>
            </form>
        <?php endif; ?>

        <?php if ($shares !== []) : ?>
            <ul class="list mt-md">
                <?php foreach ($shares as $share) : ?>
                    <li class="list__item">
                        <div>
                            <span class="list__title"><?= e($share['friend_name']) ?></span>
                            <p class="list__meta">
                                Desde el <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                                <?php if (!empty($share['copied_at'])) : ?>· ya la ha copiado<?php endif; ?>
                            </p>
                        </div>

                        <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                              class="inline-form"
                              data-confirm="<?= e($share['friend_name']) ?> dejará de ver esta rutina. La copia que ya hubiera hecho sigue siendo suya. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Dejar de compartir</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </details>
</section>

<!-- Biblioteca pública -->
<section class="card" id="biblioteca">
    <details<?= $publicada ? ' open' : '' ?>>
        <summary class="details-summary">
            <?= icon('globe') ?> Publicar en la biblioteca
            <?php if ($publicada) : ?>
                <span class="tag tag--success">publicada</span>
            <?php endif; ?>
        </summary>

        <?php if ($publicada) : ?>
            <p class="card__note mt-md">
                Está en la <a href="<?= e(url('/gym/biblioteca/' . $routine['id'])) ?>">biblioteca</a>
                desde el <?= e(format_date(substr((string) $routine['published_at'], 0, 10))) ?>
                · <?= (int) $routine['library_copies'] === 0
                    ? 'todavía no la ha copiado nadie'
                    : e(plural((int) $routine['library_copies'], 'persona la ha copiado', 'personas la han copiado')) ?>.
                Lo que cambies aquí se ve allí al momento.
            </p>
        <?php else : ?>
            <p class="card__note mt-md">
                Cualquiera con cuenta podrá verla y copiarla a las suyas; nadie podrá cambiar la tuya.
                Aparecerás como <strong><?= e($authorName) ?></strong>. No se ve nada más de ti: ni tus entrenos, ni tu peso, ni tu diario.
            </p>
        <?php endif; ?>

        <?php if ($isGuest) : ?>
            <p class="card__note"><a href="<?= e(url('/probar/guardar')) ?>">Guarda tu cuenta</a> para poder publicar rutinas.</p>
        <?php elseif ($publishProblem !== null && !$publicada) : ?>
            <p class="card__note"><?= e($publishProblem) ?></p>
        <?php else : ?>
            <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/publicar')) ?>" class="mt-md">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="library_level">Nivel</label>
                    <select id="library_level" name="level" required>
                        <?php foreach (RoutineLibraryService::LEVELS as $value => $label) : ?>
                            <option value="<?= e($value) ?>" <?= ($routine['library_level'] ?? 'intermediate') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field__hint">Para quién es: ayuda a que la encuentre quien la necesita.</p>
                </div>

                <div class="actions-row">
                    <button type="submit" class="btn btn--primary">
                        <?= $publicada ? icon('check') . ' Guardar nivel' : icon('globe') . ' Publicar' ?>
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($publicada) : ?>
            <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/despublicar')) ?>" class="mt-md"
                  data-confirm="Dejará de estar en la biblioteca. Las copias que haya hecho la gente siguen siendo suyas. ¿Continuar?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('eye-off') ?> Quitar de la biblioteca</button>
            </form>
        <?php endif; ?>
    </details>
</section>

<!-- Días -->
<?php if ($days === []) : ?>
    <section class="card">
        <p class="empty-state">
            Esta rutina no tiene días todavía. Añade el primero abajo
            (por ejemplo «Día A · Empuje» o «Lunes · Pierna»).
        </p>
    </section>
<?php endif; ?>

<?php foreach ($days as $index => $day) : ?>
    <section class="card" id="dia-<?= e((string) $day['id']) ?>">
        <div class="card__header">
            <h2 class="card__title">
                <span class="day-badge"><?= e((string) $day['day_order']) ?></span>
                <?= e($day['name']) ?>
            </h2>

            <div class="list__actions">
                <?php if ($index > 0) : ?>
                    <form method="post" action="<?= e(url('/gym/dias/' . $day['id'] . '/mover')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direccion" value="up">
                        <button type="submit" class="btn btn--ghost btn--sm" title="Subir día">↑</button>
                    </form>
                <?php endif; ?>

                <?php if ($index < $lastIndex) : ?>
                    <form method="post" action="<?= e(url('/gym/dias/' . $day['id'] . '/mover')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direccion" value="down">
                        <button type="submit" class="btn btn--ghost btn--sm" title="Bajar día">↓</button>
                    </form>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/gym/dias/' . $day['id'] . '/borrar')) ?>"
                      class="inline-form"
                      data-confirm="¿Borrar el día «<?= e($day['name']) ?>» y sus ejercicios?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar día</button>
                </form>
            </div>
        </div>

        <?php if (!empty($day['notes'])) : ?>
            <p class="card__note"><?= e($day['notes']) ?></p>
        <?php endif; ?>

        <!-- Ejercicios del día -->
        <?php if ($day['exercises'] === []) : ?>
            <p class="empty-state">Sin ejercicios. Añade el primero abajo.</p>
        <?php else : ?>
            <ul class="list">
                <?php
                // Marcamos qué ejercicios van encadenados en una superserie
                // (letras iguales y seguidas) para pintarlos unidos.
                $exercises = RoutineExercise::withSupersetInfo($day['exercises']);
                $lastEx    = count($exercises) - 1;
                ?>
                <?php foreach ($exercises as $position => $item) : ?>
                    <?php
                    $enSuperserie = (int) $item['superset_size'] > 1;
                    $clasesItem   = 'list__item list__item--stacked';
                    if ($enSuperserie) {
                        $clasesItem .= ' superset-item'
                            . ($item['superset_first'] ? ' superset-item--first' : '')
                            . ($item['superset_last'] ? ' superset-item--last' : '');
                    }
                    ?>
                    <li class="<?= e($clasesItem) ?>">
                        <div>
                            <?php if ($enSuperserie) : ?>
                                <span class="superset-tag">
                                    <?= icon('repeat') ?>
                                    Superserie <?= e((string) $item['superset_group']) ?>
                                    · <?= e((string) $item['superset_index']) ?> de <?= e((string) $item['superset_size']) ?>
                                </span>
                            <?php endif; ?>
                            <span class="list__title"><?= e($item['name']) ?></span>
                            <p class="list__meta">
                                <?= e(Exercise::groupLabel($item['muscle_group'])) ?>
                                · <?= e((string) $item['target_sets']) ?> ×
                                <?= e((string) $item['target_reps_min']) ?>-<?= e((string) $item['target_reps_max']) ?> reps
                                · descanso <?= e((string) $item['target_rest_sec']) ?> s
                                <?php if (!empty($item['notes'])) : ?>
                                    · <?= e($item['notes']) ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="list__actions">
                            <?php if ($position > 0) : ?>
                                <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $item['id'] . '/mover')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direccion" value="up">
                                    <button type="submit" class="btn btn--ghost btn--sm" title="Subir">↑</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($position < $lastEx) : ?>
                                <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $item['id'] . '/mover')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direccion" value="down">
                                    <button type="submit" class="btn btn--ghost btn--sm" title="Bajar">↓</button>
                                </form>
                            <?php endif; ?>

                            <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $item['id'] . '/borrar')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger"><?= icon('x') ?> Quitar</button>
                            </form>
                        </div>

                        <details class="full-width">
                            <summary class="details-summary details-summary--sm">Editar objetivos</summary>

                            <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $item['id'])) ?>" class="target-form">
                                <?= csrf_field() ?>

                                <div class="field">
                                    <label for="target-sets-<?= e((string) $item['id']) ?>">Series</label>
                                    <input id="target-sets-<?= e((string) $item['id']) ?>" type="number" name="target_sets" min="1" max="20" value="<?= e((string) $item['target_sets']) ?>">
                                </div>
                                <div class="field">
                                    <label for="target-reps-min-<?= e((string) $item['id']) ?>">Reps mín.</label>
                                    <input id="target-reps-min-<?= e((string) $item['id']) ?>" type="number" name="target_reps_min" min="1" max="100" value="<?= e((string) $item['target_reps_min']) ?>">
                                </div>
                                <div class="field">
                                    <label for="target-reps-max-<?= e((string) $item['id']) ?>">Reps máx.</label>
                                    <input id="target-reps-max-<?= e((string) $item['id']) ?>" type="number" name="target_reps_max" min="1" max="100" value="<?= e((string) $item['target_reps_max']) ?>">
                                </div>
                                <div class="field">
                                    <label for="target-rest-sec-<?= e((string) $item['id']) ?>">Descanso (s)</label>
                                    <input id="target-rest-sec-<?= e((string) $item['id']) ?>" type="number" name="target_rest_sec" min="0" max="600" step="15" value="<?= e((string) $item['target_rest_sec']) ?>">
                                </div>
                                <div class="field">
                                    <label for="ss-<?= e((string) $item['id']) ?>">Superserie</label>
                                    <select id="ss-<?= e((string) $item['id']) ?>" name="superset_group">
                                        <option value="">Sin superserie</option>
                                        <?php foreach (['A', 'B', 'C', 'D'] as $letra) : ?>
                                            <option value="<?= e($letra) ?>"
                                                <?= ($item['superset_group'] ?? '') === $letra ? 'selected' : '' ?>>
                                                Grupo <?= e($letra) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="field__hint">
                                        Pon la misma letra a dos o más ejercicios seguidos y se harán
                                        encadenados, descansando solo al terminar la vuelta.
                                    </p>
                                </div>
                                <div class="field field--wide">
                                    <label for="notes-<?= e((string) $item['id']) ?>">Notas</label>
                                    <input id="notes-<?= e((string) $item['id']) ?>" type="text" name="notes" maxlength="255" value="<?= e($item['notes'] ?? '') ?>">
                                </div>
                                <div class="field field--actions">
                                    <button type="submit" class="btn btn--secondary btn--sm">Guardar</button>
                                </div>
                            </form>

                            <!-- =========================================
                                 entrenar-mejor: plan de progresión.
                                 Va en su propio formulario porque los
                                 formularios no se pueden anidar.
                                 ========================================= -->
                            <?php $planActual = (string) ($item['progression'] ?? 'none'); ?>
                            <form method="post" class="progression-form"
                                  action="<?= e(url('/gym/rutina-ejercicios/' . $item['id'] . '/progresion')) ?>">
                                <?= csrf_field() ?>

                                <p class="progression-form__title">
                                    <?= icon('target') ?> Plan de progresión
                                </p>
                                <p class="field__hint">
                                    Con un plan, al entrenar ya no tienes que decidir el peso: la app
                                    te dice qué toca hoy y por qué.
                                </p>

                                <?php foreach (ProgressionService::SCHEMES as $clave => $etiqueta) : ?>
                                    <label class="radio-card radio-card--sm">
                                        <input type="radio" name="progression" value="<?= e($clave) ?>"
                                               <?= $planActual === $clave ? 'checked' : '' ?>>
                                        <span class="radio-card__body">
                                            <span class="radio-card__title"><?= e($etiqueta) ?></span>
                                            <span class="radio-card__text"><?= e(ProgressionService::SCHEME_HINTS[$clave]) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>

                                <button type="submit" class="btn btn--secondary btn--sm mt-sm">
                                    <?= icon('check') ?> Guardar el plan
                                </button>
                            </form>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <!-- Añadir ejercicio a este día -->
        <details class="mt-md">
            <summary class="details-summary details-summary--sm">Añadir ejercicio a este día</summary>

            <div data-exercise-picker>
            <form method="post" action="<?= e(url('/gym/dias/' . $day['id'] . '/ejercicios')) ?>" class="target-form">
                <?= csrf_field() ?>

                <div class="field field--wide">
                    <label for="ex-<?= e((string) $day['id']) ?>">Ejercicio</label>
                    <select id="ex-<?= e((string) $day['id']) ?>" name="exercise_id" required>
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
                    <label for="target-sets-nuevo-<?= e((string) $day['id']) ?>">Series</label>
                    <input id="target-sets-nuevo-<?= e((string) $day['id']) ?>" type="number" name="target_sets" min="1" max="20" value="3">
                </div>
                <div class="field">
                    <label for="target-reps-min-nuevo-<?= e((string) $day['id']) ?>">Reps mín.</label>
                    <input id="target-reps-min-nuevo-<?= e((string) $day['id']) ?>" type="number" name="target_reps_min" min="1" max="100" value="8">
                </div>
                <div class="field">
                    <label for="target-reps-max-nuevo-<?= e((string) $day['id']) ?>">Reps máx.</label>
                    <input id="target-reps-max-nuevo-<?= e((string) $day['id']) ?>" type="number" name="target_reps_max" min="1" max="100" value="12">
                </div>
                <div class="field">
                    <label for="target-rest-sec-nuevo-<?= e((string) $day['id']) ?>">Descanso (s)</label>
                    <input id="target-rest-sec-nuevo-<?= e((string) $day['id']) ?>" type="number" name="target_rest_sec" min="0" max="600" step="15" value="90">
                </div>
                <div class="field">
                    <label for="ss-nuevo-<?= e((string) $day['id']) ?>">Superserie</label>
                    <select id="ss-nuevo-<?= e((string) $day['id']) ?>" name="superset_group">
                        <option value="">Sin superserie</option>
                        <?php foreach (['A', 'B', 'C', 'D'] as $letra) : ?>
                            <option value="<?= e($letra) ?>">Grupo <?= e($letra) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field--actions">
                    <button type="submit" class="btn btn--primary btn--sm">Añadir</button>
                </div>
            </form>

            <?php
            $quickId  = 'dia-' . $day['id'];
            $returnTo = '/gym/rutinas/' . $routine['id'] . '#dia-' . $day['id'];
            require VIEWS_PATH . '/partials/exercise-quick-create.php';
            ?>
            </div>
        </details>
    </section>
<?php endforeach; ?>

<!-- Añadir día -->
<section class="card">
    <h2 class="card__title">Añadir un día</h2>

    <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/dias')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="day_name">Nombre del día</label>
                <input type="text" id="day_name" name="name" maxlength="120" required
                       placeholder="Día A · Empuje">
            </div>
            <div class="field">
                <label for="day_notes">Notas (opcional)</label>
                <input type="text" id="day_notes" name="notes" maxlength="500">
            </div>
        </div>

        <button type="submit" class="btn btn--primary">Añadir día</button>
    </form>
</section>

<script src="<?= e(asset('js/exercises.js')) ?>" defer></script>
