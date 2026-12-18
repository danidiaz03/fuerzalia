<?php
/**
 * Antes de la bienvenida: ¿para qué vas a usar Fuerzalia? Entrenar yo,
 * llevar a mis clientes o las dos cosas (user_profiles.usage_mode).
 * Si se registró desde «¿Eres entrenador?», sale ya marcado «clientes».
 *
 * @var array<string, mixed> $profile
 * @var string               $usage   opción marcada
 */
$nombrePila = preg_split('/\s+/u', trim((string) ($user['name'] ?? '')))[0] ?? '';
$elegido    = old('usage_mode', $usage);
$opciones   = [
    'self'  => ['Para entrenar yo', 'Apuntar mis entrenos, mi comida y ver cómo avanzo.', 'M6 7v10M18 7v10M3 10v4M21 10v4M6 12h12'],
    'coach' => ['Para llevar a mis clientes', 'Soy entrenador: quiero ver cómo van y mandarles sus programas.', 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M21 20a6 6 0 0 0-4-5.6'],
    'both'  => ['Las dos cosas', 'Entreno yo y también llevo clientes.', 'M12 5v14M5 12h14'],
];
?>
<div class="ac-screen ac-uso">
    <div class="ac-head">
        <?php if ($nombrePila !== '') : ?><p class="ac-hello">Hola, <?= e($nombrePila) ?></p><?php endif; ?>
        <h1 class="ac-title">¿Para qué vas a usar Fuerzalia?</h1>
        <p class="ac-sub">Así te enseñamos solo lo que necesitas. Lo puedes cambiar luego en tu perfil.</p>
    </div>

    <form method="post" action="<?= e(url('/bienvenida/uso')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="ac-choices">
            <legend class="sr-only">Uso de Fuerzalia</legend>
            <?php foreach ($opciones as $value => [$titulo, $desc, $path]) : ?>
                <label class="ac-opt ac-opt--uso">
                    <input type="radio" name="usage_mode" value="<?= e($value) ?>" <?= $elegido === $value ? 'checked' : '' ?>>
                    <span class="ac-opt__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="<?= e($path) ?>"/></svg>
                    </span>
                    <span class="ac-opt__text">
                        <span class="ac-opt__title"><?= e($titulo) ?></span>
                        <span class="ac-opt__desc"><?= e($desc) ?></span>
                    </span>
                    <span class="ac-opt__check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </span>
                </label>
            <?php endforeach; ?>
            <?php if (has_error('usage_mode')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('usage_mode')) ?></p><?php endif; ?>
        </fieldset>

        <div class="ac-dock patio-dock">
            <button type="submit" class="btn btn--primary">Siguiente</button>
        </div>
    </form>

    <form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="ac-skip-all">
        <?= csrf_field() ?>
        <button type="submit" class="ac-link-btn">Lo hago después</button>
    </form>
</div>
