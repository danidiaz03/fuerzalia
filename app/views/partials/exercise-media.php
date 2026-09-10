<?php
/**
 * Imagen o GIF demostrativo de un ejercicio.
 *
 * Con un solo archivo se pinta tal cual (si es un GIF, ya se mueve solo).
 * Con dos, se apilan y se alternan con una animación CSS: así se ve el
 * gesto completo (posición inicial y final) sin necesitar JavaScript, que
 * además no podría ir en línea por la Content-Security-Policy del proyecto.
 *
 * @var array<string, mixed> $exercise
 * @var string               $mediaSize 'sm' (miniatura) o 'md' (ficha)
 */

$mediaSize = $mediaSize ?? 'md';

$principal = ExerciseMediaService::publicUrl($exercise['media_url'] ?? null);
$segunda   = ExerciseMediaService::publicUrl($exercise['media_url_alt'] ?? null);
$credito   = trim((string) ($exercise['media_credit'] ?? ''));

// El texto alternativo describe qué se ve, que es lo útil para quien use
// un lector de pantalla; el nombre del ejercicio ya está al lado.
$alt = 'Demostración del ejercicio ' . (string) ($exercise['name'] ?? '');
?>
<?php if ($principal !== null) : ?>
    <figure class="exercise-media exercise-media--<?= e($mediaSize) ?><?= $segunda !== null ? ' exercise-media--anim' : '' ?>">
        <img class="exercise-media__frame" src="<?= e($principal) ?>" alt="<?= e($alt) ?>"
             loading="lazy" decoding="async">

        <?php if ($segunda !== null) : ?>
            <img class="exercise-media__frame exercise-media__frame--b" src="<?= e($segunda) ?>"
                 alt="" aria-hidden="true" loading="lazy" decoding="async">
        <?php endif; ?>

        <?php if ($credito !== '') : ?>
            <figcaption class="exercise-media__credit"><?= e($credito) ?></figcaption>
        <?php endif; ?>
    </figure>
<?php endif; ?>
