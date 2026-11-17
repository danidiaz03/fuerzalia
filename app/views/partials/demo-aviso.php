<?php
/**
 * experiencia: aviso permanente mientras haya datos de ejemplo cargados.
 *
 * Sale en todas las páginas a propósito: es importante que nadie confunda
 * la semana de ejemplo con sus propios datos. Se va en cuanto se pulsa
 * «Borrar los datos de ejemplo».
 *
 * @var array<string, mixed>|null $user
 */

// En una cuenta de invitado ya avisa invitado-aviso.php, que explica lo
// mismo y además cuándo caduca: dos avisos seguidos serían ruido.
if (empty($user) || GuestAccountService::isGuest($user) || !DemoDataService::hasDemoData((int) $user['id'])) {
    return;
}
?>
<div class="alert alert--info demo-banner">
    <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
    <span class="demo-banner__text">
        <strong>Estás viendo datos de ejemplo.</strong>
        Son entrenos, comidas y pesos inventados para que veas cómo queda la app llena.
        No cuentan para tus logros ni para tus retos.
    </span>
    <form method="post" action="<?= e(url('/demo/borrar')) ?>" class="inline-form"
          data-confirm="Se borrarán todos los datos de ejemplo. Lo que hayas registrado tú no se toca. ¿Seguimos?">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--secondary btn--sm">
            <?= icon('trash') ?> Borrar los datos de ejemplo
        </button>
    </form>
</div>
