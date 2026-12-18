<?php
/**
 * Un grupo: clasificación del mes, muro, retos, gente, invitar y ajustes.
 * El cuadro para escribir al grupo va fijo abajo (sube con el teclado).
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

$enlaceInvitacion = rtrim((string) config('app.url'), '/') . url('/grupos/unirse/' . $group['invite_code']);
$slug             = (string) $group['slug'];
$enRanking        = (int) $membership['show_in_ranking'] === 1;

$cuando = static function (string $fecha): string {
    $t    = strtotime($fecha);
    $dias = (int) floor((strtotime(today()) - strtotime(date('Y-m-d', $t))) / 86400);

    return match (true) {
        $dias <= 0 => 'hoy a las ' . date('H:i', $t),
        $dias === 1 => 'ayer',
        $dias < 7 => 'hace ' . $dias . ' días',
        default => format_date(date('Y-m-d', $t)),
    };
};
?>
<div class="soc soc--wide soc-group">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/grupos', 'Grupos') ?>
            <span class="soc-head-icons">
                <?php if ((string) $group['visibility'] === 'link') : ?>
                    <a class="icon-btn" href="#invitar" data-soc-open="invitar" aria-label="Invitar al grupo con un enlace"><?= icon('link') ?></a>
                <?php endif; ?>
                <details class="soc-menu">
                    <summary class="icon-btn" aria-label="Opciones del grupo"><?= icon('more') ?></summary>
                    <div class="soc-menu__panel">
                        <form method="post" action="<?= e(url('/grupos/' . $slug . '/ranking')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="soc-menu__item">
                                <?= icon($enRanking ? 'eye-off' : 'eye') ?> <?= $enRanking ? 'No salir en la clasificación' : 'Salir en la clasificación' ?>
                            </button>
                        </form>
                        <a class="soc-menu__item" href="#gente" data-soc-open="gente"><?= icon('friends') ?> Quién está</a>
                        <?php if ($isOwner) : ?>
                            <a class="soc-menu__item" href="#ajustes" data-soc-open="ajustes"><?= icon('sliders') ?> Ajustes del grupo</a>
                        <?php else : ?>
                            <form method="post" action="<?= e(url('/grupos/' . $slug . '/salir')) ?>"
                                  data-confirm="¿Salir de «<?= e($group['name']) ?>»? Lo que publicaste se queda.">
                                <?= csrf_field() ?>
                                <button type="submit" class="soc-menu__item soc-menu__item--danger"><?= icon('logout') ?> Salir del grupo</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </details>
            </span>
        </div>
    </div>

    <div>
        <h1 class="page-title soc-flow-title"><?= e($group['name']) ?></h1>
        <p class="soc-lead soc-lead--tight">
            <?= e(plural(count($members), 'persona', 'personas')) ?> · privado
            <?php if (trim((string) ($group['description'] ?? '')) !== '') : ?>
                · <?= e($group['description']) ?>
            <?php endif; ?>
        </p>
    </div>

    <div class="soc-two-cols">
        <div>
            <section class="soc-tint soc-block" aria-labelledby="h-clasif">
                <div class="soc-block__head">
                    <h2 class="soc-h2 soc-h2--flush" id="h-clasif">Clasificación del mes</h2>
                    <span class="soc-muted">por entrenos</span>
                </div>
                <?php if ($ranking === []) : ?>
                    <p class="soc-muted soc-p">Nadie del grupo quiere salir en la clasificación, y está bien así.</p>
                <?php else : ?>
                    <ol class="soc-rank" role="list">
                        <?php foreach (array_slice($ranking, 0, 8) as $fila) : ?>
                            <li class="soc-rank__row<?= $fila['user_id'] === $me ? ' is-me' : '' ?>">
                                <span class="soc-rank__pos"><?= e((string) $fila['rank']) ?></span>
                                <span class="soc-rank__name"><?= $fila['user_id'] === $me ? 'Tú' : e($fila['name']) ?></span>
                                <span class="soc-rank__val">
                                    <?php if ($fila['racha'] > 1) : ?>
                                        <?= icon('flame') ?><span class="soc-sr">racha de</span> <?= e((string) $fila['racha']) ?> ·
                                    <?php endif; ?>
                                    <?= e((string) $fila['entrenos']) ?><span class="soc-sr"> entrenos</span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <?php if (!$enRanking) : ?>
                    <p class="soc-note soc-note--flush">Tú no sales: lo cambias en las opciones del grupo.</p>
                <?php endif; ?>
            </section>

            <?php if ($challenges !== []) : ?>
                <section class="soc-section" aria-labelledby="h-retos-grupo">
                    <h2 class="soc-h2" id="h-retos-grupo">Retos del grupo</h2>
                    <ul class="soc-list">
                        <?php foreach ($challenges as $challenge) : ?>
                            <li>
                                <a class="soc-row soc-row--link" href="<?= e(url('/retos')) ?>">
                                    <span class="soc-tile-icon"><?= icon('trophy') ?></span>
                                    <span class="soc-row__main">
                                        <span class="soc-row__title"><?= e($challenge['title']) ?></span>
                                        <span class="soc-row__sub">
                                            <?= e($kinds[$challenge['kind']] ?? $challenge['kind']) ?>: <?= e((string) $challenge['goal']) ?> <?= e($units[$challenge['kind']] ?? '') ?> ·
                                            hasta el <?= e(format_date((string) $challenge['ends_on'])) ?>
                                        </span>
                                    </span>
                                    <?= icon('chevron-right', 'soc-chev') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <details class="soc-fold" id="nuevo-reto" <?= has_error('title') ? 'open' : '' ?>>
                <summary><?= icon('target') ?> Proponer un reto al grupo<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <form method="post" action="<?= e(url('/grupos/' . $slug . '/reto')) ?>" class="soc-form" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="title">Nombre del reto</label>
                        <input type="text" id="title" name="title" maxlength="150" required
                               placeholder="20 entrenos este mes"
                               class="<?= has_error('title') ? 'has-error' : '' ?>">
                        <?php if (has_error('title')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('title')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="kind">Qué se mide</label>
                        <select id="kind" name="kind">
                            <?php foreach ($kinds as $valor => $texto) : ?>
                                <option value="<?= e($valor) ?>"><?= e($texto) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="soc-two soc-two--fields">
                        <div class="field">
                            <label for="goal">Meta</label>
                            <input type="number" id="goal" name="goal" min="1" max="1000000" step="1" value="20" inputmode="numeric">
                        </div>
                        <div class="field">
                            <label for="days">Días</label>
                            <input type="number" id="days" name="days" min="3" max="90" step="1" value="30" inputmode="numeric">
                        </div>
                    </div>
                    <p class="field__hint">Entráis todos los del grupo, sin tener que aceptar nada.</p>
                    <button type="submit" class="btn btn--secondary"><?= icon('target') ?> Crear el reto</button>
                </form>
            </details>

            <details class="soc-fold" id="gente">
                <summary><?= icon('friends') ?> Quién está · <?= e((string) count($members)) ?><?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <ul class="soc-list soc-list--onbg">
                    <?php foreach ($members as $member) : ?>
                        <li class="soc-row soc-row--compact">
                            <span class="soc-avatar" aria-hidden="true"><?= e(CoachProfile::initial((string) $member['name'])) ?></span>
                            <span class="soc-row__main">
                                <span class="soc-row__title"><?= e($member['name']) ?></span>
                                <span class="soc-row__sub">
                                    <?= (string) $member['role'] !== 'member' ? e(GroupMember::ROLES[$member['role']] ?? '') . ' · ' : '' ?>desde el <?= e(format_date(substr((string) $member['joined_at'], 0, 10))) ?>
                                </span>
                            </span>
                            <?php if ($isOwner && (int) $member['user_id'] !== $me) : ?>
                                <form method="post" action="<?= e(url('/grupos/' . $slug . '/expulsar')) ?>"
                                      data-confirm="¿Sacar a <?= e($member['name']) ?> del grupo?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= e((string) $member['user_id']) ?>">
                                    <button type="submit" class="icon-btn soc-icon-btn" aria-label="Sacar a <?= e($member['name']) ?> del grupo"><?= icon('x') ?></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>

            <details class="soc-fold" id="invitar">
                <summary><?= icon('link') ?> Invitar<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <?php if ((string) $group['visibility'] === 'link') : ?>
                    <div class="soc-block">
                        <span class="soc-linkbox__link soc-break" id="enlace-grupo"><?= e($enlaceInvitacion) ?></span>
                        <div class="soc-two">
                            <button type="button" class="btn btn--primary soc-btn-md" data-soc-share hidden
                                    data-share-url="<?= e($enlaceInvitacion) ?>" data-share-title="<?= e((string) $group['name']) ?>"
                                    data-share-text="Únete a «<?= e((string) $group['name']) ?>» en Fuerzalia:">
                                <?= icon('share') ?> Compartir
                            </button>
                            <button type="button" class="btn btn--secondary soc-btn-md" data-soc-copy="<?= e($enlaceInvitacion) ?>" data-soc-copied="Enlace copiado">
                                <?= icon('copy') ?> Copiar enlace
                            </button>
                        </div>
                        <p class="soc-sr" role="status" aria-live="polite" data-soc-copy-status></p>
                        <p class="field__hint">Quien lo abra con su cuenta de Fuerzalia entra en el grupo.</p>
                    </div>
                <?php else : ?>
                    <p class="soc-note soc-note--flush">El grupo está cerrado: el enlace no deja entrar a nadie. Cámbialo en los ajustes.</p>
                <?php endif; ?>
                <?php if ($isOwner) : ?>
                    <form method="post" action="<?= e(url('/grupos/' . $slug . '/codigo')) ?>"
                          data-confirm="El enlace anterior dejará de funcionar. ¿Seguimos?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn soc-plain"><?= icon('repeat') ?> Hacer un enlace nuevo</button>
                    </form>
                <?php endif; ?>
            </details>

            <?php if ($isOwner) : ?>
                <details class="soc-fold" id="ajustes">
                    <summary><?= icon('sliders') ?> Ajustes del grupo<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                    <form method="post" action="<?= e(url('/grupos/' . $slug . '/ajustes')) ?>" class="soc-form" novalidate>
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="group_name">Nombre</label>
                            <input type="text" id="group_name" name="name" maxlength="80" required value="<?= e((string) $group['name']) ?>">
                        </div>
                        <div class="field">
                            <label for="group_description">De qué va</label>
                            <textarea id="group_description" name="description" rows="2" maxlength="300"><?= e((string) ($group['description'] ?? '')) ?></textarea>
                        </div>
                        <fieldset class="soc-fieldset">
                            <legend class="field__label">Quién puede entrar</legend>
                            <?php foreach ($visibilities as $valor => $texto) : ?>
                                <label class="radio-card soc-radio">
                                    <input type="radio" name="visibility" value="<?= e($valor) ?>"
                                        <?= (string) $group['visibility'] === $valor ? 'checked' : '' ?>>
                                    <span><?= e($texto) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar ajustes</button>
                    </form>
                    <form method="post" action="<?= e(url('/grupos/' . $slug . '/borrar')) ?>"
                          data-confirm="Se borrará «<?= e($group['name']) ?>» entero: el muro, los ánimos y los retos del grupo. ¿Seguro?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn soc-plain soc-plain--danger btn--block"><?= icon('trash') ?> Borrar el grupo</button>
                    </form>
                </details>
            <?php endif; ?>
        </div>

        <section class="soc-section" aria-labelledby="h-muro">
            <h2 class="soc-h2" id="h-muro">Muro</h2>

            <?php if ($posts === []) : ?>
                <p class="soc-muted soc-pad">Nadie ha escrito nada todavía. Estrénalo tú.</p>
            <?php endif; ?>

            <?php foreach ($posts as $post) : ?>
                <article class="soc-post">
                    <header class="soc-post__head">
                        <span class="soc-avatar" aria-hidden="true"><?= e(CoachProfile::initial((string) $post['author_name'])) ?></span>
                        <span class="soc-post__author"><?= (int) $post['user_id'] === $me ? 'Tú' : e($post['author_name']) ?></span>
                        <span class="soc-post__date"><?= e($cuando((string) $post['created_at'])) ?></span>
                    </header>

                    <?php if (trim((string) $post['body']) !== '') : ?>
                        <p class="soc-post__body"><?= nl2br(e($post['body'])) ?></p>
                    <?php endif; ?>

                    <?php if (($post['card'] ?? null) !== null) : ?>
                        <?php $card = $post['card']; ?>
                        <div class="soc-post__card">
                            <span class="soc-tile-icon"><?= icon($card['kind'] === 'pr' ? 'trophy' : ($card['kind'] === 'workout' ? 'dumbbell' : 'chart')) ?></span>
                            <div>
                                <p class="soc-post__card-title"><?= e($card['title']) ?></p>
                                <p class="soc-post__card-meta"><?= e(implode(' · ', $card['lines'])) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <footer class="soc-post__actions">
                        <form method="post" action="<?= e(url('/grupos/publicaciones/' . $post['id'] . '/gusta')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm<?= (int) $post['liked_by_me'] > 0 ? ' is-active' : '' ?>"
                                    aria-pressed="<?= (int) $post['liked_by_me'] > 0 ? 'true' : 'false' ?>">
                                <?= icon('heart') ?> Ánimo<?= (int) $post['likes'] > 0 ? ' · ' . e((string) $post['likes']) : '' ?>
                            </button>
                        </form>
                        <?php if ((int) $post['user_id'] === $me || $canModerate) : ?>
                            <form method="post" action="<?= e(url('/grupos/publicaciones/' . $post['id'] . '/borrar')) ?>"
                                  data-confirm="¿Borrar esta publicación?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--sm"><?= icon('trash') ?> Borrar</button>
                            </form>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <form method="post" action="<?= e(url('/grupos/' . $slug . '/publicar')) ?>"
          class="soc-chat__composer patio-dock soc-group__composer" novalidate>
        <?= csrf_field() ?>

        <details class="soc-chat__attach">
            <summary class="icon-btn" aria-label="Añadir una tarjeta: entreno, récord o tu semana"><?= icon('plus') ?></summary>
            <div class="soc-chat__attach-panel">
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
                        <option value="">Ninguno</option>
                        <?php foreach ($shareable['workouts'] as $workout) : ?>
                            <option value="<?= e((string) $workout['id']) ?>">
                                Entreno · <?= e(trim((string) ($workout['title'] ?? '')) !== '' ? $workout['title'] : 'Sesión') ?> ·
                                <?= e(format_date((string) $workout['session_date'])) ?>
                            </option>
                        <?php endforeach; ?>
                        <?php foreach ($shareable['records'] as $record) : ?>
                            <option value="<?= e((string) $record['id']) ?>">
                                Récord · <?= e($record['exercise_name']) ?> · <?= e(format_number((float) $record['value'], 1)) ?> kg
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field__hint">Los entrenos van con «Mi último entreno» y los récords con «Un récord mío».</p>
                </div>
            </div>
        </details>

        <label class="soc-sr" for="body">Escribe al grupo</label>
        <textarea id="body" name="body" rows="1" maxlength="1000" placeholder="Escribe al grupo"></textarea>

        <button type="submit" class="btn btn--primary soc-chat__send" aria-label="Publicar"><?= icon('arrow-up') ?></button>
    </form>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
