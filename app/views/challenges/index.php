<?php
/**
 * Retos con amigos: los que están en marcha (con su clasificación), los
 * que te proponen, crear uno y los terminados (con ganador).
 *
 * @var array<int, array<string, mixed>> $friends
 * @var array<int, array<string, mixed>> $invited
 * @var array<int, array<string, mixed>> $active
 * @var array<int, array<string, mixed>> $finished
 * @var array<int, array<string, mixed>> $templates
 * @var array<string, string> $kinds
 * @var array<string, string> $units
 */

$meId      = (int) ($user['id'] ?? 0);
$abrirForm = has_error('title') || has_error('kind') || has_error('goal') || has_error('starts_on') || has_error('ends_on');
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/', 'Inicio') ?>
            <h1 class="page-title">Retos</h1>
            <a class="btn btn--primary btn--sm soc-head-btn" href="#crear-reto" data-soc-open="crear-reto"><?= icon('plus') ?> Crear reto</a>
        </div>
    </div>

    <?php foreach ($active as $challenge) : ?>
        <?php
        $unit = $units[$challenge['kind']] ?? '';
        $mio  = null;
        foreach ($challenge['ranking'] as $row) {
            if ((int) $row['user_id'] === $meId) { $mio = $row; }
        }
        $total = count($challenge['ranking']);
        ?>
        <section class="soc-tint soc-challenge" aria-label="Reto: <?= e($challenge['title']) ?>">
            <span class="soc-eyebrow">En curso · <?= (int) $challenge['days_left'] === 0 ? 'último día' : 'quedan ' . e(plural((int) $challenge['days_left'], 'día', 'días')) ?></span>
            <h2 class="soc-challenge__title"><?= e($challenge['title']) ?></h2>
            <?php if ($mio !== null) : ?>
                <div class="soc-challenge__count">
                    <strong><?= e(format_number($mio['value'], 0)) ?></strong>
                    <span class="soc-muted">de <?= e(format_number((float) $challenge['goal'], 0)) ?> <?= e($unit) ?></span>
                </div>
                <span class="soc-progress" role="img"
                      aria-label="<?= e(format_number($mio['value'], 0)) ?> de <?= e((string) $challenge['goal']) ?> <?= e($unit) ?>">
                    <span style="width: <?= e((string) max(3, min(100, (int) $mio['percent']))) ?>%"></span>
                </span>
                <?php if ($total > 1) : ?>
                    <span class="soc-muted">Vas en el puesto <?= e((string) $mio['rank']) ?> de <?= e((string) $total) ?></span>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($total > 1) : ?>
                <ol class="soc-rank" role="list">
                    <?php foreach ($challenge['ranking'] as $row) : ?>
                        <li class="soc-rank__row<?= (int) $row['user_id'] === $meId ? ' is-me' : '' ?>">
                            <span class="soc-rank__pos"><?= e((string) $row['rank']) ?></span>
                            <span class="soc-rank__name"><?= (int) $row['user_id'] === $meId ? 'Tú' : e($row['name']) ?></span>
                            <span class="soc-rank__val"><?= e(format_number($row['value'], 0)) ?> <?= e($unit) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <div class="soc-challenge__foot">
                <span class="soc-muted"><?= e($kinds[$challenge['kind']] ?? $challenge['kind']) ?></span>
                <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/abandonar')) ?>"
                      data-confirm="¿Abandonar este reto? Dejarás de aparecer en su clasificación.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn soc-plain soc-plain--danger btn--sm">Abandonar</button>
                </form>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($active === [] && $invited === []) : ?>
        <div class="soc-tint soc-empty">
            <span class="soc-empty__icon"><?= icon('trophy') ?></span>
            <strong>No tienes ningún reto en marcha</strong>
            <span class="soc-muted">Ponte una meta con tus amigos y comparad el progreso real: entrenos, series, volumen, comidas, pesajes o racha.</span>
        </div>
    <?php endif; ?>

    <?php if ($invited !== []) : ?>
        <section class="soc-section" aria-labelledby="h-apuntarte">
            <h2 class="soc-h2" id="h-apuntarte">Para apuntarte</h2>
            <?php foreach ($invited as $challenge) : ?>
                <div class="soc-row soc-row--card">
                    <span class="soc-row__main">
                        <span class="soc-row__title"><?= e($challenge['title']) ?></span>
                        <span class="soc-row__sub">
                            <?= e($challenge['owner_name'] ?? '') ?> te invita ·
                            <?= e((string) $challenge['goal']) ?> <?= e($units[$challenge['kind']] ?? '') ?> ·
                            del <?= e(format_date($challenge['starts_on'])) ?> al <?= e(format_date($challenge['ends_on'])) ?>
                        </span>
                    </span>
                    <span class="soc-row__actions">
                        <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/rechazar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn soc-icon-btn" aria-label="Rechazar el reto <?= e($challenge['title']) ?>"><?= icon('x') ?></button>
                        </form>
                        <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/aceptar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--secondary btn--sm">Apuntarme</button>
                        </form>
                    </span>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <details class="soc-fold" id="crear-reto" <?= $abrirForm ? 'open' : '' ?>>
        <summary><?= icon('plus') ?> Crear un reto<?= icon('chevron-down', 'soc-fold__chev') ?></summary>

        <form method="post" action="<?= e(url('/retos')) ?>" class="soc-form" novalidate>
            <?= csrf_field() ?>

            <fieldset class="soc-fieldset">
                <legend class="field__label">Empieza con uno hecho</legend>
                <?php foreach ($templates as $template) : ?>
                    <label class="radio-card soc-radio">
                        <input type="radio" name="template" value="<?= e($template['key']) ?>"
                               <?= old('template') === $template['key'] ? 'checked' : '' ?>>
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e($template['title']) ?></span>
                            <span class="soc-row__sub"><?= e((string) $template['days']) ?> días · meta: <?= e((string) $template['goal']) ?> <?= e($units[$template['kind']]) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
                <label class="radio-card soc-radio">
                    <input type="radio" name="template" value="custom" <?= old('template', 'custom') === 'custom' ? 'checked' : '' ?>>
                    <span class="soc-row__main">
                        <span class="soc-row__title">A mi manera</span>
                        <span class="soc-row__sub">Elige tú qué se mide, la meta y las fechas aquí abajo</span>
                    </span>
                </label>
            </fieldset>

            <div class="field">
                <label for="title">Nombre del reto</label>
                <input type="text" id="title" name="title" maxlength="150"
                       value="<?= e(old('title')) ?>" placeholder="Volumen de marzo"
                       class="<?= has_error('title') ? 'has-error' : '' ?>">
                <?php if (has_error('title')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('title')) ?></p><?php endif; ?>
            </div>

            <div class="soc-two soc-two--fields">
                <div class="field">
                    <label for="kind">Qué se mide</label>
                    <select id="kind" name="kind" class="<?= has_error('kind') ? 'has-error' : '' ?>">
                        <?php foreach ($kinds as $value => $label) : ?>
                            <option value="<?= e($value) ?>" <?= old('kind') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (has_error('kind')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('kind')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="goal">Meta</label>
                    <input type="number" id="goal" name="goal" min="1" max="1000000" step="1" inputmode="numeric"
                           value="<?= e(old('goal')) ?>" class="<?= has_error('goal') ? 'has-error' : '' ?>">
                    <?php if (has_error('goal')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('goal')) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="soc-two soc-two--fields">
                <div class="field">
                    <label for="starts_on">Empieza</label>
                    <input type="date" id="starts_on" name="starts_on" value="<?= e(old('starts_on', today())) ?>"
                           class="<?= has_error('starts_on') ? 'has-error' : '' ?>">
                    <?php if (has_error('starts_on')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('starts_on')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="ends_on">Termina</label>
                    <input type="date" id="ends_on" name="ends_on" value="<?= e(old('ends_on')) ?>"
                           class="<?= has_error('ends_on') ? 'has-error' : '' ?>">
                    <?php if (has_error('ends_on')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('ends_on')) ?></p><?php endif; ?>
                </div>
            </div>

            <fieldset class="soc-fieldset">
                <legend class="field__label">Invita a amigos</legend>
                <?php if ($friends === []) : ?>
                    <p class="field__hint">Todavía no tienes amigos que invitar. <a href="<?= e(url('/amigos')) ?>">Añade alguno primero</a>.</p>
                <?php else : ?>
                    <div class="soc-chips">
                        <?php foreach ($friends as $friend) : ?>
                            <label class="soc-chip">
                                <input type="checkbox" name="friends[]" value="<?= e((string) $friend['id']) ?>">
                                <span><?= icon('check') ?><?= e($friend['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </fieldset>

            <button type="submit" class="btn btn--primary btn--block"><?= icon('trophy') ?> Crear reto</button>
        </form>
    </details>

    <?php if ($finished !== []) : ?>
        <details class="soc-fold">
            <summary><?= icon('medal') ?> <?= e(plural(count($finished), 'reto terminado', 'retos terminados')) ?><?= icon('chevron-down', 'soc-fold__chev') ?></summary>
            <ul class="soc-list soc-list--onbg">
                <?php foreach ($finished as $challenge) : ?>
                    <li class="soc-row">
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e($challenge['title']) ?></span>
                            <span class="soc-row__sub">
                                Terminó el <?= e(format_date($challenge['ends_on'])) ?> ·
                                <?= $challenge['winner'] !== null
                                    ? 'ganó ' . e((int) $challenge['winner']['user_id'] === $meId ? 'tú' : $challenge['winner']['name'])
                                    : 'nadie registró nada' ?>
                            </span>
                        </span>
                        <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/abandonar')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn soc-icon-btn" aria-label="Quitar «<?= e($challenge['title']) ?>» de mi lista"><?= icon('x') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
