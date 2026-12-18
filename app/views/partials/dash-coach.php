<?php
/**
 * Coach semanal en el inicio.
 *
 * Si hay un análisis de los últimos siete días se muestra el resumen; si
 * no (o si caducó), se ofrece pedir uno nuevo. Se va a /ia/coach en vez
 * de hacer el POST desde aquí: así el inicio nunca espera a la API.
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
<section class="card home-card">
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('chat') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/ia/coach')) ?>">Tu coach</a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>

    <?php if ($coachFresh) : ?>
        <p class="home-card__detail home-card__detail--clamp"><?= e($coachSummary) ?></p>
        <p class="home-card__detail">
            <?= e(format_date((string) $coachDate)) ?><?php if (!empty($coachData['actions'])) : ?> · <?= e(plural(count($coachData['actions']), 'cosa que ajustar', 'cosas que ajustar')) ?><?php endif; ?>
        </p>
    <?php else : ?>
        <p class="home-card__detail">
            Repasa tus entrenos, comidas y peso de los últimos días y te dice en pocas frases qué ajustar.
        </p>
        <?php if (!$coachAvailable) : ?>
            <p class="home-card__detail">
                Necesitas tu clave de IA: <a href="<?= e(url('/perfil')) ?>#ia">configúrala en el perfil</a>.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>
