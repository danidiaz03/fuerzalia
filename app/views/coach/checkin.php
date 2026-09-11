<?php
/**
 * Check-in semanal del cliente: un minuto de formulario.
 *
 * @var array<string, mixed>|null $due
 * @var array<string, mixed>|null $assignment
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null $lastWeight
 * @var array<string, array<string, string>> $escalas
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Check-in de la semana</h1>
        <?php if ($due !== null) : ?>
            <p class="page-lead">
                Semana <?= e((string) $due['assignment']['current_week']) ?> de
                <?= e((string) $due['assignment']['weeks']) ?> de «<?= e($due['assignment']['program_name']) ?>».
                Lo lee <?= e($due['assignment']['coach_name']) ?> para ajustarte la siguiente.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($due === null) : ?>
    <section class="card">
        <p class="empty-state">
            <?php if ($assignment === null) : ?>
                No estás siguiendo ningún programa. Cuando tu entrenador te asigne uno, el check-in aparecerá aquí.
            <?php else : ?>
                Esta semana no toca check-in, o ya lo mandaste. ¡Gracias!
            <?php endif; ?>
        </p>
        <a class="btn btn--ghost" href="<?= e(url('/')) ?>"><?= icon('home') ?> Volver al inicio</a>
    </section>
<?php else : ?>
    <form method="post" action="<?= e(url('/mi-programa/checkin')) ?>" novalidate>
        <?= csrf_field() ?>

        <section class="card">
            <h2 class="card__title"><?= icon('scale') ?> Tu peso</h2>

            <div class="field">
                <label for="weight_kg">¿Cuánto pesas hoy? (kg)</label>
                <input type="number" id="weight_kg" name="weight_kg" min="20" max="400" step="0.1"
                       inputmode="decimal"
                       value="<?= e($lastWeight !== null ? number_value((float) $lastWeight['weight_kg'], 1) : '') ?>">
                <p class="field__hint">Si no te has pesado, déjalo en blanco y ya está.</p>
            </div>
        </section>

        <section class="card">
            <h2 class="card__title"><?= icon('target') ?> ¿Cómo ha ido la semana?</h2>
            <p class="card__note">Del 1 al 5, sin pensarlo mucho.</p>

            <?php foreach ($escalas as $campo => $escala) : ?>
                <fieldset class="field checkin-scale">
                    <legend><?= e($escala['label']) ?></legend>
                    <div class="checkin-scale__options">
                        <?php for ($n = 1; $n <= 5; $n++) : ?>
                            <label class="checkin-scale__option">
                                <input type="radio" name="<?= e($campo) ?>" value="<?= e((string) $n) ?>"
                                    <?= $n === 3 ? 'checked' : '' ?>>
                                <span><?= e((string) $n) ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <p class="field__hint">1 = <?= e($escala['bajo']) ?> · 5 = <?= e($escala['alto']) ?></p>
                </fieldset>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <h2 class="card__title"><?= icon('text') ?> ¿Algo que contar?</h2>

            <div class="field">
                <label class="sr-only" for="notes">Notas</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                          placeholder="La sentadilla me molesta un poco en la rodilla izquierda."></textarea>
            </div>

            <?php if ($photos !== []) : ?>
                <fieldset class="field">
                    <legend>Adjuntar fotos de progreso (hasta 4)</legend>
                    <div class="checkin-photos">
                        <?php foreach (array_slice($photos, 0, 12) as $photo) : ?>
                            <label class="checkin-photo">
                                <input type="checkbox" name="photo_ids[]" value="<?= e((string) $photo['id']) ?>">
                                <span>
                                    <?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?><br>
                                    <span class="checkin-photo__date"><?= e(format_date((string) $photo['taken_on'])) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="field__hint">Solo las verá tu entrenador, y solo estas.</p>
                </fieldset>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Mandar el check-in</button>
        </section>
    </form>
<?php endif; ?>
