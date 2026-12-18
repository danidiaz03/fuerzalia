<?php
/**
 * Inicio: invitaciones de entrenador sin contestar y notas del entrenador.
 *
 * La invitación explica con todas las letras qué va a ver el entrenador
 * antes de que nadie pulse nada, y recuerda que se corta cuando se quiera.
 *
 * @var array<int, array<string, mixed>> $coachInvites
 * @var array<int, array<string, mixed>> $coachNotes
 */
?>
<?php foreach (($coachInvites ?? []) as $invite) : ?>
    <section class="card home-card coach-invite">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('friends') ?></span>
            <h2 class="home-card__title"><?= e($invite['coach_name']) ?> quiere ser tu entrenador</h2>
        </div>

        <p class="coach-invite__lead">Si aceptas, a partir de ese momento podrá ver:</p>
        <ul class="coach-invite__list">
            <li><?= icon('dumbbell') ?> Tus entrenos y las series que haces</li>
            <li><?= icon('utensils') ?> Las comidas que apuntas y tus medias de la semana</li>
            <li><?= icon('scale') ?> Tu peso y cómo va evolucionando</li>
            <li><?= icon('target') ?> Si entrenas y si apuntas lo que comes</li>
        </ul>

        <p class="coach-invite__note">
            No podrá cambiar nada tuyo, ni ver tu contraseña, ni tu email, ni tu clave de IA.
            Solo podrá asignarte rutinas y planes de dieta (copias que serán tuyas) y dejarte notas.
            <strong>Puedes cortarlo cuando quieras</strong> desde Perfil › Privacidad.
        </p>

        <div class="home-card__actions">
            <form method="post" action="<?= e(url('/entrenador/invitaciones/' . $invite['id'] . '/aceptar')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--sm"><?= icon('check') ?> Aceptar</button>
            </form>
            <form method="post" action="<?= e(url('/entrenador/invitaciones/' . $invite['id'] . '/rechazar')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('x') ?> No, gracias</button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<?php if (($coachNotes ?? []) !== []) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('chat') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/mi-entrenador')) ?>">De tu entrenador</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>

        <ul class="coach-notes">
            <?php foreach ($coachNotes as $note) : ?>
                <li class="coach-note">
                    <p class="coach-note__body"><?= e($note['body']) ?></p>
                    <p class="coach-note__meta">
                        <?= e($note['coach_name']) ?> ·
                        <?= e(format_date(substr((string) $note['created_at'], 0, 10))) ?>
                    </p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
