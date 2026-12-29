<?php
/**
 * Progreso (rediseño «Patio»): el mayor avance, los entrenos del mes, el
 * calendario del año, la fuerza por ejercicio, los kilos por semana, qué
 * músculos trabajas y los récords. La gráfica por ejercicio se carga por
 * fetch desde /api/gym/stats/ejercicio (charts.js); el resto va en SVG
 * hecho aquí, sin depender de JavaScript.
 *
 * @var array<int, array<string, mixed>> $trained
 * @var int   $selectedId
 * @var array<int, array<string, mixed>> $records
 * @var array<int, array<string, mixed>> $gains
 * @var array<int, array<string, mixed>> $recentRecords récords anotados al cerrar cada entreno
 * @var array<int, array<string, mixed>> $muscleVolume
 * @var int   $sessionsWeek
 * @var int   $sessionsMonth
 * @var int   $totalSessions
 * @var array<string, mixed> $heatmap
 * @var array<int, array{week_start:string, volume:float, current:bool}> $volumeWeeks
 */

require_once __DIR__ . '/_helpers.php';

$volumeWeeks = $volumeWeeks ?? [];
$gains       = $gains ?? [];

// Kilos por semana: barras en gris y la semana actual con el acento.
$gyVolMax  = max(1.0, ...array_map(static fn (array $w): float => (float) $w['volume'], $volumeWeeks ?: [['volume' => 1.0]]));
$gyVolNow  = $volumeWeeks !== [] ? (float) $volumeWeeks[count($volumeWeeks) - 1]['volume'] : 0.0;
$gyVolPrev = count($volumeWeeks) > 1 ? (float) $volumeWeeks[count($volumeWeeks) - 2]['volume'] : 0.0;

// Músculos: series de las últimas 4 semanas; los que apenas se tocan, en gris.
$gyMuscleMax = 1;
foreach ($muscleVolume as $row) {
    $gyMuscleMax = max($gyMuscleMax, (int) $row['total_sets']);
}
$gyLow = null;
foreach ($muscleVolume as $row) {
    if ((int) $row['total_sets'] < $gyMuscleMax * .25) {
        $gyLow = $row;
    }
}
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gym') ?>
        <h1 class="page-title">Progreso</h1>
    </div>
</div>

<div class="gy-page gy-prog">

    <?php if ($gains !== []) : ?>
        <?php $mejor = $gains[0]; ?>
        <section class="gy-hero gy-prog__hero gy-span2" aria-labelledby="gain-title">
            <div class="gy-prog__hero-text">
                <p class="gy-kicker"><?= icon('arrow-up') ?> Tu mayor avance</p>
                <h2 class="gy-prog__hero-name" id="gain-title"><?= e($mejor['name']) ?></h2>
                <p class="gy-prog__gain">
                    <span class="gy-prog__gain-kg"><?= e(format_number($mejor['from'], 1)) ?> → <?= e(format_number($mejor['to'], 1)) ?> kg</span>
                    <span class="gy-prog__gain-pct">+<?= e(format_number($mejor['percent'], 0)) ?> %</span>
                </p>
                <p class="gy-note">
                    Desde el <?= e(format_date($mejor['since'])) ?>. «Fuerza estimada» es el peso que podrías
                    levantar una sola vez, calculado con tus series.
                </p>
            </div>
            <svg class="gy-spark" viewBox="0 0 320 64" role="img"
                 aria-label="Evolución de la fuerza estimada en <?= e($mejor['name']) ?>"
                 data-gy-spark="<?= e((string) $mejor['exercise_id']) ?>" hidden></svg>
        </section>
    <?php endif; ?>

    <section class="gy-stats gy-prog__stats" aria-label="Entrenos recientes">
        <div class="gy-stat">
            <span class="gy-stat__v" data-count-up><?= e((string) $sessionsWeek) ?></span>
            <span class="gy-stat__l">entrenos en 7 días</span>
        </div>
        <div class="gy-stat">
            <span class="gy-stat__v" data-count-up><?= e((string) $sessionsMonth) ?></span>
            <span class="gy-stat__l">entrenos en 30 días</span>
        </div>
    </section>

    <?php if (count($gains) > 1) : ?>
        <section class="gy-sec gy-prog__more" aria-labelledby="gy-more-gains">
            <h2 class="gy-sec__title" id="gy-more-gains">Otros avances</h2>
            <div class="gy-list">
                <?php foreach (array_slice($gains, 1) as $otro) : ?>
                    <div class="gy-row">
                        <span class="gy-row__main">
                            <span class="gy-row__t"><?= e($otro['name']) ?></span>
                            <span class="gy-row__s">de <?= e(format_number($otro['from'], 1)) ?> a <?= e(format_number($otro['to'], 1)) ?> kg</span>
                        </span>
                        <span class="gy-row__num"><?= icon('arrow-up') ?>+<?= e(format_number($otro['percent'], 0)) ?> %</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Calendario del año: un cuadrito por día -->
    <section class="gy-card gy-prog__year gy-full" aria-labelledby="gy-year">
        <div class="gy-card__head">
            <h2 class="gy-card__title" id="gy-year">Tus días de entreno</h2>
            <span class="gy-sec__sub"><?= e(plural((int) $heatmap['trained_days'], 'día', 'días')) ?> en el último año</span>
        </div>

        <div class="gy-heat" data-gy-scroll-end tabindex="0" aria-label="Calendario del último año (se puede desplazar)">
            <?= $heatmap['svg'] ?>
        </div>

        <div class="gy-heat__foot">
            <p class="gy-legend">
                <span><i></i>Descanso</span>
                <span><i class="is-acc"></i>Entreno (más oscuro, más series)</span>
            </p>
            <p class="gy-note">
                Racha: <strong><?= e(plural((int) $heatmap['current_streak'], 'día', 'días')) ?></strong>
                · mejor: <strong><?= e(plural((int) $heatmap['best_streak'], 'día', 'días')) ?></strong>
            </p>
        </div>
    </section>

    <?php if ($trained === []) : ?>
        <div class="gy-empty gy-full">
            <p>Todavía no hay datos que graficar. Registra un entreno y vuelve por aquí.</p>
            <a class="btn btn--primary" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Empezar un entreno</a>
        </div>
    <?php else : ?>

        <!-- Fuerza por ejercicio -->
        <section class="gy-card gy-prog__ex gy-span2" aria-labelledby="gy-ex">
            <div class="gy-prog__ex-head">
                <h2 class="gy-card__title" id="gy-ex">Por ejercicio</h2>
                <div class="gy-prog__pickers">
                    <label class="sr-only" for="chart-exercise">Ejercicio</label>
                    <select id="chart-exercise" class="gy-select">
                        <?php foreach ($trained as $exercise) : ?>
                            <option value="<?= e((string) $exercise['id']) ?>"
                                <?= (int) $exercise['id'] === $selectedId ? 'selected' : '' ?>>
                                <?= e($exercise['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label class="sr-only" for="chart-range">Periodo</label>
                    <select id="chart-range" class="gy-select gy-select--sm">
                        <option value="90">3 meses</option>
                        <option value="180">6 meses</option>
                        <option value="365" selected>1 año</option>
                        <option value="1825">Todo</option>
                    </select>
                </div>
            </div>

            <p class="gy-prog__now" data-gy-now hidden>
                <span class="gy-prog__now-v" data-gy-now-value></span>
                <span class="gy-sec__sub" data-gy-now-label>fuerza estimada ahora</span>
            </p>

            <div class="chart-wrap gy-chart">
                <canvas id="chart-progress" height="240" aria-label="Evolución de la fuerza estimada y el peso máximo"></canvas>
            </div>
            <p class="gy-legend" data-gy-legend-assist hidden>
                <span><i class="is-acc"></i>Ayuda de la máquina: cuanto más baja, mejor</span>
            </p>
            <p class="gy-legend" data-gy-legend>
                <span><i class="is-acc"></i>Fuerza estimada</span>
                <span><i class="is-line"></i>Peso más alto levantado</span>
            </p>
        </section>

        <!-- Qué músculos trabajas -->
        <section class="gy-card gy-prog__mus" aria-labelledby="gy-mus">
            <h2 class="gy-card__title" id="gy-mus">Qué trabajas</h2>
            <p class="gy-note">Series de las últimas 4 semanas.</p>
            <?php if ($muscleVolume === []) : ?>
                <p class="gy-note">Sin entrenos en los últimos 28 días.</p>
            <?php else : ?>
                <ul class="gy-bars">
                    <?php foreach ($muscleVolume as $row) : ?>
                        <?php
                        $sets = (int) $row['total_sets'];
                        $pct  = (int) round($sets / $gyMuscleMax * 100);
                        ?>
                        <li>
                            <span class="gy-bars__n"><?= e(Exercise::groupLabel($row['muscle_group'])) ?></span>
                            <span class="gy-bars__track" aria-hidden="true"><span class="gy-bars__fill<?= $sets < $gyMuscleMax * .25 ? ' is-low' : '' ?>" style="width: <?= e((string) max(3, $pct)) ?>%"></span></span>
                            <span class="gy-bars__v"><?= e(plural($sets, 'serie', 'series')) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($gyLow !== null) : ?>
                    <p class="gy-note"><?= e(Exercise::groupLabel($gyLow['muscle_group'])) ?>: apenas lo tocas. Una o dos series al final de cada entreno bastan.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- Kilos por semana -->
        <section class="gy-card gy-prog__vol gy-span2" aria-labelledby="gy-vol">
            <h2 class="gy-card__title" id="gy-vol">Kilos levantados por semana</h2>
            <p class="gy-note">
                Suma de peso × repeticiones, sin calentamiento. Esta semana:
                <strong><?= e(format_number($gyVolNow, 0)) ?> kg</strong><?php if ($gyVolPrev > 0) : ?> (la anterior, <?= e(format_number($gyVolPrev, 0)) ?> kg)<?php endif; ?>.
            </p>
            <?php
            $gyLabel = implode(', ', array_map(
                static fn (array $w): string => format_date($w['week_start'], 'd/m') . ': ' . format_number((float) $w['volume'], 0) . ' kg',
                $volumeWeeks
            ));
            ?>
            <div class="gy-vbars" role="img" aria-label="<?= e('Kilos por semana, de la más antigua a esta: ' . $gyLabel) ?>">
                <?php foreach ($volumeWeeks as $w) : ?>
                    <?php $pct = $w['volume'] > 0 ? max(3, (int) round((float) $w['volume'] / $gyVolMax * 100)) : 0; ?>
                    <span class="gy-vbars__col" aria-hidden="true">
                        <span class="gy-vbars__bar<?= $w['current'] ? ' is-now' : '' ?><?= $pct === 0 ? ' is-zero' : '' ?>" style="height: <?= e((string) $pct) ?>%"></span>
                        <span class="gy-vbars__l"><?= e($w['current'] ? 'esta' : format_date($w['week_start'], 'd/m')) ?></span>
                    </span>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Récords -->
    <section class="gy-sec gy-prog__recs gy-full" id="records" aria-labelledby="gy-recs">
        <h2 class="gy-sec__title" id="gy-recs">Récords personales</h2>

        <?php if ($recentRecords === [] && $records === []) : ?>
            <p class="gy-empty">Aún no hay récords. Se anotan solos al cerrar un entreno en el que superas tu marca.</p>
        <?php else : ?>
            <?php if ($recentRecords !== []) : ?>
                <div class="gy-prog__rec-grid">
                    <?php foreach (array_slice($recentRecords, 0, 6) as $record) : ?>
                        <div class="gy-rec">
                            <span class="gy-rec__icon"><?= icon('trophy') ?></span>
                            <span class="gy-row__main">
                                <span class="gy-row__t"><?= e($record['exercise_name']) ?></span>
                                <span class="gy-row__s">
                                    <?= e(PersonalRecord::kindLabel((string) $record['kind'])) ?>:
                                    <?= e(format_number((float) $record['value'], 1)) ?> <?= e(PersonalRecord::kindUnit((string) $record['kind'])) ?>
                                </span>
                            </span>
                            <span class="gy-rec__when"><?= e(gy_when(substr((string) $record['achieved_at'], 0, 10))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($records !== []) : ?>
                <details class="gy-more">
                    <summary class="btn btn--secondary"><?= icon('trophy') ?> Tus máximos por ejercicio <?= icon('chevron-down', 'gy-more__chev') ?></summary>
                    <div class="gy-list">
                        <?php foreach ($records as $record) : ?>
                            <div class="gy-row">
                                <span class="gy-row__main">
                                    <span class="gy-row__t"><?= e($record['exercise_name']) ?></span>
                                    <span class="gy-row__s">
                                        <?= e(Exercise::groupLabel($record['muscle_group'])) ?>
                                        · peso más alto <?= e(format_number((float) $record['top_weight'], 1)) ?> kg
                                        · <?= e(format_date($record['last_date'])) ?>
                                    </span>
                                </span>
                                <span class="gy-row__end"><strong class="gy-strong"><?= e(format_number((float) $record['best_1rm'], 1)) ?> kg</strong></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="gy-note">La cifra de la derecha es la fuerza estimada: lo que podrías levantar una vez.</p>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <!-- cardio-y-salud: sueño y cardio -->
    <section class="gy-card gy-prog__sleep" aria-labelledby="gy-sleep">
        <div class="gy-card__head">
            <h2 class="gy-card__title" id="gy-sleep">Sueño y entrenamiento</h2>
            <a class="gy-sec__link" href="<?= e(url('/salud/sueno')) ?>">Sueño</a>
        </div>
        <p class="gy-note"><?= e((string) ($sleepVsVolume['message'] ?? '')) ?></p>

        <?php if (!empty($sleepVsVolume['ok'])) : ?>
            <div class="gy-stats">
                <div class="gy-stat">
                    <span class="gy-stat__v"><?= e(format_number((float) $sleepVsVolume['volume_good'], 0)) ?></span>
                    <span class="gy-stat__l">kg/semana durmiendo bien (<?= e(plural((int) $sleepVsVolume['weeks_good'], 'semana', 'semanas')) ?>)</span>
                </div>
                <div class="gy-stat">
                    <span class="gy-stat__v"><?= e(format_number((float) $sleepVsVolume['volume_poor'], 0)) ?></span>
                    <span class="gy-stat__l">kg/semana durmiendo poco (<?= e(plural((int) $sleepVsVolume['weeks_poor'], 'semana', 'semanas')) ?>)</span>
                </div>
            </div>
            <p class="gy-note">Es una comparación de medias, no una ley. Pero si la diferencia se repite, dormir es el entrenamiento invisible.</p>
        <?php endif; ?>
    </section>

    <section class="gy-card gy-prog__cardio" aria-labelledby="gy-cardio">
        <div class="gy-card__head">
            <h2 class="gy-card__title" id="gy-cardio">Cardio en 28 días</h2>
            <a class="gy-sec__link" href="<?= e(url('/gym/cardio')) ?>">Cardio</a>
        </div>
        <div class="gy-stats gy-stats--3">
            <div class="gy-stat">
                <span class="gy-stat__v"><?= e((string) (int) ($cardioWeeks['minutes'] ?? 0)) ?></span>
                <span class="gy-stat__l">minutos en <?= e(plural((int) ($cardioWeeks['sessions'] ?? 0), 'sesión', 'sesiones')) ?></span>
            </div>
            <div class="gy-stat">
                <span class="gy-stat__v"><?= e(format_number((float) ($cardioWeeks['km'] ?? 0), 1)) ?></span>
                <span class="gy-stat__l">km</span>
            </div>
            <div class="gy-stat">
                <span class="gy-stat__v"><?= e(format_number((float) ($cardioWeeks['kcal'] ?? 0), 0)) ?></span>
                <span class="gy-stat__l">kcal estimadas</span>
            </div>
        </div>
    </section>
</div>

<?php if ($trained !== []) : ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('js/gym-patio.js')) ?>" defer></script>
