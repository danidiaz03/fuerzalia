<?php
/**
 * Importar datos de otras aplicaciones.
 *
 * Dos pasos: primero se sube el archivo y se cuenta qué hay dentro,
 * después se confirma. Hasta que no se confirma no se guarda nada.
 *
 * @var array<string, string>      $sources
 * @var string                     $maxLabel
 * @var array<string, mixed>|null  $preview
 * @var array<string, mixed>|null  $parked
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil', 'Mi perfil') ?>
        <h1 class="page-title">Importar datos</h1>
        <p class="page-lead">
            Trae tu historial de peso y tus entrenos desde otra aplicación. Nada se guarda hasta que lo confirmes.
        </p>
    </div>
</div>

<?php if ($preview !== null && $parked !== null) : ?>

    <!-- Paso 2: vista previa -->
    <section class="card">
        <div class="card__header">
            <h2 class="card__title"><?= icon('search') ?> Esto es lo que he encontrado</h2>
            <span class="tag tag--info"><?= e((string) $preview['format_label']) ?></span>
        </div>

        <p class="card__note">Archivo: <strong><?= e((string) $parked['name']) ?></strong></p>

        <div class="stats">
            <div class="stat stat--highlight">
                <span class="stat__label">Pesos nuevos</span>
                <span class="stat__value"><?= e(format_number((float) $preview['weights_new'], 0)) ?></span>
                <span class="stat__unit">se importarán</span>
            </div>
            <div class="stat">
                <span class="stat__label">Ya los tienes</span>
                <span class="stat__value"><?= e(format_number((float) $preview['weights_dup'], 0)) ?></span>
                <span class="stat__unit">se saltarán</span>
            </div>
            <?php if ((int) $preview['workouts_total'] > 0) : ?>
                <div class="stat">
                    <span class="stat__label">Entrenos nuevos</span>
                    <span class="stat__value"><?= e(format_number((float) $preview['workouts_new'], 0)) ?></span>
                    <span class="stat__unit">de <?= e(format_number((float) $preview['workouts_total'], 0)) ?></span>
                </div>
            <?php endif; ?>
            <?php if ((int) $preview['activities_total'] > 0) : ?>
                <div class="stat">
                    <span class="stat__label">Cardio nuevo</span>
                    <span class="stat__value"><?= e(format_number((float) $preview['activities_new'], 0)) ?></span>
                    <span class="stat__unit">de <?= e(format_number((float) $preview['activities_total'], 0)) ?></span>
                </div>
            <?php endif; ?>
            <?php if ((int) $preview['sleep_total'] > 0) : ?>
                <div class="stat">
                    <span class="stat__label">Noches nuevas</span>
                    <span class="stat__value"><?= e(format_number((float) $preview['sleep_new'], 0)) ?></span>
                    <span class="stat__unit">de <?= e(format_number((float) $preview['sleep_total'], 0)) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($preview['weights_first'] !== null) : ?>
                <div class="stat">
                    <span class="stat__label">Del</span>
                    <span class="stat__value stat__value--date"><?= e(format_date((string) $preview['weights_first'])) ?></span>
                    <span class="stat__unit">al <?= e(format_date((string) $preview['weights_last'])) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($preview['sample'] !== []) : ?>
            <h3 class="card__subtitle">Primeras filas</h3>
            <table class="sets-table">
                <thead>
                    <tr><th scope="col">Fecha</th><th scope="col">Peso</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($preview['sample'] as $date => $kg) : ?>
                        <tr>
                            <td><?= e(format_date((string) $date)) ?></td>
                            <td><strong><?= e(format_number((float) $kg, 1)) ?> kg</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ((int) $preview['skipped'] > 0) : ?>
            <p class="card__note">
                <?= icon('info') ?>
                <?= e(plural((int) $preview['skipped'], 'fila se ha descartado', 'filas se han descartado')) ?>
                por no tener una fecha o un peso que se pueda leer.
            </p>
        <?php endif; ?>

        <p class="card__note">
            Los días que ya tengas anotados NO se tocan: tus datos mandan sobre los que llegan de fuera.
        </p>

        <div class="actions-row">
            <form method="post" action="<?= e(url('/perfil/importar/confirmar')) ?>" class="inline-form">
                <?= csrf_field() ?>

                <?php if ((int) $preview['workouts_new'] > 0) : ?>
                    <label class="switch">
                        <input type="checkbox" name="with_workouts" value="1" checked>
                        <span>Importar también los entrenos (sin series, solo la fecha y el tipo)</span>
                    </label>
                <?php endif; ?>

                <?php if ((int) $preview['activities_new'] > 0) : ?>
                    <label class="switch">
                        <input type="checkbox" name="with_activities" value="1" checked>
                        <span>Importar también el cardio (minutos, kilómetros y calorías)</span>
                    </label>
                <?php endif; ?>

                <?php if ((int) $preview['sleep_new'] > 0) : ?>
                    <label class="switch">
                        <input type="checkbox" name="with_sleep" value="1" checked>
                        <span>Importar también el sueño (una fila por noche)</span>
                    </label>
                <?php endif; ?>

                <button type="submit" class="btn btn--primary">
                    <?= icon('cloud-up') ?> Importar <?= e(plural((int) $preview['weights_new'], 'registro', 'registros')) ?>
                </button>
            </form>

            <form method="post" action="<?= e(url('/perfil/importar/cancelar')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost"><?= icon('x') ?> Cancelar</button>
            </form>
        </div>
    </section>

<?php else : ?>

    <!-- Paso 1: subir -->
    <section class="card">
        <h2 class="card__title"><?= icon('cloud-up') ?> Sube el archivo</h2>

        <form method="post" action="<?= e(url('/perfil/importar')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="file">Archivo</label>
                <input type="file" id="file" name="file" accept=".csv,.xml,.zip,text/csv,text/xml,application/zip" required>
                <p class="field__hint">Hasta <?= e($maxLabel) ?>. CSV, XML o ZIP.</p>
            </div>

            <div class="field">
                <label for="source">Qué es</label>
                <select id="source" name="source">
                    <?php foreach ($sources as $key => $label) : ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Con «detectarlo solo» casi nunca hace falta tocar esto.</p>
            </div>

            <button type="submit" class="btn btn--primary"><?= icon('search') ?> Ver qué hay dentro</button>
        </form>
    </section>

<?php endif; ?>

<!-- Ayuda -->
<section class="card">
    <h2 class="card__title">Cómo sacar tus datos</h2>

    <details class="help-details">
        <summary>Apple Salud (iPhone)</summary>
        <p>
            Abre la app <strong>Salud</strong>, toca tu foto arriba a la derecha, baja hasta
            <strong>Exportar todos los datos de salud</strong> y guarda el ZIP.
            Súbelo aquí tal cual: de dentro se leen tu peso
            (<code>HKQuantityTypeIdentifierBodyMass</code>), tus entrenos y, desde la última versión,
            tu <strong>cardio</strong> (los <code>HKWorkout</code> de correr, bici, nadar... entran en
            /gym/cardio con distancia y calorías) y tu <strong>sueño</strong>
            (<code>HKCategoryTypeIdentifierSleepAnalysis</code>, agrupado por noche). Los entrenos de
            pesas siguen entrando sin series y con el tipo de actividad como título.
            El archivo se lee poco a poco, así que da igual que ocupe cientos de megas.
        </p>
    </details>

    <details class="help-details">
        <summary>Google Fit</summary>
        <p>
            Entra en <strong>Google Takeout</strong>, pide solo «Fit» y descarga el ZIP. Dentro,
            en la carpeta de actividad diaria, hay un CSV con una columna de peso medio: ese es el que hay que subir
            (el CSV suelto, no el ZIP entero).
        </p>
    </details>

    <details class="help-details">
        <summary>Un CSV de peso cualquiera</summary>
        <p>
            Dos columnas: fecha y kilos. La fecha puede ir como <code>2026-03-14</code> o como
            <code>14/03/2026</code>, y los kilos con coma o con punto. Si el archivo trae una fila de
            cabecera se reconoce sola; si no, se toma la primera columna como fecha y la segunda como peso.
        </p>
    </details>

    <p class="card__note">
        <?= icon('shield') ?>
        El archivo se guarda en una carpeta privada del servidor mientras lo revisas y se borra en cuanto
        confirmas o cancelas. Si te vas sin hacer nada, se borra solo a las pocas horas.
    </p>
</section>
