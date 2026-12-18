<?php
/**
 * Coach semanal: el último repaso de la semana y el botón para pedir otro.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var array{used:int, limit:int, left:int} $quota
 * @var array<string, mixed>|null $latest  fila de ai_conversations con 'data'
 */

$analysis = is_array($latest['data'] ?? null) ? $latest['data'] : null;
$analyzed = $latest !== null ? substr((string) $latest['created_at'], 0, 10) : null;
$canAsk   = $available && (int) $quota['left'] > 0;
$hasOne   = $analysis !== null && trim((string) ($analysis['summary'] ?? '')) !== '';

// El resumen abre con su primera frase en grande y el resto debajo.
$headline = '';
$rest     = '';
if ($hasOne) {
    $summary = trim((string) $analysis['summary']);
    if (preg_match('/^(.{20,160}?[.!?])\s+(.+)$/us', $summary, $m) === 1) {
        [$headline, $rest] = [$m[1], $m[2]];
    } else {
        $headline = $summary;
    }
}

$wins    = array_values(array_filter(array_map('strval', (array) ($analysis['wins'] ?? [])), static fn (string $w): bool => trim($w) !== ''));
$actions = array_values(array_filter((array) ($analysis['actions'] ?? []), static fn ($a): bool => is_array($a) && trim((string) ($a['title'] ?? '')) !== ''));
$warning = trim((string) ($analysis['warning'] ?? ''));
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title">Coach semanal</h1>
    </div>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/ia')) ?>">Activarlo</a></span>
    </div>
<?php endif; ?>

<div class="coach">
    <?php if ($hasOne) : ?>
        <p class="coach__when"><?= icon('calendar') ?> Tus últimos 7 días<?= $analyzed !== null ? ' · repaso del ' . e(format_date($analyzed)) : '' ?></p>

        <section class="coach__hero" aria-labelledby="coach-resumen">
            <h2 class="coach__kicker" id="coach-resumen">En resumen</h2>
            <p class="coach__headline"><?= e($headline) ?></p>
            <?php if ($rest !== '') : ?>
                <p class="coach__text"><?= nl2br(e($rest)) ?></p>
            <?php endif; ?>
        </section>

        <?php if ($wins !== []) : ?>
            <section class="coach-block coach-block--ok">
                <h2 class="coach-block__title"><?= icon('check') ?> Lo que va bien</h2>
                <?php foreach ($wins as $win) : ?>
                    <p><?= e($win) ?></p>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($warning !== '') : ?>
            <section class="coach-block coach-block--warn">
                <h2 class="coach-block__title"><?= icon('alert') ?> Lo que puedes mejorar</h2>
                <p><?= e($warning) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($actions !== []) : ?>
            <section class="coach-block coach-block--next">
                <h2 class="coach-block__title"><?= icon('arrow-right') ?> Para la semana que viene</h2>
                <?php foreach ($actions as $action) : ?>
                    <div class="coach-block__item">
                        <p><strong><?= e((string) $action['title']) ?></strong></p>
                        <?php if (trim((string) ($action['why'] ?? '')) !== '') : ?>
                            <p class="coach-block__why"><?= e((string) $action['why']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <div class="coach__actions">
            <a class="btn btn--primary" href="<?= e(url('/ia/chat')) ?>"><?= icon('chat') ?> Preguntar sobre esto</a>
            <form method="post" action="<?= e(url('/ia/coach')) ?>" data-submit-text="Analizando…">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--block" <?= $canAsk ? '' : 'disabled' ?>>
                    <?= icon('repeat') ?> Volver a analizar
                </button>
            </form>
        </div>
    <?php else : ?>
        <section class="coach__hero coach__hero--empty" aria-labelledby="coach-vacio">
            <span class="coach__hero-icon" aria-hidden="true"><?= icon('chart') ?></span>
            <h2 class="coach__headline" id="coach-vacio">¿Cómo ha ido tu semana?</h2>
            <p class="coach__text">
                Mira tus últimos siete días —entrenos, comidas y peso—, los compara con el mes anterior
                y te dice en pocas frases qué va bien y qué tocar la semana que viene.
                Cuantos más días lleves apuntando, más útil será.
            </p>
            <form method="post" action="<?= e(url('/ia/coach')) ?>" data-submit-text="Analizando…">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--block" <?= $canAsk ? '' : 'disabled' ?>>
                    <?= icon('chart') ?> Analizar mi semana
                </button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($available && (int) $quota['left'] <= 0) : ?>
        <p class="coach__note"><?= icon('info') ?> Has agotado los repasos de hoy. Vuelve mañana.</p>
    <?php endif; ?>

    <details class="coach-limits">
        <summary><span>Lo que el coach no hace</span> <?= icon('chevron-down') ?></summary>
        <ul>
            <li>No diagnostica ni habla de enfermedades, medicación o suplementos.</li>
            <li>No te va a recomendar comer por debajo de tu metabolismo basal.</li>
            <li>Si ve señales raras (comer muy poco, entrenar a diario sin descanso, dolor) te dice que lo consultes con un profesional.</li>
            <li>Solo mira lo que tú apuntas: si esta semana no has apuntado nada, no puede inventarse nada.</li>
        </ul>
    </details>

    <p class="coach__note">Hecho con IA a partir de tus datos. No es consejo médico.</p>
</div>
