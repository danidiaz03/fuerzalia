<?php
/**
 * Tarjeta «Empieza bien»: los primeros pasos, debajo de «Hoy».
 *
 * Una fila por paso: círculo (verde con ✓ si está hecho), el nombre y
 * una flecha; la fila entera lleva al sitio donde se hace. Se oculta sola
 * (OnboardingChecklist::forUser devuelve null) cuando todo lo comprobable
 * está hecho o cuando el usuario pulsó «Ocultar».
 *
 * @var array{items:array<int, array<string, mixed>>, done:int, total:int, resume_onboarding:bool}|null $checklist
 */
?>
<?php if ($checklist !== null) : ?>
    <?php $checklistPct = $checklist['total'] > 0 ? round($checklist['done'] / $checklist['total'] * 100, 1) : 0; ?>
    <section class="steps-card" aria-labelledby="steps-title">
        <div class="steps-card__head">
            <h2 class="steps-card__title" id="steps-title">Empieza bien</h2>
            <span class="steps-card__count"><?= e((string) $checklist['done']) ?> de <?= e((string) $checklist['total']) ?></span>
        </div>
        <span class="steps-card__bar" role="img" aria-label="<?= e((string) $checklist['done']) ?> de <?= e((string) $checklist['total']) ?> pasos hechos">
            <span style="width: <?= e((string) $checklistPct) ?>%"></span>
        </span>

        <?php if ($checklist['resume_onboarding']) : ?>
            <p class="steps-card__note">
                Dejaste la bienvenida a medias.
                <a href="<?= e(url('/bienvenida')) ?>">Continuar donde lo dejaste</a>.
            </p>
        <?php endif; ?>

        <ul class="steps-card__list">
            <?php foreach ($checklist['items'] as $item) : ?>
                <?php $itemDone = $item['done'] === true; ?>
                <li class="steps-card__item<?= $itemDone ? ' is-done' : '' ?>">
                    <?php if (!empty($item['install'])) : ?>
                        <details class="steps-card__install">
                            <summary class="steps-card__row">
                                <span class="steps-card__mark" aria-hidden="true"></span>
                                <span class="steps-card__label"><?= e($item['label']) ?></span>
                                <?= icon('chevron-down') ?>
                            </summary>
                            <div class="steps-card__help">
                                <p><?= e($item['hint']) ?></p>
                                <p><strong>iPhone o iPad (Safari):</strong> pulsa compartir
                                    <?= icon('share') ?> y luego «Añadir a pantalla de inicio».</p>
                                <p><strong>Android (Chrome):</strong> abre el menú (⋮) y elige
                                    «Añadir a pantalla de inicio» o «Instalar app».</p>
                            </div>
                        </details>
                    <?php elseif ($itemDone) : ?>
                        <span class="steps-card__row">
                            <span class="steps-card__mark" aria-hidden="true"><?= icon('check') ?></span>
                            <span class="steps-card__label"><?= e($item['label']) ?><span class="sr-only"> (hecho)</span></span>
                        </span>
                    <?php else : ?>
                        <a class="steps-card__row" href="<?= e(url($item['url'])) ?>" title="<?= e($item['hint']) ?>">
                            <span class="steps-card__mark" aria-hidden="true"></span>
                            <span class="steps-card__label"><?= e($item['label']) ?></span>
                            <?= icon('chevron-right') ?>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="steps-card__foot">
            <?php /* experiencia: ver la app llena sin haber registrado nada todavía. */ ?>
            <?php if (!DemoDataService::hasDemoData((int) $user['id'])) : ?>
                <form method="post" action="<?= e(url('/demo/cargar')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--secondary btn--sm">
                        <?= icon('sparkles') ?> Cargar una semana de ejemplo
                    </button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/checklist/ocultar')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('eye-off') ?> Ocultar esta tarjeta</button>
            </form>
        </div>
    </section>
<?php endif; ?>
