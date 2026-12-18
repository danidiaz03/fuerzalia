<?php
/**
 * Mis rutinas (rediseño «Patio»): la que usas ahora con sus días, las
 * demás tuyas y dónde buscar otra. «Nueva» abre una hoja con el
 * formulario de crear.
 *
 * @var array<int, array<string, mixed>> $routines
 * @var array<string, mixed>|null        $current  Routine::withDays() de la que se usa ahora
 * @var array<string, mixed>|null        $nextDay  Routine::suggestNextDay()
 */

$current = $current ?? null;
$nextDay = $nextDay ?? null;
$nextId  = $nextDay !== null ? (int) $nextDay['id'] : 0;
$others  = array_values(array_filter(
    $routines,
    static fn (array $r): bool => $current === null || (int) $r['id'] !== (int) $current['id']
));

// «Sentadilla, peso muerto rumano y prensa»
$gyExerciseLine = static function (array $exercises): string {
    $names = array_map(static fn (array $e): string => (string) $e['name'], array_slice($exercises, 0, 3));
    if ($names === []) {
        return 'Sin ejercicios todavía';
    }
    foreach ($names as $i => $name) {
        if ($i > 0) {
            $names[$i] = mb_strtolower(mb_substr($name, 0, 1)) . mb_substr($name, 1);
        }
    }
    $last = array_pop($names);
    $line = $names === [] ? $last : implode(', ', $names) . ' y ' . $last;

    return count($exercises) > 3 ? $line . ' y ' . (count($exercises) - 3) . ' más' : $line;
};

$gyCreateOpen = has_error('name');
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gym') ?>
        <h1 class="page-title">Mis rutinas</h1>
        <details class="sheet gy-sheet gy-head-act"<?= $gyCreateOpen ? ' open' : '' ?>>
            <summary class="sheet__trigger btn btn--primary gy-head-act"><?= icon('plus') ?> Nueva</summary>
            <div class="sheet__panel" role="dialog" aria-labelledby="gy-new-title">
                <div class="sheet__head">
                    <h2 class="sheet__title" id="gy-new-title">Nueva rutina</h2>
                    <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>
                <form method="post" action="<?= e(url('/gym/rutinas')) ?>" class="gy-sheet__body" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="name">Nombre</label>
                        <input type="text" id="name" name="name" maxlength="120" required enterkeyhint="next"
                               placeholder="Full body 3 días, Empuje / Tirón / Pierna…"
                               value="<?= e(old('name')) ?>"
                               class="<?= has_error('name') ? 'has-error' : '' ?>">
                        <?php if (has_error('name')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="description">Para qué es (opcional)</label>
                        <textarea id="description" name="description" rows="2" maxlength="1000"><?= e(old('description')) ?></textarea>
                    </div>
                    <p class="gy-note">Después le añades los días («Día A · Empuje», «Lunes · Pierna») y sus ejercicios.</p>
                    <button type="submit" class="btn btn--primary btn--block"><?= icon('plus') ?> Crear rutina</button>
                </form>
            </div>
        </details>
    </div>
</div>

<div class="gy-page gy-routines">
    <div class="gy-routines__main">
        <?php if ($current !== null) : ?>
            <?php
            $todayDayName = null;
            foreach ($current['days'] as $day) {
                if ((int) $day['id'] === $nextId) {
                    $todayDayName = (string) $day['name'];
                }
            }
            ?>
            <section class="gy-hero gy-current" aria-labelledby="gy-current-title">
                <p class="gy-kicker"><?= icon('check') ?> La que usas ahora</p>
                <div>
                    <h2 id="gy-current-title"><?= e($current['name']) ?></h2>
                    <p class="gy-hero__sub">
                        <?= e(plural(count($current['days']), 'día', 'días')) ?>
                        <?php if ($todayDayName !== null) : ?> · hoy toca <?= e($todayDayName) ?><?php endif; ?>
                    </p>
                </div>

                <?php if ($current['days'] === []) : ?>
                    <p class="gy-note">Todavía no tiene días. Ábrela y añade el primero.</p>
                <?php else : ?>
                    <div class="gy-days">
                        <?php foreach ($current['days'] as $day) : ?>
                            <?php $isToday = (int) $day['id'] === $nextId; ?>
                            <a class="gy-day<?= $isToday ? ' is-today' : '' ?>" href="<?= e(url('/gym/rutinas/' . $current['id'] . '#dia-' . $day['id'])) ?>">
                                <span class="gy-row__main">
                                    <span class="gy-row__t"><?= e($day['name']) ?></span>
                                    <span class="gy-row__s"><?= e($gyExerciseLine($day['exercises'])) ?></span>
                                </span>
                                <?php if ($isToday) : ?>
                                    <span class="gy-flag gy-flag--acc"><?= icon('calendar') ?> Hoy</span>
                                <?php endif; ?>
                                <span class="gy-row__chev"><?= icon('chevron-right') ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="gy-duo">
                    <a class="btn btn--secondary gy-on-tint" href="<?= e(url('/gym/rutinas/' . $current['id'])) ?>"><?= icon('edit') ?> Editar</a>
                    <a class="btn btn--secondary gy-on-tint" href="<?= e(url('/gym/rutinas/' . $current['id'] . '?compartir=1')) ?>"><?= icon('share') ?> Compartir</a>
                </div>
            </section>
        <?php elseif ($routines === []) : ?>
            <div class="gy-empty">
                <p>Todavía no tienes ninguna rutina. Crea una o copia una ya hecha: luego la cambias a tu gusto.</p>
                <a class="btn btn--primary" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Ver rutinas listas</a>
            </div>
        <?php endif; ?>

        <?php if ($others !== []) : ?>
            <section class="gy-sec" aria-labelledby="gy-others">
                <h2 class="gy-sec__title" id="gy-others"><?= $current !== null ? 'Otras rutinas tuyas' : 'Tus rutinas' ?></h2>
                <div class="gy-list gy-list--others">
                    <?php foreach ($others as $routine) : ?>
                        <?php
                        $bits = [plural((int) $routine['days_count'], 'día', 'días')];
                        if ((int) $routine['is_active'] !== 1) {
                            $bits[] = 'sin usar';
                        }
                        if (!empty($routine['published_at'])) {
                            $bits[] = 'en la biblioteca';
                        }
                        ?>
                        <div class="gy-row">
                            <a class="gy-row__main gy-row__link" href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>">
                                <span class="gy-row__t"><?= e($routine['name']) ?></span>
                                <span class="gy-row__s"><?= e(implode(' · ', $bits)) ?></span>
                            </a>
                            <?php if ((int) $routine['is_active'] !== 1) : ?>
                                <form method="post" action="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($routine['name']) ?>">
                                    <input type="hidden" name="description" value="<?= e($routine['description'] ?? '') ?>">
                                    <input type="hidden" name="is_active" value="1">
                                    <input type="hidden" name="volver" value="/gym/rutinas">
                                    <button type="submit" class="btn btn--ghost btn--sm gy-row__btn">Usar esta</button>
                                </form>
                            <?php else : ?>
                                <a class="btn btn--ghost btn--sm gy-row__btn" href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>">Abrir</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <section class="gy-sec gy-routines__find" aria-labelledby="gy-find">
        <h2 class="gy-sec__title" id="gy-find">Buscar otra</h2>
        <div class="gy-find">
            <a class="gy-tile gy-tile--sm" href="<?= e(url('/gym/biblioteca')) ?>">
                <span class="gy-tile__icon"><?= icon('book') ?></span>
                <span class="gy-tile__text"><strong>Rutinas listas</strong></span>
            </a>
            <a class="gy-tile gy-tile--sm" href="<?= e(url('/gym/rutinas/ia')) ?>">
                <span class="gy-tile__icon"><?= icon('chat') ?></span>
                <span class="gy-tile__text"><strong>Crear con IA</strong></span>
            </a>
            <a class="gy-tile gy-tile--sm" href="<?= e(url('/gym/biblioteca#comunidad')) ?>">
                <span class="gy-tile__icon"><?= icon('groups') ?></span>
                <span class="gy-tile__text"><strong>De la comunidad</strong></span>
            </a>
        </div>
        <a class="gy-link-row" href="<?= e(url('/rutinas-compartidas')) ?>">
            <?= icon('friends') ?> <span>Las que te han pasado tus amigos</span> <?= icon('chevron-right') ?>
        </a>
    </section>
</div>
