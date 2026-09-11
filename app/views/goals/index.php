<?php
/**
 * /metas - Lista de metas activas y asistente para crear una nueva.
 *
 * @var array<int, array{goal: array<string, mixed>, progress: array<string, mixed>}> $active
 * @var array<int, array<string, mixed>> $finished
 * @var array<string, array{label:string, unit:string, icon:string}> $kinds
 * @var array<string, array<int, array<string, mixed>>> $exerciseGroups
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Tus metas</h1>
        <p class="page-lead">Pon un número y una fecha. Te decimos cómo vas y, si hace falta, cuánto te vas a desviar.</p>
    </div>
</div>

<?php if ($active === []) : ?>
    <p class="empty-state">Todavía no tienes ninguna meta activa. Crea la primera abajo.</p>
<?php else : ?>
    <div class="goal-list">
        <?php foreach ($active as $row) :
            $goal = $row['goal'];
            $progress = $row['progress'];
        ?>
            <section class="card card--compact goal-card goal-card--<?= e($progress['semaphore']) ?>">
                <div class="card__header">
                    <h2 class="card__title"><?= icon(GoalService::kindIcon($goal['kind'])) ?> <?= e(GoalService::goalTitle($goal)) ?></h2>
                    <a class="btn btn--ghost btn--sm" href="<?= e(url('/metas/' . $goal['id'])) ?>">Ver</a>
                </div>

                <?php if ($progress['current'] !== null) : ?>
                    <p class="card__note" style="margin:0 0 .5rem;">
                        Ahora: <strong><?= e(format_number($progress['current'], 1)) ?> <?= e($goal['unit']) ?></strong>
                        · Objetivo: <strong><?= e(format_number((float) $goal['target_value'], 1)) ?> <?= e($goal['unit']) ?></strong>
                        <?php if (!empty($goal['target_date'])) : ?>
                            · para el <?= e(format_date($goal['target_date'])) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <?php if ($progress['percent'] !== null) : ?>
                    <div class="goal-progress-bar" role="img" aria-label="Progreso: <?= e((string) round($progress['percent'])) ?>%">
                        <span class="goal-progress-bar__fill" style="--pct: <?= e((string) min(100, max(0, round($progress['percent'], 1)))) ?>"></span>
                    </div>
                <?php endif; ?>

                <?php if ($progress['projection'] !== null && $goal['target_date'] !== null) : ?>
                    <?php $diff = GoalService::diffDays($goal, $progress['projection']); ?>
                    <p class="card__note">
                        A este ritmo llegas el <?= e(format_date($progress['projection']['date'])) ?>
                        <?php if ($diff !== null && $diff > 0) : ?>
                            · <?= e(plural($diff, 'día tarde', 'días tarde', 0)) ?>
                        <?php elseif ($diff !== null && $diff < 0) : ?>
                            · <?= e(plural(abs($diff), 'día antes de tiempo', 'días antes de tiempo', 0)) ?>
                        <?php else : ?>
                            · justo a tiempo
                        <?php endif; ?>
                    </p>
                <?php elseif ($progress['projection'] === null) : ?>
                    <p class="card__note">Todavía no hay datos suficientes para proyectar esta meta.</p>
                <?php endif; ?>

                <?php if ($progress['deviation'] !== null) : ?>
                    <div class="alert alert--warning">
                        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                        <span>Desviación del <?= e((string) $progress['deviation']['percent']) ?>%: <?= e($progress['deviation']['suggestion']) ?></span>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Asistente para crear una meta -->
<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Crear una meta</h2>
    <p class="card__note">
        Por ejemplo: «Pesar 78 kg el 1 de diciembre», «100 kg en press banca»,
        «4 entrenos por semana durante 8 semanas» o «Cintura 85 cm».
    </p>

    <form method="post" action="<?= e(url('/metas')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>1. ¿Qué quieres conseguir?</legend>
            <div class="radio-group">
                <?php foreach ($kinds as $key => $meta) : ?>
                    <label class="radio-card">
                        <input type="radio" name="kind" value="<?= e($key) ?>"
                               <?= old('kind', 'weight') === $key ? 'checked' : '' ?>>
                        <span>
                            <?= icon($meta['icon']) ?> <?= e($meta['label']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('kind')) : ?><p class="field__error"><?= e(error_for('kind')) ?></p><?php endif; ?>
        </fieldset>

        <h3 class="card__subtitle">2. El ejercicio (solo si elegiste peso o 1RM en un ejercicio)</h3>
        <div class="field">
            <label for="exercise_id">Ejercicio</label>
            <select id="exercise_id" name="exercise_id">
                <option value="">— Elige un ejercicio —</option>
                <?php foreach ($exerciseGroups as $group => $exercises) : ?>
                    <optgroup label="<?= e(Exercise::groupLabel($group)) ?>">
                        <?php foreach ($exercises as $exercise) : ?>
                            <option value="<?= e((string) $exercise['id']) ?>" <?= old('exercise_id') == $exercise['id'] ? 'selected' : '' ?>>
                                <?= e($exercise['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <?php if (has_error('exercise_id')) : ?><p class="field__error"><?= e(error_for('exercise_id')) ?></p><?php endif; ?>
        </div>

        <h3 class="card__subtitle">3. El nombre (solo si elegiste «Un número personalizado»)</h3>
        <div class="field">
            <label for="label">Nombre de tu meta</label>
            <input type="text" id="label" name="label" maxlength="150" placeholder="Ej. Vueltas al parque"
                   value="<?= e(old('label')) ?>">
            <?php if (has_error('label')) : ?><p class="field__error"><?= e(error_for('label')) ?></p><?php endif; ?>
        </div>

        <h3 class="card__subtitle">4. El número y la fecha</h3>
        <div class="field-row">
            <div class="field">
                <label for="target_value">Valor objetivo</label>
                <input type="number" id="target_value" name="target_value" min="0.1" max="1000000" step="0.1"
                       value="<?= e(old('target_value')) ?>"
                       class="<?= has_error('target_value') ? 'has-error' : '' ?>">
                <p class="field__hint">Kg, cm, entrenos por semana o días de racha, según lo que elegiste arriba.</p>
                <?php if (has_error('target_value')) : ?><p class="field__error"><?= e(error_for('target_value')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="unit">Unidad</label>
                <input type="text" id="unit" name="unit" maxlength="20" placeholder="kg, cm, veces..."
                       value="<?= e(old('unit')) ?>">
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="target_date">Fecha objetivo</label>
                <input type="date" id="target_date" name="target_date" value="<?= e(old('target_date')) ?>">
                <p class="field__hint">Déjalo en blanco si prefieres poner «semanas» al lado.</p>
            </div>
            <div class="field">
                <label for="weeks">... o dentro de N semanas</label>
                <input type="number" id="weeks" name="weeks" min="1" max="104" step="1"
                       value="<?= e(old('weeks')) ?>" placeholder="Ej. 8">
            </div>
        </div>

        <div class="field">
            <label for="start_value">Valor de partida (opcional)</label>
            <input type="number" id="start_value" name="start_value" step="0.1"
                   value="<?= e(old('start_value')) ?>">
            <p class="field__hint">Solo hace falta si es un número personalizado: para lo demás lo calculamos solos con tus datos.</p>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('target') ?> Crear meta</button>
    </form>
</section>

<?php if ($finished !== []) : ?>
    <section class="card">
        <h2 class="card__title">Metas anteriores</h2>
        <ul class="list list--compact">
            <?php foreach ($finished as $goal) : ?>
                <li class="list__item">
                    <span>
                        <?= icon(GoalService::kindIcon($goal['kind'])) ?> <?= e(GoalService::goalTitle($goal)) ?>
                    </span>
                    <span class="list__meta">
                        <?php if ($goal['status'] === 'achieved') : ?>
                            <span class="tag tag--success">Cumplida</span> el <?= e(format_date($goal['achieved_at'] ?? $goal['target_date'])) ?>
                        <?php elseif ($goal['status'] === 'missed') : ?>
                            <span class="tag tag--warning">No cumplida</span>
                        <?php else : ?>
                            <span class="tag tag--muted">Abandonada</span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
