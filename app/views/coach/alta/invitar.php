<?php
/**
 * Alta de entrenador · paso 3 (y pantalla «Invitar» de siempre): enlace
 * propio, código corto, invitación por email y las que siguen sin
 * aceptar, con «Reenviar».
 *
 * @var array<string, mixed>             $profile
 * @var array<int, array<string, mixed>> $invites
 * @var array<int, array<string, mixed>> $legacy  invitaciones antiguas (sin email a la vista)
 * @var bool                             $alta
 */

$paso        = 3;
$titulo      = 'Invita a tus clientes';
$volver      = $alta ? '/entrenador/perfil?alta=1' : '/entrenador';
$volverTexto = $alta ? 'Paso 2' : 'Clientes';

$enlace  = CoachProfile::link($profile);
$volverA = $alta ? '/entrenador/invitar?alta=1' : '/entrenador/invitar';
?>
<div class="soc soc--flow">
    <?php if ($alta) : ?>
        <?php require VIEWS_PATH . '/coach/alta/_pasos.php'; ?>
    <?php else : ?>
        <div class="page-head">
            <div class="page-head__main">
                <?= back_link('/entrenador', 'Clientes') ?>
                <h1 class="page-title">Invitar</h1>
            </div>
        </div>
    <?php endif; ?>

    <p class="soc-lead">Comparte tu enlace o tu código. Quien lo abra podrá aceptarte como entrenador.</p>

    <section class="soc-tint soc-linkbox" aria-labelledby="tu-enlace">
        <span class="soc-linkbox__label" id="tu-enlace">Tu enlace</span>
        <span class="soc-linkbox__link" id="soc-enlace"><?= e(CoachProfile::linkLabel($profile)) ?></span>
        <span class="soc-linkbox__label">o tu código</span>
        <span class="soc-linkbox__code"><?= e((string) $profile['code']) ?></span>
        <div class="soc-two">
            <button type="button" class="btn btn--primary soc-btn-md" data-soc-share
                    data-share-url="<?= e($enlace) ?>"
                    data-share-title="Entrena conmigo en Fuerzalia"
                    data-share-text="<?= e('Soy tu entrenador en Fuerzalia. Acepta aquí o usa mi código ' . $profile['code'] . ':') ?>"
                    hidden>
                <?= icon('share') ?> Compartir
            </button>
            <button type="button" class="btn btn--secondary soc-btn-md" data-soc-copy="<?= e($enlace) ?>"
                    data-soc-copied="Enlace copiado">
                <?= icon('copy') ?> Copiar enlace
            </button>
        </div>
        <p class="soc-sr" role="status" aria-live="polite" data-soc-copy-status></p>
    </section>

    <form method="post" action="<?= e(url('/entrenador/invitar')) ?>" class="soc-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="volver" value="<?= e($volverA) ?>">
        <div class="field">
            <label for="email">O invita por email</label>
            <div class="soc-inline">
                <input type="email" id="email" name="email" maxlength="190" required
                       autocomplete="off" inputmode="email" enterkeyhint="send"
                       placeholder="email@ejemplo.com" value="<?= e((string) old('email')) ?>"
                       class="<?= has_error('email') ? 'has-error' : '' ?>">
                <button type="submit" class="btn btn--secondary"><?= icon('share') ?> Enviar</button>
            </div>
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('email')) ?></p>
            <?php endif; ?>
            <p class="field__hint">Le llega un correo con tu enlace. Si no tiene cuenta, podrá crearla desde ahí.</p>
        </div>
    </form>

    <?php if ($invites !== [] || $legacy !== []) : ?>
        <section class="soc-section" aria-labelledby="sin-aceptar">
            <h2 class="soc-h2" id="sin-aceptar">Invitaciones sin aceptar</h2>
            <ul class="soc-list">
                <?php foreach ($invites as $invite) : ?>
                    <li class="soc-row">
                        <span class="soc-row__main">
                            <span class="soc-row__title soc-break"><?= e((string) $invite['email']) ?></span>
                            <span class="soc-row__sub"><?= e(CoachInvite::sentLabel($invite)) ?></span>
                        </span>
                        <span class="soc-row__actions">
                            <form method="post" action="<?= e(url('/entrenador/invitar/' . $invite['id'] . '/reenviar')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="volver" value="<?= e($volverA) ?>">
                                <button type="submit" class="btn btn--secondary btn--sm">
                                    <?= icon('repeat') ?> Reenviar
                                </button>
                            </form>
                            <form method="post" action="<?= e(url('/entrenador/invitar/' . $invite['id'] . '/retirar')) ?>"
                                  data-confirm="Se retira la invitación a <?= e((string) $invite['email']) ?>. ¿Seguro?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="volver" value="<?= e($volverA) ?>">
                                <button type="submit" class="icon-btn soc-icon-btn" aria-label="Retirar la invitación a <?= e((string) $invite['email']) ?>">
                                    <?= icon('x') ?>
                                </button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
                <?php foreach ($legacy as $client) : ?>
                    <li class="soc-row">
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e((string) $client['name']) ?></span>
                            <span class="soc-row__sub">Le sale en su inicio desde el <?= e(format_date(substr((string) $client['invited_at'], 0, 10))) ?></span>
                        </span>
                        <span class="soc-row__actions">
                            <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/terminar')) ?>"
                                  data-confirm="Se retira la invitación. ¿Seguro?">
                                <?= csrf_field() ?>
                                <button type="submit" class="icon-btn soc-icon-btn" aria-label="Retirar la invitación a <?= e((string) $client['name']) ?>">
                                    <?= icon('x') ?>
                                </button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="soc-cta">
        <a class="btn btn--primary btn--block" href="<?= e(url('/entrenador')) ?>">Ir a mis clientes</a>
        <?php if ($alta) : ?>
            <a class="btn soc-plain btn--block" href="<?= e(url('/entrenador')) ?>">Lo haré luego</a>
        <?php endif; ?>
    </div>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
