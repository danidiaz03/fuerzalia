<?php
/**
 * Test de fuerza (rediseño «Patio»). Dos caras de la misma pantalla:
 *
 *  - /bienvenida/fuerza  paso 3 de 4 de la bienvenida, «¿Con qué pesos
 *                        empiezas?»: una ficha por ejercicio con peso y
 *                        veces, y «Empezarás con X kg» al vuelo.
 *  - /gym/maximos        «Mis máximos»: el último máximo estimado de cada
 *                        ejercicio y el test paso a paso, un ejercicio por
 *                        pantalla (acceso.js; sin JS se ven todos juntos).
 *
 * Ambos envían peso[id] y reps[id] a StrengthTestController::save.
 *
 * @var array<int, array<string, mixed>> $exercises ejercicios básicos disponibles
 * @var bool                             $onboard   true si viene de la bienvenida
 * @var array<int, array<string, mixed>> $records   últimos 1RM estimados guardados
 * @var array<int, array<string, mixed>> $repMaxes  mejor peso por repeticiones de cada ejercicio
 *                                                  (RepMaxService::forUser; solo en /gym/maximos)
 */

$accion = $onboard ? url('/bienvenida/fuerza') : url('/gym/maximos');
$minimo = StrengthTestService::MIN_EXERCISES;

/** «hoy», «ayer» o la fecha. */
$cuando = static function (string $fecha): string {
    $dia = substr($fecha, 0, 10);
    if ($dia === date('Y-m-d')) {
        return 'hoy';
    }
    if ($dia === date('Y-m-d', strtotime('-1 day'))) {
        return 'ayer';
    }
    return format_date($dia);
};
?>
<?php if ($onboard) : ?>
<?php
$step     = 3;
$stepBack = '/bienvenida/objetivo';
$stepSkip = '/bienvenida/rutina';
?>
<div class="ac-screen">
    <?php require VIEWS_PATH . '/partials/onboarding-steps.php'; ?>

    <div class="ac-head">
        <h1 class="ac-title">¿Con qué pesos empiezas?</h1>
        <p class="ac-sub">Opcional. Dinos un peso que muevas bien y cuántas veces lo levantas.</p>
    </div>

    <?php if ($exercises === []) : ?>
        <div class="alert alert--info">
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <span>Tu catálogo aún no tiene los ejercicios básicos del test. Puedes saltar este paso: lo afinamos en tus primeros entrenos.</span>
        </div>
        <div class="ac-dock patio-dock">
            <a class="btn btn--primary" href="<?= e(url('/bienvenida/rutina')) ?>">Siguiente</a>
        </div>
    <?php else : ?>
        <form method="post" action="<?= e($accion) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="onboarding" value="1">

            <div class="ac-lifts">
                <?php foreach ($exercises as $exercise) : ?>
                    <?php $id = (string) $exercise['id']; ?>
                    <section class="ac-lift" data-lift aria-labelledby="lift-<?= e($id) ?>">
                        <h2 class="ac-lift__name" id="lift-<?= e($id) ?>"><?= e((string) $exercise['name']) ?></h2>
                        <p class="ac-lift__hint"><?= e((string) $exercise['hint']) ?></p>
                        <div class="ac-lift__inputs">
                            <label class="ac-inline" for="peso-<?= e($id) ?>">
                                <span class="ac-inline__label">Peso</span>
                                <input type="number" id="peso-<?= e($id) ?>" name="peso[<?= e($id) ?>]"
                                       min="0" max="1000" step="0.01" inputmode="decimal" enterkeyhint="next" placeholder="—"
                                       data-lift-kg>
                                <span class="ac-inline__unit" aria-hidden="true">kg</span>
                            </label>
                            <label class="ac-inline" for="reps-<?= e($id) ?>">
                                <span class="ac-inline__label">Veces</span>
                                <input type="number" id="reps-<?= e($id) ?>" name="reps[<?= e($id) ?>]"
                                       min="1" max="15" step="1" inputmode="numeric" enterkeyhint="next" placeholder="—"
                                       data-lift-reps>
                            </label>
                        </div>
                        <p class="ac-lift__tip" data-lift-tip aria-live="polite"></p>
                    </section>
                <?php endforeach; ?>
            </div>

            <p class="ac-note ac-note--left">
                Sin forzar: un peso con el que hagas las repeticiones limpias (hasta 15).
                Apunta al menos <?= e((string) $minimo) ?>. Si no lo sabes, salta este paso y lo afinamos en tus primeros entrenos.
            </p>

            <div class="ac-dock patio-dock">
                <button type="submit" class="btn btn--primary">Siguiente</button>
            </div>
        </form>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="ac-skip-all">
        <?= csrf_field() ?>
        <button type="submit" class="ac-link-btn">Lo hago después</button>
    </form>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>

<?php else : ?>
<?php
$hero  = $records[0] ?? null;
$resto = array_slice($records, 1);
$total = count($exercises);

// Mejores marcas por repeticiones: la del ejercicio de la tarjeta grande
// va dentro de ella; las demás, en su propia sección.
$repMaxes  = $repMaxes ?? [];
$heroMarks = null;
$otrasMarcas = [];
foreach ($repMaxes as $marcas) {
    if ($hero !== null && (int) $marcas['exercise_id'] === (int) $hero['exercise_id']) {
        $heroMarks = $marcas;
    } else {
        $otrasMarcas[] = $marcas;
    }
}

/** Rejilla «1 vez · 3 veces · …» con el mejor peso de cada columna. */
$rejilla = static function (array $best, string $titulo) use ($cuando): string {
    $html = '<ul class="gy-rm__grid" aria-label="' . e($titulo) . '">';
    foreach ($best as $reps => $mark) {
        $html .= '<li class="gy-rm__cell' . ($mark === null ? ' is-empty' : '') . '">'
            . '<span class="gy-rm__r">' . e(RepMaxService::repsLabel((int) $reps)) . '</span>';
        if ($mark === null) {
            $html .= '<strong class="gy-rm__v"><span aria-hidden="true">—</span><span class="sr-only">sin marca</span></strong>';
        } else {
            $detalle = (int) $mark['reps'] > (int) $reps
                ? ', con una serie de ' . (int) $mark['reps'] . ' repeticiones'
                : '';
            if ($mark['date'] !== null) {
                $detalle .= ', ' . $cuando((string) $mark['date']);
            }
            $html .= '<strong class="gy-rm__v">' . e(RepMaxService::formatKg((float) $mark['weight'])) . '</strong>'
                . ($detalle !== '' ? '<span class="sr-only">' . e($detalle) . '</span>' : '');
        }
        $html .= '</li>';
    }

    return $html . '</ul>';
};
?>
<div class="ac-max">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/gym', 'Gimnasio') ?>
            <h1 class="page-title">Mis máximos</h1>
        </div>
    </div>

    <?php if ($hero !== null) : ?>
        <p class="ac-max__lead">Lo más que podrías levantar una sola vez en cada ejercicio, calculado con tus pesos. Es una estimación, no un número que tengas que intentar.</p>

        <section class="ac-max__hero" aria-labelledby="max-hero">
            <div class="ac-max__hero-head">
                <h2 id="max-hero"><?= e((string) $hero['exercise_name']) ?></h2>
                <span class="ac-max__when"><?= e($cuando((string) $hero['achieved_at'])) ?></span>
            </div>
            <p class="ac-max__big"><strong><?= e(format_number((float) $hero['value'], 1)) ?> kg</strong><span>fuerza estimada</span></p>
            <p class="ac-max__start">Tu rutina empieza con <strong><?= e(format_number(StrengthTestService::startingLoad((float) $hero['value']), 1)) ?> kg</strong>.</p>
            <?php if ($heroMarks !== null) : ?>
                <div class="gy-rm gy-rm--hero">
                    <span class="gy-rm__label" id="rm-hero">Tu mejor marca según repeticiones</span>
                    <?= $rejilla($heroMarks['best'], 'Mejor peso según repeticiones en ' . $hero['exercise_name']) ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($resto !== []) : ?>
            <ul class="ac-max__list">
                <?php foreach ($resto as $record) : ?>
                    <li>
                        <a class="ac-max__row" href="<?= e(url('/gym/progreso?ejercicio=' . (int) $record['exercise_id'])) ?>">
                            <span class="ac-max__row-main">
                                <strong><?= e((string) $record['exercise_name']) ?></strong>
                                <small>
                                    Empiezas con <?= e(format_number(StrengthTestService::startingLoad((float) $record['value']), 1)) ?> kg
                                    · <?= e((string) $record['source'] === 'test' ? 'del test' : 'de tus entrenos') ?>
                                    · <?= e($cuando((string) $record['achieved_at'])) ?>
                                </small>
                            </span>
                            <span class="ac-max__row-val">
                                <strong><?= e(format_number((float) $record['value'], 1)) ?> kg</strong>
                                <small>estimada</small>
                            </span>
                            <?= icon('chevron-right') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php require __DIR__ . '/_rep-maxes.php'; ?>

        <?php if ($exercises !== []) : ?>
            <div class="ac-max__cta">
                <button type="button" class="btn btn--secondary" data-reveal="#test-fuerza" aria-expanded="true">
                    <?= icon('dumbbell') ?> Hacer el test otra vez
                </button>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <p class="ac-max__lead">
            Dinos, en <?= e((string) $minimo) ?> a <?= e((string) StrengthTestService::MAX_EXERCISES) ?> ejercicios,
            un peso que puedas mover bien y cuántas veces seguidas. Con eso calculamos tu fuerza y ponemos
            los pesos de arranque de tu rutina, para que no tengas que adivinarlos.
        </p>

        <?php if ($repMaxes !== [] && $exercises !== []) : ?>
            <div class="ac-max__cta">
                <button type="button" class="btn btn--primary" data-reveal="#test-fuerza" aria-expanded="true">
                    <?= icon('dumbbell') ?> Hacer el test
                </button>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/_rep-maxes.php'; ?>
    <?php endif; ?>

    <?php if ($exercises === []) : ?>
        <section class="card">
            <p class="empty-state">
                Tu catálogo no tiene todavía ninguno de los ejercicios básicos del test.
                <a href="<?= e(url('/gym/ejercicios')) ?>">Añade alguno</a> y vuelve por aquí.
            </p>
        </section>
    <?php else : ?>
        <?php /* Plegado si ya hay algo que enseñar (máximos o marcas); si no, el test es la pantalla. */ ?>
        <div id="test-fuerza" <?= $hero !== null || $repMaxes !== [] ? 'data-reveal-target' : '' ?>>
            <form method="post" action="<?= e($accion) ?>" class="ac-test" data-strength-wizard data-min="<?= e((string) $minimo) ?>">
                <?= csrf_field() ?>

                <div class="ac-test__progress">
                    <span class="ac-test__count" data-test-count>Ejercicio 1 de <?= e((string) $total) ?></span>
                    <div class="ac-test__bar" data-test-bar role="progressbar" aria-label="Ejercicio del test"
                         aria-valuemin="1" aria-valuemax="<?= e((string) $total) ?>" aria-valuenow="1"
                         style="--n: <?= e((string) $total) ?>">
                        <?php for ($i = 0; $i < $total; $i++) : ?><span></span><?php endfor; ?>
                    </div>
                </div>

                <p class="ac-test__intro ac-test__intro--nojs">
                    Rellena solo los que hagas (al menos <?= e((string) $minimo) ?>) y deja en blanco los demás.
                    Vale un peso cómodo que muevas entre 3 y 12 veces con buena técnica: no hace falta probar tu máximo.
                </p>

                <?php foreach ($exercises as $i => $exercise) : ?>
                    <?php
                    $id        = (string) $exercise['id'];
                    $siguiente = $exercises[$i + 1] ?? null;
                    ?>
                    <section class="ac-test__step" data-test-step aria-labelledby="test-<?= e($id) ?>">
                        <h2 class="ac-test__name" id="test-<?= e($id) ?>"><?= e((string) $exercise['name']) ?></h2>
                        <p class="ac-test__hint"><?= e((string) $exercise['hint']) ?></p>

                        <ol class="ac-test__how">
                            <li><span class="ac-test__num" aria-hidden="true">1</span><span>Calienta con la barra sola y luego con la mitad del peso.</span></li>
                            <li><span class="ac-test__num" aria-hidden="true">2</span><span>Pon un peso que muevas bien y haz todas las repeticiones que puedas sin perder la técnica.</span></li>
                            <li><span class="ac-test__num" aria-hidden="true">3</span><span>Para cuando te queden unas 2 en la recámara. Apunta peso y repeticiones.</span></li>
                        </ol>

                        <div class="ac-test__inputs">
                            <label class="ac-test__field" for="peso-<?= e($id) ?>">
                                <span>Peso</span>
                                <span class="ac-unit">
                                    <input type="number" id="peso-<?= e($id) ?>" name="peso[<?= e($id) ?>]"
                                           min="0" max="1000" step="0.01" inputmode="decimal" enterkeyhint="next" placeholder="—"
                                           data-test-kg>
                                    <span class="ac-unit__suffix" aria-hidden="true">kg</span>
                                </span>
                            </label>
                            <label class="ac-test__field" for="reps-<?= e($id) ?>">
                                <span>Repeticiones</span>
                                <span class="ac-unit">
                                    <input type="number" id="reps-<?= e($id) ?>" name="reps[<?= e($id) ?>]"
                                           min="1" max="15" step="1" inputmode="numeric" enterkeyhint="<?= $siguiente ? 'next' : 'done' ?>" placeholder="—"
                                           data-test-reps>
                                </span>
                            </label>
                        </div>

                        <div class="ac-test__estimate" data-test-estimate aria-live="polite"></div>

                        <?php if ($siguiente !== null) : ?>
                            <div class="ac-test__nav ac-dock ac-dock--two patio-dock">
                                <button type="button" class="btn btn--primary" data-test-next>Siguiente: <?= e(mb_strtolower(mb_substr((string) $siguiente['name'], 0, 1)) . mb_substr((string) $siguiente['name'], 1)) ?></button>
                                <button type="button" class="ac-link-btn ac-dock__extra" data-test-skip>Saltar este ejercicio</button>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>

                <p class="ac-test__tally" data-test-tally aria-live="polite"></p>
                <div class="ac-test__submit ac-dock patio-dock">
                    <button type="submit" class="btn btn--primary"><?= icon('check') ?> Calcular mis máximos</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($hero !== null) : ?>
        <p class="ac-max__note">Se calcula con la fórmula de Epley: peso × (1 + repeticiones ÷ 30). Tu rutina arranca con el 70 %.</p>
    <?php endif; ?>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>
<?php endif; ?>
