<?php
/**
 * Perfil > Conexiones: tokens personales de la API de salud.
 *
 * @var array<int, array<string, mixed>> $tokens
 * @var string|null $freshToken el token recién creado, que se enseña UNA vez
 * @var array{ok:bool, message:string}|mixed $testResult
 * @var string $baseUrl
 * @var int    $maxActive
 * @var int    $rateLimit
 */
$activos = 0;
foreach ($tokens as $token) {
    if ($token['revoked_at'] === null) {
        $activos++;
    }
}
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil', 'Mi perfil') ?>
        <h1 class="page-title">Conexiones</h1>
        <p class="page-lead">
            Un token personal deja que tu iPhone mande datos a Fuerzalia solo, sin abrir la aplicación:
            desde un Atajo al terminar un entreno, o desde Health Auto Export.
        </p>
    </div>
</div>

<div class="actions-row">
    <a class="btn btn--primary" href="<?= e(url('/perfil/conexiones/atajos')) ?>">
        <?= icon('smartphone') ?> Guía paso a paso para Atajos
    </a>
    <a class="btn btn--secondary" href="<?= e(url('/perfil/importar')) ?>">
        <?= icon('cloud-up') ?> Importar un export de Salud
    </a>
</div>

<!-- El token recién creado -->
<?php if ($freshToken !== null) : ?>
    <section class="card card--highlight token-fresh" data-copy-card>
        <h2 class="card__title"><?= icon('check-circle') ?> Tu token nuevo</h2>
        <p class="card__note">
            <strong>Cópialo ahora.</strong> Es la única vez que se enseña: de aquí en adelante solo
            guardamos su huella, igual que con una contraseña. Si lo pierdes, crea otro y revoca este.
        </p>

        <div class="token-value">
            <code id="token-nuevo" data-copy-source><?= e($freshToken) ?></code>
            <button type="button" class="btn btn--secondary btn--sm" data-copy-button data-copy-target="token-nuevo">
                <?= icon('copy') ?> Copiar
            </button>
        </div>

        <p class="card__note">
            En el Atajo va tal cual en la cabecera
            <code>Authorization: Bearer &lt;tu token&gt;</code>.
        </p>
    </section>
<?php endif; ?>

<!-- Resultado de «Probar conexión» -->
<?php if (is_array($testResult)) : ?>
    <div class="alert alert--<?= $testResult['ok'] ? 'success' : 'error' ?>">
        <span class="alert__icon" aria-hidden="true"><?= icon($testResult['ok'] ? 'check-circle' : 'alert') ?></span>
        <span><?= e((string) $testResult['message']) ?></span>
    </div>
<?php endif; ?>

<!-- Crear -->
<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Crear un token</h2>

    <form method="post" action="<?= e(url('/perfil/conexiones/tokens')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" maxlength="60" required
                   placeholder="iPhone de Ana" value="<?= e(old('name')) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <p class="field__hint">Sirve para reconocerlo y poder revocar solo ese si cambias de móvil.</p>
            <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary" <?= $activos >= $maxActive ? 'disabled' : '' ?>>
            <?= icon('plus') ?> Crear token
        </button>
    </form>

    <p class="card__note">
        Tienes <?= e(plural($activos, 'token activo', 'tokens activos')) ?> de <?= e((string) $maxActive) ?>.
        Cada token admite <?= e((string) $rateLimit) ?> peticiones por hora, de sobra para un Atajo
        que se dispara al terminar un entreno.
    </p>
</section>

<!-- Lista -->
<section class="card">
    <h2 class="card__title">Tus tokens</h2>

    <?php if ($tokens === []) : ?>
        <p class="empty-state">Todavía no has creado ninguno.</p>
    <?php else : ?>
        <div class="table-scroll">
        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Creado</th>
                    <th scope="col">Último uso</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tokens as $token) : ?>
                    <tr>
                        <td><strong><?= e((string) $token['name']) ?></strong></td>
                        <td><?= e(format_date((string) $token['created_at'])) ?></td>
                        <td>
                            <?= $token['last_used_at'] === null
                                ? 'nunca'
                                : e(format_date((string) $token['last_used_at'], 'd/m/Y H:i')) ?>
                        </td>
                        <td>
                            <?php if ($token['revoked_at'] === null) : ?>
                                <span class="tag tag--success">activo</span>
                            <?php else : ?>
                                <span class="tag">revocado</span>
                            <?php endif; ?>
                        </td>
                        <td class="sets-table__actions">
                            <?php if ($token['revoked_at'] === null) : ?>
                                <form method="post"
                                      action="<?= e(url('/perfil/conexiones/tokens/' . $token['id'] . '/revocar')) ?>"
                                      class="inline-form"
                                      data-confirm="Revocar este token corta el envío de datos desde ese dispositivo. ¿Seguir?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--ghost btn--sm">
                                        <?= icon('x') ?> Revocar
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>

<!-- Probar -->
<section class="card">
    <h2 class="card__title"><?= icon('wifi') ?> Probar conexión</h2>
    <p class="card__note mb-md">
        Pega aquí el token que guardaste y te digo si sigue valiendo, cuándo se usó por última vez
        y cuántas peticiones le quedan de esta hora.
    </p>

    <form method="post" action="<?= e(url('/perfil/conexiones/probar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="token">Token</label>
            <input type="text" id="token" name="token" autocomplete="off" spellcheck="false"
                   placeholder="ft_..." class="<?= has_error('token') ? 'has-error' : '' ?>">
        </div>

        <button type="submit" class="btn btn--secondary"><?= icon('wifi') ?> Probar conexión</button>
    </form>
</section>

<!-- Endpoints -->
<section class="card">
    <h2 class="card__title"><?= icon('list') ?> A dónde manda los datos</h2>

    <?php
    // En lista y no en tabla: una URL completa no cabe en una columna de
    // móvil sin dejar la otra ilegible.
    $endpoints = [
        ['POST', '/api/v1/salud/actividades', 'Cardio: correr, bici, nadar, caminar...'],
        ['POST', '/api/v1/salud/entrenos',    'Entrenos de gimnasio (y cardio, si lo mandas mezclado)'],
        ['POST', '/api/v1/salud/sueno',       'Las horas de una noche'],
        ['POST', '/api/v1/salud/peso',        'Pesajes'],
        ['GET',  '/api/v1/salud/ping',        'Solo comprueba que el token vale'],
    ];
    ?>
    <ul class="endpoint-list">
        <?php foreach ($endpoints as [$method, $path, $what]) : ?>
            <li class="endpoint">
                <code class="endpoint__url">
                    <span class="endpoint__method"><?= e($method) ?></span>
                    <?= e($baseUrl . $path) ?>
                </code>
                <span class="endpoint__what"><?= e($what) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="card__note">
        Todos aceptan el JSON sencillo que verás en la guía y también el que manda
        <strong>Health Auto Export</strong> tal cual, sin tocar nada. Nada se duplica: lo que ya
        estaba, se salta. El formato completo está en el README, en «Conectar con Salud de iOS».
    </p>

    <p class="card__note">
        <?= icon('shield') ?>
        Un token da acceso a <strong>escribir</strong> estos datos en tu cuenta, nada más: no puede
        leer nada ni cambiar tu perfil. Aun así, trátalo como una contraseña, y si un móvil se pierde,
        revócalo aquí: deja de funcionar al instante.
    </p>
</section>

<script src="<?= e(asset('js/conexiones.js')) ?>" defer></script>
