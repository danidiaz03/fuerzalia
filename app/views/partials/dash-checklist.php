<?php
/**
 * Tarjeta «Empieza bien»: checklist de primeros pasos en el inicio.
 *
 * Se oculta sola (OnboardingChecklist::forUser devuelve null) cuando todo
 * lo comprobable está hecho o cuando el usuario pulsó «Ocultar».
 *
 * @var array{items:array<int, array<string, mixed>>, done:int, total:int, resume_onboarding:bool}|null $checklist
 */
?>
<?php if ($checklist !== null) : ?>
    <section class="card checklist-card">
        <div class="card__header">
            <h2 class="card__title">Empieza bien</h2>
            <span class="tag tag--muted"><?= e((string) $checklist['done']) ?>/<?= e((string) $checklist['total']) ?></span>
        </div>

        <?php if ($checklist['resume_onboarding']) : ?>
            <p class="card__note mb-md">
                Dejaste la bienvenida a medias.
                <a href="<?= e(url('/bienvenida')) ?>">Continuar donde lo dejaste</a>.
            </p>
        <?php endif; ?>

        <?php
        // Primero lo que falta; lo hecho, al final y en una línea.
        $checklistItems = $checklist['items'];
        usort($checklistItems, static fn (array $a, array $b): int => (int) ($a['done'] === true) <=> (int) ($b['done'] === true));
        ?>
        <ul class="checklist">
            <?php foreach ($checklistItems as $item) : ?>
                <li class="checklist__item <?= $item['done'] === true ? 'checklist__item--done' : '' ?>">
                    <?php if (!empty($item['install'])) : ?>
                        <span class="checklist__icon" aria-hidden="true"><?= icon('smartphone') ?></span>
                        <div class="checklist__body">
                            <p class="checklist__label"><?= e($item['label']) ?></p>
                            <p class="checklist__hint"><?= e($item['hint']) ?></p>
                            <details class="checklist__install">
                                <summary>Cómo instalarla</summary>
                                <p><strong>iPhone / iPad (Safari):</strong> pulsa el icono de compartir
                                    <?= icon('share') ?> y luego «Añadir a pantalla de inicio».</p>
                                <p><strong>Android (Chrome):</strong> abre el menú (⋮) y elige
                                    «Añadir a pantalla de inicio» o «Instalar app».</p>
                            </details>
                        </div>
                    <?php else : ?>
                        <span class="checklist__icon <?= $item['done'] ? 'checklist__icon--done' : '' ?>" aria-hidden="true">
                            <?= icon($item['done'] ? 'check-circle' : 'circle') ?>
                        </span>
                        <div class="checklist__body">
                            <p class="checklist__label"><?= e($item['label']) ?></p>
                            <p class="checklist__hint"><?= e($item['hint']) ?></p>
                        </div>
                        <?php if (!$item['done']) : ?>
                            <a class="btn btn--secondary btn--sm" href="<?= e(url($item['url'])) ?>"><?= e($item['action']) ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php /* experiencia: ver la app llena sin haber registrado nada todavía. */ ?>
        <?php if (!DemoDataService::hasDemoData((int) $user['id'])) : ?>
            <form method="post" action="<?= e(url('/demo/cargar')) ?>" class="demo-load">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm">
                    <?= icon('sparkles') ?> Cargar una semana de ejemplo
                </button>
                <span class="card__note">Entrenos, comidas y pesos de mentira para curiosear. Se borran de un botón.</span>
            </form>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/checklist/ocultar')) ?>" class="checklist__hide">
            <?= csrf_field() ?>
            <button type="submit" class="btn-link">Ocultar esta tarjeta</button>
        </form>
    </section>
<?php endif; ?>
