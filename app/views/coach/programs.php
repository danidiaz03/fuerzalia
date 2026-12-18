<?php
/**
 * Programas del entrenador: la lista y el alta de uno de varias semanas.
 * (Al primer cliente se le suele mandar desde su ficha, «Mandar su
 * programa», que monta uno solo para él.)
 *
 * @var array<int, array<string, mixed>> $programs
 * @var int $minWeeks
 * @var int $maxWeeks
 */
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/entrenador', 'Clientes') ?>
            <h1 class="page-title">Programas</h1>
        </div>
    </div>

    <p class="soc-lead">
        Bloques de <?= e((string) $minWeeks) ?> a <?= e((string) $maxWeeks) ?> semanas con la rutina de cada
        semana. Se asignan de golpe y cada lunes le llega a tu cliente la semana siguiente.
    </p>

    <?php if ($programs === []) : ?>
        <p class="soc-muted soc-pad">Todavía no tienes ninguno. Crea el primero aquí abajo o mándale uno a un cliente desde su ficha.</p>
    <?php else : ?>
        <ul class="soc-list">
            <?php foreach ($programs as $program) : ?>
                <li>
                    <a class="soc-row soc-row--link" href="<?= e(url('/entrenador/programas/' . $program['id'])) ?>">
                        <span class="soc-tile-icon"><?= icon('list') ?></span>
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e($program['name']) ?></span>
                            <span class="soc-row__sub">
                                <?= (int) ($program['open_ended'] ?? 0) === 1 ? 'Sin fin' : e(plural((int) $program['weeks'], 'semana', 'semanas')) ?> ·
                                <?= e((string) $program['weeks_ready']) ?> con rutina
                                <?php if ((int) $program['active_assignments'] > 0) : ?>
                                    · <?= e(plural((int) $program['active_assignments'], 'cliente lo sigue', 'clientes lo siguen')) ?>
                                <?php endif; ?>
                            </span>
                        </span>
                        <?= icon('chevron-right', 'soc-chev') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <section class="soc-card soc-block" aria-labelledby="nuevo-programa">
        <h2 class="soc-h2 soc-h2--flush" id="nuevo-programa">Programa nuevo</h2>

        <form method="post" action="<?= e(url('/entrenador/programas')) ?>" class="soc-form" novalidate>
            <?= csrf_field() ?>

            <div class="soc-two soc-two--fields soc-two--wide-first">
                <div class="field">
                    <label for="name">Nombre</label>
                    <input type="text" id="name" name="name" maxlength="120" required
                           placeholder="Fuerza invierno · 8 semanas"
                           value="<?= e(old('name')) ?>"
                           class="<?= has_error('name') ? 'has-error' : '' ?>">
                    <?php if (has_error('name')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="weeks">Semanas</label>
                    <input type="number" id="weeks" name="weeks" min="<?= e((string) $minWeeks) ?>" inputmode="numeric"
                           max="<?= e((string) $maxWeeks) ?>" step="1" value="<?= e(old('weeks', '8')) ?>">
                </div>
            </div>

            <div class="field">
                <label for="description">Para quién es (opcional)</label>
                <textarea id="description" name="description" rows="2" maxlength="2000"
                          placeholder="Gente que ya lleva un año entrenando y puede venir 4 días."><?= e(old('description')) ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary btn--block"><?= icon('plus') ?> Crear programa</button>
        </form>
    </section>
</div>
