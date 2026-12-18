<?php
/**
 * Rutinas compartidas (rediseño «Patio»): las que te han pasado y las
 * que has pasado tú.
 *
 * @var array<int, array<string, mixed>> $received
 * @var array<int, array<string, mixed>> $sent
 */
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/amigos', 'Amigos') ?>
        <h1 class="page-title">Rutinas compartidas</h1>
    </div>
</div>

<div class="gy-page gy-narrow">
    <p class="gy-lead">Las ves tal cual las tiene quien las hizo. Si te gusta una, cópiala y tendrás la tuya para cambiarla.</p>

    <section class="gy-sec" aria-labelledby="gy-rec">
        <h2 class="gy-sec__title" id="gy-rec">Te han compartido</h2>

        <?php if ($received === []) : ?>
            <div class="gy-empty">
                <p>Nadie te ha compartido ninguna rutina todavía. Mientras, hay rutinas listas para copiar.</p>
                <a class="btn btn--secondary" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Rutinas listas</a>
            </div>
        <?php else : ?>
            <div class="gy-libgrid">
                <?php foreach ($received as $share) : ?>
                    <article class="gy-libcard gy-libcard--static">
                        <a class="gy-libcard__t gy-libcard__link" href="<?= e(url('/rutinas-compartidas/' . $share['id'])) ?>"><?= e($share['name']) ?></a>
                        <span class="gy-libcard__s">
                            <?= e(plural((int) $share['days_count'], 'día', 'días')) ?>
                            · <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                        </span>
                        <?php if (!empty($share['message'])) : ?>
                            <span class="gy-libcard__s">«<?= e($share['message']) ?>»</span>
                        <?php endif; ?>
                        <span class="gy-libcard__by">
                            <span class="gy-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $share['owner_name'], 0, 1))) ?></span>
                            <span class="gy-libcard__author"><?= e($share['owner_name']) ?></span>
                            <?php if (!empty($share['copied_at'])) : ?>
                                <span class="gy-flag gy-flag--ok"><?= icon('check') ?> ya copiada</span>
                            <?php endif; ?>
                        </span>
                        <div class="gy-libcard__actions">
                            <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/copiar')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--primary btn--sm"><?= icon('copy') ?> Copiar a las mías</button>
                            </form>
                            <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                                  data-confirm="Se quitará de tu lista. Si quieres volver a verla, tendrá que compartírtela otra vez. ¿Continuar?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--sm gy-btn-danger-text"><?= icon('x') ?> Quitar</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="gy-sec" aria-labelledby="gy-sent">
        <h2 class="gy-sec__title" id="gy-sent">Has compartido</h2>

        <?php if ($sent === []) : ?>
            <p class="gy-empty">Todavía no has compartido ninguna. Abre una rutina tuya y, en su menú, elige «Compartir con un amigo».</p>
        <?php else : ?>
            <div class="gy-list">
                <?php foreach ($sent as $share) : ?>
                    <div class="gy-row">
                        <a class="gy-row__main gy-row__link" href="<?= e(url('/gym/rutinas/' . $share['routine_id'])) ?>">
                            <span class="gy-row__t"><?= e($share['name']) ?></span>
                            <span class="gy-row__s">
                                Con <?= e($share['friend_name']) ?> · <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                                <?php if (!empty($share['copied_at'])) : ?> · ya la ha copiado<?php endif; ?>
                            </span>
                        </a>
                        <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                              data-confirm="Dejará de verla. La copia que ya hubiera hecho sigue siendo suya. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm gy-btn-danger-text">Dejar de compartir</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
