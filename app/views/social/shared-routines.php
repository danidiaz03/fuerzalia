<?php
/**
 * Rutinas compartidas: las que te han pasado y las que has pasado tú.
 *
 * @var array<int, array<string, mixed>> $received
 * @var array<int, array<string, mixed>> $sent
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/amigos', 'Amigos') ?>
        <h1 class="page-title">Rutinas compartidas</h1>
        <p class="page-lead">Compartir da acceso de lectura: la rutina sigue siendo de quien la hizo. Si te interesa, cópiala y tendrás la tuya para cambiarla a tu gusto.</p>
    </div>
</div>

<!-- Recibidas -->
<section class="card">
    <h2 class="card__title">Te han compartido</h2>

    <?php if ($received === []) : ?>
        <div class="empty-state">
            <p>Nadie te ha compartido ninguna rutina todavía. Mientras tanto, en la biblioteca hay rutinas listas para copiar.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Ver la biblioteca</a>
        </div>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($received as $share) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/rutinas-compartidas/' . $share['id'])) ?>">
                            <?= e($share['name']) ?>
                        </a>
                        <?php if (!empty($share['copied_at'])) : ?>
                            <span class="tag tag--muted">ya copiada</span>
                        <?php endif; ?>

                        <p class="list__meta">
                            De <?= e($share['owner_name']) ?>
                            · <?= e(plural((int) $share['days_count'], 'día', 'días')) ?>
                            · <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                        </p>

                        <?php if (!empty($share['message'])) : ?>
                            <p class="list__meta">«<?= e($share['message']) ?>»</p>
                        <?php endif; ?>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/rutinas-compartidas/' . $share['id'])) ?>">Ver</a>

                        <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/copiar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--sm">Copiar a las mías</button>
                        </form>

                        <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                              class="inline-form"
                              data-confirm="Se quitará de tu lista. Si quieres volver a verla, tendrá que compartírtela otra vez. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Quitar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Enviadas -->
<section class="card">
    <h2 class="card__title">Has compartido</h2>

    <?php if ($sent === []) : ?>
        <p class="empty-state">
            Todavía no has compartido ninguna rutina.
            Entra en <a href="<?= e(url('/gym/rutinas')) ?>">una rutina tuya</a> y compártela con un amigo.
        </p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($sent as $share) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/gym/rutinas/' . $share['routine_id'])) ?>">
                            <?= e($share['name']) ?>
                        </a>
                        <p class="list__meta">
                            Con <?= e($share['friend_name']) ?>
                            · <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                            <?php if (!empty($share['copied_at'])) : ?>
                                · ya la ha copiado
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                              class="inline-form"
                              data-confirm="Dejará de verla. La copia que ya hubiera hecho sigue siendo suya. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Dejar de compartir</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
