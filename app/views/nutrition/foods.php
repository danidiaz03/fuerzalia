<?php
/**
 * Buscador de alimentos y alimentos propios.
 *
 * @var string      $query
 * @var array<int, array<string, mixed>> $results
 * @var string|null $apiNotice
 * @var array<int, array<string, mixed>> $ownFoods
 * @var bool        $apiReady
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Alimentos</h1>
        <p class="page-lead">Busca en la base local y en Open Food Facts (también por código de barras), o crea los tuyos con sus valores por 100 g.</p>
    </div>
</div>

<?php if (!$apiReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Este servidor no tiene cURL habilitado, así que no se puede consultar Open Food Facts.
            Puedes seguir usando la base local y crear tus propios alimentos.
        </span>
    </div>
<?php endif; ?>

<!-- Búsqueda -->
<section class="card">
    <h2 class="card__title">Buscar</h2>

    <form method="get" action="<?= e(url('/nutricion/alimentos')) ?>" class="filter-form">
        <div class="field field--wide">
            <label for="q">Nombre o código de barras</label>
            <input type="search" id="q" name="q" value="<?= e($query) ?>"
                   placeholder="Yogur griego, avena, 8410000000000…">
            <p class="field__hint">
                Se busca primero en la base local. Si no hay resultados, se consulta
                Open Food Facts y el producto queda guardado para la próxima vez.
            </p>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--primary">Buscar</button>
            <!-- Solo aparece con JavaScript y cámara: lo destapa barcode-scanner.js -->
            <button type="button" class="btn btn--secondary" hidden
                    data-barcode-scan data-scan-target="q" data-scan-action="submit"
                    title="Escanear un código de barras con la cámara">
                <?= icon('barcode') ?> Escanear
            </button>
            <?php if ($query !== '') : ?>
                <a class="btn btn--ghost" href="<?= e(url('/nutricion/alimentos')) ?>">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="scanner" data-scanner-panel hidden></div>

    <?php if ($apiNotice !== null) : ?>
        <p class="card__note"><?= e($apiNotice) ?></p>
    <?php endif; ?>

    <?php if ($query !== '') : ?>
        <?php if ($results === []) : ?>
            <p class="empty-state">
                Sin resultados para «<?= e($query) ?>». Puedes crearlo tú mismo aquí abajo.
            </p>
        <?php else : ?>
            <table class="sets-table">
                <thead>
                    <tr>
                        <th scope="col">Alimento</th>
                        <th scope="col">kcal</th>
                        <th scope="col">P</th>
                        <th scope="col">HC</th>
                        <th scope="col">G</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $food) : ?>
                        <tr>
                            <td>
                                <?= e($food['name']) ?>
                                <?php if (!empty($food['brand'])) : ?>
                                    <span class="list__meta"><?= e($food['brand']) ?></span>
                                <?php endif; ?>
                                <?php if ($food['user_id'] !== null) : ?>
                                    <span class="tag">propio</span>
                                <?php elseif ($food['source'] === 'off') : ?>
                                    <span class="tag tag--muted">OFF</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_number((float) $food['kcal_100g'], 0)) ?></strong></td>
                            <td><?= e(format_number((float) $food['protein_100g'], 1)) ?></td>
                            <td><?= e(format_number((float) $food['carbs_100g'], 1)) ?></td>
                            <td><?= e(format_number((float) $food['fat_100g'], 1)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="card__note">
                Valores por 100 g. Para añadirlos a tu día, ve al
                <a href="<?= e(url('/nutricion')) ?>">diario</a> y búscalos allí.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- Crear alimento propio -->
<section class="card">
    <details <?= has_error('name') || has_error('kcal_100g') ? 'open' : '' ?>>
        <summary class="details-summary">Crear un alimento propio</summary>

        <p class="field__hint mt-md">
            Todos los valores son <strong>por 100 g de producto</strong>, como en las etiquetas.
        </p>

        <form method="post" action="<?= e(url('/nutricion/alimentos')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field-row">
                <div class="field">
                    <label for="name">Nombre</label>
                    <input type="text" id="name" name="name" maxlength="180" required
                           value="<?= e(old('name')) ?>"
                           class="<?= has_error('name') ? 'has-error' : '' ?>">
                    <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="brand">Marca (opcional)</label>
                    <input type="text" id="brand" name="brand" maxlength="120" value="<?= e(old('brand')) ?>">
                </div>
            </div>

            <div class="field-row field-row--4">
                <div class="field">
                    <label for="kcal_100g">Calorías</label>
                    <input type="number" id="kcal_100g" name="kcal_100g" min="0" max="9000" step="1" required
                           value="<?= e(old('kcal_100g')) ?>"
                           class="<?= has_error('kcal_100g') ? 'has-error' : '' ?>">
                    <?php if (has_error('kcal_100g')) : ?><p class="field__error"><?= e(error_for('kcal_100g')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="protein_100g">Proteína (g)</label>
                    <input type="number" id="protein_100g" name="protein_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('protein_100g')) ?>"
                           class="<?= has_error('protein_100g') ? 'has-error' : '' ?>">
                    <?php if (has_error('protein_100g')) : ?><p class="field__error"><?= e(error_for('protein_100g')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="carbs_100g">Hidratos (g)</label>
                    <input type="number" id="carbs_100g" name="carbs_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('carbs_100g')) ?>">
                </div>
                <div class="field">
                    <label for="fat_100g">Grasa (g)</label>
                    <input type="number" id="fat_100g" name="fat_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('fat_100g')) ?>">
                </div>
            </div>

            <details>
                <summary class="details-summary details-summary--sm">Datos opcionales</summary>

                <div class="field-row field-row--4 mt-md">
                    <div class="field">
                        <label for="fiber_100g">Fibra (g)</label>
                        <input type="number" id="fiber_100g" name="fiber_100g" min="0" max="100" step="0.1"
                               value="<?= e(old('fiber_100g')) ?>">
                    </div>
                    <div class="field">
                        <label for="sugar_100g">Azúcares (g)</label>
                        <input type="number" id="sugar_100g" name="sugar_100g" min="0" max="100" step="0.1"
                               value="<?= e(old('sugar_100g')) ?>">
                    </div>
                    <div class="field">
                        <label for="salt_100g">Sal (g)</label>
                        <input type="number" id="salt_100g" name="salt_100g" min="0" max="100" step="0.01"
                               value="<?= e(old('salt_100g')) ?>">
                    </div>
                    <div class="field">
                        <label for="serving_g">Ración (g)</label>
                        <input type="number" id="serving_g" name="serving_g" min="0" max="2000" step="1"
                               value="<?= e(old('serving_g')) ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="serving_label">Cómo se llama la ración</label>
                    <input type="text" id="serving_label" name="serving_label" maxlength="60"
                           placeholder="1 vaso, 1 rebanada…" value="<?= e(old('serving_label')) ?>">
                </div>
            </details>

            <button type="submit" class="btn btn--primary">Guardar alimento</button>
        </form>
    </details>
</section>

<!-- Mis alimentos -->
<section class="card">
    <h2 class="card__title">Mis alimentos (<?= e((string) count($ownFoods)) ?>)</h2>

    <?php if ($ownFoods === []) : ?>
        <p class="empty-state">Todavía no has creado ninguno.</p>
    <?php else : ?>
        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Alimento</th>
                    <th scope="col">kcal</th>
                    <th scope="col">P</th>
                    <th scope="col">HC</th>
                    <th scope="col">G</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ownFoods as $food) : ?>
                    <tr>
                        <td>
                            <?= e($food['name']) ?>
                            <?php if (!empty($food['brand'])) : ?>
                                <span class="list__meta"><?= e($food['brand']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e(format_number((float) $food['kcal_100g'], 0)) ?></strong></td>
                        <td><?= e(format_number((float) $food['protein_100g'], 1)) ?></td>
                        <td><?= e(format_number((float) $food['carbs_100g'], 1)) ?></td>
                        <td><?= e(format_number((float) $food['fat_100g'], 1)) ?></td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/nutricion/alimentos/' . $food['id'] . '/borrar')) ?>"
                                  class="inline-form"
                                  data-confirm="¿Borrar «<?= e($food['name']) ?>»?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>
