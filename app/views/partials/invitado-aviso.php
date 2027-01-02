<?php
/**
 * Probar sin cuenta: aviso permanente mientras se use una cuenta de
 * invitado. Dice cuánto le queda y lleva al formulario para guardarla.
 *
 * @var array<string, mixed>|null $user
 */

if (empty($user) || !GuestAccountService::isGuest($user)) {
    return;
}

$hoursLeft = GuestAccountService::hoursLeft($user);
// En el propio formulario de guardar sobra el botón que lleva a él.
$onClaim   = str_ends_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/probar/guardar');
?>
<div class="alert alert--info demo-banner guest-banner">
    <span class="alert__icon" aria-hidden="true"><?= icon('hourglass') ?></span>
    <span class="demo-banner__text">
        <strong>Cuenta de prueba: se borra en <?= e(plural($hoursLeft, 'hora', 'horas')) ?>.</strong>
        <?= DemoDataService::hasDemoData((int) $user['id'])
            ? 'Los entrenos y comidas que ves son de ejemplo. Si te gusta, guárdala y conservas todo lo que registres.'
            : 'Guárdala con tu email y no pierdes lo que apuntes.' ?>
    </span>
<?php if (!$onClaim) : ?>
    <a class="btn btn--primary btn--sm" href="<?= e(url('/probar/guardar')) ?>">
        <?= icon('check') ?> Guardar mi cuenta
    </a>
<?php endif; ?>
</div>
