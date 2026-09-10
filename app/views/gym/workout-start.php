<?php
/**
 * Empezar un entreno: elegir día de rutina o entreno libre.
 *
 * @var array<int, array<string, mixed>> $routines     cada una con 'days'
 * @var array<string, mixed>|null        $openSession
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Empezar entreno</h1>
        <p class="page-lead">Elige el día de tu rutina que toca hoy, o entrena libre e improvisa los ejercicios.</p>
    </div>
</div>

<?php if ($openSession !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Ya tienes un entreno de hoy sin cerrar.
            <a href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Continuar con ese</a>
            o empieza uno nuevo abajo.
        </span>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('/gym/entrenar')) ?>">
    <?= csrf_field() ?>

    <section class="card">
        <h2 class="card__title">Fecha</h2>
        <div class="field">
            <label for="session_date">Día del entreno</label>
            <input type="date" id="session_date" name="session_date"
                   max="<?= e(today()) ?>" value="<?= e(today()) ?>">
            <p class="field__hint">Por defecto, hoy. Puedes registrar un entreno pasado.</p>
        </div>
    </section>

    <section class="card">
        <h2 class="card__title">¿Qué entrenas?</h2>

        <?php
        $hasDays = false;
        foreach ($routines as $routine) {
            if ($routine['days'] !== []) {
                $hasDays = true;
                break;
            }
        }
        ?>

        <?php if (!$hasDays) : ?>
            <p class="empty-state">
                No tienes rutinas con días configurados.
                <a href="<?= e(url('/gym/rutinas')) ?>">Crea una rutina</a> o entrena libre.
            </p>
        <?php else : ?>
            <div class="radio-group radio-group--stacked">
                <?php foreach ($routines as $routine) : ?>
                    <?php foreach ($routine['days'] as $day) : ?>
                        <label class="radio-card">
                            <input type="radio" name="routine_day_id" value="<?= e((string) $day['id']) ?>">
                            <span>
                                <strong><?= e($day['name']) ?></strong>
                                <span class="radio-card__meta"><?= e($routine['name']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <label class="radio-card mt-md">
            <input type="radio" name="routine_day_id" value="0" <?= $hasDays ? '' : 'checked' ?>>
            <span>
                <strong>Entreno libre</strong>
                <span class="radio-card__meta">Vas eligiendo los ejercicios sobre la marcha</span>
            </span>
        </label>

        <div class="field mt-md">
            <label for="title">Título del entreno libre (opcional)</label>
            <input type="text" id="title" name="title" maxlength="120" placeholder="Pecho y tríceps">
        </div>
    </section>

    <button type="submit" class="btn btn--primary btn--block">Empezar</button>
</form>
