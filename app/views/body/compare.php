<?php
/**
 * Comparar dos fotos de progreso.
 *
 * Sin JavaScript se ven las dos, una al lado de la otra, y elegir las
 * fechas funciona con su botón. Con JavaScript (body.js) aparece además
 * «Deslizando»: la de después encima de la de antes, con una cortina que
 * se arrastra.
 *
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null        $left
 * @var array<string, mixed>|null        $right
 * @var array<string, mixed>             $changes  peso y cintura en cada fecha
 */

$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$longDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};
// La postura solo se nombra si hay fotos de más de una.
$multiPose = count(array_unique(array_map(static fn (array $p): string => (string) $p['pose'], $photos))) > 1;
$optionLabel = static fn (array $photo): string => $longDate((string) $photo['taken_on'])
    . ($multiPose ? ' · ' . mb_strtolower(ProgressPhoto::poseLabel((string) $photo['pose'])) : '');
$num = static fn (float $v): string => format_number($v, fmod($v, 1.0) === 0.0 ? 0 : 1);

/** «En estos 3 meses», «En estas 5 semanas», «En estos 12 días». */
$spanTitle = static function (string $from, string $to): string {
    $days = (int) round((strtotime($to) - strtotime($from)) / 86400);
    if ($days >= 60) {
        return 'En estos ' . (int) round($days / 30.4) . ' meses';
    }
    if ($days >= 14) {
        return 'En estas ' . (int) round($days / 7) . ' semanas';
    }

    return $days === 1 ? 'En un día' : 'En estos ' . $days . ' días';
};

$picker = static function (string $name, string $label, ?array $selected) use ($photos, $optionLabel): string {
    ob_start(); ?>
    <label class="cu-pick">
        <span class="sr-only"><?= e($label) ?></span>
        <select name="<?= e($name) ?>" data-autosubmit>
            <?php foreach ($photos as $photo) : ?>
                <option value="<?= e((string) $photo['id']) ?>" <?= $selected !== null && (int) $selected['id'] === (int) $photo['id'] ? 'selected' : '' ?>>
                    <?= e($optionLabel($photo)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= icon('chevron-down') ?>
    </label>
    <?php return (string) ob_get_clean();
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/cuerpo', 'Cuerpo') ?>
        <h1 class="page-title">Comparar</h1>
    </div>
</div>

<div class="cu-narrow cu-compare">
<?php if (count($photos) < 2) : ?>
    <p class="cu-empty">
        Hacen falta al menos dos fotos para comparar.
        <a href="<?= e(url('/cuerpo/fotos#subir')) ?>">Añade otra</a> y vuelve por aquí.
    </p>
<?php else : ?>

    <div class="cu-seg cu-seg--onsf" role="radiogroup" aria-label="Forma de comparar" data-compare-mode hidden>
        <label class="cu-seg__item">
            <input type="radio" name="modo-comparar" value="lado" checked>
            <span>Una al lado de otra</span>
        </label>
        <label class="cu-seg__item">
            <input type="radio" name="modo-comparar" value="deslizar">
            <span>Deslizando</span>
        </label>
    </div>

    <?php if ($left !== null && $right !== null) : ?>
        <form method="get" action="<?= e(url('/cuerpo/comparar')) ?>" class="cu-compare__form">
            <div class="cu-compare__pair" data-compare-side>
                <figure class="cu-compare__side">
                    <img class="cu-compare__img"
                         src="<?= e(url('/cuerpo/fotos/' . $left['id'] . '/ver')) ?>"
                         alt="Foto de antes, del <?= e($longDate((string) $left['taken_on'])) ?>">
                    <figcaption class="sr-only">Antes</figcaption>
                    <?= $picker('antes', 'Foto de antes', $left) ?>
                </figure>
                <figure class="cu-compare__side">
                    <img class="cu-compare__img"
                         src="<?= e(url('/cuerpo/fotos/' . $right['id'] . '/ver')) ?>"
                         alt="Foto de ahora, del <?= e($longDate((string) $right['taken_on'])) ?>">
                    <figcaption class="sr-only">Después</figcaption>
                    <?= $picker('despues', 'Foto de después', $right) ?>
                </figure>
            </div>
            <button type="submit" class="btn btn--secondary btn--block" data-autosubmit-button><?= icon('check') ?> Ver la comparación</button>
        </form>

        <!-- Deslizando: lo destapa body.js -->
        <div class="cu-slide" data-compare-slide hidden>
            <div class="cu-slide__stage">
                <img class="cu-slide__img" src="<?= e(url('/cuerpo/fotos/' . $left['id'] . '/ver')) ?>"
                     alt="Antes, <?= e($longDate((string) $left['taken_on'])) ?>">
                <img class="cu-slide__img cu-slide__img--top" src="<?= e(url('/cuerpo/fotos/' . $right['id'] . '/ver')) ?>"
                     alt="Después, <?= e($longDate((string) $right['taken_on'])) ?>">
                <span class="cu-slide__bar" aria-hidden="true"></span>
            </div>
            <label class="cu-slide__label" for="compare-range">
                <span><?= e($longDate((string) $left['taken_on'])) ?></span>
                <span><?= e($longDate((string) $right['taken_on'])) ?></span>
            </label>
            <input type="range" id="compare-range" data-compare-range min="0" max="100" step="1" value="50"
                   aria-label="Cortina entre la foto de antes y la de después">
        </div>

        <?php if ((string) $left['pose'] !== (string) $right['pose']) : ?>
            <div class="alert alert--info">
                <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
                <span>Son dos posturas distintas (<?= e(mb_strtolower(ProgressPhoto::poseLabel((string) $left['pose']))) ?> y <?= e(mb_strtolower(ProgressPhoto::poseLabel((string) $right['pose']))) ?>): se compara mejor con la misma.</span>
            </div>
        <?php endif; ?>

        <?php
        $lines = [];
        if ($changes !== []) {
            [$w1, $w2] = $changes['weight'];
            if ($w1 !== null && $w2 !== null) {
                $lines[] = 'Peso: ' . $num($w1) . ' → ' . $num($w2) . ' kg';
            }
            [$c1, $c2] = $changes['waist'];
            if ($c1 !== null && $c2 !== null) {
                $lines[] = 'Cintura: ' . $num($c1) . ' → ' . $num($c2) . ' cm';
            }
        }
        ?>
        <?php if ($lines !== [] && $changes['from'] !== $changes['to']) : ?>
            <section class="cu-hero cu-hero--soft" aria-labelledby="cambio-titulo">
                <h2 class="cu-hero__title" id="cambio-titulo"><?= e($spanTitle((string) $changes['from'], (string) $changes['to'])) ?></h2>
                <?php foreach ($lines as $line) : ?>
                    <p class="cu-hero__text"><?= e($line) ?></p>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <script src="<?= e(asset('js/body.js')) ?>" defer></script>
    <?php endif; ?>

<?php endif; ?>
</div>
