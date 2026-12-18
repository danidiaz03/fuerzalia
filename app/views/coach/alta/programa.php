<?php
/**
 * Alta de entrenador · paso 5: el programa de un cliente (nuevo o no).
 * Nombre, duración, rutina, calorías y proteína, día del check-in y
 * mensaje de bienvenida. Si ya sigue un programa tuyo, se actualiza.
 *
 * @var array<string, mixed>             $client
 * @var array<string, mixed>|null        $current
 * @var array<int, array<string, mixed>> $routines
 * @var array{kcal:int|null, protein:int|null} $sugerido
 * @var bool                             $nuevo
 */

$nombreCliente = (string) $client['name'];
$primero       = explode(' ', trim($nombreCliente))[0] ?: $nombreCliente;

$semanasActual = $current === null ? '12' : ((int) $current['open_ended'] === 1 ? '0' : (string) $current['weeks']);
$valores = [
    'name'             => (string) old('name', $current['program_name'] ?? ''),
    'weeks'            => (string) old('weeks', $semanasActual),
    'routine_id'       => (string) old('routine_id', (string) ($current['routine_id'] ?? ($routines[0]['id'] ?? ''))),
    'target_kcal'      => (string) old('target_kcal', (string) ($current['target_kcal'] ?? $sugerido['kcal'] ?? '')),
    'target_protein_g' => (string) old('target_protein_g', (string) ($current['target_protein_g'] ?? $sugerido['protein'] ?? '')),
    'checkin_day'      => (string) old('checkin_day', (string) ($current['checkin_day'] ?? '7')),
    'welcome_message'  => (string) old('welcome_message', ''),
];

$duraciones = ['4' => '4 sem.', '8' => '8 sem.', '12' => '12 sem.', '0' => 'Sin fin'];
$dias       = ['1' => ['L', 'Lunes'], '2' => ['M', 'Martes'], '3' => ['X', 'Miércoles'], '4' => ['J', 'Jueves'],
               '5' => ['V', 'Viernes'], '6' => ['S', 'Sábado'], '7' => ['D', 'Domingo']];
?>
<div class="soc soc--flow">
    <div class="page-head soc-flow-head">
        <div class="page-head__main">
            <?= back_link('/entrenador/clientes/' . $client['client_id'], $nombreCliente) ?>
            <span class="soc-kicker"><?= e($primero) ?><?= $nuevo && $current === null ? ' · nuevo cliente' : '' ?></span>
        </div>
    </div>

    <h1 class="page-title soc-flow-title"><?= $current === null ? 'Su programa' : 'Editar su programa' ?></h1>

    <?php if ($routines === []) : ?>
        <div class="alert alert--warning">
            <?= icon('alert') ?>
            <span>Para mandarle un programa necesitas al menos una rutina tuya.
                <a href="<?= e(url('/gym/rutinas')) ?>">Crea una en Rutinas</a> y vuelve aquí.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/programa')) ?>"
          class="soc-form" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre del programa</label>
            <input type="text" id="name" name="name" maxlength="120" required enterkeyhint="next"
                   placeholder="Hipertrofia 12 semanas" value="<?= e($valores['name']) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p>
            <?php endif; ?>
        </div>

        <fieldset class="soc-fieldset">
            <legend class="field__label">Duración</legend>
            <div class="soc-pick soc-pick--4">
                <?php foreach ($duraciones as $valor => $texto) : ?>
                    <label class="soc-pick__item">
                        <input type="radio" name="weeks" value="<?= e((string) $valor) ?>"
                            <?= $valores['weeks'] === (string) $valor ? 'checked' : '' ?>>
                        <span><?= e($texto) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('weeks')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('weeks')) ?></p>
            <?php endif; ?>
        </fieldset>

        <div class="field">
            <label for="routine_id">Rutina <span class="soc-muted">· de tus plantillas</span></label>
            <select id="routine_id" name="routine_id" required
                    class="<?= has_error('routine_id') ? 'has-error' : '' ?>" <?= $routines === [] ? 'disabled' : '' ?>>
                <?php foreach ($routines as $routine) : ?>
                    <option value="<?= e((string) $routine['id']) ?>"
                        <?= $valores['routine_id'] === (string) $routine['id'] ? 'selected' : '' ?>><?= e($routine['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (has_error('routine_id')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('routine_id')) ?></p>
            <?php endif; ?>
            <p class="field__hint">Se le copia a su cuenta. La copia es suya: puede cambiarla y tú no la tocas.</p>
        </div>

        <div class="soc-two soc-two--fields">
            <div class="field">
                <label for="target_kcal">Calorías al día</label>
                <span class="soc-unit">
                    <input type="text" id="target_kcal" name="target_kcal" inputmode="numeric" pattern="[0-9]*"
                           maxlength="5" placeholder="2400" value="<?= e($valores['target_kcal']) ?>"
                           class="<?= has_error('target_kcal') ? 'has-error' : '' ?>">
                    <span aria-hidden="true">kcal</span>
                </span>
            </div>
            <div class="field">
                <label for="target_protein_g">Proteína al día</label>
                <span class="soc-unit">
                    <input type="text" id="target_protein_g" name="target_protein_g" inputmode="numeric" pattern="[0-9]*"
                           maxlength="3" placeholder="140" value="<?= e($valores['target_protein_g']) ?>"
                           class="<?= has_error('target_protein_g') ? 'has-error' : '' ?>">
                    <span aria-hidden="true">g</span>
                </span>
            </div>
        </div>
        <?php foreach (['target_kcal', 'target_protein_g'] as $campo) : ?>
            <?php if (has_error($campo)) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for($campo)) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
        <p class="field__hint soc-hint-tight">Opcional. Los verá en Mi entrenador y podrá ponérselos como objetivo.</p>

        <fieldset class="soc-fieldset">
            <legend class="field__label">Día del check-in</legend>
            <div class="soc-pick soc-pick--7">
                <?php foreach ($dias as $valor => [$letra, $diaNombre]) : ?>
                    <label class="soc-pick__item">
                        <input type="radio" name="checkin_day" value="<?= e((string) $valor) ?>" aria-label="<?= e($diaNombre) ?>"
                            <?= $valores['checkin_day'] === (string) $valor ? 'checked' : '' ?>>
                        <span aria-hidden="true"><?= e($letra) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="field">
            <label for="welcome_message"><?= $current === null ? 'Mensaje de bienvenida (opcional)' : 'Mensaje para contarle el cambio (opcional)' ?></label>
            <textarea id="welcome_message" name="welcome_message" rows="2" maxlength="1000"
                      placeholder="¡Bienvenida! Empezamos el lunes con 4 días."><?= e($valores['welcome_message']) ?></textarea>
            <p class="field__hint">Le llega al chat.</p>
        </div>

        <div class="soc-cta">
            <button type="submit" name="accion" value="enviar" class="btn btn--primary btn--block" <?= $routines === [] ? 'disabled' : '' ?>>
                <?= $current === null ? 'Enviar el programa' : 'Guardar los cambios' ?>
            </button>
            <?php if ($current === null) : ?>
                <button type="submit" name="accion" value="guardar" class="btn soc-plain btn--block" <?= $routines === [] ? 'disabled' : '' ?>>
                    Guardar sin enviar
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>
