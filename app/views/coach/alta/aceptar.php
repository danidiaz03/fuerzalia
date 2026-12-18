<?php
/**
 * Alta de entrenador · paso 4: el cliente abre el enlace /e/{slug} (o
 * escribe el código) y acepta, eligiendo qué le deja ver. Se ve también
 * sin sesión: entonces se le manda a entrar o a crear la cuenta y vuelve
 * aquí solo.
 *
 * @var array<string, mixed>              $profile
 * @var string[]                          $labels
 * @var bool                              $hasPhoto
 * @var bool                              $isSelf
 * @var array<string, mixed>|null         $relation
 * @var bool                              $isActive
 * @var array<string, bool>               $shares
 * @var array<string, array{0:string,1:string}> $compartir
 * @var array<string, mixed>|null         $user
 */

$nombre  = (string) $profile['display_name'];
$primero = explode(' ', trim($nombre))[0] ?: $nombre;
?>
<div class="soc soc--flow">
    <div class="page-head soc-flow-head">
        <div class="page-head__main">
            <?= back_link($user !== null ? '/mi-entrenador' : '/', $user !== null ? 'Mi entrenador' : 'Inicio') ?>
            <span class="soc-kicker"><?= $isActive ? 'Tu entrenador' : 'Invitación' ?></span>
        </div>
    </div>

    <h1 class="page-title soc-flow-title">
        <?= $isActive ? e($nombre) . ' ya es tu entrenador' : e($primero) . ' quiere ser tu entrenador' ?>
    </h1>

    <section class="soc-tint soc-coachcard">
        <span class="soc-avatar soc-avatar--lg soc-avatar--onbg" aria-hidden="true">
            <?php if ($hasPhoto) : ?>
                <img src="<?= e(url('/e/' . $profile['slug'] . '/foto')) ?>" alt="">
            <?php else : ?>
                <?= e(CoachProfile::initial($nombre)) ?>
            <?php endif; ?>
        </span>
        <span class="soc-coachcard__text">
            <strong><?= e($nombre) ?></strong>
            <?php if ($labels !== []) : ?>
                <span class="soc-muted"><?= e(implode(' · ', $labels)) ?></span>
            <?php endif; ?>
            <?php if (trim((string) ($profile['bio'] ?? '')) !== '') : ?>
                <span>«<?= e((string) $profile['bio']) ?>»</span>
            <?php endif; ?>
        </span>
    </section>

    <?php if ($isSelf) : ?>
        <div class="alert alert--info">
            <?= icon('info') ?>
            <span>Así ven tu invitación tus clientes. Para invitar, comparte el enlace desde
                <a href="<?= e(url('/entrenador/invitar')) ?>">Invitar</a>.</span>
        </div>
    <?php elseif ($user === null) : ?>
        <h2 class="soc-h2">¿Qué podrá ver?</h2>
        <ul class="soc-list soc-list--pad">
            <?php foreach ($compartir as $col => [$t, $sub]) : ?>
                <li class="soc-row soc-row--tall">
                    <span class="soc-row__main">
                        <span class="soc-row__title"><?= e($t) ?></span>
                        <span class="soc-row__sub"><?= e($sub) ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="soc-note">Tú eliges qué compartes al aceptar, y lo puedes cambiar o retirar cuando quieras.</p>

        <div class="soc-cta">
            <a class="btn btn--primary btn--block" href="<?= e(url('/login')) ?>">Entrar para aceptar</a>
            <a class="btn btn--secondary btn--block" href="<?= e(url('/registro')) ?>">Crear mi cuenta gratis</a>
        </div>
    <?php else : ?>
        <form method="post" action="<?= e(url('/e/' . $profile['slug'] . '/aceptar')) ?>" class="soc-form" novalidate>
            <?= csrf_field() ?>

            <fieldset class="soc-fieldset">
                <legend class="soc-h2"><?= $isActive ? 'Lo que ve ahora' : '¿Qué podrá ver?' ?></legend>
                <div class="soc-list soc-list--pad">
                    <?php foreach ($compartir as $col => [$t, $sub]) : ?>
                        <label class="soc-row soc-row--tall switch soc-switch-row">
                            <span class="soc-row__main">
                                <span class="soc-row__title"><?= e($t) ?></span>
                                <span class="soc-row__sub"><?= e($sub) ?></span>
                            </span>
                            <input type="checkbox" name="<?= e($col) ?>" value="1" role="switch"
                                   aria-label="Compartir <?= e(mb_strtolower($t)) ?>"
                                <?= !empty($shares[$col]) ? 'checked' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <p class="soc-note">
                Podrás cambiarlo o dejar de tener entrenador cuando quieras, desde Perfil → Mi entrenador.
                Nunca verá tu email, tu contraseña ni tu clave de IA.
            </p>

            <div class="soc-cta">
                <button type="submit" class="btn btn--primary btn--block">
                    <?= $isActive ? 'Guardar' : 'Aceptar' ?>
                </button>
                <a class="btn soc-plain btn--block" href="<?= e(url($isActive ? '/mi-entrenador' : '/')) ?>">
                    <?= $isActive ? 'Volver' : 'Ahora no' ?>
                </a>
            </div>
        </form>
    <?php endif; ?>
</div>
