<?php
/**
 * Detalle de un plan de dieta, día a día.
 *
 * Los días van en pestañas hechas con radios y CSS (:has): sin
 * JavaScript, y sin :has se ven todos los días seguidos.
 *
 * @var array<string, mixed> $plan  incluye 'days', cada día con 'meals' y 'totals'
 */

$targetKcal = (int) ($plan['target_kcal'] ?? 0);
$days       = $plan['days'];
$isActive   = $plan['status'] === 'active';

// Proteína media al día, para la línea de debajo del título.
$avgProtein = 0.0;
if ($days !== []) {
    $avgProtein = array_sum(array_map(static fn (array $d): float => (float) $d['totals']['protein_g'], $days)) / count($days);
}

// Letra de cada día para la pestaña: por el nombre si lo trae (Lunes…), si no el número.
$letters = ['lunes' => 'L', 'martes' => 'M', 'miércoles' => 'X', 'miercoles' => 'X', 'jueves' => 'J', 'viernes' => 'V', 'sábado' => 'S', 'sabado' => 'S', 'domingo' => 'D'];
$tabLabel = static function (array $day) use ($letters): string {
    $first = mb_strtolower(trim(explode(' ', trim((string) $day['day_name']))[0] ?? ''));
    return $letters[$first] ?? (string) $day['day_number'];
};
?>
<div class="page-head plan-head">
    <div class="page-head__main">
        <?= back_link('/ia/dietas', 'Planes de dieta') ?>
        <a class="btn btn--secondary btn--sm plan-head__new" href="<?= e(url('/ia/dietas')) ?>">Crear otro plan</a>
    </div>
    <div class="plan-head__text">
        <p class="plan-head__kicker">
            Plan hecho con IA · <?= e(plural(count($days), 'día', 'días')) ?>
            <?php if ($isActive) : ?>· <span class="plan-head__active"><?= icon('check') ?> el que sigues</span><?php endif; ?>
        </p>
        <h1 class="page-title"><?= e($plan['name']) ?></h1>
        <?php if ($targetKcal > 0 || $avgProtein > 0) : ?>
            <p class="plan-head__sub">
                <?php if ($targetKcal > 0) : ?>Unas <?= e(format_number((float) $targetKcal, 0)) ?> kcal<?php endif; ?>
                <?php if ($avgProtein > 0) : ?><?= $targetKcal > 0 ? ' y ' : 'Unos ' ?><?= e(format_number($avgProtein, 0)) ?> g de proteína<?php endif; ?>
                al día
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="plan-days">
    <?php if (count($days) > 1) : ?>
        <fieldset class="plan-tabs">
            <legend class="sr-only">Día del plan</legend>
            <?php foreach ($days as $i => $day) : ?>
                <label class="plan-tabs__tab" title="<?= e($day['day_name']) ?>">
                    <input type="radio" name="plan-dia" value="<?= e((string) $day['day_number']) ?>"
                           data-plan-tab="<?= e((string) $i) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                    <span aria-hidden="true"><?= e($tabLabel($day)) ?></span>
                    <span class="sr-only"><?= e($day['day_name']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
    <?php endif; ?>

    <?php foreach ($days as $i => $day) : ?>
        <?php
        $totals = $day['totals'];
        $diff   = $targetKcal > 0 ? $totals['kcal'] - $targetKcal : null;
        $dayLow = mb_strtolower((string) $day['day_name']);
        ?>
        <section class="plan-day" id="dia-<?= e((string) $day['day_number']) ?>" data-plan-day="<?= e((string) $i) ?>"
                 aria-labelledby="dia-titulo-<?= e((string) $day['day_number']) ?>">
            <div class="plan-day__head">
                <h2 class="plan-day__title" id="dia-titulo-<?= e((string) $day['day_number']) ?>"><?= e($day['day_name']) ?></h2>
                <p class="plan-day__totals">
                    <strong><?= e(format_number($totals['kcal'], 0)) ?> kcal</strong>
                    <?php if ($diff !== null && abs($diff) > 100) : ?>
                        (<?= $diff > 0 ? '+' : '' ?><?= e(format_number($diff, 0)) ?>)
                    <?php endif; ?>
                    · <?= e(format_number($totals['protein_g'], 0)) ?> g proteína
                    · <?= e(format_number($totals['carbs_g'], 0)) ?> g hidratos
                    · <?= e(format_number($totals['fat_g'], 0)) ?> g grasa
                </p>
            </div>

            <?php foreach ($day['meals'] as $meal) : ?>
                <article class="plan-meal">
                    <div class="plan-meal__head">
                        <h3 class="plan-meal__type"><?= e(MealEntry::mealLabel((string) $meal['meal_type'])) ?></h3>
                        <span class="plan-meal__kcal"><?= e(format_number((float) $meal['kcal'], 0)) ?> kcal</span>
                    </div>
                    <p class="plan-meal__title"><?= e($meal['title']) ?></p>
                    <?php if (!empty($meal['description'])) : ?>
                        <p class="plan-meal__desc"><?= e($meal['description']) ?></p>
                    <?php endif; ?>
                    <?php if ($meal['items'] !== []) : ?>
                        <details class="plan-meal__items">
                            <summary>Ingredientes y macros <?= icon('chevron-down') ?></summary>
                            <ul>
                                <?php foreach ($meal['items'] as $item) : ?>
                                    <li>
                                        <span><?= e((string) ($item['name'] ?? '')) ?></span>
                                        <?php if (!empty($item['grams'])) : ?>
                                            <span class="plan-meal__g"><?= e(number_value((float) $item['grams'], 0)) ?> g</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="plan-meal__macros">
                                <?= e(format_number((float) $meal['protein_g'], 0)) ?> g proteína ·
                                <?= e(format_number((float) $meal['carbs_g'], 0)) ?> g hidratos ·
                                <?= e(format_number((float) $meal['fat_g'], 0)) ?> g grasa
                            </p>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>

            <!-- Pasar este día al diario -->
            <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/aplicar')) ?>" class="plan-apply">
                <?= csrf_field() ?>
                <input type="hidden" name="day_number" value="<?= e((string) $day['day_number']) ?>">
                <div class="field plan-apply__date">
                    <label for="fecha-<?= e((string) $day['day_number']) ?>">Día del diario</label>
                    <input type="date" id="fecha-<?= e((string) $day['day_number']) ?>" name="entry_date"
                           value="<?= e(today()) ?>">
                </div>
                <button type="submit" class="btn btn--primary btn--block">
                    <?= icon('plus') ?> Pasar el <?= e($dayLow) ?> a mi diario
                </button>
                <p class="field__hint">Se apuntan con los macros que calcula la IA. Si pesas los ingredientes, ajusta después las cantidades.</p>
            </form>
        </section>
    <?php endforeach; ?>
</div>

<div class="plan-actions">
    <!-- comer-mejor: llevar el plan al calendario semanal -->
    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/al-planificador')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="semana" value="<?= e(date('Y-m-d', strtotime('monday this week'))) ?>">
        <button type="submit" class="btn btn--secondary btn--block"><?= icon('calendar') ?> Usar como plan semanal</button>
    </form>
    <a class="btn btn--secondary" href="<?= e(url('/ia/dietas/' . $plan['id'] . '/compra')) ?>"><?= icon('cart') ?> Lista de la compra</a>
</div>
<p class="field__hint plan-actions__hint">«Usar como plan semanal» coloca las comidas en las casillas de esta semana del planificador. Las que no estén en la base de alimentos se quedan fuera y te lo digo.</p>

<!-- Notas del plan -->
<?php if (!empty($plan['raw_json'])) : ?>
    <?php
    $decoded   = json_decode((string) $plan['raw_json'], true);
    $planNotes = is_array($decoded) ? trim((string) ($decoded['notes'] ?? '')) : '';
    ?>
    <?php if ($planNotes !== '') : ?>
        <section class="card">
            <h2 class="card__title">Notas del plan</h2>
            <p class="plan-notes"><?= nl2br(e($planNotes)) ?></p>
        </section>
    <?php endif; ?>
<?php endif; ?>

<div class="plan-foot">
    <?php if (!$isActive) : ?>
        <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/activar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('check') ?> Marcar como el plan que sigo</button>
        </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/ia/dietas/' . $plan['id'] . '/borrar')) ?>"
          data-confirm="¿Borrar este plan? Las comidas que ya hayas pasado al diario se conservan.">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash') ?> Borrar este plan</button>
    </form>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
