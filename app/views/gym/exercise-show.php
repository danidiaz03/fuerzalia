<?php
/**
 * «Ejercicio · técnica y ficha» (diseño Tecnica): la técnica en vídeo o
 * imagen, qué trabaja, los datos del ejercicio y, si lo has hecho, tu
 * mejor marca y tus últimas series. Se llega desde «Más opciones» en el
 * entreno, desde la lista de ejercicios y desde la biblioteca de rutinas.
 *
 * En escritorio va a dos columnas: la técnica y la ficha a la izquierda,
 * lo tuyo a la derecha.
 *
 * @var array<string, mixed> $exercise  fila de exercises
 * @var array{best:array<string, mixed>|null, recent:array<int, array<string, mixed>>, ranges:array<int, array<string, mixed>>, note:string} $mine
 * @var string $backPath
 * @var string $backLabel
 */

$exId       = (int) $exercise['id'];
$grupo      = (string) $exercise['muscle_group'];
$material   = (string) $exercise['equipment'];
$porLado    = (int) $exercise['is_unilateral'] === 1;
$esPropio   = $exercise['user_id'] !== null;
$tieneVideo = ExerciseVideoService::isValid($exercise['video_url'] ?? null);
$tieneFoto  = Exercise::hasMedia($exercise);
$musculos   = ExerciseSheetService::musclesText($grupo);
$indicacion = trim((string) ($exercise['notes'] ?? ''));
$best       = $mine['best'];
$recent     = $mine['recent'];
$ranges     = $mine['ranges'];
$miNota     = trim($mine['note']);
$patron     = ExercisePatternService::classify((string) $exercise['name'], $grupo);
$guia       = ExercisePatternService::guide($patron);
$liaVideo   = ExercisePatternService::video((string) $exercise['name'], $grupo, $material);

$lead = Exercise::groupLabel($grupo) . ' · ' . mb_strtolower(Exercise::equipmentLabel($material)) . ($porLado ? ' · por lado' : '');

/** «hoy», «ayer» o la fecha corta. */
$cuando = static function (string $date): string {
    if ($date === today()) {
        return 'hoy';
    }
    if ($date === date('Y-m-d', strtotime('-1 day'))) {
        return 'ayer';
    }
    return format_date($date);
};
?>
<div class="page-head ext-ph">
    <div class="page-head__main">
        <?= back_link($backPath, $backLabel) ?>
        <div class="ext-titleblock">
            <h1 class="page-title"><?= e((string) $exercise['name']) ?></h1>
            <p class="page-lead ext-lead"><?= e($lead) ?></p>
        </div>
    </div>
</div>

<div class="ext">
    <div class="ext-main">
        <section class="ext-media" aria-label="Técnica">
            <?php if ($tieneVideo) : ?>
                <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
                <?php if ($tieneFoto) : ?>
                    <details class="ext-more">
                        <summary class="ext-more__summary"><?= icon('image') ?> Ver la imagen del movimiento <?= icon('chevron-down', 'ext-more__chev') ?></summary>
                        <?php $mediaSize = 'md'; require VIEWS_PATH . '/partials/exercise-media.php'; ?>
                    </details>
                <?php endif; ?>
            <?php elseif ($tieneFoto) : ?>
                <?php $mediaSize = 'md'; require VIEWS_PATH . '/partials/exercise-media.php'; ?>
                <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
            <?php else : ?>
                <div class="ext-empty">
                    <span class="ext-empty__icon" aria-hidden="true"><?= icon('video') ?></span>
                    <p class="ext-empty__text">Este ejercicio aún no tiene vídeo ni imagen.</p>
                    <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($guia !== null) : ?>
            <!-- Lía te lo explica: claves del tipo de movimiento (app/data/tecnica-patrones.php) -->
            <section class="ext-card lia-tec" aria-labelledby="ext-lia">
                <div class="lia-tec__head">
                    <?php $liaPose = 'explica'; $liaSize = 56; $liaClass = ''; require VIEWS_PATH . '/partials/lia.php'; ?>
                    <div class="lia-tec__who">
                        <h2 class="lia-tec__kicker" id="ext-lia">Lía te lo explica · <?= e((string) $guia['titulo']) ?></h2>
                        <p class="lia-tec__frase"><?= e((string) $guia['frase']) ?></p>
                    </div>
                </div>
                <?php if ($liaVideo !== null) : ?>
                    <?php $liaMov = $liaVideo['movimiento']; $liaExp = $liaVideo['explicacion']; ?>
                    <!-- El gesto solo (en bucle; lo arranca app.js al verse) o la explicación. El cambio funciona sin JavaScript (:has) -->
                    <div class="lia-vid" data-lia-videos>
                        <div class="segmented lia-vid__sel" role="radiogroup" aria-label="Vídeo de Lía">
                            <label class="segmented__item"><input type="radio" name="lia-video" value="movimiento" autocomplete="off" checked><span>Movimiento</span></label>
                            <label class="segmented__item"><input type="radio" name="lia-video" value="explicacion" autocomplete="off"><span>Explicación</span></label>
                        </div>
                        <figure class="lia-vid__fig lia-vid__fig--mov">
                            <video controls muted loop playsinline preload="none" width="540" height="810"
                                   poster="<?= e(asset($liaMov['poster'])) ?>" src="<?= e(asset($liaMov['src'])) ?>"
                                   aria-label="<?= e($liaMov['alt']) ?>" data-lia-video></video>
                            <figcaption><?= e($liaMov['nota']) ?></figcaption>
                        </figure>
                        <figure class="lia-vid__fig lia-vid__fig--exp">
                            <video controls playsinline preload="none" width="540" height="960"
                                   poster="<?= e(asset($liaExp['poster'])) ?>" src="<?= e(asset($liaExp['src'])) ?>"
                                   aria-label="<?= e($liaExp['alt']) ?>" data-lia-explica></video>
                            <figcaption><?= e($liaExp['nota']) ?></figcaption>
                        </figure>
                    </div>
                <?php endif; ?>
                <div>
                    <h3 class="lia-tec__h">Paso a paso</h3>
                    <ol class="lia-tec__pasos">
                        <?php foreach ($guia['pasos'] as $paso) : ?>
                            <li><span><?= e((string) $paso) ?></span></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
                <div>
                    <h3 class="lia-tec__h">Errores a evitar</h3>
                    <ul class="lia-tec__errores">
                        <?php foreach ($guia['errores'] as $error) : ?>
                            <li><?= icon('alert') ?><span><?= e((string) $error) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p class="lia-tec__respira"><strong>Respira:</strong> <?= e((string) $guia['respira']) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($indicacion !== '') : ?>
            <section class="ext-card" aria-labelledby="ext-how">
                <h2 class="ext-card__title" id="ext-how">Indicaciones</h2>
                <p class="ext-card__text"><?= nl2br(e($indicacion)) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($musculos !== '') : ?>
            <section class="ext-card" aria-labelledby="ext-muscles">
                <h2 class="ext-card__title" id="ext-muscles">Qué trabaja</h2>
                <p class="ext-card__text"><?= e($musculos) ?></p>
            </section>
        <?php endif; ?>

        <section class="ext-card" aria-labelledby="ext-data">
            <h2 class="ext-card__title" id="ext-data">El ejercicio</h2>
            <dl class="ext-data">
                <div class="ext-data__row">
                    <dt>Músculo principal</dt>
                    <dd><?= e(Exercise::groupLabel($grupo)) ?></dd>
                </div>
                <div class="ext-data__row">
                    <dt>Material</dt>
                    <dd><?= e(Exercise::equipmentLabel($material)) ?></dd>
                </div>
                <div class="ext-data__row">
                    <dt>Cómo se apunta</dt>
                    <dd><?= $porLado ? 'Cada lado por separado' : 'Los dos lados a la vez' ?></dd>
                </div>
                <div class="ext-data__row">
                    <dt>De dónde sale</dt>
                    <dd><?= $esPropio ? 'Lo creaste tú' : 'Catálogo de Fuerzalia' ?></dd>
                </div>
            </dl>
        </section>

        <?php if ($miNota !== '') : ?>
            <section class="ext-card" aria-labelledby="ext-note">
                <h2 class="ext-card__title" id="ext-note"><?= icon('edit') ?> Tu nota</h2>
                <p class="ext-card__text"><?= nl2br(e($miNota)) ?></p>
            </section>
        <?php endif; ?>
    </div>

    <aside class="ext-side">
        <section class="ext-you" aria-labelledby="ext-you">
            <h2 class="ext-you__title" id="ext-you">Tú en este ejercicio</h2>
            <?php if ($best === null) : ?>
                <p class="ext-you__text">Aún no lo has hecho. Cuando apuntes series, aquí verás tu mejor marca y tus últimas veces.</p>
            <?php else : ?>
                <p class="ext-you__text">
                    Mejor marca: <strong><?= e(format_number($best['weight_kg'], 1)) ?> kg × <?= e((string) $best['reps']) ?></strong>
                    (<?= e($cuando($best['date'])) ?>)
                </p>
                <p class="ext-you__text">Fuerza estimada: <strong><?= e(format_number($best['estimated_1rm'], 1)) ?> kg</strong></p>

                <?php if ($ranges !== []) : ?>
                    <ul class="ext-rm" aria-label="Lo más que has levantado a cada número de repeticiones">
                        <?php foreach ($ranges as $rango) : ?>
                            <li class="ext-rm__item">
                                <span class="ext-rm__label"><?= e((string) $rango['label']) ?></span>
                                <strong><?= e(format_number((float) $rango['value'], 1)) ?> kg</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($recent !== []) : ?>
                    <h3 class="ext-you__sub">Tus últimas veces</h3>
                    <ul class="ext-recent">
                        <?php foreach ($recent as $sesion) : ?>
                            <li class="ext-recent__item">
                                <a class="ext-recent__date" href="<?= e(url('/gym/entrenos/' . (int) $sesion['session_id'])) ?>"><?= e(ucfirst($cuando((string) $sesion['date']))) ?></a>
                                <span class="ext-recent__sets">
                                    <?php foreach ($sesion['sets'] as $serie) : ?>
                                        <span class="ext-recent__set"><?= e(format_number((float) $serie['weight_kg'], 1)) ?> × <?= e((string) $serie['reps']) ?></span>
                                    <?php endforeach; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <a class="btn btn--secondary btn--block ext-you__btn" href="<?= e(url('/gym/progreso') . '?ejercicio=' . $exId) ?>">
                    <?= icon('chart') ?> Ver tu progreso en este ejercicio
                </a>
            <?php endif; ?>
        </section>

        <a class="btn btn--secondary btn--block ext-similar" href="<?= e(url('/gym/ejercicios') . '?grupo=' . rawurlencode($grupo)) ?>">
            <?= icon('repeat') ?> Ver ejercicios parecidos
        </a>
    </aside>
</div>

<script src="<?= e(asset('js/video.js')) ?>" defer></script>
