<?php
/**
 * Cardio y actividades: registro rápido, resumen de la semana, gráfica
 * de minutos por semana e historial.
 *
 * @var array<int, array<string, mixed>> $activities
 * @var array{sessions:int, minutes:int, km:float, kcal:int} $week
 * @var array{sessions:int, minutes:int, km:float, kcal:int} $month
 * @var int   $weekMinutes
 * @var array<int, array{kind:string, minutes:int, sessions:int}> $byKind
 * @var float|null $weightKg
 */
$meta    = Activity::WHO_WEEKLY_MINUTES;
$percent = min(100, $meta > 0 ? round(($weekMinutes / $meta) * 100, 1) : 0.0);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Cardio</h1>
        <p class="page-lead">
            Lo que se mide en minutos y kilómetros: correr, bici, nadar, caminar, remo o HIIT.
            Si no anotas las calorías, se estiman por MET con tu peso y tu ritmo.
        </p>
    </div>
</div>

<div class="actions-row">
    <a class="btn btn--secondary" href="<?= e(url('/gym/progreso')) ?>"><?= icon('chart') ?> Progreso</a>
    <a class="btn btn--secondary" href="<?= e(url('/salud/sueno')) ?>"><?= icon('moon') ?> Sueño</a>
    <a class="btn btn--secondary" href="<?= e(url('/perfil/conexiones')) ?>"><?= icon('smartphone') ?> Conectar con Salud</a>
</div>

<!-- Resumen -->
<section class="card card--compact">
    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Esta semana</span>
            <span class="stat__value"><?= e((string) $weekMinutes) ?></span>
            <span class="stat__unit">min (OMS: <?= e((string) $meta) ?>)</span>
        </div>
        <div class="stat">
            <span class="stat__label">7 días</span>
            <span class="stat__value"><?= e(format_number($week['km'], 1)) ?></span>
            <span class="stat__unit">km en <?= e(plural($week['sessions'], 'sesión', 'sesiones')) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">30 días</span>
            <span class="stat__value"><?= e((string) $month['minutes']) ?></span>
            <span class="stat__unit">min · <?= e(format_number($month['km'], 1)) ?> km</span>
        </div>
        <div class="stat">
            <span class="stat__label">Calorías 30 días</span>
            <span class="stat__value"><?= e(format_number((float) $month['kcal'], 0)) ?></span>
            <span class="stat__unit">kcal estimadas</span>
        </div>
    </div>

    <div class="cardio-bar" role="img"
         aria-label="<?= e((string) $weekMinutes) ?> de <?= e((string) $meta) ?> minutos recomendados">
        <div class="cardio-bar__fill<?= $weekMinutes >= $meta ? ' cardio-bar__fill--done' : '' ?>"
             style="width: <?= e((string) $percent) ?>%"></div>
    </div>
    <p class="card__note">
        La OMS recomienda <?= e((string) $meta) ?> minutos de actividad moderada a la semana.
        Es un mínimo para la salud, no una nota: andar deprisa cuenta.
    </p>
</section>

<!-- Registro rápido -->
<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Anotar una actividad</h2>

    <form method="post" action="<?= e(url('/gym/cardio')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Tipo</legend>
            <div class="radio-group kind-group">
                <?php foreach (MetCalculator::KINDS as $key => $info) : ?>
                    <label class="radio-card radio-card--icon">
                        <input type="radio" name="kind" value="<?= e($key) ?>"
                               <?= old('kind', 'run') === $key ? 'checked' : '' ?>>
                        <span><?= icon($info['icon']) ?> <?= e($info['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('kind')) : ?><p class="field__error"><?= e(error_for('kind')) ?></p><?php endif; ?>
        </fieldset>

        <div class="field-row">
            <div class="field">
                <label for="duration_min">Duración (min)</label>
                <input type="number" id="duration_min" name="duration_min" min="1" max="1440" step="1"
                       inputmode="numeric" required value="<?= e(old('duration_min')) ?>"
                       class="<?= has_error('duration_min') ? 'has-error' : '' ?>">
                <?php if (has_error('duration_min')) : ?><p class="field__error"><?= e(error_for('duration_min')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="activity_date">Fecha</label>
                <input type="date" id="activity_date" name="activity_date" max="<?= e(today()) ?>"
                       value="<?= e(old('activity_date', today())) ?>"
                       class="<?= has_error('activity_date') ? 'has-error' : '' ?>">
                <?php if (has_error('activity_date')) : ?><p class="field__error"><?= e(error_for('activity_date')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="distance_km">Distancia (km) — opcional</label>
                <input type="number" id="distance_km" name="distance_km" min="0.01" max="500" step="0.01"
                       inputmode="decimal" value="<?= e(old('distance_km')) ?>"
                       class="<?= has_error('distance_km') ? 'has-error' : '' ?>">
                <p class="field__hint">Con la distancia se calcula el ritmo y se afina la estimación de calorías.</p>
                <?php if (has_error('distance_km')) : ?><p class="field__error"><?= e(error_for('distance_km')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="avg_hr">Pulso medio (ppm) — opcional</label>
                <input type="number" id="avg_hr" name="avg_hr" min="30" max="240" step="1"
                       inputmode="numeric" value="<?= e(old('avg_hr')) ?>"
                       class="<?= has_error('avg_hr') ? 'has-error' : '' ?>">
                <?php if (has_error('avg_hr')) : ?><p class="field__error"><?= e(error_for('avg_hr')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="kcal">Calorías — opcional</label>
                <input type="number" id="kcal" name="kcal" min="1" max="10000" step="1"
                       inputmode="numeric" value="<?= e(old('kcal')) ?>"
                       class="<?= has_error('kcal') ? 'has-error' : '' ?>">
                <p class="field__hint">Si lo dejas vacío se estiman por MET. Si tu reloj te da un número, ese manda.</p>
                <?php if (has_error('kcal')) : ?><p class="field__error"><?= e(error_for('kcal')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="notes">Notas — opcional</label>
                <input type="text" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>">
            </div>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar actividad</button>
    </form>

    <p class="card__note">
        <?= icon('info') ?>
        Las calorías salen de la fórmula de los MET: <code>MET × 3,5 × peso × minutos / 200</code>.
        <?php if ($weightKg === null) : ?>
            Todavía no has anotado tu peso, así que se usan 70 kg:
            <a href="<?= e(url('/gym/peso')) ?>">anótalo</a> y la estimación será tuya de verdad.
        <?php else : ?>
            Ahora mismo se usan tus <?= e(format_number($weightKg, 1)) ?> kg.
        <?php endif; ?>
        La tabla de MET está en el README.
    </p>
</section>

<!-- Gráfica de minutos por semana -->
<?php if ($activities !== []) : ?>
    <section class="card">
        <h2 class="card__title">Minutos por semana</h2>
        <div class="chart-wrap">
            <canvas id="chart-cardio" height="240" aria-label="Minutos de cardio por semana"></canvas>
        </div>
        <p class="card__note">La línea marca los <?= e((string) $meta) ?> minutos semanales de la OMS.</p>
    </section>
<?php endif; ?>

<!-- Reparto por tipo -->
<?php if ($byKind !== []) : ?>
    <section class="card card--compact">
        <h2 class="card__title">En qué se te van los minutos (28 días)</h2>
        <ul class="list list--compact">
            <?php foreach ($byKind as $row) : ?>
                <li class="list__item">
                    <span><?= icon(MetCalculator::iconName($row['kind'])) ?> <?= e(MetCalculator::label($row['kind'])) ?></span>
                    <span class="list__meta">
                        <strong><?= e((string) $row['minutes']) ?> min</strong>
                        · <?= e(plural($row['sessions'], 'sesión', 'sesiones')) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Historial -->
<section class="card">
    <h2 class="card__title">Historial</h2>

    <?php if ($activities === []) : ?>
        <p class="empty-state">
            Todavía no has anotado ninguna actividad. Sale con anotar el último paseo.
        </p>
    <?php else : ?>
        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Duración</th>
                    <th scope="col">Distancia</th>
                    <th scope="col">Ritmo</th>
                    <th scope="col">kcal</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity) : ?>
                    <?php
                    $seconds = (int) $activity['duration_sec'];
                    $meters  = $activity['distance_m'] === null ? null : (int) $activity['distance_m'];
                    $pace    = MetCalculator::paceLabel($seconds, $meters);
                    ?>
                    <tr>
                        <td><?= e(format_date((string) $activity['activity_date'])) ?></td>
                        <td>
                            <?= icon(MetCalculator::iconName((string) $activity['kind'])) ?>
                            <?= e(MetCalculator::label((string) $activity['kind'])) ?>
                            <?php if ((string) $activity['source'] !== 'manual') : ?>
                                <span class="tag tag--info">iPhone</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e((string) (int) round($seconds / 60)) ?> min</strong></td>
                        <td><?= $meters === null ? '—' : e(format_number($meters / 1000, 2)) . ' km' ?></td>
                        <td><?= $pace === null ? '—' : e($pace) ?></td>
                        <td>
                            <?= $activity['kcal'] === null ? '—' : e(format_number((float) $activity['kcal'], 0)) ?>
                            <?php if ($activity['avg_hr'] !== null) : ?>
                                <span class="list__meta"><?= e((string) $activity['avg_hr']) ?> ppm</span>
                            <?php endif; ?>
                        </td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/gym/cardio/' . $activity['id'] . '/borrar')) ?>"
                                  class="inline-form" data-confirm="¿Borrar esta actividad?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar actividad">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php if ($activities !== []) : ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/salud.js')) ?>" defer></script>
<?php endif; ?>
