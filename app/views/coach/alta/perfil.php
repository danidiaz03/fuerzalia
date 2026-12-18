<?php
/**
 * Alta de entrenador · paso 2: el perfil profesional. También sirve,
 * fuera del alta, para editarlo desde Clientes.
 *
 * @var array<string, mixed>  $profile
 * @var array<string, string> $especialidades
 * @var bool                  $alta
 */

$paso        = 2;
$titulo      = 'Tu perfil de entrenador';
$volver      = $alta ? '/entrenador/empezar' : '/entrenador';
$volverTexto = $alta ? 'Paso 1' : 'Clientes';

$elegidas = old('specialties', null);
$elegidas = is_array($elegidas) ? $elegidas : CoachProfile::specialtyKeys($profile);
$hasPhoto = CoachProfile::hasPhoto($profile);
$nombre   = (string) old('display_name', (string) $profile['display_name']);
?>
<div class="soc soc--flow">
    <?php if ($alta) : ?>
        <?php require VIEWS_PATH . '/coach/alta/_pasos.php'; ?>
    <?php else : ?>
        <div class="page-head">
            <div class="page-head__main">
                <?= back_link('/entrenador', 'Clientes') ?>
                <h1 class="page-title">Tu perfil de entrenador</h1>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/entrenador/perfil')) ?>" enctype="multipart/form-data"
          class="soc-form" novalidate>
        <?= csrf_field() ?>
        <?php if ($alta) : ?><input type="hidden" name="alta" value="1"><?php endif; ?>

        <div class="soc-photo" data-soc-photo>
            <span class="soc-avatar soc-avatar--xl" data-soc-photo-preview>
                <?php if ($hasPhoto) : ?>
                    <img src="<?= e(url('/e/' . $profile['slug'] . '/foto')) ?>?v=<?= e(substr(md5((string) $profile['photo_path']), 0, 8)) ?>" alt="">
                <?php else : ?>
                    <?= icon('camera') ?>
                <?php endif; ?>
            </span>
            <div class="soc-photo__text">
                <p>Una foto tuya da confianza. Es opcional.</p>
                <label class="btn btn--secondary btn--sm soc-file">
                    <?= icon('image') ?> <?= $hasPhoto ? 'Cambiar foto' : 'Elegir foto' ?>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-soc-photo-input>
                </label>
                <?php if ($hasPhoto) : ?>
                    <label class="soc-check">
                        <input type="checkbox" name="remove_photo" value="1"> Quitar la foto
                    </label>
                <?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="display_name">Nombre que verán tus clientes</label>
            <input type="text" id="display_name" name="display_name" maxlength="100" required
                   autocomplete="name" enterkeyhint="next"
                   value="<?= e($nombre) ?>"
                   class="<?= has_error('display_name') ? 'has-error' : '' ?>">
            <?php if (has_error('display_name')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('display_name')) ?></p>
            <?php endif; ?>
        </div>

        <fieldset class="soc-fieldset">
            <legend class="field__label">En qué ayudas (elige varias)</legend>
            <div class="soc-chips">
                <?php foreach ($especialidades as $clave => $texto) : ?>
                    <label class="soc-chip">
                        <input type="checkbox" name="specialties[]" value="<?= e($clave) ?>"
                            <?= in_array($clave, $elegidas, true) ? 'checked' : '' ?>>
                        <span><?= icon('check') ?><?= e($texto) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="field">
            <label for="bio">Una frase sobre ti</label>
            <textarea id="bio" name="bio" rows="3" maxlength="200"
                      placeholder="Entrenador de fuerza. Programas sencillos que se cumplen."
                      class="<?= has_error('bio') ? 'has-error' : '' ?>"><?= e((string) old('bio', (string) ($profile['bio'] ?? ''))) ?></textarea>
            <?php if (has_error('bio')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('bio')) ?></p>
            <?php endif; ?>
            <p class="field__hint">La verán tus clientes al recibir tu invitación.</p>
        </div>

        <div class="soc-cta">
            <button type="submit" class="btn btn--primary btn--block">
                <?= $alta ? 'Guardar y seguir' : 'Guardar' ?>
            </button>
        </div>
    </form>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
