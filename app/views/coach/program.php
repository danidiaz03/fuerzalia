<?php
/**
 * Editor de un programa: semana a semana y asignación a un cliente.
 *
 * Cada semana es un formulario suyo, así que todo funciona sin
 * JavaScript y se guarda por partes.
 *
 * @var array<string, mixed> $program
 * @var array<int, array<string, mixed>> $weeks
 * @var array<int, array<string, mixed>> $routines
 * @var array<int, array<string, mixed>> $plans
 * @var array<int, array<string, mixed>> $clients
 * @var array<int, array<string, mixed>> $assignments
 * @var int $minWeeks
 * @var int $maxWeeks
 */

$activos = array_values(array_filter(
    $clients,
    static fn (array $c): bool => $c['status'] === 'active'
));
?>
<div class="soc soc--wide soc-program-edit">
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/entrenador/programas', 'Programas') ?>
        <h1 class="page-title"><?= e($program['name']) ?></h1>
        <p class="page-lead">
            <?= (int) ($program['open_ended'] ?? 0) === 1 ? 'Sin fin: pasada la última semana, se repite.' : e(plural((int) $program['weeks'], 'semana', 'semanas')) . '.' ?>
            Pon la rutina de cada semana; puedes repetir la misma y cambiar solo la nota de progresión.
        </p>
    </div>
</div>

<!-- Datos del programa -->
<section class="card">
    <h2 class="card__title"><?= icon('edit') ?> Datos del programa</h2>

    <form method="post" action="<?= e(url('/entrenador/programas/' . $program['id'])) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="soc-two soc-two--fields">
            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="120" required
                       value="<?= e((string) $program['name']) ?>">
            </div>
            <div class="field">
                <label for="weeks">Semanas</label>
                <input type="number" id="weeks" name="weeks" min="<?= e((string) $minWeeks) ?>"
                       max="<?= e((string) $maxWeeks) ?>" step="1"
                       value="<?= e((string) $program['weeks']) ?>">
                <p class="field__hint">Si lo acortas, se pierde lo que hubieras puesto en las semanas de más.</p>
            </div>
        </div>

        <div class="field">
            <label for="description">Para quién es</label>
            <textarea id="description" name="description" rows="2" maxlength="2000"><?= e((string) ($program['description'] ?? '')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar datos</button>
    </form>
</section>

<!-- Las semanas -->
<section class="card">
    <h2 class="card__title"><?= icon('calendar') ?> Semana a semana</h2>

    <?php if ($routines === []) : ?>
        <p class="empty-state">
            Antes necesitas rutinas tuyas. Créalas en Gym › Rutinas y vuelve aquí.
        </p>
    <?php endif; ?>

    <div class="program-weeks">
        <?php foreach ($weeks as $week) : ?>
            <form method="post" action="<?= e(url('/entrenador/programas/' . $program['id'] . '/semana')) ?>"
                  class="program-week" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="week_number" value="<?= e((string) $week['week_number']) ?>">

                <h3 class="program-week__title">
                    Semana <?= e((string) $week['week_number']) ?>
                    <?php if ($week['routine_id'] === null) : ?>
                        <span class="tag">sin rutina nueva</span>
                    <?php endif; ?>
                </h3>

                <div class="field">
                    <label for="routine-<?= e((string) $week['week_number']) ?>">Rutina</label>
                    <select id="routine-<?= e((string) $week['week_number']) ?>" name="routine_id">
                        <option value="0">— Ninguna —</option>
                        <?php foreach ($routines as $routine) : ?>
                            <option value="<?= e((string) $routine['id']) ?>"
                                <?= (int) ($week['routine_id'] ?? 0) === (int) $routine['id'] ? 'selected' : '' ?>>
                                <?= e($routine['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="plan-<?= e((string) $week['week_number']) ?>">Plan de dieta (opcional)</label>
                    <select id="plan-<?= e((string) $week['week_number']) ?>" name="diet_plan_id">
                        <option value="0">— Ninguno —</option>
                        <?php foreach ($plans as $plan) : ?>
                            <option value="<?= e((string) $plan['id']) ?>"
                                <?= (int) ($week['diet_plan_id'] ?? 0) === (int) $plan['id'] ? 'selected' : '' ?>>
                                <?= e($plan['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="note-<?= e((string) $week['week_number']) ?>">Nota de progresión</label>
                    <input type="text" id="note-<?= e((string) $week['week_number']) ?>"
                           name="progression_note" maxlength="255"
                           placeholder="+2,5 kg en básicos"
                           value="<?= e((string) ($week['progression_note'] ?? '')) ?>">
                </div>

                <label class="switch">
                    <input type="checkbox" name="checkin_required" value="1"
                        <?= (int) $week['checkin_required'] === 1 ? 'checked' : '' ?>>
                    <span>Pedir check-in esta semana</span>
                </label>

                <button type="submit" class="btn btn--secondary btn--sm">
                    <?= icon('check') ?> Guardar semana <?= e((string) $week['week_number']) ?>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
</section>

<!-- Asignar -->
<section class="card">
    <h2 class="card__title"><?= icon('share') ?> Asignárselo a un cliente</h2>
    <p class="card__note">
        Se le copia ya la rutina de la semana 1 a su cuenta y, cada lunes, la de la semana siguiente.
        Las copias son suyas: puede cambiarlas y tú no las tocas.
    </p>

    <?php if ($activos === []) : ?>
        <p class="empty-state">Todavía no tienes clientes que hayan aceptado.</p>
    <?php else : ?>
        <form method="post" action="<?= e(url('/entrenador/programas/' . $program['id'] . '/asignar')) ?>"
              novalidate
              data-confirm="Se le copiará la rutina de la semana 1 a su cuenta. ¿Seguimos?">
            <?= csrf_field() ?>

            <div class="soc-two soc-two--fields">
                <div class="field">
                    <label for="client_id">Cliente</label>
                    <select id="client_id" name="client_id" required>
                        <?php foreach ($activos as $client) : ?>
                            <option value="<?= e((string) $client['client_id']) ?>"><?= e($client['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="started_on">Empieza el</label>
                    <input type="date" id="started_on" name="started_on" value="<?= e(today()) ?>">
                </div>
            </div>

            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Asignar el programa entero</button>
        </form>
    <?php endif; ?>

    <?php if ($assignments !== []) : ?>
        <ul class="soc-list soc-list--onbg">
            <?php foreach ($assignments as $assignment) : ?>
                <li class="soc-row soc-row--compact">
                    <span class="soc-row__main soc-row__title">
                        <?= e($assignment['client_name']) ?> ·
                        semana <?= e((string) $assignment['current_week']) ?><?= (int) ($program['open_ended'] ?? 0) === 1 ? '' : ' de ' . e((string) $program['weeks']) ?>
                    </span>
                    <span class="soc-row__end">
                        <?php if ((string) $assignment['status'] === 'active') : ?>
                            <form method="post"
                                  action="<?= e(url('/entrenador/asignaciones/' . $assignment['id'] . '/parar')) ?>"
                                  class="inline-form"
                                  data-confirm="El programa dejará de avanzar. ¿Seguro?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('x') ?> Parar</button>
                            </form>
                        <?php else : ?>
                            <span class="tag"><?= e((string) $assignment['status'] === 'finished' ? 'terminado' : 'parado') ?></span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<form method="post" action="<?= e(url('/entrenador/programas/' . $program['id'] . '/borrar')) ?>"
      data-confirm="Se borrará el programa y deja de avanzar para todo el mundo. Lo que ya copiaste a tus clientes se queda en su cuenta. ¿Seguro?">
    <?= csrf_field() ?>
    <button type="submit" class="btn soc-plain soc-plain--danger btn--block"><?= icon('trash') ?> Borrar el programa</button>
</form>
</div>
