<?php
/**
 * Biblioteca de rutinas: las plantillas de Fuerzalia y las que ha
 * publicado la gente, con filtros. Ver RoutineLibraryService.
 *
 * @var array{q:string, days:string, level:string, sort:string, page:int} $filters
 * @var array<int, array<string, mixed>> $items
 * @var int  $total
 * @var int  $pages
 * @var array<string, array<string, mixed>> $templates RoutineTemplateService::TEMPLATES
 * @var bool $filtered
 * @var bool $isAdmin
 */

$diasEtiqueta = ['2' => '1 o 2 días', '3' => '3 días', '4' => '4 días', '5+' => '5 o más'];

// Enlace a otra página conservando los filtros.
$paginaUrl = static function (int $page) use ($filters): string {
    $query = array_filter([
        'q'      => $filters['q'],
        'dias'   => $filters['days'],
        'nivel'  => $filters['level'],
        'orden'  => $filters['sort'] === 'recientes' ? 'recientes' : '',
        'pagina' => $page > 1 ? (string) $page : '',
    ], static fn (string $value): bool => $value !== '');

    return url('/gym/biblioteca') . ($query === [] ? '' : '?' . http_build_query($query));
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Biblioteca de rutinas</h1>
        <p class="page-lead">
            Rutinas listas para copiar: las plantillas de Fuerzalia y las que comparte la gente.
            La copia es tuya desde el primer momento, así que puedes cambiarla entera.
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/rutinas')) ?>"><?= icon('list') ?> Mis rutinas</a>
    </div>
</div>

<?php if (!$filtered && $filters['page'] === 1) : ?>
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">De Fuerzalia</h2>
        </div>
        <p class="card__note">Tres estructuras clásicas con series, repeticiones y descansos pensados para empezar.</p>

        <div class="library-templates">
            <?php foreach ($templates as $key => $template) : ?>
                <article class="library-template">
                    <div class="library-template__head">
                        <h3 class="library-template__title"><?= e($template['name']) ?></h3>
                        <span class="tag tag--muted"><?= e($template['days_label']) ?></span>
                    </div>
                    <p class="list__meta"><?= e($template['summary']) ?></p>
                    <p class="list__meta"><em><?= e($template['for']) ?></em></p>

                    <form method="post" action="<?= e(url('/gym/biblioteca/plantillas/' . $key)) ?>" class="library-template__action">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('copy') ?> Copiar a mis rutinas</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="card">
    <div class="card__header">
        <h2 class="card__title">De la comunidad</h2>
        <span class="quota"><?= e(plural($total, 'rutina', 'rutinas')) ?></span>
    </div>

    <form method="get" action="<?= e(url('/gym/biblioteca')) ?>" class="filter-form library-filter">
        <div class="field">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" maxlength="60" placeholder="Full body, PPL, glúteo…">
        </div>

        <div class="field">
            <label for="dias">Días por semana</label>
            <select id="dias" name="dias">
                <option value="">Cualquiera</option>
                <?php foreach ($diasEtiqueta as $value => $label) : ?>
                    <option value="<?= e($value) ?>" <?= $filters['days'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="nivel">Nivel</label>
            <select id="nivel" name="nivel">
                <option value="">Cualquiera</option>
                <?php foreach (RoutineLibraryService::LEVELS as $value => $label) : ?>
                    <option value="<?= e($value) ?>" <?= $filters['level'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="orden">Orden</label>
            <select id="orden" name="orden">
                <option value="">Populares</option>
                <option value="recientes" <?= $filters['sort'] === 'recientes' ? 'selected' : '' ?>>Recientes</option>
            </select>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--secondary"><?= icon('search') ?> Filtrar</button>
            <?php if ($filtered || $filters['sort'] === 'recientes') : ?>
                <a class="btn btn--ghost" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('x') ?> Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($items === []) : ?>
        <p class="empty-state mt-md">
            <?php if ($filtered) : ?>
                Ninguna rutina publicada encaja con esos filtros.
            <?php else : ?>
                Todavía no hay rutinas publicadas. Abre una de <a href="<?= e(url('/gym/rutinas')) ?>">tus rutinas</a>
                y pulsa «Publicar en la biblioteca» para ser la primera persona.
            <?php endif; ?>
        </p>
    <?php else : ?>
        <ul class="list mt-md">
            <?php foreach ($items as $item) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/gym/biblioteca/' . $item['id'])) ?>"><?= e($item['name']) ?></a>
                        <?php if (!empty($item['library_level'])) : ?>
                            <span class="tag tag--muted"><?= e(RoutineLibraryService::levelLabel((string) $item['library_level'])) ?></span>
                        <?php endif; ?>
                        <?php if ((int) $item['copied'] === 1) : ?>
                            <span class="tag tag--success">ya la copiaste</span>
                        <?php endif; ?>

                        <p class="list__meta">
                            de <?= e($item['author']) ?>
                            · <?= e(plural((int) $item['days_count'], 'día', 'días')) ?>
                            · <?= e(plural((int) $item['exercises_count'], 'ejercicio', 'ejercicios')) ?>
                            <?php if ((int) $item['library_copies'] > 0) : ?>
                                · <?= e(plural((int) $item['library_copies'], 'copia', 'copias')) ?>
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($item['description'])) : ?>
                            <p class="list__meta"><?= e(mb_strimwidth((string) $item['description'], 0, 140, '…')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/biblioteca/' . $item['id'])) ?>"><?= icon('eye') ?> Ver</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($pages > 1) : ?>
    <nav class="pagination" aria-label="Paginación de la biblioteca">
        <?php if ($filters['page'] > 1) : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e($paginaUrl($filters['page'] - 1)) ?>"><?= icon('arrow-left') ?> Anteriores</a>
        <?php endif; ?>

        <span class="pagination__info">Página <?= e((string) min($filters['page'], $pages)) ?> de <?= e((string) $pages) ?></span>

        <?php if ($filters['page'] < $pages) : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e($paginaUrl($filters['page'] + 1)) ?>">Siguientes <?= icon('arrow-right') ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
