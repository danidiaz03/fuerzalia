<?php
/**
 * Grupos: los tuyos, crear uno y unirse con un enlace.
 *
 * @var array<int, array<string, mixed>> $groups
 * @var array<string, string> $visibilities
 */

$iniciales = static function (string $name): string {
    $palabras = array_values(array_filter(preg_split('/\s+/u', trim($name)) ?: [], static fn (string $w): bool => mb_strlen($w) > 2));
    $palabras = $palabras === [] ? [trim($name)] : $palabras;

    return mb_strtoupper(mb_substr($palabras[0], 0, 1) . (isset($palabras[1]) ? mb_substr($palabras[1], 0, 1) : ''));
};

$abrirCrear = has_error('name');
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/', 'Inicio') ?>
            <h1 class="page-title">Grupos</h1>
        </div>
    </div>

    <div class="soc-two">
        <a class="btn btn--primary soc-btn-md" href="#crear-grupo" data-soc-open="crear-grupo">Crear un grupo</a>
        <a class="btn btn--secondary soc-btn-md" href="#unirme" data-soc-open="unirme">Unirme con enlace</a>
    </div>

    <details class="soc-fold soc-fold--hidden" id="unirme">
        <summary><?= icon('link') ?> Unirme con un enlace<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
        <form method="get" action="<?= e(url('/grupos/unirse')) ?>" class="soc-form">
            <div class="field">
                <label for="enlace">Pega el enlace que te han pasado</label>
                <div class="soc-inline">
                    <input type="text" id="enlace" name="enlace" required autocomplete="off" inputmode="url"
                           enterkeyhint="go" placeholder="…/grupos/unirse/…">
                    <button type="submit" class="btn btn--secondary">Entrar</button>
                </div>
            </div>
        </form>
    </details>

    <details class="soc-fold soc-fold--hidden" id="crear-grupo" <?= $abrirCrear ? 'open' : '' ?>>
        <summary><?= icon('plus') ?> Crear un grupo<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
        <form method="post" action="<?= e(url('/grupos')) ?>" class="soc-form" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="80" required enterkeyhint="next"
                       placeholder="Los del gym de las 7"
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="description">De qué va (opcional)</label>
                <textarea id="description" name="description" rows="2" maxlength="300"
                          placeholder="Los que coincidimos a primera hora. Sin postureo."><?= e(old('description')) ?></textarea>
            </div>

            <fieldset class="soc-fieldset">
                <legend class="field__label">Quién puede entrar</legend>
                <?php foreach ($visibilities as $valor => $texto) : ?>
                    <label class="radio-card soc-radio">
                        <input type="radio" name="visibility" value="<?= e($valor) ?>"
                            <?= old('visibility', 'link') === $valor ? 'checked' : '' ?>>
                        <span><?= e($texto) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <button type="submit" class="btn btn--primary btn--block"><?= icon('plus') ?> Crear el grupo</button>
        </form>
    </details>

    <?php if ($groups === []) : ?>
        <div class="soc-tint soc-empty">
            <span class="soc-empty__icon"><?= icon('groups') ?></span>
            <strong>Todavía no estás en ningún grupo</strong>
            <span class="soc-muted">Crea uno para los tuyos o pídele el enlace a quien lleve el grupo.</span>
        </div>
    <?php else : ?>
        <?php foreach ($groups as $group) : ?>
            <a class="soc-row soc-group-card soc-row--link" href="<?= e(url('/grupos/' . $group['slug'])) ?>">
                <span class="soc-group-icon" aria-hidden="true"><?= e($iniciales((string) $group['name'])) ?></span>
                <span class="soc-row__main">
                    <span class="soc-row__title soc-row__title--lg"><?= e($group['name']) ?></span>
                    <span class="soc-row__sub">
                        <?= e(plural((int) $group['members_count'], 'persona', 'personas')) ?> ·
                        <?= e(plural((int) $group['posts_count'], 'publicación', 'publicaciones')) ?>
                        <?= (string) $group['my_role'] !== 'member' ? ' · ' . e(GroupMember::ROLES[$group['my_role']] ?? '') : '' ?>
                    </span>
                    <?php if ($group['my_rank'] !== null) : ?>
                        <span class="soc-row__pos">Puesto <?= e((string) $group['my_rank']) ?> este mes</span>
                    <?php endif; ?>
                </span>
                <?= icon('chevron-right', 'soc-chev') ?>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>

    <p class="soc-note">Los grupos son privados: solo entra quien tiene el enlace.</p>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
