<?php
/**
 * Coach semanal: qué hace, último análisis y botón para pedir uno nuevo.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var array{used:int, limit:int, left:int} $quota
 * @var array<string, mixed>|null $latest  fila de ai_conversations con 'data'
 */

$analysis = is_array($latest['data'] ?? null) ? $latest['data'] : null;
$analyzed = $latest !== null ? substr((string) $latest['created_at'], 0, 10) : null;
$off      = $available && $quota['left'] > 0 ? '' : 'disabled';
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title">Coach semanal</h1>
        <p class="page-lead">
            Mira tus últimos siete días —entrenos, comidas y peso—, los compara con el mes
            anterior y te dice en pocas frases cómo ha ido y qué tocar la semana que viene.
        </p>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
    </div>
<?php endif; ?>

<!-- Pedir un análisis nuevo -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Analizar mi semana</h2>
        <span class="quota"><?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> análisis hoy</span>
    </div>

    <p class="card__note">
        Le pasa tu perfil y tus objetivos, el resumen de lo que has comido estos siete días
        con su media de calorías y macros, tus entrenos de la última semana y del último mes
        (sesiones, volumen, grupos musculares y récords nuevos) y cómo va tu peso en 30 días.
    </p>

    <form method="post" action="<?= e(url('/ia/coach')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--primary" <?= $off ?>>
            <?= icon('chart') ?> Analizar mi semana
        </button>
    </form>

    <?php if ($available && $quota['left'] <= 0) : ?>
        <p class="field__hint">Has agotado los análisis de hoy. Vuelve mañana.</p>
    <?php endif; ?>
</section>

<!-- Último análisis -->
<?php if ($analysis === null || ($analysis['summary'] ?? '') === '') : ?>
    <section class="card">
        <h2 class="card__title">Todavía no hay ningún análisis</h2>
        <p class="empty-state">
            Cuando pidas el primero aparecerá aquí y también en tu pantalla de inicio.
            Cuantos más días lleves registrando comidas y entrenos, más útil será.
        </p>
    </section>
<?php else : ?>
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Tu último análisis</h2>
            <?php if ($analyzed !== null) : ?>
                <span class="list__meta"><?= e(format_date($analyzed)) ?></span>
            <?php endif; ?>
        </div>

        <div class="chat__body chat__body--standalone"><?= nl2br(e((string) $analysis['summary'])) ?></div>

        <?php if (!empty($analysis['wins'])) : ?>
            <h3 class="card__subtitle">Lo que has hecho bien</h3>
            <ul class="list list--compact">
                <?php foreach ($analysis['wins'] as $win) : ?>
                    <li class="list__item"><?= e((string) $win) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($analysis['actions'])) : ?>
            <h3 class="card__subtitle">Para esta semana</h3>
            <ol class="coach-actions">
                <?php foreach ($analysis['actions'] as $action) : ?>
                    <li class="coach-action">
                        <p class="coach-action__title"><?= e((string) ($action['title'] ?? '')) ?></p>
                        <?php if (trim((string) ($action['why'] ?? '')) !== '') : ?>
                            <p class="coach-action__why"><?= e((string) $action['why']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if (trim((string) ($analysis['warning'] ?? '')) !== '') : ?>
            <div class="alert alert--warning">
                <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                <span><?= e((string) $analysis['warning']) ?></span>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card card--compact">
    <h2 class="card__title">Lo que el coach no hace</h2>
    <ul class="list list--compact">
        <li class="list__item">No diagnostica ni habla de enfermedades, medicación o suplementos.</li>
        <li class="list__item">No te va a recomendar comer por debajo de tu metabolismo basal.</li>
        <li class="list__item">Si ve señales raras (déficit excesivo, entrenar a diario sin descanso, dolor) te dice que lo consultes con un profesional.</li>
        <li class="list__item">Solo mira lo que tú registras: si esta semana no has apuntado nada, no puede inventarse nada.</li>
    </ul>
</section>
