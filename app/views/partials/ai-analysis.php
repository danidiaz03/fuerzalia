<?php
/**
 * «Lía lo analiza»: análisis con IA de un entreno o de una rutina.
 * Enseña el último análisis guardado y el botón para pedir uno (nuevo o
 * repetido). Sin clave de IA configurada, explica dónde ponerla.
 *
 * @var string $aiKind      'session' | 'routine'
 * @var int    $aiTargetId  id del entreno o de la rutina
 */
$aiUserId    = (int) auth_id();
$aiLatest    = TrainingAnalysisService::latest($aiUserId, $aiKind, $aiTargetId);
$aiAvailable = AIService::isConfigured($aiUserId);
$aiQuota     = AIService::quota($aiUserId, 'analysis');
$aiAction    = $aiKind === 'session' ? '/gym/entrenos/' . $aiTargetId . '/analizar' : '/gym/rutinas/' . $aiTargetId . '/analizar';
$aiWhat      = $aiKind === 'session' ? 'este entreno' : 'esta rutina';
$aiData      = $aiLatest['analysis'] ?? null;
?>
<section class="ai-an" aria-labelledby="ai-an-<?= e($aiKind) ?>" id="analisis">
    <div class="ai-an__head">
        <?php $liaPose = 'explica'; $liaSize = 48; $liaClass = ''; require VIEWS_PATH . '/partials/lia.php'; ?>
        <div class="ai-an__who">
            <h2 class="ai-an__title" id="ai-an-<?= e($aiKind) ?>">Lía analiza <?= e($aiWhat) ?></h2>
            <p class="ai-an__sub">
                <?php if ($aiLatest !== null) : ?>
                    Análisis del <?= e(format_date(substr((string) $aiLatest['created_at'], 0, 10))) ?>
                <?php elseif ($aiKind === 'session') : ?>
                    Qué ha ido bien, qué mejorar y qué hacer el próximo día
                <?php else : ?>
                    Volumen por músculo, equilibrio, orden y cómo la estás siguiendo
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($aiData !== null) : ?>
        <p class="ai-an__summary"><?= e((string) $aiData['summary']) ?></p>

        <?php if (($aiData['warning'] ?? '') !== '') : ?>
            <p class="ai-an__warn"><?= icon('alert') ?><span><?= e((string) $aiData['warning']) ?></span></p>
        <?php endif; ?>

        <?php if (($aiData['good'] ?? []) !== []) : ?>
            <div class="ai-an__block">
                <h3 class="ai-an__h">Bien hecho</h3>
                <ul class="ai-an__list ai-an__list--good">
                    <?php foreach ($aiData['good'] as $item) : ?>
                        <li><?= icon('check') ?><span><?= e((string) $item) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (($aiData['improve'] ?? []) !== []) : ?>
            <div class="ai-an__block">
                <h3 class="ai-an__h">A mejorar</h3>
                <ul class="ai-an__improve">
                    <?php foreach ($aiData['improve'] as $item) : ?>
                        <li>
                            <strong><?= e((string) $item['title']) ?></strong>
                            <?php if (($item['why'] ?? '') !== '') : ?><span><?= e((string) $item['why']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (($aiData['next'] ?? []) !== []) : ?>
            <div class="ai-an__block">
                <h3 class="ai-an__h"><?= $aiKind === 'session' ? 'La próxima vez' : 'Próximos pasos' ?></h3>
                <ol class="ai-an__next">
                    <?php foreach ($aiData['next'] as $item) : ?>
                        <li><span><?= e((string) $item) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($aiAvailable) : ?>
        <form method="post" action="<?= e(url($aiAction)) ?>" class="ai-an__form" data-submit-text="Lía lo está analizando…">
            <?= csrf_field() ?>
            <button type="submit" class="btn <?= $aiData === null ? 'btn--primary' : 'btn--secondary' ?> ai-an__btn"<?= $aiQuota['left'] === 0 ? ' disabled' : '' ?>>
                <?= icon('sparkles') ?> <?= $aiData === null ? 'Analizar ' . e($aiWhat) : 'Volver a analizar' ?>
            </button>
            <p class="ai-an__quota">
                <?= $aiQuota['left'] === 0
                    ? 'Has usado los ' . (int) $aiQuota['limit'] . ' análisis de hoy. Vuelve mañana.'
                    : 'Te quedan ' . (int) $aiQuota['left'] . ' de ' . (int) $aiQuota['limit'] . ' análisis hoy · tarda unos segundos' ?>
            </p>
        </form>
    <?php else : ?>
        <p class="ai-an__off">
            Para que Lía lo analice, conecta tu clave de IA (Anthropic u OpenAI) en tu perfil.
        </p>
        <a class="btn btn--secondary ai-an__btn" href="<?= e(url('/perfil#ia')) ?>"><?= icon('sparkles') ?> Conectar la IA</a>
    <?php endif; ?>
</section>
