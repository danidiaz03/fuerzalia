<?php
/**
 * Retos con amigos: invitaciones, crear uno nuevo, activos (con ranking)
 * y terminados (con ganador).
 *
 * @var array<int, array<string, mixed>> $friends
 * @var array<int, array<string, mixed>> $invited
 * @var array<int, array<string, mixed>> $active
 * @var array<int, array<string, mixed>> $finished
 * @var array<int, array<string, mixed>> $templates
 * @var array<string, string> $kinds
 * @var array<string, string> $units
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Retos</h1>
        <p class="page-lead">Ponte una meta con tus amigos y comparad el progreso real: entrenos, series, volumen, comidas, pesajes o racha.</p>
    </div>
</div>

<!-- Invitaciones -->
<?php if ($invited !== []) : ?>
    <section class="card">
        <h2 class="card__title">
            Invitaciones
            <span class="tag tag--success"><?= e((string) count($invited)) ?></span>
        </h2>

        <ul class="list">
            <?php foreach ($invited as $challenge) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($challenge['title']) ?></span>
                        <p class="list__meta">
                            <?= e($challenge['owner_name'] ?? '') ?> te invita ·
                            <?= e($kinds[$challenge['kind']] ?? $challenge['kind']) ?>: <?= e((string) $challenge['goal']) ?> <?= e($units[$challenge['kind']] ?? '') ?> ·
                            del <?= e(format_date($challenge['starts_on'])) ?> al <?= e(format_date($challenge['ends_on'])) ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/aceptar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--sm"><?= icon('check') ?> Aceptar</button>
                        </form>

                        <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/rechazar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger">Rechazar</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Crear un reto -->
<section class="card">
    <h2 class="card__title"><?= icon('trophy') ?> Crear un reto</h2>

    <form method="post" action="<?= e(url('/retos')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Plantilla rápida</legend>
            <div class="radio-group">
                <?php foreach ($templates as $template) : ?>
                    <label class="radio-card">
                        <input type="radio" name="template" value="<?= e($template['key']) ?>"
                               <?= old('template') === $template['key'] ? 'checked' : '' ?>>
                        <span>
                            <?= e($template['title']) ?>
                            <span class="radio-card__meta"><?= e((string) $template['days']) ?> días · meta: <?= e((string) $template['goal']) ?> <?= e($units[$template['kind']]) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
                <label class="radio-card">
                    <input type="radio" name="template" value="custom"
                           <?= old('template', 'custom') === 'custom' ? 'checked' : '' ?>>
                    <span>
                        Personalizado
                        <span class="radio-card__meta">Elige tú el tipo de meta, el número y las fechas</span>
                    </span>
                </label>
            </div>
        </fieldset>

        <h3 class="card__subtitle">Si eliges «Personalizado»</h3>

        <div class="field">
            <label for="title">Nombre del reto</label>
            <input type="text" id="title" name="title" maxlength="150"
                   value="<?= e(old('title')) ?>" placeholder="Ej. Volumen de marzo"
                   class="<?= has_error('title') ? 'has-error' : '' ?>">
            <?php if (has_error('title')) : ?><p class="field__error"><?= e(error_for('title')) ?></p><?php endif; ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="kind">Qué se mide</label>
                <select id="kind" name="kind" class="<?= has_error('kind') ? 'has-error' : '' ?>">
                    <?php foreach ($kinds as $value => $label) : ?>
                        <option value="<?= e($value) ?>" <?= old('kind') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('kind')) : ?><p class="field__error"><?= e(error_for('kind')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="goal">Meta a alcanzar</label>
                <input type="number" id="goal" name="goal" min="1" max="1000000" step="1"
                       value="<?= e(old('goal')) ?>"
                       class="<?= has_error('goal') ? 'has-error' : '' ?>">
                <?php if (has_error('goal')) : ?><p class="field__error"><?= e(error_for('goal')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="starts_on">Empieza</label>
                <input type="date" id="starts_on" name="starts_on" value="<?= e(old('starts_on', today())) ?>"
                       class="<?= has_error('starts_on') ? 'has-error' : '' ?>">
                <?php if (has_error('starts_on')) : ?><p class="field__error"><?= e(error_for('starts_on')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="ends_on">Termina</label>
                <input type="date" id="ends_on" name="ends_on" value="<?= e(old('ends_on')) ?>"
                       class="<?= has_error('ends_on') ? 'has-error' : '' ?>">
                <?php if (has_error('ends_on')) : ?><p class="field__error"><?= e(error_for('ends_on')) ?></p><?php endif; ?>
            </div>
        </div>

        <fieldset class="field">
            <legend>Invita a amigos</legend>
            <?php if ($friends === []) : ?>
                <p class="field__hint">
                    Todavía no tienes amigos que invitar. <a href="<?= e(url('/amigos')) ?>">Añade alguno primero</a>.
                </p>
            <?php else : ?>
                <?php foreach ($friends as $friend) : ?>
                    <label class="switch">
                        <input type="checkbox" name="friends[]" value="<?= e((string) $friend['id']) ?>">
                        <span><?= e($friend['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </fieldset>

        <button type="submit" class="btn btn--primary"><?= icon('trophy') ?> Crear reto</button>
    </form>
</section>

<!-- Retos activos -->
<section class="card">
    <h2 class="card__title">Retos activos</h2>

    <?php if ($active === []) : ?>
        <p class="empty-state">Todavía no tienes ningún reto en marcha. Crea uno arriba.</p>
    <?php else : ?>
        <?php foreach ($active as $challenge) : ?>
            <?php $unit = $units[$challenge['kind']] ?? ''; ?>
            <div class="challenge-block">
                <div class="challenge-block__head">
                    <div>
                        <span class="list__title"><?= e($challenge['title']) ?></span>
                        <p class="list__meta">
                            <?= e($kinds[$challenge['kind']] ?? $challenge['kind']) ?>: meta <?= e((string) $challenge['goal']) ?> <?= e($unit) ?>
                            · <?= e(plural((int) $challenge['days_left'], 'día', 'días')) ?> restantes
                        </p>
                    </div>
                    <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/abandonar')) ?>" class="inline-form"
                          data-confirm="¿Abandonar este reto? Dejarás de aparecer en su ranking.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-link btn-link--danger">Abandonar</button>
                    </form>
                </div>

                <ol class="challenge-ranking">
                    <?php foreach ($challenge['ranking'] as $row) : ?>
                        <li class="challenge-ranking__row <?= $row['user_id'] === (int) ($user['id'] ?? 0) ? 'is-me' : '' ?>">
                            <span class="challenge-ranking__pos">#<?= e((string) $row['rank']) ?></span>
                            <span class="challenge-ranking__name"><?= e($row['name']) ?></span>
                            <div class="bar" role="img"
                                 aria-label="<?= e($row['name']) ?>: <?= e(format_number($row['value'], 0)) ?> de <?= e((string) $challenge['goal']) ?> <?= e($unit) ?>">
                                <span class="bar__fill bar__fill--reto" style="width: <?= e((string) $row['percent']) ?>%"></span>
                            </div>
                            <span class="challenge-ranking__value"><?= e(format_number($row['value'], 0)) ?> <?= e($unit) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- Retos terminados -->
<?php if ($finished !== []) : ?>
    <section class="card">
        <h2 class="card__title">Retos terminados</h2>

        <?php foreach ($finished as $challenge) : ?>
            <div class="challenge-block">
                <div class="challenge-block__head">
                    <div>
                        <span class="list__title"><?= e($challenge['title']) ?></span>
                        <p class="list__meta">
                            Terminó el <?= e(format_date($challenge['ends_on'])) ?>
                            <?php if ($challenge['winner'] !== null) : ?>
                                · <?= icon('trophy') ?> Ganó <strong><?= e($challenge['winner']['name']) ?></strong>
                            <?php else : ?>
                                · Nadie llegó a registrar nada
                            <?php endif; ?>
                        </p>
                    </div>
                    <form method="post" action="<?= e(url('/retos/' . $challenge['id'] . '/abandonar')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-link">Quitar de mi lista</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
