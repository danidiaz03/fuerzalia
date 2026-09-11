<?php
/**
 * Amigos: añadir por email, solicitudes pendientes y lista.
 *
 * @var array<int, array<string, mixed>> $friends
 * @var array<int, array<string, mixed>> $incoming
 * @var array<int, array<string, mixed>> $outgoing
 * @var array<int, array<string, mixed>> $received
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Amigos</h1>
        <p class="page-lead">Añade a quien entrene contigo y compartíos rutinas. Nadie ve tu diario, tu peso ni tus entrenos: solo lo que compartas a propósito.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/retos')) ?>"><?= icon('trophy') ?> Retos con amigos</a>
    </div>
</div>

<!-- Añadir -->
<section class="card">
    <h2 class="card__title">Añadir un amigo</h2>

    <form method="post" action="<?= e(url('/amigos/solicitar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Su email en Fuerzalia</label>
            <input type="email" id="email" name="email" maxlength="190" required
                   autocomplete="off" placeholder="amigo@ejemplo.com"
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= e(error_for('email')) ?></p>
            <?php endif; ?>
            <p class="field__hint">Le llegará una solicitud que tendrá que aceptar.</p>
        </div>

        <button type="submit" class="btn btn--primary">Enviar solicitud</button>
    </form>
</section>

<!-- Solicitudes recibidas -->
<?php if ($incoming !== []) : ?>
    <section class="card">
        <h2 class="card__title">
            Solicitudes recibidas
            <span class="tag tag--success"><?= e((string) count($incoming)) ?></span>
        </h2>

        <ul class="list">
            <?php foreach ($incoming as $request) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($request['name']) ?></span>
                        <p class="list__meta">Te ha enviado una solicitud el <?= e(format_date(substr((string) $request['created_at'], 0, 10))) ?></p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/aceptar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--sm">Aceptar</button>
                        </form>

                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/rechazar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Rechazar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Amigos -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Tus amigos</h2>
        <?php if ($received !== []) : ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/rutinas-compartidas')) ?>">
                <?= e(plural(count($received), 'rutina compartida', 'rutinas compartidas')) ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($friends === []) : ?>
        <p class="empty-state">Todavía no tienes amigos aquí. Añade a alguien con su email.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($friends as $friend) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($friend['name']) ?></span>
                        <p class="list__meta">
                            Amigos desde <?= e(format_date(substr((string) ($friend['responded_at'] ?? ''), 0, 10))) ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/rutinas')) ?>">Compartirle una rutina</a>

                        <form method="post" action="<?= e(url('/amigos/' . $friend['friendship_id'] . '/eliminar')) ?>"
                              class="inline-form"
                              data-confirm="Dejaréis de ser amigos y de veros las rutinas que os hubierais compartido. Las copias que hayáis hecho no se tocan. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Eliminar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Solicitudes enviadas -->
<?php if ($outgoing !== []) : ?>
    <section class="card">
        <h2 class="card__title">Solicitudes enviadas</h2>

        <ul class="list">
            <?php foreach ($outgoing as $request) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($request['name']) ?></span>
                        <p class="list__meta">Pendiente de que la acepte</p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/cancelar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link">Cancelar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
