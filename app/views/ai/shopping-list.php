<?php
/**
 * Lista de la compra de un plan de dieta.
 *
 * Funciona sin JavaScript: se ve, se lee y se imprime igual. Con JS se
 * añaden las casillas persistentes (localStorage por plan), el desglose
 * por días y los botones de copiar y compartir.
 *
 * @var array<string, mixed> $plan
 * @var array{categories:array<int, array<string, mixed>>, days:array<int, string>, total_items:int, total_grams:float} $list
 * @var string               $text  la misma lista en texto plano
 */

$planId = (int) $plan['id'];
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia/dietas/' . $planId, $plan['name']) ?>
        <h1 class="page-title">Lista de la compra</h1>
        <p class="page-lead">
            Todo lo que hace falta para <?= e($plan['name']) ?>, con los gramos ya sumados
            de los <?= e(plural(count($list['days']), 'día', 'días')) ?> del plan.
        </p>
    </div>
</div>

<?php if ($list['categories'] === []) : ?>
    <section class="card">
        <h2 class="card__title">No hay nada que comprar</h2>
        <p class="empty-state">
            Este plan no trae ingredientes detallados en sus comidas, así que no se puede
            armar la lista. <a href="<?= e(url('/ia/dietas/' . $planId)) ?>">Volver al plan</a>
        </p>
    </section>
<?php else : ?>

<section class="card shopping" data-shopping data-plan="<?= e((string) $planId) ?>"
         data-text="<?= e($text) ?>"
         data-title="<?= e('Lista de la compra · ' . $plan['name']) ?>">
    <div class="card__header">
        <h2 class="card__title">
            <?= e(plural($list['total_items'], 'producto', 'productos')) ?>
        </h2>
        <span class="list__meta"><?= e(format_grams((float) $list['total_grams'])) ?> en total</span>
    </div>

    <!-- Opciones. Se ocultan al imprimir junto con .actions-row. -->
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
    </div>

    <p class="shopping__status" role="status" data-shopping-status></p>

    <?php foreach ($list['categories'] as $category) : ?>
        <h3 class="card__subtitle"><?= e($category['label']) ?></h3>

        <ul class="shopping__list">
            <?php foreach ($category['items'] as $item) : ?>
                <?php $itemId = 'compra-' . $category['key'] . '-' . md5($item['key']); ?>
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
        Las cantidades son las que estimó la IA al montar el plan: redondea al alza cuando
        compres por envases y ajusta lo que ya tengas en casa.
    </p>
</section>

<!-- Sin JavaScript no hay portapapeles, pero el texto sigue estando a mano. -->
<details class="card card--compact shopping__plain">
    <summary>Ver la lista en texto plano</summary>
    <pre class="shopping__pre"><?= e($text) ?></pre>
</details>

<?php endif; ?>

<script src="<?= e(asset('js/shopping-list.js')) ?>" defer></script>
