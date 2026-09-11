<?php
/**
 * Clientes: la lista del entrenador con el semáforo de adherencia.
 *
 * @var array<int, array<string, mixed>> $clients
 * @var int $dias
 */

$activos     = array_filter($clients, static fn (array $c): bool => $c['status'] === 'active');
$pendientes  = array_filter($clients, static fn (array $c): bool => $c['status'] === 'pending');
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Clientes</h1>
        <p class="page-lead">
            Cómo va cada persona en los últimos <?= e((string) $dias) ?> días. Ves sus entrenos, sus comidas,
            su peso y su adherencia, pero no puedes tocar nada suyo: lo único que haces es asignarles
            rutinas, planes y notas.
        </p>
    </div>
</div>

<!-- Invitar -->
<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Invitar a un cliente</h2>

    <form method="post" action="<?= e(url('/entrenador/invitar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Su email en Fuerzalia</label>
            <input type="email" id="email" name="email" maxlength="190" required
                   autocomplete="off" placeholder="cliente@ejemplo.com"
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= e(error_for('email')) ?></p>
            <?php endif; ?>
            <p class="field__hint">
                Tiene que tener ya una cuenta y aceptar la invitación desde su pantalla de inicio.
                Hasta entonces no ves nada suyo.
            </p>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('friends') ?> Enviar invitación</button>
    </form>
</section>

<!-- Pendientes de aceptar -->
<?php if ($pendientes !== []) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('clock') ?> Esperando respuesta</h2>

        <ul class="list">
            <?php foreach ($pendientes as $client) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($client['name']) ?></span>
                        <p class="list__meta">
                            Invitado el <?= e(format_date(substr((string) $client['invited_at'], 0, 10))) ?>.
                            Todavía no ha aceptado.
                        </p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/terminar')) ?>"
                              class="inline-form"
                              data-confirm="Se retira la invitación. ¿Seguro?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('x') ?> Retirar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Clientes activos -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('friends') ?> Tus clientes</h2>
        <?php if ($activos !== []) : ?>
            <span class="tag tag--muted"><?= e(plural(count($activos), 'persona', 'personas')) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($activos === []) : ?>
        <p class="empty-state">
            Todavía no tienes clientes. Invita al primero con su email: en cuanto acepte, verás aquí
            si está entrenando y si apunta lo que come.
        </p>
    <?php else : ?>
        <ul class="coach-clients">
            <?php foreach ($activos as $client) : ?>
                <?php $a = $client['adherence']; ?>
                <li class="coach-client">
                    <a class="coach-client__link" href="<?= e(url('/entrenador/clientes/' . $client['client_id'])) ?>">
                        <span class="coach-client__head">
                            <span class="coach-client__name"><?= e($client['name']) ?></span>
                            <span class="coach-light coach-light--<?= e($a['nivel']) ?>">
                                <span class="coach-light__dot" aria-hidden="true"></span>
                                <?= e($a['etiqueta']) ?>
                            </span>
                        </span>

                        <span class="coach-client__bar" aria-hidden="true">
                            <span class="coach-client__fill coach-client__fill--<?= e($a['nivel']) ?>"
                                  style="width: <?= e((string) max(3, $a['porcentaje'])) ?>%"></span>
                        </span>

                        <span class="coach-client__facts">
                            <span class="coach-fact">
                                <?= icon('dumbbell') ?>
                                <?= e((string) $a['entrenos']) ?>/<?= e((string) $a['planificados']) ?> entrenos
                            </span>
                            <span class="coach-fact">
                                <?= icon('utensils') ?>
                                <?= e((string) $a['dias_comidas']) ?>/<?= e((string) $dias) ?> días con comidas
                            </span>
                            <span class="coach-fact">
                                <?= icon('scale') ?>
                                <?php if ($a['peso'] === null) : ?>
                                    Sin pesajes
                                <?php else : ?>
                                    <?= e(format_number($a['peso'], 1)) ?> kg
                                    <?php if ($a['tendencia'] !== null && abs($a['tendencia']) >= 0.1) : ?>
                                        (<?= $a['tendencia'] > 0 ? '+' : '' ?><?= e(format_number($a['tendencia'], 1)) ?> en 30 d)
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </span>

                        <span class="coach-client__go"><?= icon('chevron') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="card__note">
        El semáforo mezcla dos cosas a partes iguales: los entrenos hechos frente a los días de su
        rutina, y cuántos días ha apuntado algo de comer. Verde a partir del 75 %, ámbar del 40 %.
    </p>
</section>
