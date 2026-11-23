<?php
/**
 * Test de fuerza inicial (entrenar-mejor).
 *
 * La misma pantalla sirve para el paso opcional de la bienvenida
 * (/bienvenida/fuerza) y para «Calcular mis máximos» (/gym/maximos).
 *
 * @var array<int, array<string, mixed>> $exercises ejercicios básicos disponibles
 * @var bool                             $onboard   true si viene de la bienvenida
 * @var array<int, array<string, mixed>> $records   últimos 1RM estimados guardados
 */

$accion = $onboard ? url('/bienvenida/fuerza') : url('/gym/maximos');

if ($onboard) {
    $step = 3;
    require VIEWS_PATH . '/partials/onboarding-steps.php';
}
?>
<div class="page-head">
    <div class="page-head__main">
        <?php if ($onboard) : ?>
            <?= back_link('/bienvenida/objetivo', 'Tu objetivo') ?>
        <?php else : ?>
            <?= back_link('/gym', 'Gimnasio') ?>
        <?php endif; ?>

        <h1 class="page-title"><?= $onboard ? '¿Ya entrenas con pesas?' : 'Calcular mis máximos' ?></h1>
        <?php if ($onboard) : ?>
        <p class="page-lead">
            Si sabes cuánto levantas en algún ejercicio, lo apuntas y tu rutina empieza con tus pesos.
            Si no, no pasa nada: empiezas suave y la aplicación te va diciendo cuándo subir.
        </p>
        <?php else : ?>
        <p class="page-lead">
            Elige entre <?= e((string) StrengthTestService::MIN_EXERCISES) ?> y
            <?= e((string) StrengthTestService::MAX_EXERCISES) ?> ejercicios y dinos, en cada uno,
            un peso que puedas levantar y cuántas veces seguidas. Con eso calculamos tu máximo
            y ponemos los pesos de arranque de tu rutina, para que no tengas que adivinarlos.
        </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($onboard) : ?>
    <!-- Bienvenida: dos caminos claros. El de principiante no pide nada. -->
    <div class="onboard-fork">
        <a class="onboard-fork__option onboard-fork__option--main" href="<?= e(url('/bienvenida/rutina')) ?>">
            <span class="onboard-fork__icon"><?= icon('sparkles') ?></span>
            <span><strong>Soy principiante</strong><small>Empiezo suave, sin apuntar nada</small></span>
            <?= icon('arrow-right') ?>
        </a>
        <button type="button" class="onboard-fork__option" data-reveal="#test-fuerza" aria-expanded="false">
            <span class="onboard-fork__icon"><?= icon('dumbbell') ?></span>
            <span><strong>Sí, apuntar mis pesos</strong><small>Un minuto: peso y repeticiones de 3 ejercicios</small></span>
            <?= icon('chevron') ?>
        </button>
    </div>
    <div id="test-fuerza" class="onboard-fork__form" data-reveal-target>
<?php endif; ?>

<div class="alert alert--info">
    <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
    <span>
        No hace falta que hagas una prueba de máximos ni que te arriesgues: vale con un peso
        cómodo que puedas mover entre 3 y 12 veces con buena técnica. Si te cuesta más de
        15 repeticiones, el cálculo deja de ser fiable y no lo usamos.
    </span>
</div>

<?php if ($exercises === []) : ?>
    <section class="card">
        <p class="empty-state">
            Tu catálogo no tiene todavía ninguno de los ejercicios básicos del test.
            <a href="<?= e(url('/gym/ejercicios')) ?>">Añade alguno</a> y vuelve por aquí.
        </p>
    </section>
<?php else : ?>
    <form method="post" action="<?= e($accion) ?>">
        <?= csrf_field() ?>
        <?php if ($onboard) : ?>
            <input type="hidden" name="onboarding" value="1">
        <?php endif; ?>

        <section class="card">
            <h2 class="card__title">Los básicos</h2>
            <p class="card__note">
                Rellena solo los que hagas. Deja en blanco los que no conozcas todavía.
            </p>

            <?php foreach ($exercises as $exercise) : ?>
                <div class="strength-test__row">
                    <div class="strength-test__name">
                        <span class="list__title"><?= e((string) $exercise['name']) ?></span>
                        <p class="list__meta"><?= e((string) $exercise['hint']) ?></p>
                    </div>

                    <div class="field">
                        <label for="peso-<?= e((string) $exercise['id']) ?>">Peso (kg)</label>
                        <input type="number" id="peso-<?= e((string) $exercise['id']) ?>"
                               name="peso[<?= e((string) $exercise['id']) ?>]"
                               min="0" max="1000" step="0.5" inputmode="decimal" placeholder="—">
                    </div>

                    <div class="field">
                        <label for="reps-<?= e((string) $exercise['id']) ?>">Repeticiones</label>
                        <input type="number" id="reps-<?= e((string) $exercise['id']) ?>"
                               name="reps[<?= e((string) $exercise['id']) ?>]"
                               min="1" max="15" step="1" inputmode="numeric" placeholder="—">
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <div class="actions-row">
                <button type="submit" class="btn btn--primary">
                    <?= icon('check') ?> <?= $onboard ? 'Guardar y seguir' : 'Calcular mis máximos' ?>
                </button>

            </div>
        </section>
    </form>
<?php endif; ?>

<?php if ($onboard) : ?>
    </div>
<?php endif; ?>

<?php if ($records !== []) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('trophy') ?> Tus máximos estimados</h2>
        <p class="card__note">
            Calculados con la fórmula de Epley: peso × (1 + repeticiones ÷ 30). Es una
            estimación, no un número que tengas que intentar levantar.
        </p>

        <ul class="list list--compact">
            <?php foreach ($records as $record) : ?>
                <li class="list__item">
                    <span><?= e((string) $record['exercise_name']) ?></span>
                    <span class="list__meta">
                        <strong><?= e(format_number((float) $record['value'], 1)) ?> kg</strong> de 1RM
                        · peso de arranque <?= e(format_number(StrengthTestService::startingLoad((float) $record['value']), 1)) ?> kg
                        · <?= e(format_date(substr((string) $record['achieved_at'], 0, 10))) ?>
                        <?php if ((string) $record['source'] === 'test') : ?>
                            · <span class="tag tag--muted">del test</span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
