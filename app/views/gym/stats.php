<?php
/**
 * Progreso: gráficas de fuerza, volumen y récords.
 * Los datos se cargan por fetch desde /api/gym/stats/...
 *
 * @var array<int, array<string, mixed>> $trained
 * @var int   $selectedId
 * @var array<int, array<string, mixed>> $records
 * @var array<int, array<string, mixed>> $recentRecords récords anotados al cerrar cada entreno
 * @var array<int, array<string, mixed>> $muscleVolume
 * @var int   $sessionsWeek
 * @var int   $sessionsMonth
 * @var int   $totalSessions
 * @var array<string, mixed> $heatmap
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Progreso</h1>
        <p class="page-lead">Cuánto entrenas, cuánta fuerza ganas y qué músculos trabajas.</p>
    </div>
</div>

<?php if (($gains ?? []) !== []) : ?>
    <?php $mejor = $gains[0]; ?>
    <!-- Lo más motivador primero: cuánto más fuerte eres que el primer día -->
    <section class="gain-hero" aria-labelledby="gain-title">
        <p class="gain-hero__kicker"><?= icon('arrow-up') ?> Tu mayor avance</p>
        <h2 class="gain-hero__title" id="gain-title"><?= e($mejor['name']) ?></h2>
        <p class="gain-hero__numbers">
            <span><?= e(format_number($mejor['from'], 1)) ?> kg</span>
            <?= icon('arrow-right') ?>
            <strong><?= e(format_number($mejor['to'], 1)) ?> kg</strong>
            <span class="gain-hero__pct">+<?= e(format_number($mejor['percent'], 0)) ?> %</span>
        </p>
        <p class="gain-hero__note">Fuerza estimada desde tu primer día con este ejercicio (<?= e(format_date($mejor['since'])) ?>).</p>
        <?php if (count($gains) > 1) : ?>
            <ul class="gain-hero__more">
                <?php foreach (array_slice($gains, 1) as $otro) : ?>
                    <li><?= e($otro['name']) ?> <strong>+<?= e(format_number($otro['percent'], 0)) ?> %</strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card card--compact">
    <div class="stats">
        <div class="stat">
            <span class="stat__label">Últimos 7 días</span>
            <span class="stat__value"><?= e((string) $sessionsWeek) ?></span>
            <span class="stat__unit">entrenos</span>
        </div>
        <div class="stat">
            <span class="stat__label">Últimos 30 días</span>
            <span class="stat__value"><?= e((string) $sessionsMonth) ?></span>
            <span class="stat__unit">entrenos</span>
        </div>
        <div class="stat stat--highlight">
            <span class="stat__label">Total</span>
            <span class="stat__value"><?= e((string) $totalSessions) ?></span>
            <span class="stat__unit">sesiones</span>
        </div>
        <div class="stat">
            <span class="stat__label">Ejercicios</span>
            <span class="stat__value"><?= e((string) count($trained)) ?></span>
            <span class="stat__unit">entrenados</span>
        </div>
    </div>
</section>

<!-- Mapa de calor anual: un cuadrito por día del último año -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('calendar') ?> Tu año de entrenos</h2>
    </div>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Racha actual</span>
            <span class="stat__value"><?= e((string) $heatmap['current_streak']) ?></span>
            <span class="stat__unit">días seguidos</span>
        </div>
        <div class="stat">
            <span class="stat__label">Mejor racha</span>
            <span class="stat__value"><?= e((string) $heatmap['best_streak']) ?></span>
            <span class="stat__unit">días seguidos</span>
        </div>
        <div class="stat">
            <span class="stat__label">Días entrenados</span>
            <span class="stat__value"><?= e((string) $heatmap['trained_days']) ?></span>
            <span class="stat__unit">en el último año</span>
        </div>
    </div>

    <div class="heatmap">
        <div class="heatmap__scroll">
            <?= $heatmap['svg'] ?>
        </div>

        <p class="heatmap__legend">
            <span class="heatmap__legend-text">Menos</span>
            <?= TrainingHeatmapService::legend() ?>
            <span class="heatmap__legend-text">Más</span>
        </p>
    </div>

    <p class="card__note">
        Cada cuadrito es un día: cuanto más oscuro, más series hiciste.
        Pasa el ratón (o mantén pulsado) por encima para ver el detalle.
    </p>
</section>

<?php if ($trained === []) : ?>
    <section class="card">
        <p class="empty-state">
            Todavía no hay datos que graficar.
            <a href="<?= e(url('/gym/entrenar')) ?>">Registra un entreno</a> y vuelve por aquí.
        </p>
    </section>
<?php else : ?>

    <!-- Progreso por ejercicio -->
    <section class="card">
        <h2 class="card__title">Progreso por ejercicio</h2>

        <div class="field-row">
            <div class="field">
                <label for="chart-exercise">Ejercicio</label>
                <select id="chart-exercise">
                    <?php foreach ($trained as $exercise) : ?>
                        <option value="<?= e((string) $exercise['id']) ?>"
                            <?= (int) $exercise['id'] === $selectedId ? 'selected' : '' ?>>
                            <?= e($exercise['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="chart-range">Periodo</label>
                <select id="chart-range">
                    <option value="90">Últimos 3 meses</option>
                    <option value="180">Últimos 6 meses</option>
                    <option value="365" selected>Último año</option>
                    <option value="1825">Todo</option>
                </select>
            </div>
        </div>

        <div class="chart-wrap">
            <canvas id="chart-progress" height="260" aria-label="Evolución de la fuerza estimada y el peso máximo"></canvas>
        </div>
        <p class="card__note">
            Fuerza estimada: el peso que podrías levantar una sola vez, calculado con tus series de hasta 15 repeticiones.
        </p>
    </section>

    <!-- Volumen semanal -->
    <section class="card">
        <h2 class="card__title">Kilos levantados por semana</h2>
        <div class="chart-wrap">
            <canvas id="chart-volume" height="240" aria-label="Kilos levantados por semana"></canvas>
        </div>
        <p class="card__note">Peso × repeticiones de todas tus series, sin el calentamiento. Si sube, estás haciendo más trabajo.</p>
    </section>

    <!-- Reparto por grupo muscular -->
    <section class="card">
        <h2 class="card__title">Qué músculos trabajas (últimas 4 semanas)</h2>

        <?php if ($muscleVolume === []) : ?>
            <div class="empty-state">
                <p>Sin entrenos en los últimos 28 días.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Registrar entreno</a>
            </div>
        <?php else : ?>
            <div class="chart-wrap chart-wrap--small">
                <canvas id="chart-muscle" height="240" aria-label="Kilos levantados por grupo muscular"></canvas>
            </div>

            <ul class="list list--compact">
                <?php foreach ($muscleVolume as $row) : ?>
                    <li class="list__item">
                        <span><?= e(Exercise::groupLabel($row['muscle_group'])) ?></span>
                        <span class="list__meta">
                            <?= e(format_number((float) $row['volume'], 0)) ?> kg
                            · <?= e((string) $row['total_sets']) ?> series
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Récords conseguidos al cerrar un entreno -->
    <?php if ($recentRecords !== []) : ?>
        <section class="card">
            <h2 class="card__title"><?= icon('trophy') ?> Últimos récords conseguidos</h2>
            <p class="card__note">
                Se anotan solos al finalizar un entreno, cuando superas tu marca anterior
                en ese ejercicio.
            </p>

            <ul class="list list--compact record-list">
                <?php foreach ($recentRecords as $record) : ?>
                    <li class="list__item record-item">
                        <div>
                            <span class="list__title">
                                <?= icon('trophy') ?> <?= e($record['exercise_name']) ?>
                            </span>
                            <p class="list__meta">
                                <?= e(PersonalRecord::kindLabel((string) $record['kind'])) ?>
                                · <?= e(format_date(substr((string) $record['achieved_at'], 0, 10))) ?>
                            </p>
                        </div>
                        <span class="record-item__value">
                            <?= e(format_number((float) $record['value'], 1)) ?>
                            <small><?= e(PersonalRecord::kindUnit((string) $record['kind'])) ?></small>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <!-- Récords -->
    <section class="card">
        <h2 class="card__title">Récords personales</h2>

        <?php if ($records === []) : ?>
            <p class="empty-state">Aún no hay récords estimados.</p>
        <?php else : ?>
            <table class="sets-table sets-table--wrap records-table">
                <thead>
                    <tr>
                        <th scope="col">Ejercicio</th>
                        <th scope="col">Fuerza est.</th>
                        <th scope="col">Peso máx.</th>
                        <th scope="col">Último</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $record) : ?>
                        <tr>
                            <td>
                                <?= e($record['exercise_name']) ?>
                                <span class="tag tag--muted"><?= e(Exercise::groupLabel($record['muscle_group'])) ?></span>
                            </td>
                            <td><strong><?= e(format_number((float) $record['best_1rm'], 1)) ?> kg</strong></td>
                            <td><?= e(format_number((float) $record['top_weight'], 1)) ?> kg</td>
                            <td><?= e(format_date($record['last_date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<?php endif; ?>

<!-- ============================================================ -->
<!-- cardio-y-salud: sueño y cardio                               -->
<!-- ============================================================ -->
<section class="card card--compact">
    <div class="card__header">
        <h2 class="card__title"><?= icon('moon') ?> Sueño y entrenamiento</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/salud/sueno')) ?>">Sueño</a>
    </div>

    <p class="card__note"><?= e((string) ($sleepVsVolume['message'] ?? '')) ?></p>

    <?php if (!empty($sleepVsVolume['ok'])) : ?>
        <div class="stats">
            <div class="stat">
                <span class="stat__label">Durmiendo bien</span>
                <span class="stat__value"><?= e(format_number((float) $sleepVsVolume['volume_good'], 0)) ?></span>
                <span class="stat__unit">kg/semana · <?= e(plural((int) $sleepVsVolume['weeks_good'], 'semana', 'semanas')) ?></span>
            </div>
            <div class="stat">
                <span class="stat__label">Durmiendo poco</span>
                <span class="stat__value"><?= e(format_number((float) $sleepVsVolume['volume_poor'], 0)) ?></span>
                <span class="stat__unit">kg/semana · <?= e(plural((int) $sleepVsVolume['weeks_poor'], 'semana', 'semanas')) ?></span>
            </div>
        </div>
        <p class="card__note">
            Es una comparación de medias, no una ley: hay semanas malas por mil motivos.
            Pero si la diferencia se repite, dormir es el entrenamiento invisible.
        </p>
    <?php endif; ?>
</section>

<section class="card card--compact">
    <div class="card__header">
        <h2 class="card__title"><?= icon('flame') ?> Cardio (28 días)</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/cardio')) ?>">Cardio</a>
    </div>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Minutos</span>
            <span class="stat__value"><?= e((string) (int) ($cardioWeeks['minutes'] ?? 0)) ?></span>
            <span class="stat__unit">en <?= e(plural((int) ($cardioWeeks['sessions'] ?? 0), 'sesión', 'sesiones')) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Distancia</span>
            <span class="stat__value"><?= e(format_number((float) ($cardioWeeks['km'] ?? 0), 1)) ?></span>
            <span class="stat__unit">km</span>
        </div>
        <div class="stat">
            <span class="stat__label">Calorías</span>
            <span class="stat__value"><?= e(format_number((float) ($cardioWeeks['kcal'] ?? 0), 0)) ?></span>
            <span class="stat__unit">kcal estimadas</span>
        </div>
    </div>
</section>
