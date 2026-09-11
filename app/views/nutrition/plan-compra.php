<?php
/**
 * Lista de la compra de una semana del planificador.
 *
 * Es la misma lista que la de los planes de la IA: la arma
 * ShoppingListService a partir de las casillas de la semana, sumando los
 * gramos por alimento y agrupando por pasillos del supermercado. Las
 * casillas que ya pasaron al diario se dejan fuera salvo que se pida la
 * semana entera.
 *
 * @var string $monday
 * @var string $sunday
 * @var array{categories:array<int, array<string, mixed>>, days:array<int, string>, total_items:int, total_grams:float} $list
 * @var int    $slots
 * @var int    $skipped
 * @var bool   $skipDone
 * @var string $text
 * @var string $title
 */

$planUrl = url('/nutricion/plan-semanal') . '?semana=' . $monday;
$listUrl = url('/nutricion/plan-semanal/compra') . '?semana=' . $monday;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion/plan-semanal?semana=' . $monday, 'Plan de la semana') ?>
        <h1 class="page-title">Lista de la compra</h1>
        <p class="page-lead">
            Todo lo que hace falta para la semana del <?= e(format_date($monday)) ?>
            al <?= e(format_date($sunday)) ?>, con los gramos ya sumados por alimento.
        </p>
    </div>
</div>

<?php if ($list['categories'] === []) : ?>
    <section class="card">
        <h2 class="card__title">No hay nada que comprar</h2>
        <p class="empty-state">
            <?php if ($skipped > 0 && $skipDone) : ?>
                Todo lo de esta semana ya ha pasado al diario.
                <a href="<?= e($listUrl . '&todo=1') ?>">Ver la semana entera de todas formas</a>.
            <?php else : ?>
                Esta semana no tiene nada planificado todavía.
                <a href="<?= e($planUrl) ?>">Vuelve al plan</a> y coloca algo en las casillas.
            <?php endif; ?>
        </p>
    </section>
<?php else : ?>

<section class="card shopping" data-shopping data-plan="semana-<?= e($monday) ?>"
         data-text="<?= e($text) ?>"
         data-title="<?= e($title) ?>">
    <div class="card__header">
        <h2 class="card__title"><?= e(plural($list['total_items'], 'producto', 'productos')) ?></h2>
        <span class="list__meta"><?= e(format_grams((float) $list['total_grams'])) ?> en total</span>
    </div>

    <div class="actions-row shopping__tools">
        <label class="switch">
            <input type="checkbox" data-shopping-days>
            <span>Ver el desglose por días</span>
        </label>

        <button type="button" class="btn btn--ghost btn--sm" data-shopping-copy hidden>
            <?= icon('copy') ?> Copiar lista
        </button>

        <button type="button" class="btn btn--ghost btn--sm" data-shopping-share hidden>
            <?= icon('list') ?> Compartir
        </button>

        <a class="btn btn--ghost btn--sm" href="<?= e($skipDone ? $listUrl . '&todo=1' : $listUrl) ?>">
            <?= icon('repeat') ?>
            <?= $skipDone ? 'Incluir lo que ya está en el diario' : 'Dejar fuera lo que ya está en el diario' ?>
        </a>
    </div>

    <p class="shopping__status" role="status" data-shopping-status></p>

    <?php foreach ($list['categories'] as $category) : ?>
        <h3 class="card__subtitle"><?= e($category['label']) ?></h3>

        <ul class="shopping__list">
            <?php foreach ($category['items'] as $item) : ?>
                <?php $itemId = 'compra-semana-' . $category['key'] . '-' . md5($item['key']); ?>
                <li class="shopping__item">
                    <label class="shopping__row" for="<?= e($itemId) ?>">
                        <input type="checkbox" id="<?= e($itemId) ?>"
                               data-shopping-item="<?= e($item['key']) ?>">
                        <span class="shopping__name"><?= e($item['name']) ?></span>
                        <span class="shopping__amount"><?= e(format_grams((float) $item['grams'])) ?></span>
                    </label>

                    <?php if (count($item['days']) > 0) : ?>
                        <p class="shopping__days" data-shopping-breakdown hidden>
                            <?php
                            $parts = [];
                            foreach ($item['days'] as $dayNumber => $grams) {
                                $parts[] = ($list['days'][$dayNumber] ?? ('Día ' . $dayNumber))
                                    . ': ' . format_grams((float) $grams);
                            }
                            ?>
                            <?= e(implode(' · ', $parts)) ?>
                        </p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>

    <p class="card__note">
        Salen de <?= e(plural($slots, 'comida planificada', 'comidas planificadas')) ?> esta semana.
        <?php if ($skipDone && $skipped > 0) : ?>
            <?= e(plural($skipped, 'comida ya está', 'comidas ya están')) ?> en el diario y se ha dejado fuera.
        <?php endif; ?>
        Redondea al alza cuando compres por envases y descuenta lo que ya tengas en casa.
    </p>
</section>

<!-- Sin JavaScript no hay portapapeles, pero el texto sigue estando a mano. -->
<details class="card card--compact shopping__plain">
    <summary>Ver la lista en texto plano</summary>
    <pre class="shopping__pre"><?= e($text) ?></pre>
</details>

<?php endif; ?>

<script src="<?= e(asset('js/shopping-list.js')) ?>" defer></script>
