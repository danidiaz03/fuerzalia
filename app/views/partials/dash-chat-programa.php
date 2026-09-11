<?php
/**
 * Inicio: lo del entrenador que no cabe en una nota (entrenador-y-grupos).
 *
 *   - cuántos mensajes del chat te faltan por leer
 *   - el check-in de la semana, si te toca
 *   - por dónde va tu programa
 *
 * Usa $user, que ya está en el scope de dashboard/index.php.
 */

$chatSinLeer   = CoachMessage::unreadCountFor((int) $user['id']);
$checkinDue    = ProgramService::dueCheckin((int) $user['id']);
$miPrograma    = ProgramAssignment::activeForClient((int) $user['id']);
$misGrupos     = Group::listForUser((int) $user['id']);
?>
<?php if ($checkinDue !== null) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('check-circle') ?> Te toca el check-in</h2>
            <a class="btn btn--primary btn--sm" href="<?= e(url('/mi-programa/checkin')) ?>">
                <?= icon('edit') ?> Rellenarlo
            </a>
        </div>
        <p class="card__note" style="margin:0">
            Semana <?= e((string) $checkinDue['assignment']['current_week']) ?> de
            «<?= e($checkinDue['assignment']['program_name']) ?>». Es un minuto.
        </p>
    </section>
<?php endif; ?>

<?php if ($chatSinLeer > 0) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('text') ?> Mensajes sin leer</h2>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/mi-entrenador')) ?>">
                <?= icon('arrow-right') ?> Abrir el chat
            </a>
        </div>
        <p class="card__note" style="margin:0">
            <?= e(plural($chatSinLeer, 'mensaje sin leer', 'mensajes sin leer')) ?> con tu entrenador.
        </p>
    </section>
<?php endif; ?>

<?php if ($miPrograma !== null && $checkinDue === null) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('calendar') ?> <?= e($miPrograma['program_name']) ?></h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/mi-entrenador')) ?>">Ver</a>
        </div>
        <p class="card__note" style="margin:0">
            Vas por la semana <?= e((string) $miPrograma['current_week']) ?>
            de <?= e((string) $miPrograma['weeks']) ?>.
        </p>
    </section>
<?php endif; ?>

<?php if ($misGrupos !== []) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('friends') ?> Tus grupos</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/grupos')) ?>">Ver todos</a>
        </div>
        <p class="card__note" style="margin:0">
            <?php foreach (array_slice($misGrupos, 0, 3) as $indice => $grupo) : ?>
                <?= $indice > 0 ? ' · ' : '' ?><?= e($grupo['name']) ?>
            <?php endforeach; ?>
        </p>
    </section>
<?php endif; ?>
