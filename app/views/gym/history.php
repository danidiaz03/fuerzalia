<?php
/**
 * Historial de entrenamientos, paginado y agrupado por meses.
 * Las fichas de arriba filtran por día de rutina (gym-patio.js); sin
 * JavaScript se ve la lista entera.
 *
 * @var array<int, array<string, mixed>> $sessions
 * @var int $page
 * @var int $total
 * @var int $totalPages
 */

require_once __DIR__ . '/_helpers.php';

$gyMonths   = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio',
               'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$gyWeekdays = [1 => 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];
$gyUserId   = (int) auth_id();

// Agrupar por mes y sacar los días de rutina para las fichas de filtro.
$gyGroups  = [];
$gyFilters = [];
foreach ($sessions as $session) {
    $key = substr((string) $session['session_date'], 0, 7);
    $gyGroups[$key][] = $session;

    $kind = ($session['kind'] ?? 'strength') === 'mobility' ? 'Movilidad' : (string) ($session['day_name'] ?? '');
    $gyFilters[$kind === '' ? 'Libres' : $kind] = true;
}
$gyFilters = array_keys($gyFilters);
sort($gyFilters, SORT_NATURAL | SORT_FLAG_CASE);
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gym') ?>
        <h1 class="page-title">Historial</h1>
        <a class="btn btn--primary gy-head-act" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('plus') ?> Entreno</a>
    </div>
</div>

<div class="gy-page gy-narrow" data-gy-filter-scope>
    <?php if ($sessions === []) : ?>
        <div class="gy-empty">
            <p>Aún no has registrado ningún entreno.</p>
            <a class="btn btn--primary" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Empezar el primero</a>
        </div>
    <?php else : ?>
        <?php if (count($gyFilters) > 1) : ?>
            <div class="gy-chips" role="group" aria-label="Filtrar entrenos" data-gy-filters hidden>
                <button type="button" class="chip" aria-pressed="true" data-gy-filter="">Todos</button>
                <?php foreach ($gyFilters as $gyFilter) : ?>
                    <button type="button" class="chip" aria-pressed="false" data-gy-filter="<?= e($gyFilter) ?>"><?= e($gyFilter) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="gy-note"><?= e(plural((int) $total, 'entreno registrado', 'entrenos registrados')) ?> en total.</p>

        <?php foreach ($gyGroups as $gyMonth => $gyItems) : ?>
            <?php
            $gyMonthLabel = $gyMonths[(int) substr($gyMonth, 5, 2)] ?? $gyMonth;
            if (substr($gyMonth, 0, 4) !== substr(today(), 0, 4)) {
                $gyMonthLabel .= ' de ' . substr($gyMonth, 0, 4);
            }
            ?>
            <section class="gy-sec" data-gy-group>
                <h2 class="gy-sec__title gy-month">
                    <span><?= e($gyMonthLabel) ?></span>
                    <span class="gy-sec__sub"><?= e(plural(count($gyItems), 'entreno', 'entrenos')) ?></span>
                </h2>

                <div class="gy-list gy-list--days">
                    <?php foreach ($gyItems as $session) : ?>
                        <?php
                        $gyMobility = ($session['kind'] ?? 'strength') === 'mobility';
                        $gyKind     = $gyMobility ? 'Movilidad' : ((string) ($session['day_name'] ?? '') ?: 'Libres');
                        $gyDate     = (string) $session['session_date'];
                        $gyMin      = WorkoutSession::durationMinutes($session);
                        $gyBits     = [];
                        if ($gyMin !== null) {
                            $gyBits[] = $gyMin . ' min';
                        }
                        if (!$gyMobility) {
                            $gyBits[] = plural((int) $session['sets_count'], 'serie', 'series');
                            $gyBits[] = format_number((float) $session['volume'], 0) . ' kg';
                        } else {
                            $gyBits[] = 'movilidad';
                        }
                        // Cómo se sintió (si lo dijo en el resumen).
                        if (WorkoutFeelingService::label($session['feeling'] ?? null) !== '') {
                            $gyBits[] = mb_strtolower(WorkoutFeelingService::label($session['feeling']));
                        }
                        $gyHasRecord = !$gyMobility && $gyUserId > 0
                            && PersonalRecord::forSession($gyUserId, (int) $session['id']) !== [];
                        ?>
                        <a class="gy-row" href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>" data-gy-kind="<?= e($gyKind) ?>">
                            <span class="gy-date" aria-hidden="true">
                                <span><?= e($gyWeekdays[(int) date('N', (int) strtotime($gyDate))]) ?></span>
                                <strong><?= e((string) (int) substr($gyDate, 8, 2)) ?></strong>
                            </span>
                            <span class="gy-row__main">
                                <span class="gy-row__t">
                                    <span class="sr-only"><?= e(format_date($gyDate)) ?> · </span><?= e($session['title'] ?: ($session['day_name'] ?? 'Entreno')) ?>
                                </span>
                                <span class="gy-row__s">
                                    <?= e(implode(' · ', $gyBits)) ?>
                                    <?php if ($session['finished_at'] === null) : ?>
                                        · <span class="gy-flag gy-flag--warn"><?= icon('clock') ?> sin cerrar</span>
                                    <?php endif; ?>
                                </span>
                            </span>
                            <?php if ($gyHasRecord) : ?>
                                <span class="gy-row__pr" title="Récord en este entreno"><?= icon('trophy') ?><span class="sr-only">Con récord</span></span>
                            <?php endif; ?>
                            <span class="gy-row__chev"><?= icon('chevron-right') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <p class="gy-empty" data-gy-filter-empty hidden>Ningún entreno de este tipo en esta página.</p>
    <?php endif; ?>

    <?php if ($totalPages > 1) : ?>
        <nav class="gy-pager" aria-label="Páginas del historial">
            <?php if ($page > 1) : ?>
                <a class="btn btn--secondary" href="<?= e(url('/gym/historial') . '?pagina=' . ($page - 1)) ?>"><?= icon('chevron-left') ?> Más recientes</a>
            <?php endif; ?>
            <span class="gy-pager__info">Página <?= e((string) $page) ?> de <?= e((string) $totalPages) ?></span>
            <?php if ($page < $totalPages) : ?>
                <a class="btn btn--secondary" href="<?= e(url('/gym/historial') . '?pagina=' . ($page + 1)) ?>">Anteriores <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<script src="<?= e(asset('js/gym-patio.js')) ?>" defer></script>
