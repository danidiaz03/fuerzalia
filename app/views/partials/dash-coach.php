<?php
/**
 * Coach semanal en la pantalla de inicio.
 *
 * Si hay un análisis de los últimos siete días se muestra el resumen y
 * las acciones; si no (o si caducó), un botón para pedir uno nuevo. El
 * botón lleva a /ia/coach en vez de hacer el POST desde aquí: así el
 * inicio nunca se queda esperando a la API.
 *
 * @var array<string, mixed>|null $coachLatest    fila de ai_conversations con 'data'
 * @var bool                      $coachAvailable ¿hay clave de IA configurada?
 */

$coachData    = is_array($coachLatest['data'] ?? null) ? $coachLatest['data'] : null;
$coachSummary = trim((string) ($coachData['summary'] ?? ''));
$coachDate    = $coachLatest !== null ? substr((string) $coachLatest['created_at'], 0, 10) : null;

// «Reciente» es de esta semana: un análisis de hace un mes ya no describe
// cómo vas ahora, así que se ofrece pedir uno nuevo.
$coachFresh = $coachSummary !== ''
    && $coachDate !== null
    && $coachDate >= date('Y-m-d', strtotime('-7 days'));
?>
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Tu coach</h2>
        <?php if ($coachFresh) : ?>
            <span class="list__meta"><?= e(format_date((string) $coachDate)) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($coachFresh) : ?>
        <p class="dash-coach__summary"><?= e($coachSummary) ?></p>

        <?php if (!empty($coachData['actions'])) : ?>
            <ul class="list list--compact">
                <?php foreach ($coachData['actions'] as $coachAction) : ?>
                    <li class="list__item">
                        <span><?= e((string) ($coachAction['title'] ?? '')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <a class="btn btn--ghost btn--sm" href="<?= e(url('/ia/coach')) ?>">Ver el análisis completo</a>
    <?php else : ?>
        <p class="card__note">
            Repasa tus entrenos, tus comidas y tu peso de los últimos días y te dice
            en pocas frases cómo ha ido la semana y qué ajustar.
        </p>

        <a class="btn btn--secondary btn--sm" href="<?= e(url('/ia/coach')) ?>">
            <?= icon('chart') ?> Pide a tu coach que analice la semana
        </a>

        <?php if (!$coachAvailable) : ?>
            <p class="field__hint">
                Necesitas configurar tu clave de IA en <a href="<?= e(url('/perfil')) ?>#ia">el perfil</a>.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>
