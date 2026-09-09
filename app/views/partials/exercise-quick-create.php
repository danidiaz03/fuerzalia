<?php
/**
 * Mini formulario para crear un ejercicio propio sin salir de la página.
 *
 * Se incluye junto a un <select name="exercise_id"> dentro de un contenedor
 * con data-exercise-picker. Con JavaScript (exercises.js) el ejercicio
 * nuevo se añade al selector y queda elegido; sin él, se crea y se vuelve a
 * esta misma página con un aviso.
 *
 * Espera:
 *   $quickId  string  sufijo único para los id de los campos
 *   $returnTo string  ruta interna a la que volver sin JavaScript
 *
 * @var string $quickId
 * @var string $returnTo
 */
?>
<details class="quick-create" data-quick-exercise>
    <summary class="details-summary details-summary--sm">
        <?= icon('plus') ?> ¿No está en la lista? Crea un ejercicio nuevo
    </summary>

    <form method="post" action="<?= e(url('/gym/ejercicios')) ?>" class="target-form quick-create__form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">

        <div class="field field--wide">
            <label for="qc-name-<?= e($quickId) ?>">Nombre del ejercicio</label>
            <input type="text" id="qc-name-<?= e($quickId) ?>" name="name" maxlength="120" required
                   placeholder="Press Arnold, remo Pendlay…">
        </div>

        <div class="field">
            <label for="qc-group-<?= e($quickId) ?>">Grupo muscular</label>
            <select id="qc-group-<?= e($quickId) ?>" name="muscle_group">
                <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="qc-equipment-<?= e($quickId) ?>">Material</label>
            <select id="qc-equipment-<?= e($quickId) ?>" name="equipment">
                <?php foreach (Exercise::EQUIPMENT as $key => $label) : ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--secondary btn--sm">Crear y seleccionar</button>
        </div>

        <p class="field__error" data-quick-error hidden></p>
    </form>
</details>
