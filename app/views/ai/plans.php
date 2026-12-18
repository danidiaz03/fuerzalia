<?php
/**
 * Listado y generación de planes de dieta.
 *
 * @var array<int, array<string, mixed>> $plans
 * @var bool        $available
 * @var string|null $reason
 * @var array{used:int, limit:int, left:int} $quota
 * @var array<string, mixed> $profile
 * @var bool $profileReady
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title">Planes de dieta</h1>
    </div>
    <p class="page-lead">Un menú completo ajustado a tus calorías y macros, que puedes pasar día a día a tu diario.</p>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/ia')) ?>">Activarlo</a></span>
    </div>
<?php endif; ?>

<?php if (!$profileReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Necesito tus calorías objetivo para generar un plan.
            <a href="<?= e(url('/perfil')) ?>">Completa tu perfil</a>.
        </span>
    </div>
<?php endif; ?>

<!-- Generar -->
<section class="card ia-card">
    <div class="ia-card__head">
        <h2 class="card__title">Crear un plan</h2>
        <span class="ia-card__meta"><?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> hoy</span>
    </div>

    <?php if ($profileReady) : ?>
        <p class="card__note">
            Se ajustará a <strong><?= e(format_number((float) $profile['target_kcal'], 0)) ?> kcal</strong> al día
            (proteína <?= e((string) $profile['target_protein_g']) ?> g ·
            hidratos <?= e((string) $profile['target_carbs_g']) ?> g ·
            grasa <?= e((string) $profile['target_fat_g']) ?> g)
            y respetará tus alergias y preferencias.
        </p>
    <?php endif; ?>

    <?php $canGenerate = $available && $profileReady && $quota['left'] > 0; ?>

    <form method="post" action="<?= e(url('/ia/dietas')) ?>"
          data-submit-text="Generando… puede tardar un minuto">
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="days">Días</label>
                <select id="days" name="days" <?= $canGenerate ? '' : 'disabled' ?>>
                    <option value="3">3 días</option>
                    <option value="5">5 días</option>
                    <option value="7" selected>7 días (semana completa)</option>
                </select>
            </div>

            <div class="field">
                <label for="meals_per_day">Comidas al día</label>
                <select id="meals_per_day" name="meals_per_day" <?= $canGenerate ? '' : 'disabled' ?>>
                    <option value="3">3 (desayuno, comida, cena)</option>
                    <option value="4" selected>4 (con un snack)</option>
                    <option value="5">5 (con dos snacks)</option>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="notes">Indicaciones extra (opcional)</label>
            <textarea id="notes" name="notes" rows="2" maxlength="800"
                      placeholder="Que se pueda preparar el domingo para toda la semana, sin horno, presupuesto ajustado…"
                      <?= $canGenerate ? '' : 'disabled' ?>><?= e(old('notes')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary btn--block" <?= $canGenerate ? '' : 'disabled' ?>>
            <?= icon('sparkles') ?> Crear el plan
        </button>

        <p class="field__hint">
            Tarda entre 20 y 60 segundos. No cierres la página ni recargues mientras se genera.
        </p>
    </form>
</section>

<!-- Guardados -->
<section class="ia-section" aria-labelledby="planes-guardados">
    <h2 class="ia-section__title" id="planes-guardados">Tus planes</h2>

    <?php if ($plans === []) : ?>
        <p class="empty-state">Todavía no has creado ningún plan.</p>
    <?php else : ?>
        <ul class="ia-rows">
            <?php foreach ($plans as $plan) : ?>
                <li class="ia-plan-row">
                    <a class="ia-row" href="<?= e(url('/ia/dietas/' . $plan['id'])) ?>">
                        <span class="ia-row__text">
                        <strong>
                            <?= e($plan['name']) ?>
                            <?php if ($plan['status'] === 'active') : ?>
                                <span class="tag tag--success"><?= icon('check') ?> El que sigues</span>
                            <?php elseif ($plan['status'] === 'archived') : ?>
                                <span class="tag">Archivado</span>
                            <?php endif; ?>
                        </strong>
                        <small>
                            <?= e(plural((int) $plan['days_count'], 'día', 'días')) ?>
                            · <?= e(plural((int) $plan['meals_count'], 'comida', 'comidas')) ?>
                            <?php if (!empty($plan['target_kcal'])) : ?>
                                · <?= e(format_number((float) $plan['target_kcal'], 0)) ?> kcal objetivo
                            <?php endif; ?>
                            · <?= e(format_date(substr((string) $plan['created_at'], 0, 10))) ?>
                        </small>
                        </span>
                        <?= icon('chevron-right') ?>
                    </a>
                    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/borrar')) ?>"
                          class="ia-plan-row__del"
                          data-confirm="¿Borrar el plan «<?= e($plan['name']) ?>»? Las comidas que ya hayas pasado al diario se conservan.">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn" aria-label="Borrar el plan <?= e($plan['name']) ?>" title="Borrar"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<script src="<?= e(asset('js/ai-chat.js')) ?>" defer></script>
