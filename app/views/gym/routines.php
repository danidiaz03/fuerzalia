<?php
/**
 * Listado de rutinas.
 *
 * @var array<int, array<string, mixed>> $routines
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Mis rutinas</h1>
        <p class="page-lead">Una rutina agrupa tus entrenos por días («Día A · Empuje», «Lunes · Pierna»). Al empezar un entreno eliges el día que toca.</p>
    </div>
</div>

<section class="card card--compact">
    <div class="card__header">
        <h2 class="card__title">¿No sabes por dónde empezar?</h2>
    </div>
    <p class="card__note">
        Copia una de la biblioteca (las plantillas de Fuerzalia y las que publica la gente)
        o deja que la IA te monte una a partir de tu perfil, los días que puedas entrenar
        y el material que tengas. Luego la editas como cualquier otra.
    </p>
    <div class="actions-row">
        <a class="btn btn--secondary" href="<?= e(url('/gym/biblioteca')) ?>">
            <?= icon('book') ?> Biblioteca
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas/ia')) ?>">
            <?= icon('target') ?> Generar con IA
        </a>
    </div>
</section>

<section class="card">
    <h2 class="card__title">Nueva rutina</h2>

    <form method="post" action="<?= e(url('/gym/rutinas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" maxlength="120" required
                   placeholder="Full body 3 días, Push Pull Legs…"
                   value="<?= e(old('name')) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="description">Descripción (opcional)</label>
            <textarea id="description" name="description" rows="2" maxlength="1000"><?= e(old('description')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('plus') ?> Crear rutina</button>
    </form>
</section>

<section class="card">
    <h2 class="card__title">Rutinas guardadas</h2>

    <?php if ($routines === []) : ?>
        <div class="empty-state">
            <p>Todavía no tienes ninguna rutina. Crea una arriba o copia una ya hecha.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Ver la biblioteca</a>
        </div>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($routines as $routine) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>">
                            <?= e($routine['name']) ?>
                        </a>
                        <?php if ((int) $routine['is_active'] !== 1) : ?>
                            <span class="tag tag--muted">inactiva</span>
                        <?php endif; ?>
                        <?php if (!empty($routine['published_at'])) : ?>
                            <span class="tag tag--success">en la biblioteca</span>
                        <?php endif; ?>

                        <p class="list__meta">
                            <?= e((string) $routine['days_count']) ?> día<?= (int) $routine['days_count'] === 1 ? '' : 's' ?>
                            <?php if (!empty($routine['description'])) : ?>
                                · <?= e(mb_substr((string) $routine['description'], 0, 90)) ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>"><?= icon('edit') ?> Editar</a>

                        <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/duplicar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('copy') ?> Duplicar</button>
                        </form>

                        <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'] . '/borrar')) ?>"
                              class="inline-form"
                              data-confirm="Se borrará la rutina «<?= e($routine['name']) ?>» con sus días y ejercicios. Tus entrenos ya registrados se conservan. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('trash') ?> Borrar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
