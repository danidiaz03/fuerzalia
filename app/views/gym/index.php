<?php
/**
 * Portada del módulo de gimnasio (rediseño «Patio»): «Hoy toca» arriba,
 * las herramientas en dos grupos de baldosas, los últimos entrenos y los
 * récords recientes.
 *
 * @var array<int, array<string, mixed>> $routines
 * @var array<string, mixed>|null        $openSession
 * @var array<int, array<string, mixed>> $lastSessions
 * @var array<int, array<string, mixed>> $recentRecords
 * @var int                              $weekSessions
 * @var int                              $totalSessions
 * @var array<string, mixed>|null        $latestWeight
 * @var array<string, mixed>             $deload        DeloadService::status()
 * @var array<string, mixed>|null        $topGain       WorkoutSet::biggestGains()[0]
 */

require_once __DIR__ . '/_helpers.php';

// La rutina que se usa ahora: la primera activa (listForUser las ordena así).
$gyActive = null;
foreach ($routines as $gyRoutine) {
    if ((int) $gyRoutine['is_active'] === 1) {
        $gyActive = $gyRoutine;
        break;
    }
}

$gyWeight = is_array($latestWeight ?? null) && isset($latestWeight['weight_kg'])
    ? format_number((float) $latestWeight['weight_kg'], 1) . ' kg'
    : 'Anota y mira la tendencia';

$gyGain = is_array($topGain ?? null)
    ? $topGain['name'] . ', +' . format_number((float) $topGain['percent'], 0) . ' %'
    : 'Gráficas y récords';

$gymTools = [
    'Entrenar' => [
        ['/gym/rutinas',    'list',     'Mis rutinas',    $gyActive !== null ? (string) $gyActive['name'] : 'Tus días de entreno'],
        ['/gym/biblioteca', 'book',     'Rutinas listas', 'Para copiar y usar'],
        ['/gym/ejercicios', 'dumbbell', 'Ejercicios',     'Con la técnica en vídeo'],
        ['/gym/movilidad',  'mobility', 'Movilidad',      'Estiramientos guiados'],
        ['/gym/cardio',     'heart',    'Cardio',         'Correr, bici, andar'],
        ['/gym/maximos',    'target',   'Test de fuerza', 'Para ajustar tus kilos'],
    ],
    'Tu progreso' => [
        ['/gym/progreso',          'chart',    'Progreso',    $gyGain],
        ['/gym/historial',         'clock',    'Historial',   'Todos tus entrenos'],
        ['/gym/progreso#records',  'trophy',   'Mis máximos', 'Lo más que has levantado'],
        ['/cuerpo',                'body',     'Cuerpo',      'Medidas y fotos'],
        ['/gym/peso',              'scale',    'Peso',        $gyWeight],
        ['/metas',                 'flag',     'Metas',       'Lo que quieres lograr'],
    ],
];
?>
<div class="page-head gy-ph gy-main-head">
    <div class="page-head__main">
        <h1 class="page-title">Gym</h1>
    </div>
</div>

<div class="gy-page gy-home">
    <div class="gy-home__hoy">
        <?php require VIEWS_PATH . '/partials/hoy.php'; ?>
        <?php require VIEWS_PATH . '/partials/descarga.php'; ?>
    </div>

    <div class="gy-home__tools">
        <?php $toolIndex = 0; ?>
        <?php foreach ($gymTools as $toolGroup => $toolList) : ?>
            <?php $toolIndex++; ?>
            <section class="gy-sec" aria-labelledby="tg-<?= e((string) $toolIndex) ?>">
                <h2 class="gy-sec__title" id="tg-<?= e((string) $toolIndex) ?>"><?= e($toolGroup) ?></h2>
                <div class="gy-tiles">
                    <?php foreach ($toolList as [$toolHref, $toolIcon, $toolLabel, $toolHint]) : ?>
                        <a class="gy-tile" href="<?= e(url($toolHref)) ?>">
                            <span class="gy-tile__icon"><?= icon($toolIcon) ?></span>
                            <span class="gy-tile__text">
                                <strong><?= e($toolLabel) ?></strong>
                                <small><?= e($toolHint) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="gy-home__side">
        <section class="gy-sec" aria-labelledby="gy-last">
            <div class="gy-sec__head">
                <h2 class="gy-sec__title" id="gy-last">Últimos entrenos</h2>
                <?php if ($lastSessions !== []) : ?>
                    <a class="gy-sec__link" href="<?= e(url('/gym/historial')) ?>">Ver todos</a>
                <?php endif; ?>
            </div>

            <?php if ($lastSessions === []) : ?>
                <div class="gy-empty">
                    <p>Aún no has registrado ningún entreno.</p>
                    <a class="btn btn--secondary" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Registrar el primero</a>
                </div>
            <?php else : ?>
                <div class="gy-list">
                    <?php foreach (array_slice($lastSessions, 0, 3) as $session) : ?>
                        <?php
                        $gyMobility = ($session['kind'] ?? 'strength') === 'mobility';
                        $gyMin      = WorkoutSession::durationMinutes($session);
                        $gyBits     = [gy_when((string) $session['session_date'])];
                        if ($gyMin !== null) {
                            $gyBits[] = $gyMin . ' min';
                        }
                        if ($gyMobility) {
                            $gyBits[] = 'movilidad';
                        } else {
                            $gyBits[] = plural((int) $session['sets_count'], 'serie', 'series');
                        }
                        ?>
                        <a class="gy-row" href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>">
                            <span class="gy-row__main">
                                <span class="gy-row__t"><?= e($session['title'] ?: ($session['day_name'] ?? 'Entreno')) ?></span>
                                <span class="gy-row__s">
                                    <?= e(implode(' · ', $gyBits)) ?>
                                    <?php if ($session['finished_at'] === null) : ?>
                                        · <span class="gy-flag gy-flag--warn"><?= icon('clock') ?> sin cerrar</span>
                                    <?php endif; ?>
                                </span>
                            </span>
                            <span class="gy-row__chev"><?= icon('chevron-right') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="gy-sec" aria-labelledby="gy-recs">
            <h2 class="gy-sec__title" id="gy-recs">Récords recientes</h2>

            <?php if ($recentRecords === []) : ?>
                <p class="gy-empty">Registra algunos entrenos y aquí verás tus mejores marcas.</p>
            <?php else : ?>
                <?php foreach (array_slice($recentRecords, 0, 3) as $record) : ?>
                    <div class="gy-rec">
                        <span class="gy-rec__icon"><?= icon('trophy') ?></span>
                        <span class="gy-row__main">
                            <span class="gy-row__t"><?= e($record['exercise_name']) ?></span>
                            <span class="gy-row__s">
                                <?= e(format_number((float) $record['weight_kg'], 1)) ?> kg × <?= e((string) $record['reps']) ?>
                                · fuerza estimada <?= e(format_number((float) $record['estimated_1rm'], 1)) ?> kg
                            </span>
                        </span>
                        <span class="gy-rec__when"><?= e(gy_when((string) $record['session_date'])) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</div>
