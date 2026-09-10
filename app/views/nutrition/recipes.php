<?php
/**
 * Listado de recetas.
 *
 * @var array<int, array<string, mixed>> $recipes
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Mis recetas</h1>
        <p class="page-lead">Una receta agrupa varios alimentos y calcula los macros por ración. Después la añades al diario de una sola vez.</p>
    </div>
</div>

<section class="card">
    <h2 class="card__title">Nueva receta</h2>

    <form method="post" action="<?= e(url('/nutricion/recetas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="180" required
                       placeholder="Tuppers de pollo con arroz"
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="servings">¿En cuántas raciones sale?</label>
                <input type="number" id="servings" name="servings" min="0.25" max="99" step="0.25" required
                       value="<?= e(old('servings', '4')) ?>"
                       class="<?= has_error('servings') ? 'has-error' : '' ?>">
                <?php if (has_error('servings')) : ?><p class="field__error"><?= e(error_for('servings')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="instructions">Preparación (opcional)</label>
            <textarea id="instructions" name="instructions" rows="3" maxlength="5000"><?= e(old('instructions')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary">Crear receta</button>
    </form>
</section>

<section class="card">
    <h2 class="card__title">Guardadas</h2>

    <?php if ($recipes === []) : ?>
        <p class="empty-state">Todavía no tienes recetas.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($recipes as $recipe) : ?>
                <?php
                $servings  = max(0.25, (float) $recipe['servings']);
                $perKcal   = ((float) $recipe['total_kcal']) / $servings;
                $perWeight = ((float) $recipe['total_weight_g']) / $servings;
                ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>">
                            <?= e($recipe['name']) ?>
                        </a>
                        <p class="list__meta">
                            <?= e(plural((int) $recipe['items_count'], 'ingrediente', 'ingredientes')) ?>
                            · <?= e(plural($servings, 'ración', 'raciones', $servings == floor($servings) ? 0 : 2)) ?>
                            · <strong><?= e(format_number($perKcal, 0)) ?> kcal/ración</strong>
                            (<?= e(format_number($perWeight, 0)) ?> g)
                        </p>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>">Editar</a>

                        <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/borrar')) ?>"
                              class="inline-form"
                              data-confirm="Se borrará la receta «<?= e($recipe['name']) ?>». Las comidas ya registradas en el diario se conservan. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Borrar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
