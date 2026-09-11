<?php
/**
 * Grupos: los tuyos y el formulario para crear uno.
 *
 * @var array<int, array<string, mixed>> $groups
 * @var array<string, string> $visibilities
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Grupos</h1>
        <p class="page-lead">
            Un sitio privado para los tuyos: un tablón donde contar el entreno del día, retos
            compartidos y un ranking solo vuestro. Nadie ve un grupo sin estar dentro.
        </p>
    </div>
</div>

<section class="card">
    <h2 class="card__title"><?= icon('friends') ?> Tus grupos</h2>

    <?php if ($groups === []) : ?>
        <p class="empty-state">
            Todavía no estás en ninguno. Crea uno aquí abajo o pídele el enlace de invitación a quien
            lleve el grupo.
        </p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($groups as $group) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($group['name']) ?></span>
                        <p class="list__meta">
                            <?= e(plural((int) $group['members_count'], 'persona', 'personas')) ?> ·
                            <?= e(plural((int) $group['posts_count'], 'publicación', 'publicaciones')) ?>
                            <?php if ((string) $group['my_role'] !== 'member') : ?>
                                · <span class="tag tag--info"><?= e(GroupMember::ROLES[$group['my_role']] ?? '') ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="list__actions">
                        <a class="btn btn--secondary btn--sm" href="<?= e(url('/grupos/' . $group['slug'])) ?>">
                            <?= icon('arrow-right') ?> Entrar
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Crear un grupo</h2>

    <form method="post" action="<?= e(url('/grupos')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" maxlength="80" required
                   placeholder="Los del gym de las 7"
                   value="<?= e(old('name')) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="description">De qué va (opcional)</label>
            <textarea id="description" name="description" rows="2" maxlength="300"
                      placeholder="Los que coincidimos a primera hora. Sin postureo."><?= e(old('description')) ?></textarea>
        </div>

        <fieldset class="field">
            <legend>Quién puede entrar</legend>
            <div class="radio-group">
                <?php foreach ($visibilities as $valor => $texto) : ?>
                    <label class="radio-card">
                        <input type="radio" name="visibility" value="<?= e($valor) ?>"
                            <?= old('visibility', 'link') === $valor ? 'checked' : '' ?>>
                        <span><?= e($texto) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <button type="submit" class="btn btn--primary"><?= icon('plus') ?> Crear el grupo</button>
    </form>
</section>
