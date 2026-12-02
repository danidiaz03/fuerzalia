<?php
/**
 * Empezar un entreno: cada día de rutina es un botón que lo empieza de un
 * toque (el que toca, el primero y resaltado). El entreno libre va aparte
 * y la fecha, plegada, porque casi siempre es hoy.
 *
 * @var array<int, array<string, mixed>> $routines     cada una con 'days' (y cada día con 'exercises')
 * @var array<string, mixed>|null        $openSession
 * @var int|null                         $suggestedDay día de rutina que toca
 */

// Lista plana de días con el que toca delante.
$startDays = [];
foreach ($routines as $routine) {
    foreach ($routine['days'] as $day) {
        $day['routine_name'] = (string) $routine['name'];
        $startDays[]         = $day;
    }
}
usort($startDays, static fn (array $a, array $b): int
    => (int) ((int) $b['id'] === $suggestedDay) <=> (int) ((int) $a['id'] === $suggestedDay));
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Empezar entreno</h1>
        <p class="page-lead">Toca el día que vas a hacer y empieza.</p>
    </div>
</div>

<?php if ($openSession !== null) : ?>
    <a class="start-resume" href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">
        <span class="start-resume__icon" aria-hidden="true"><?= icon('play') ?></span>
        <span class="start-resume__text">
            <strong>Sigue con el entreno de hoy</strong>
            <span><?= e((string) ($openSession['title'] ?? 'Entreno sin cerrar')) ?></span>
        </span>
        <span class="start-resume__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </a>
<?php endif; ?>

<form method="post" action="<?= e(url('/gym/entrenar')) ?>" class="start-form">
    <?= csrf_field() ?>

    <?php if ($startDays === []) : ?>
        <div class="card empty-state">
            <p>Aún no tienes rutinas con días. Copia una ya hecha o entrena libre.</p>
            <a class="btn btn--secondary" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Ver rutinas listas</a>
        </div>
    <?php else : ?>
        <ul class="start-days">
            <?php foreach ($startDays as $day) : ?>
                <?php
                $isNext    = (int) $day['id'] === $suggestedDay;
                $exercises = $day['exercises'];
                ?>
                <li>
                    <button type="submit" name="routine_day_id" value="<?= e((string) $day['id']) ?>"
                            class="start-day<?= $isNext ? ' is-next' : '' ?>">
                        <span class="start-day__text">
                            <?php if ($isNext) : ?><span class="start-day__badge">Te toca hoy</span><?php endif; ?>
                            <strong class="start-day__name"><?= e((string) $day['name']) ?></strong>
                            <span class="start-day__meta">
                                <?= e($day['routine_name']) ?>
                                <?php if ($exercises !== []) : ?> · <?= e(plural(count($exercises), 'ejercicio', 'ejercicios')) ?><?php endif; ?>
                            </span>
                            <?php if ($exercises !== []) : ?>
                                <span class="start-day__list"><?= e(implode(', ', array_slice($exercises, 0, 4)) . (count($exercises) > 4 ? '…' : '')) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="start-day__go" aria-hidden="true"><?= icon('play') ?></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <section class="card start-free">
        <h2 class="card__title">Entreno libre</h2>
        <p class="card__note">Vas eligiendo los ejercicios sobre la marcha.</p>
        <div class="start-free__row">
            <div class="field">
                <label for="title">Nombre (opcional)</label>
                <input type="text" id="title" name="title" maxlength="120" placeholder="Pecho y tríceps">
            </div>
            <button type="submit" name="routine_day_id" value="0" class="btn btn--secondary"><?= icon('plus') ?> Empezar libre</button>
        </div>
    </section>

    <details class="start-date">
        <summary><?= icon('calendar') ?> ¿Es un entreno de otro día?</summary>
        <div class="field">
            <label for="session_date">Día del entreno</label>
            <input type="date" id="session_date" name="session_date"
                   max="<?= e(today()) ?>" value="<?= e(today()) ?>">
            <p class="field__hint">Elige la fecha y luego toca el día de rutina o «Empezar libre».</p>
        </div>
    </details>
</form>
