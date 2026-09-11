<?php
/**
 * «Mi entrenador»: lo que ve el cliente cuando no tiene una sola
 * conversación abierta (ninguna, o más de un entrenador).
 *
 * @var array<int, array<string, mixed>> $conversations
 * @var array<int, array<string, mixed>> $invites
 * @var array<string, mixed>|null $assignment
 * @var array<string, mixed>|null $due
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Mi entrenador</h1>
        <p class="page-lead">Aquí hablas con quien te entrena y mandas tu parte semanal.</p>
    </div>
</div>

<?php if ($due !== null) : ?>
    <section class="card card--highlight">
        <h2 class="card__title"><?= icon('check-circle') ?> Te toca el check-in</h2>
        <p class="card__note">
            Semana <?= e((string) $due['assignment']['current_week']) ?> de
            <?= e((string) $due['assignment']['weeks']) ?> de «<?= e($due['assignment']['program_name']) ?>».
            Es un minuto.
        </p>
        <a class="btn btn--primary" href="<?= e(url('/mi-programa/checkin')) ?>">
            <?= icon('edit') ?> Rellenar el check-in
        </a>
    </section>
<?php endif; ?>

<?php if ($assignment !== null) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('calendar') ?> <?= e($assignment['program_name']) ?></h2>
        <div class="stats">
            <div class="stat stat--highlight">
                <span class="stat__label">Semana</span>
                <span class="stat__value"><?= e((string) $assignment['current_week']) ?></span>
                <span class="stat__unit">de <?= e((string) $assignment['weeks']) ?></span>
            </div>
            <div class="stat">
                <span class="stat__label">Empezaste</span>
                <span class="stat__value"><?= e(format_date((string) $assignment['started_on'])) ?></span>
            </div>
        </div>
        <p class="card__note">
            Cada lunes te llega la rutina de la semana siguiente a tus rutinas, ya activada.
        </p>
    </section>
<?php endif; ?>

<section class="card">
    <h2 class="card__title"><?= icon('text') ?> Conversaciones</h2>

    <?php if ($conversations === []) : ?>
        <p class="empty-state">
            Todavía no tienes entrenador. Cuando alguien te invite, te saldrá el aviso en tu pantalla de inicio.
        </p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($conversations as $conversation) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($conversation['other_name']) ?></span>
                        <p class="list__meta">
                            <?php if ($conversation['last'] === null) : ?>
                                Sin mensajes todavía
                            <?php else : ?>
                                <?= e(mb_substr((string) $conversation['last']['body'], 0, 80)) ?>
                            <?php endif; ?>
                            <?php if ((int) $conversation['unread'] > 0) : ?>
                                <span class="tag tag--success"><?= e((string) $conversation['unread']) ?> sin leer</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="list__actions">
                        <a class="btn btn--secondary btn--sm"
                           href="<?= e(url('/mi-entrenador/' . $conversation['id'])) ?>"><?= icon('text') ?> Abrir</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($invites !== []) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('friends') ?> Invitaciones sin contestar</h2>
        <p class="card__note">Las tienes en tu pantalla de inicio, con todo lo que implica aceptar.</p>
        <a class="btn btn--ghost" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
    </section>
<?php endif; ?>
