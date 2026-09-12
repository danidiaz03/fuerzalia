<?php
/**
 * Vídeo de demostración de un ejercicio, con carga bajo demanda.
 *
 * Se pinta la imagen del ejercicio (o un fondo neutro) con un botón de
 * reproducir; el reproductor de YouTube/Vimeo solo se carga al pulsar
 * (video.js). Sin JavaScript, el botón es un enlace que abre el vídeo en
 * una pestaña nueva. Si el ejercicio no tiene vídeo, se ofrece buscarlo.
 *
 * @var array<string, mixed> $exercise  fila de exercises (name, media_url, video_url)
 * @var bool                 $videoCompact  true = solo el botón pequeño (sin fachada)
 */
$videoCompact = $videoCompact ?? false;
$videoInfo    = ExerciseVideoService::parse($exercise['video_url'] ?? null);
$poster       = ExerciseMediaService::publicUrl($exercise['media_url'] ?? null);
$nombre       = (string) ($exercise['name'] ?? 'este ejercicio');
?>
<?php if ($videoInfo === null) : ?>
    <a class="btn btn--ghost btn--sm" href="<?= e(ExerciseVideoService::searchUrl($nombre)) ?>"
       target="_blank" rel="noopener noreferrer">
        <?= icon('video') ?> Buscar vídeo en YouTube
    </a>
<?php elseif ($videoCompact) : ?>
    <a class="btn btn--secondary btn--sm" href="<?= e($videoInfo['watch']) ?>" target="_blank" rel="noopener noreferrer">
        <?= icon('play') ?> Ver vídeo
    </a>
<?php else : ?>
    <div class="video-facade" data-video-embed="<?= e($videoInfo['embed']) ?>" data-video-title="Vídeo: <?= e($nombre) ?>">
        <?php if ($poster !== null) : ?>
            <img class="video-facade__poster" src="<?= e($poster) ?>" alt="" loading="lazy" decoding="async">
        <?php else : ?>
            <div class="video-facade__poster video-facade__poster--empty" aria-hidden="true"><?= icon('dumbbell') ?></div>
        <?php endif; ?>
        <a class="video-facade__play" href="<?= e($videoInfo['watch']) ?>" target="_blank" rel="noopener noreferrer"
           data-video-play aria-label="Reproducir el vídeo de <?= e($nombre) ?>">
            <span class="video-facade__btn"><?= icon('play') ?></span>
            <span class="video-facade__label">Ver cómo se hace</span>
        </a>
        <p class="video-facade__note">
            <?= $videoInfo['provider'] === 'youtube' ? 'YouTube' : 'Vimeo' ?> · se carga al pulsar
        </p>
    </div>
<?php endif; ?>
