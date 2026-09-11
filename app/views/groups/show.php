<?php
/**
 * Un grupo: tablón, ranking del mes, retos, gente y ajustes.
 *
 * Todo lo de esta página exige ser miembro (GroupController::requireMember).
 *
 * @var array<string, mixed> $group
 * @var array<string, mixed> $membership
 * @var bool $canModerate
 * @var bool $isOwner
 * @var array<int, array<string, mixed>> $members
 * @var array<int, array<string, mixed>> $posts
 * @var array<int, array<string, mixed>> $ranking
 * @var array<int, array<string, mixed>> $challenges
 * @var array{workouts:array<int, array<string,mixed>>, records:array<int, array<string,mixed>>} $shareable
 * @var array<string, string> $kinds
 * @var array<string, string> $units
 * @var array<string, string> $visibilities
 * @var int $me
 */

$enlaceInvitacion = url('/grupos/unirse/' . $group['invite_code']);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/grupos', 'Grupos') ?>
        <h1 class="page-title"><?= e($group['name']) ?></h1>
        <?php if (trim((string) ($group['description'] ?? '')) !== '') : ?>
            <p class="page-lead"><?= e($group['description']) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Publicar -->
<section class="card">
    <h2 class="card__title"><?= icon('edit') ?> Contar algo</h2>

    <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/publicar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label class="sr-only" for="body">Qué cuentas</label>
            <textarea id="body" name="body" rows="2" maxlength="1000"
                      placeholder="Hoy por fin he sacado las 5 de 100 kg."></textarea>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="attached_kind">Añadir una tarjeta</label>
                <select id="attached_kind" name="attached_kind">
                    <option value="none">Nada</option>
                    <option value="workout"<?= $shareable['workouts'] === [] ? ' disabled' : '' ?>>Mi último entreno</option>
                    <option value="pr"<?= $shareable['records'] === [] ? ' disabled' : '' ?>>Un récord mío</option>
                    <option value="share_card">La tarjeta de mi semana</option>
                </select>
            </div>

            <div class="field">
                <label for="attached_id">Cuál</label>
                <select id="attached_id" name="attached_id">
                    <option value="">— Ninguno —</option>
                    <?php foreach ($shareable['workouts'] as $workout) : ?>
                        <option value="<?= e((string) $workout['id']) ?>">
                            Entreno ·
                            <?= e(trim((string) ($workout['title'] ?? '')) !== '' ? $workout['title'] : 'Sesión') ?> ·
                            <?= e(format_date((string) $workout['session_date'])) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php foreach ($shareable['records'] as $record) : ?>
                        <option value="<?= e((string) $record['id']) ?>">
                            Récord · <?= e($record['exercise_name']) ?> ·
                            <?= e(format_number((float) $record['value'], 1)) ?> kg
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Los entrenos van con «Mi último entreno» y los récords con «Un récord mío».</p>
            </div>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('share') ?> Publicar</button>
    </form>
</section>

<!-- Tablón -->
<section class="card">
    <h2 class="card__title"><?= icon('list') ?> Tablón</h2>

    <?php if ($posts === []) : ?>
        <p class="empty-state">Nadie ha publicado nada todavía. Estrénalo tú.</p>
    <?php else : ?>
        <div class="group-feed">
            <?php foreach ($posts as $post) : ?>
                <article class="group-post">
                    <header class="group-post__head">
                        <span class="group-post__author"><?= e($post['author_name']) ?></span>
                        <span class="group-post__date">
                            <?= e(format_date(substr((string) $post['created_at'], 0, 10))) ?>
                        </span>
                    </header>

                    <?php if (trim((string) $post['body']) !== '') : ?>
                        <p class="group-post__body"><?= nl2br(e($post['body'])) ?></p>
                    <?php endif; ?>

                    <?php if (($post['card'] ?? null) !== null) : ?>
                        <?php $card = $post['card']; ?>
                        <div class="group-card group-card--<?= e($card['kind']) ?>">
                            <span class="group-card__icon">
                                <?= icon($card['kind'] === 'pr' ? 'trophy' : ($card['kind'] === 'workout' ? 'dumbbell' : 'chart')) ?>
                            </span>
                            <div>
                                <p class="group-card__title"><?= e($card['title']) ?></p>
                                <p class="group-card__meta"><?= e(implode(' · ', $card['lines'])) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <footer class="group-post__actions">
                        <form method="post"
                              action="<?= e(url('/grupos/publicaciones/' . $post['id'] . '/gusta')) ?>"
                              class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit"
                                    class="btn btn--ghost btn--sm<?= (int) $post['liked_by_me'] > 0 ? ' is-active' : '' ?>">
                                <?= icon('check-circle') ?>
                                Me gusta<?= (int) $post['likes'] > 0 ? ' · ' . e((string) $post['likes']) : '' ?>
                            </button>
                        </form>

                        <?php if ((int) $post['user_id'] === $me || $canModerate) : ?>
                            <form method="post"
                                  action="<?= e(url('/grupos/publicaciones/' . $post['id'] . '/borrar')) ?>"
                                  class="inline-form"
                                  data-confirm="¿Borrar esta publicación?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('trash') ?> Borrar</button>
                            </form>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Ranking del mes -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('trophy') ?> Ranking del mes</h2>
        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/ranking')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm">
                <?= icon((int) $membership['show_in_ranking'] === 1 ? 'bell-off' : 'bell') ?>
                <?= (int) $membership['show_in_ranking'] === 1 ? 'No quiero salir' : 'Quiero salir' ?>
            </button>
        </form>
    </div>
    <p class="card__note">Entrenos de este mes y racha de días seguidos. Solo lo veis los del grupo.</p>

    <?php if ($ranking === []) : ?>
        <p class="empty-state">Nadie del grupo quiere salir en el ranking, y está bien así.</p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($ranking as $fila) : ?>
                <li class="list__item<?= $fila['user_id'] === $me ? ' is-me' : '' ?>">
                    <span>
                        <span class="group-rank">#<?= e((string) $fila['rank']) ?></span>
                        <?= e($fila['name']) ?>
                    </span>
                    <span class="list__meta">
                        <?= e(plural($fila['entrenos'], 'entreno', 'entrenos')) ?>
                        <?php if ($fila['racha'] > 1) : ?>
                            · <?= icon('flame') ?> <?= e((string) $fila['racha']) ?>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Retos del grupo -->
<section class="card">
    <h2 class="card__title"><?= icon('target') ?> Retos del grupo</h2>

    <?php if ($challenges !== []) : ?>
        <ul class="list list--compact">
            <?php foreach ($challenges as $challenge) : ?>
                <li class="list__item">
                    <span><?= e($challenge['title']) ?></span>
                    <span class="list__meta">
                        <?= e($kinds[$challenge['kind']] ?? $challenge['kind']) ?>:
                        <?= e((string) $challenge['goal']) ?> <?= e($units[$challenge['kind']] ?? '') ?> ·
                        hasta el <?= e(format_date((string) $challenge['ends_on'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/retos')) ?>"><?= icon('trophy') ?> Ver el ranking en Retos</a>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/reto')) ?>"
          class="group-challenge-new" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="title">Reto nuevo para todo el grupo</label>
            <input type="text" id="title" name="title" maxlength="150" required
                   placeholder="20 entrenos este mes"
                   class="<?= has_error('title') ? 'has-error' : '' ?>">
            <?php if (has_error('title')) : ?><p class="field__error"><?= e(error_for('title')) ?></p><?php endif; ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="kind">Qué se mide</label>
                <select id="kind" name="kind">
                    <?php foreach ($kinds as $valor => $texto) : ?>
                        <option value="<?= e($valor) ?>"><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="goal">Meta</label>
                <input type="number" id="goal" name="goal" min="1" max="1000000" step="1" value="20">
            </div>
            <div class="field">
                <label for="days">Días</label>
                <input type="number" id="days" name="days" min="3" max="90" step="1" value="30">
            </div>
        </div>

        <button type="submit" class="btn btn--secondary"><?= icon('target') ?> Crear el reto</button>
        <p class="field__hint">Entráis todos los del grupo, sin tener que aceptar nada.</p>
    </form>
</section>

<!-- Gente -->
<section class="card">
    <h2 class="card__title"><?= icon('friends') ?> Quién está</h2>

    <ul class="list list--compact">
        <?php foreach ($members as $member) : ?>
            <li class="list__item">
                <span>
                    <?= e($member['name']) ?>
                    <?php if ((string) $member['role'] !== 'member') : ?>
                        <span class="tag tag--info"><?= e(GroupMember::ROLES[$member['role']] ?? '') ?></span>
                    <?php endif; ?>
                </span>
                <span class="list__meta">
                    <?php if ($isOwner && (int) $member['user_id'] !== $me) : ?>
                        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/expulsar')) ?>"
                              class="inline-form"
                              data-confirm="¿Sacar a <?= e($member['name']) ?> del grupo?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= e((string) $member['user_id']) ?>">
                            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('x') ?> Sacar</button>
                        </form>
                    <?php else : ?>
                        <?= e(format_date(substr((string) $member['joined_at'], 0, 10))) ?>
                    <?php endif; ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- Invitar -->
<section class="card">
    <h2 class="card__title"><?= icon('share') ?> Invitar</h2>

    <?php if ((string) $group['visibility'] === 'link') : ?>
        <div class="field">
            <label for="invite">Enlace de invitación</label>
            <input type="text" id="invite" readonly value="<?= e($enlaceInvitacion) ?>">
            <p class="field__hint">Quien abra este enlace con su cuenta de Fuerzalia entra en el grupo.</p>
        </div>
    <?php else : ?>
        <p class="card__note">
            Este grupo está cerrado: el enlace no deja entrar a nadie. Cámbialo en los ajustes si
            quieres invitar por enlace.
        </p>
    <?php endif; ?>

    <?php if ($isOwner) : ?>
        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/codigo')) ?>"
              data-confirm="El enlace anterior dejará de funcionar. ¿Seguimos?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary btn--sm"><?= icon('repeat') ?> Enlace nuevo</button>
        </form>
    <?php endif; ?>
</section>

<!-- Ajustes -->
<?php if ($isOwner) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('edit') ?> Ajustes del grupo</h2>

        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/ajustes')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="group_name">Nombre</label>
                <input type="text" id="group_name" name="name" maxlength="80" required
                       value="<?= e((string) $group['name']) ?>">
            </div>

            <div class="field">
                <label for="group_description">De qué va</label>
                <textarea id="group_description" name="description" rows="2"
                          maxlength="300"><?= e((string) ($group['description'] ?? '')) ?></textarea>
            </div>

            <fieldset class="field">
                <legend>Quién puede entrar</legend>
                <div class="radio-group">
                    <?php foreach ($visibilities as $valor => $texto) : ?>
                        <label class="radio-card">
                            <input type="radio" name="visibility" value="<?= e($valor) ?>"
                                <?= (string) $group['visibility'] === $valor ? 'checked' : '' ?>>
                            <span><?= e($texto) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar ajustes</button>
        </form>
    </section>

    <section class="card card--danger">
        <h2 class="card__title"><?= icon('trash') ?> Borrar el grupo</h2>
        <p class="card__note">Se va con todo: el tablón, los «me gusta» y los retos del grupo.</p>

        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/borrar')) ?>"
              data-confirm="Se borrará «<?= e($group['name']) ?>» entero. ¿Seguro?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--danger"><?= icon('trash') ?> Borrar el grupo</button>
        </form>
    </section>
<?php else : ?>
    <section class="card card--danger">
        <h2 class="card__title"><?= icon('logout') ?> Salir del grupo</h2>
        <p class="card__note">Dejas de ver el tablón y el ranking. Lo que publicaste se queda.</p>

        <form method="post" action="<?= e(url('/grupos/' . $group['slug'] . '/salir')) ?>"
              data-confirm="¿Salir de «<?= e($group['name']) ?>»?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--danger"><?= icon('logout') ?> Salir</button>
        </form>
    </section>
<?php endif; ?>
