<?php
/**
 * Amigos: añadir por email, solicitudes y la lista.
 *
 * Nadie ve el diario, el peso ni los entrenos de otro: la fila de un amigo
 * solo abre su perfil público si él lo tiene activado.
 *
 * @var array<int, array<string, mixed>> $friends
 * @var array<int, array<string, mixed>> $incoming
 * @var array<int, array<string, mixed>> $outgoing
 * @var array<int, array<string, mixed>> $received
 * @var array<int, string> $publics id => slug del perfil público
 */
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/', 'Inicio') ?>
            <h1 class="page-title">Amigos</h1>
        </div>
    </div>

    <form method="post" action="<?= e(url('/amigos/solicitar')) ?>" class="soc-form" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label class="soc-sr" for="email">Email de tu amigo en Fuerzalia</label>
            <div class="soc-addbar">
                <label class="soc-search">
                    <?= icon('search') ?>
                    <input type="email" id="email" name="email" maxlength="190" required
                           autocomplete="off" inputmode="email" enterkeyhint="send"
                           placeholder="Su email en Fuerzalia"
                           value="<?= e(old('email')) ?>"
                           class="<?= has_error('email') ? 'has-error' : '' ?>">
                </label>
                <button type="submit" class="btn btn--primary soc-square" aria-label="Enviar solicitud de amistad">
                    <?= icon('plus') ?>
                </button>
            </div>
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('email')) ?></p>
            <?php endif; ?>
            <p class="field__hint">Le llega una solicitud que tendrá que aceptar. Solo veréis lo que compartáis a propósito.</p>
        </div>
    </form>

    <?php if ($incoming !== []) : ?>
        <section class="soc-section" aria-labelledby="h-te-quieren">
            <h2 class="soc-h2" id="h-te-quieren">Te quieren añadir · <?= e((string) count($incoming)) ?></h2>
            <?php foreach ($incoming as $request) : ?>
                <div class="soc-req">
                    <span class="soc-avatar soc-avatar--onbg" aria-hidden="true"><?= e(CoachProfile::initial((string) $request['name'])) ?></span>
                    <span class="soc-row__main">
                        <span class="soc-row__title"><?= e($request['name']) ?></span>
                        <span class="soc-row__sub">Desde el <?= e(format_date(substr((string) $request['created_at'], 0, 10))) ?></span>
                    </span>
                    <span class="soc-req__actions">
                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/rechazar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn" aria-label="Rechazar a <?= e($request['name']) ?>"><?= icon('x') ?></button>
                        </form>
                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/aceptar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm btn--accept">Aceptar</button>
                        </form>
                    </span>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="soc-section" aria-labelledby="h-amigos">
        <h2 class="soc-h2" id="h-amigos">Tus amigos<?= $friends !== [] ? ' · ' . e((string) count($friends)) : '' ?></h2>

        <?php if ($friends === []) : ?>
            <div class="soc-tint soc-empty">
                <span class="soc-empty__icon"><?= icon('friends') ?></span>
                <strong>Todavía no tienes amigos aquí</strong>
                <span class="soc-muted">Añade a quien entrene contigo con su email y compartíos rutinas o retos.</span>
            </div>
        <?php else : ?>
            <ul class="soc-list">
                <?php foreach ($friends as $friend) : ?>
                    <?php $slug = $publics[(int) $friend['id']] ?? null; ?>
                    <li class="soc-row">
                        <?php if ($slug !== null) : ?>
                            <a class="soc-row soc-row--link soc-row--grow" href="<?= e(url('/u/' . $slug)) ?>">
                        <?php else : ?>
                            <span class="soc-row soc-row--grow">
                        <?php endif; ?>
                            <span class="soc-avatar" aria-hidden="true"><?= e(CoachProfile::initial((string) $friend['name'])) ?></span>
                            <span class="soc-row__main">
                                <span class="soc-row__title"><?= e($friend['name']) ?></span>
                                <span class="soc-row__sub">
                                    Amigos desde el <?= e(format_date(substr((string) ($friend['responded_at'] ?? ''), 0, 10))) ?><?= $slug !== null ? ' · ver su perfil' : '' ?>
                                </span>
                            </span>
                        <?= $slug !== null ? '</a>' : '</span>' ?>
                        <details class="soc-menu">
                            <summary class="icon-btn" aria-label="Opciones de <?= e($friend['name']) ?>"><?= icon('more') ?></summary>
                            <div class="soc-menu__panel">
                                <a class="soc-menu__item" href="<?= e(url('/gym/rutinas')) ?>"><?= icon('share') ?> Compartirle una rutina</a>
                                <a class="soc-menu__item" href="<?= e(url('/retos')) ?>"><?= icon('trophy') ?> Retarle</a>
                                <form method="post" action="<?= e(url('/amigos/' . $friend['friendship_id'] . '/eliminar')) ?>"
                                      data-confirm="Dejaréis de ser amigos y de veros las rutinas que os hubierais compartido. Las copias que hayáis hecho no se tocan. ¿Continuar?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="soc-menu__item soc-menu__item--danger"><?= icon('x') ?> Dejar de ser amigos</button>
                                </form>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php if ($outgoing !== []) : ?>
        <section class="soc-section" aria-labelledby="h-enviadas">
            <h2 class="soc-h2" id="h-enviadas">Esperando respuesta</h2>
            <ul class="soc-list">
                <?php foreach ($outgoing as $request) : ?>
                    <li class="soc-row">
                        <span class="soc-avatar" aria-hidden="true"><?= e(CoachProfile::initial((string) $request['name'])) ?></span>
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e($request['name']) ?></span>
                            <span class="soc-row__sub">Pendiente de que la acepte</span>
                        </span>
                        <form method="post" action="<?= e(url('/amigos/solicitudes/' . $request['id'] . '/cancelar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn soc-icon-btn" aria-label="Cancelar la solicitud a <?= e($request['name']) ?>"><?= icon('x') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="soc-grid2">
        <a class="soc-row soc-row--card soc-row--link" href="<?= e(url('/retos')) ?>">
            <span class="soc-tile-icon"><?= icon('trophy') ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title">Retos con amigos</span>
                <span class="soc-row__sub">Entrenos, series, racha…</span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
        <a class="soc-row soc-row--card soc-row--link" href="<?= e(url('/rutinas-compartidas')) ?>">
            <span class="soc-tile-icon"><?= icon('bookmark') ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title">Rutinas que te pasan</span>
                <span class="soc-row__sub"><?= $received === [] ? 'Ninguna todavía' : e(plural(count($received), 'rutina', 'rutinas')) ?></span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
    </div>
</div>
