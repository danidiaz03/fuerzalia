<?php
/**
 * Alta de entrenador · paso 1: qué ofrece el modo entrenador.
 *
 * @var bool $isCoach ya lo era (entonces el botón solo sigue al paso 2)
 */

$paso        = 1;
$titulo      = 'Hazte entrenador';
$volver      = '/perfil#entrenador';
$volverTexto = 'Perfil';

$ventajas = [
    ['chart',     'Ves cómo van',            'Entrenos, comida y peso, si te dejan'],
    ['list',      'Les mandas su programa',  'Rutina y objetivos de comida'],
    ['calendar',  'Check-in semanal',        'Con fotos, peso y cómo se sienten'],
    ['chat',      'Chat con cada uno',       'Sin mezclarlo con tu WhatsApp'],
];
?>
<div class="soc soc--flow">
    <?php require VIEWS_PATH . '/coach/alta/_pasos.php'; ?>

    <p class="soc-lead">Lleva a tus clientes desde Fuerzalia, con sus datos en un solo sitio.</p>

    <ul class="soc-tint soc-benefits">
        <?php foreach ($ventajas as [$ico, $t, $sub]) : ?>
            <li class="soc-benefit">
                <span class="soc-benefit__icon"><?= icon($ico) ?></span>
                <span class="soc-benefit__text">
                    <strong><?= e($t) ?></strong>
                    <span><?= e($sub) ?></span>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="soc-note">
        Es gratis y lo puedes desactivar cuando quieras. Tu cuenta como usuario sigue igual:
        tus entrenos y comidas no cambian.
    </p>

    <div class="soc-cta">
        <form method="post" action="<?= e(url('/entrenador/empezar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary btn--block">
                <?= $isCoach ? 'Seguir con mi perfil' : 'Hacerme entrenador' ?>
            </button>
        </form>
        <a class="btn soc-plain btn--block" href="<?= e(url("/")) ?>">Ahora no</a>
    </div>
</div>
