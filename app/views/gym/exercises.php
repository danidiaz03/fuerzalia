<?php
/**
 * Catálogo de ejercicios: globales y personalizados.
 *
 * @var array<int, array<string, mixed>> $exercises
 * @var string|null                      $group
 * @var string                           $search
 * @var int                              $customCount
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Ejercicios</h1>
        <p class="page-lead">
            <?= e(plural(count($exercises), 'ejercicio visible', 'ejercicios visibles')) ?> · <?= e(plural((int) $customCount, 'creado por ti', 'creados por ti')) ?>.
            Los del catálogo son comunes a todos; los tuyos llevan la etiqueta «propio».
        </p>
    </div>
</div>

<!-- Filtros -->
<section class="card">
    <form method="get" action="<?= e(url('/gym/ejercicios')) ?>" class="filter-form">
        <div class="field">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Press, sentadilla…">
        </div>

        <div class="field">
            <label for="grupo">Grupo muscular</label>
            <select id="grupo" name="grupo">
                <option value="">Todos</option>
                <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                    <option value="<?= e($key) ?>" <?= $group === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--secondary">Filtrar</button>
            <?php if ($search !== '' || $group !== null) : ?>
                <a class="btn btn--ghost" href="<?= e(url('/gym/ejercicios')) ?>">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Crear ejercicio propio -->
<section class="card">
    <details <?= has_error('name') ? 'open' : '' ?>>
        <summary class="details-summary">Añadir un ejercicio propio</summary>

        <form method="post" action="<?= e(url('/gym/ejercicios')) ?>" class="mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="120" required
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="muscle_group">Grupo muscular</label>
                    <select id="muscle_group" name="muscle_group">
                        <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= old('muscle_group') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="equipment">Material</label>
                    <select id="equipment" name="equipment">
                        <?php foreach (Exercise::EQUIPMENT as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= old('equipment') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label class="switch">
                <input type="checkbox" name="is_unilateral" value="1">
                <span>Es unilateral (se registra por lado)</span>
            </label>

            <div class="field mt-md">
                <label for="notes">Notas (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500"><?= e(old('notes')) ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary">Añadir ejercicio</button>
        </form>
    </details>
</section>

<!-- Listado -->
<section class="card">
    <?php if ($exercises === []) : ?>
        <p class="empty-state">No hay ejercicios que coincidan con el filtro.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($exercises as $exercise) : ?>
                <li class="list__item">
                    <span>
                        <?= e($exercise['name']) ?>
                        <?php if ((int) $exercise['is_custom'] === 1) : ?>
                            <span class="tag">propio</span>
                        <?php endif; ?>
                        <?php if ((int) $exercise['is_unilateral'] === 1) : ?>
                            <span class="tag tag--muted">unilateral</span>
                        <?php endif; ?>
                    </span>

                    <span class="list__meta">
                        <?= e(Exercise::groupLabel($exercise['muscle_group'])) ?>
                        · <?= e(Exercise::equipmentLabel($exercise['equipment'])) ?>

                        <?php if ((int) $exercise['is_custom'] === 1) : ?>
                            <form method="post"
                                  action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/borrar')) ?>"
                                  class="inline-form"
                                  data-confirm="¿Seguro que quieres borrar «<?= e($exercise['name']) ?>»?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar</button>
                            </form>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
