<?php
/**
 * Programas del entrenador: la lista y el alta.
 *
 * @var array<int, array<string, mixed>> $programs
 * @var int $minWeeks
 * @var int $maxWeeks
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/entrenador', 'Clientes') ?>
        <h1 class="page-title">Programas</h1>
        <p class="page-lead">
            Un bloque de <?= e((string) $minWeeks) ?> a <?= e((string) $maxWeeks) ?> semanas con la rutina
            que toca cada semana. Se lo asignas a un cliente de golpe y cada lunes le llega la semana
            siguiente sin que tengas que acordarte.
        </p>
    </div>
</div>

<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Programa nuevo</h2>

    <form method="post" action="<?= e(url('/entrenador/programas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="120" required
                       placeholder="Ej. Fuerza invierno · 8 semanas"
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="weeks">Semanas</label>
                <input type="number" id="weeks" name="weeks" min="<?= e((string) $minWeeks) ?>"
                       max="<?= e((string) $maxWeeks) ?>" step="1" value="<?= e(old('weeks', '8')) ?>">
            </div>
        </div>

        <div class="field">
            <label for="description">Para quién es (opcional)</label>
            <textarea id="description" name="description" rows="2" maxlength="2000"
                      placeholder="Gente que ya lleva un año entrenando y puede venir 4 días."><?= e(old('description')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('plus') ?> Crear programa</button>
    </form>
</section>

<section class="card">
    <h2 class="card__title"><?= icon('calendar') ?> Tus programas</h2>

    <?php if ($programs === []) : ?>
        <p class="empty-state">Todavía no tienes ninguno. Crea el primero aquí arriba.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($programs as $program) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($program['name']) ?></span>
                        <p class="list__meta">
                            <?= e(plural((int) $program['weeks'], 'semana', 'semanas')) ?> ·
                            <?= e((string) $program['weeks_ready']) ?> con rutina puesta
                            <?php if ((int) $program['active_assignments'] > 0) : ?>
                                · <span class="tag tag--info"><?= e(plural((int) $program['active_assignments'], 'cliente siguiéndolo', 'clientes siguiéndolo')) ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="list__actions">
                        <a class="btn btn--secondary btn--sm"
                           href="<?= e(url('/entrenador/programas/' . $program['id'])) ?>">
                            <?= icon('edit') ?> Editar
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
