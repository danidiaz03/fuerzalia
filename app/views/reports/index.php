<?php
/**
 * /informes - Lista de meses disponibles.
 *
 * @var array<int, string> $months 'aaaa-mm', más reciente primero
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Informes mensuales</h1>
        <p class="page-lead">Un resumen de cada mes, listo para imprimir o guardar como PDF.</p>
    </div>
</div>

<?php if ($months === []) : ?>
    <p class="empty-state">
        Todavía no hay datos suficientes para generar un informe. Registra algún entreno,
        comida o peso y vuelve por aquí a final de mes.
    </p>
<?php else : ?>
    <ul class="list">
        <?php foreach ($months as $month) : ?>
            <li class="list__item">
                <span>
                    <?= icon('file-text') ?> <?= e(ucfirst(ReportService::monthLabel($month))) ?>
                </span>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/informes/' . $month)) ?>">Ver informe</a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
