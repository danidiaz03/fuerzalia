<?php
/**
 * Pedir alternativas a una comida.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var array{used:int, limit:int, left:int} $quota
 * @var string      $prefill
 * @var string|null $answer
 * @var string|null $question
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title">Alternativas</h1>
    </div>
    <p class="page-lead">Dile qué comida quieres cambiar y te propone tres parecidas en calorías y macros.</p>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/ia')) ?>">Activarlo</a></span>
    </div>
<?php endif; ?>

<?php if ($answer !== null) : ?>
    <section class="card ia-answer">
        <h2 class="card__title"><?= icon('sparkles') ?> Tres ideas para ti</h2>

        <?php if ($question !== null) : ?>
            <p class="card__note">Para: <?= e($question) ?></p>
        <?php endif; ?>

        <p class="ia-answer__text"><?= nl2br(e($answer)) ?></p>

        <p class="card__note">
            Si alguna te convence, añádela desde el
            <a href="<?= e(url('/nutricion')) ?>">diario</a> buscando sus ingredientes.
        </p>
    </section>
<?php endif; ?>

<section class="card ia-card">
    <div class="ia-card__head">
        <h2 class="card__title">Describe la comida</h2>
        <span class="ia-card__meta"><?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> hoy</span>
    </div>

    <form method="post" action="<?= e(url('/ia/alternativas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="meal">¿Qué quieres cambiar?</label>
            <textarea id="meal" name="meal" rows="3" maxlength="1500" required
                      placeholder="Pollo a la plancha con arroz blanco y ensalada, unas 600 kcal"
                      class="<?= has_error('meal') ? 'has-error' : '' ?>"
                      <?= $available && $quota['left'] > 0 ? '' : 'disabled' ?>><?= e(old('meal', $prefill)) ?></textarea>
            <p class="field__hint">
                Cuanto más concreto seas con cantidades y calorías, mejor cuadrará la alternativa.
            </p>
            <?php if (has_error('meal')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('meal')) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="context">Alguna condición extra (opcional)</label>
            <input type="text" id="context" name="context" maxlength="500"
                   placeholder="Que se pueda llevar en tupper, sin cocinar, algo rápido…"
                   value="<?= e(old('context')) ?>"
                   <?= $available && $quota['left'] > 0 ? '' : 'disabled' ?>>
        </div>

        <button type="submit" class="btn btn--primary btn--block"
                <?= $available && $quota['left'] > 0 ? '' : 'disabled' ?>><?= icon('repeat') ?> Pedir alternativas</button>

        <?php if ($quota['left'] <= 0) : ?>
            <p class="field__hint">Has agotado las peticiones de hoy.</p>
        <?php endif; ?>
    </form>
</section>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
