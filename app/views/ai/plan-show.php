<?php
/**
 * Detalle de un plan de dieta, día a día.
 *
 * @var array<string, mixed> $plan  incluye 'days', cada día con 'meals' y 'totals'
 */

$targetKcal = (int) ($plan['target_kcal'] ?? 0);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia/dietas', 'Todos los planes') ?>
        <h1 class="page-title"><?= e($plan['name']) ?></h1>
        <p class="page-lead">
            <?= e(plural(count($plan['days']), 'día', 'días')) ?>
            <?php if ($targetKcal > 0) : ?>
                · objetivo <?= e(format_number((float) $targetKcal, 0)) ?> kcal/día
            <?php endif; ?>
            <?php if ($plan['status'] === 'active') : ?>
                · <span class="tag tag--success">activo</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<div class="actions-row">
    <a class="btn btn--secondary btn--sm" href="<?= e(url('/ia/dietas/' . $plan['id'] . '/compra')) ?>">
        <?= icon('cart') ?> Lista de la compra
    </a>

    <!-- comer-mejor: llevar el plan al calendario semanal -->
    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/al-planificador')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="semana" value="<?= e(date('Y-m-d', strtotime('monday this week'))) ?>">
        <button type="submit" class="btn btn--secondary btn--sm"
                title="Colocar las comidas del plan en el calendario de esta semana">
            <?= icon('calendar') ?> Enviar al planificador
        </button>
    </form>
</div>

<p class="field__hint">
    «Enviar al planificador» coloca los alimentos del plan en las casillas de esta semana.
    Los que no estén en la base de alimentos se quedan fuera y te lo digo.
</p>

<?php if ($plan['status'] !== 'active') : ?>
    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/activar')) ?>" class="mb-md">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--secondary btn--sm">Marcar como plan activo</button>
    </form>
<?php endif; ?>

<!-- Días del plan -->
<?php foreach ($plan['days'] as $day) : ?>
    <?php
    $totals = $day['totals'];
    $diff   = $targetKcal > 0 ? $totals['kcal'] - $targetKcal : null;
    ?>
    <section class="card" id="dia-<?= e((string) $day['day_number']) ?>">
        <div class="card__header">
            <h2 class="card__title">
                <span class="day-badge"><?= e((string) $day['day_number']) ?></span>
                <?= e($day['day_name']) ?>
            </h2>

            <span class="list__meta">
                <strong><?= e(format_number($totals['kcal'], 0)) ?> kcal</strong>
                <?php if ($diff !== null) : ?>
                    <span class="<?= abs($diff) <= 100 ? 'text-under' : 'text-over' ?>">
                        (<?= $diff > 0 ? '+' : '' ?><?= e(format_number($diff, 0)) ?>)
                    </span>
                <?php endif; ?>
                · proteína <?= e(format_number($totals['protein_g'], 0)) ?> g
                · hidratos <?= e(format_number($totals['carbs_g'], 0)) ?> g
                · grasa <?= e(format_number($totals['fat_g'], 0)) ?> g
            </span>
        </div>

        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Comida</th>
                    <th scope="col">Qué</th>
                    <th scope="col">kcal</th>
                    <th scope="col"><abbr title="Proteína">Prot.</abbr></th>
                    <th scope="col"><abbr title="Hidratos de carbono">Hidr.</abbr></th>
                    <th scope="col">Grasa</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($day['meals'] as $meal) : ?>
                    <tr>
                        <td><span class="tag tag--muted"><?= e(MealEntry::mealLabel((string) $meal['meal_type'])) ?></span></td>
                        <td>
                            <strong><?= e($meal['title']) ?></strong>

                            <?php if (!empty($meal['description'])) : ?>
                                <p class="list__meta"><?= e($meal['description']) ?></p>
                            <?php endif; ?>

                            <?php if ($meal['items'] !== []) : ?>
                                <ul class="ingredient-list">
                                    <?php foreach ($meal['items'] as $item) : ?>
                                        <li>
                                            <?= e((string) ($item['name'] ?? '')) ?>
                                            <?php if (!empty($item['grams'])) : ?>
                                                <span class="list__meta"><?= e(number_value((float) $item['grams'], 0)) ?> g</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e(format_number((float) $meal['kcal'], 0)) ?></strong></td>
                        <td><?= e(format_number((float) $meal['protein_g'], 0)) ?></td>
                        <td><?= e(format_number((float) $meal['carbs_g'], 0)) ?></td>
                        <td><?= e(format_number((float) $meal['fat_g'], 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Aplicar este día al diario -->
        <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/aplicar')) ?>" class="target-form">
            <?= csrf_field() ?>
            <input type="hidden" name="day_number" value="<?= e((string) $day['day_number']) ?>">

            <div class="field">
                <label for="fecha-<?= e((string) $day['day_number']) ?>">Aplicar al día</label>
                <input type="date" id="fecha-<?= e((string) $day['day_number']) ?>" name="entry_date"
                       value="<?= e(today()) ?>">
            </div>

            <div class="field field--actions">
                <button type="submit" class="btn btn--primary btn--sm">Añadir a mi diario</button>
            </div>
        </form>

        <p class="field__hint">
            Se añadirán como entradas del diario con los macros estimados por la IA.
            Si pesas los ingredientes de verdad, ajusta después las cantidades.
        </p>
    </section>
<?php endforeach; ?>

<!-- Notas del plan -->
<?php if (!empty($plan['raw_json'])) : ?>
    <?php
    $decoded   = json_decode((string) $plan['raw_json'], true);
    $planNotes = is_array($decoded) ? trim((string) ($decoded['notes'] ?? '')) : '';
    ?>
    <?php if ($planNotes !== '') : ?>
        <section class="card">
            <h2 class="card__title">Notas del plan</h2>
            <div class="chat__body chat__body--standalone"><?= nl2br(e($planNotes)) ?></div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<section class="card">
    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/borrar')) ?>"
          data-confirm="¿Borrar este plan? Las comidas que ya hayas volcado al diario se conservan.">
        <?= csrf_field() ?>
        <button type="submit" class="btn-link btn-link--danger">Borrar este plan</button>
    </form>
</section>
