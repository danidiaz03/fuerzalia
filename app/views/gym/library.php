<?php
/**
 * Rutinas listas (rediseño «Patio»): las plantillas de Fuerzalia y, debajo,
 * las que ha publicado la gente («De la comunidad»), con búsqueda, días
 * por semana, nivel y orden. Ver RoutineLibraryService.
 *
 * @var array{q:string, days:string, level:string, sort:string, page:int} $filters
 * @var array<int, array<string, mixed>> $items
 * @var int  $total
 * @var int  $pages
 * @var array<string, array<string, mixed>> $templates RoutineTemplateService::TEMPLATES
 * @var bool $filtered
 * @var bool $isAdmin
 */

require_once __DIR__ . '/_helpers.php';

$diasEtiqueta = ['' => 'Todas', '2' => '1–2 días', '3' => '3 días', '4' => '4 días', '5+' => '5 o más'];

// Enlace a la biblioteca cambiando solo lo que se indica.
$libUrl = static function (array $change) use ($filters): string {
    $query = array_filter(array_merge([
        'q'      => $filters['q'],
        'dias'   => $filters['days'],
        'nivel'  => $filters['level'],
        'orden'  => $filters['sort'] === 'recientes' ? 'recientes' : '',
        'pagina' => '',
    ], $change), static fn (string $value): bool => $value !== '');

    return url('/gym/biblioteca') . ($query === [] ? '' : '?' . http_build_query($query));
};

// Plantillas que encajan con el filtro de días (las de Fuerzalia no tienen nivel ni texto).
$templateDays = static fn (array $t): int => count($t['days']);
$shownTemplates = array_filter($templates, static function (array $t) use ($filters, $templateDays): bool {
    $n = $templateDays($t);

    return match ($filters['days']) {
        '2' => $n <= 2,
        '3' => $n === 3,
        '4' => $n === 4,
        '5+' => $n >= 5,
        default => true,
    };
});
$showTemplates = $filters['page'] === 1 && $filters['q'] === '' && $filters['level'] === '' && $shownTemplates !== [];
$templateLevel = static fn (int $days): string => $days <= 3 ? 'Para empezar' : ($days <= 4 ? 'Intermedio' : 'Avanzado');
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas', 'Mis rutinas') ?>
        <h1 class="page-title">Rutinas listas</h1>
    </div>
</div>

<div class="gy-page gy-lib">
    <nav class="gy-chips" aria-label="Días por semana">
        <?php foreach ($diasEtiqueta as $value => $label) : ?>
            <a class="chip<?= $filters['days'] === $value ? ' is-active' : '' ?>" href="<?= e($libUrl(['dias' => $value])) ?>#lista"
               <?= $filters['days'] === $value ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($showTemplates) : ?>
        <section class="gy-sec" aria-labelledby="gy-lib-own" id="lista">
            <h2 class="gy-sec__title" id="gy-lib-own">De Fuerzalia</h2>
            <div class="gy-libgrid">
                <?php foreach ($shownTemplates as $key => $template) : ?>
                    <?php $n = $templateDays($template); ?>
                    <a class="gy-libcard" href="<?= e(url('/gym/biblioteca/plantillas/' . $key)) ?>">
                        <span class="gy-libcard__head">
                            <span class="gy-libcard__t"><?= e($template['name']) ?></span>
                            <span class="gy-libcard__lvl"><?= e($templateLevel($n)) ?></span>
                        </span>
                        <span class="gy-libcard__s"><?= e($template['summary']) ?></span>
                        <?= gy_week_strip($n) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="gy-sec" aria-labelledby="gy-lib-com" id="comunidad">
        <div class="gy-sec__head">
            <h2 class="gy-sec__title" id="gy-lib-com">De la comunidad</h2>
            <span class="gy-sec__sub"><?= e(plural($total, 'rutina', 'rutinas')) ?></span>
        </div>

        <form method="get" action="<?= e(url('/gym/biblioteca')) ?>#comunidad" class="gy-libsearch" role="search">
            <?php if ($filters['days'] !== '') : ?><input type="hidden" name="dias" value="<?= e($filters['days']) ?>"><?php endif; ?>
            <?php if ($filters['sort'] === 'recientes') : ?><input type="hidden" name="orden" value="recientes"><?php endif; ?>
            <label class="gy-search">
                <?= icon('search') ?>
                <span class="sr-only">Buscar rutinas</span>
                <input type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="60" enterkeyhint="search"
                       placeholder="Buscar: glúteo, full body, en casa…">
            </label>
            <div class="gy-libsearch__row">
                <label class="sr-only" for="nivel">Nivel</label>
                <select id="nivel" name="nivel" class="gy-select gy-select--sm">
                    <option value="">Cualquier nivel</option>
                    <?php foreach (RoutineLibraryService::LEVELS as $value => $label) : ?>
                        <option value="<?= e($value) ?>" <?= $filters['level'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('search') ?> Buscar</button>
                <?php if ($filtered || $filters['sort'] === 'recientes') : ?>
                    <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/biblioteca')) ?>#comunidad"><?= icon('x') ?> Quitar filtros</a>
                <?php endif; ?>
            </div>
        </form>

        <nav class="segmented gy-seg" aria-label="Orden">
            <a class="segmented__item<?= $filters['sort'] !== 'recientes' ? ' is-active' : '' ?>" href="<?= e($libUrl(['orden' => ''])) ?>#comunidad"
               <?= $filters['sort'] !== 'recientes' ? 'aria-current="page"' : '' ?>>Más copiadas</a>
            <a class="segmented__item<?= $filters['sort'] === 'recientes' ? ' is-active' : '' ?>" href="<?= e($libUrl(['orden' => 'recientes'])) ?>#comunidad"
               <?= $filters['sort'] === 'recientes' ? 'aria-current="page"' : '' ?>>Nuevas</a>
        </nav>

        <?php if ($items === []) : ?>
            <div class="gy-empty">
                <?php if ($filtered) : ?>
                    <p>Ninguna rutina publicada encaja con esos filtros.</p>
                <?php else : ?>
                    <p>Todavía no hay rutinas publicadas. Abre una de tus rutinas y, en su menú, elige «Publicar en la comunidad».</p>
                    <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas')) ?>"><?= icon('list') ?> Mis rutinas</a>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="gy-libgrid">
                <?php foreach ($items as $item) : ?>
                    <?php
                    $bits = [plural((int) $item['days_count'], 'día', 'días'), plural((int) $item['exercises_count'], 'ejercicio', 'ejercicios')];
                    if (!empty($item['library_level'])) {
                        $bits[] = RoutineLibraryService::levelLabel((string) $item['library_level']);
                    }
                    ?>
                    <a class="gy-libcard" href="<?= e(url('/gym/biblioteca/' . $item['id'])) ?>">
                        <span class="gy-libcard__t"><?= e($item['name']) ?></span>
                        <span class="gy-libcard__s"><?= e(implode(' · ', $bits)) ?></span>
                        <?php if (!empty($item['description'])) : ?>
                            <span class="gy-libcard__s"><?= e(mb_strimwidth((string) $item['description'], 0, 120, '…')) ?></span>
                        <?php endif; ?>
                        <span class="gy-libcard__by">
                            <span class="gy-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $item['author'], 0, 1))) ?></span>
                            <span class="gy-libcard__author"><?= e($item['author']) ?></span>
                            <?php if ((int) $item['copied'] === 1) : ?>
                                <span class="gy-flag gy-flag--ok"><?= icon('check') ?> la copiaste</span>
                            <?php elseif ((int) $item['library_copies'] > 0) : ?>
                                <span class="gy-flag"><?= icon('copy') ?> <?= e(plural((int) $item['library_copies'], 'copia', 'copias')) ?></span>
                            <?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($pages > 1) : ?>
        <nav class="gy-pager" aria-label="Páginas de la biblioteca">
            <?php if ($filters['page'] > 1) : ?>
                <a class="btn btn--secondary" href="<?= e($libUrl(['pagina' => (string) ($filters['page'] - 1)])) ?>#comunidad"><?= icon('chevron-left') ?> Anteriores</a>
            <?php endif; ?>
            <span class="gy-pager__info">Página <?= e((string) min($filters['page'], $pages)) ?> de <?= e((string) $pages) ?></span>
            <?php if ($filters['page'] < $pages) : ?>
                <a class="btn btn--secondary" href="<?= e($libUrl(['pagina' => (string) ($filters['page'] + 1)])) ?>#comunidad">Siguientes <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
