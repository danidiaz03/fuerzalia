<?php
/**
 * «Mis máximos»: mejor peso a 1, 3, 5, 8, 10 y 12 repeticiones de cada
 * ejercicio, sacado de las series que has apuntado. Se incluye desde
 * gym/strength-test.php, que ya define $otrasMarcas, $heroMarks, $rejilla
 * y $cuando.
 *
 * @var array<int, array<string, mixed>> $otrasMarcas ejercicios con marcas (sin el de la tarjeta grande)
 * @var array<string, mixed>|null        $heroMarks   marcas del ejercicio de la tarjeta grande
 * @var callable                         $rejilla
 * @var callable                         $cuando
 */
?>
<section class="gy-rm-sec" aria-labelledby="rm-title">
    <h2 class="gy-rm-sec__title" id="rm-title"><?= $heroMarks !== null ? 'En tus otros ejercicios' : 'Tu mejor marca según repeticiones' ?></h2>

    <?php if ($otrasMarcas === [] && $heroMarks === null) : ?>
        <div class="gy-rm-empty">
            <span class="gy-rm-empty__icon" aria-hidden="true"><?= icon('trophy') ?></span>
            <div class="gy-rm-empty__text">
                <p class="gy-rm-empty__t">Todavía no hay marcas</p>
                <p class="gy-rm-empty__s">Cuando apuntes series con peso en tus entrenos, aquí verás lo más que has levantado a 1, 3, 5, 8, 10 y 12 repeticiones.</p>
            </div>
            <a class="btn btn--secondary" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('play') ?> Empezar un entreno</a>
        </div>
    <?php elseif ($otrasMarcas === []) : ?>
        <p class="gy-rm-sec__lead">De momento solo tienes series con peso en <?= e((string) $heroMarks['name']) ?>.</p>
    <?php else : ?>
        <p class="gy-rm-sec__lead">Lo más que has levantado según las veces seguidas. Una serie de más repeticiones también cuenta para menos: si hiciste 100 kg × 5, tu marca a 3 es al menos 100 kg.</p>

        <ul class="gy-rm-list">
            <?php foreach ($otrasMarcas as $marcas) : ?>
                <?php
                $rmId    = 'rm-' . (int) $marcas['exercise_id'];
                $ultima  = $cuando((string) $marcas['last_date']);
                if (!in_array($ultima, ['hoy', 'ayer'], true)) {
                    // Este año basta con día y mes: «el 16/12».
                    $ultima = 'el ' . format_date((string) $marcas['last_date'], substr((string) $marcas['last_date'], 0, 4) === date('Y') ? 'j/n' : 'j/n/Y');
                }
                ?>
                <li class="gy-rm-card">
                    <div class="gy-rm-card__head">
                        <h3 class="gy-rm-card__name" id="<?= e($rmId) ?>"><?= e((string) $marcas['name']) ?></h3>
                        <a class="gy-rm-card__link" href="<?= e(url('/gym/progreso?ejercicio=' . (int) $marcas['exercise_id'])) ?>">
                            <span><?= e('Entrenado ' . $ultima) ?></span><span class="sr-only">: ver el progreso de <?= e((string) $marcas['name']) ?></span>
                            <?= icon('chevron-right') ?>
                        </a>
                    </div>
                    <?= $rejilla($marcas['best'], 'Mejor peso según repeticiones en ' . $marcas['name']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
