<?php
/**
 * Inicio: lo del entrenador que no cabe en una nota (entrenador-y-grupos).
 *
 *   - cuántos mensajes del chat te faltan por leer
 *   - el check-in de la semana, si te toca
 *   - por dónde va tu programa
 *   - tus grupos
 *
 * Usa $user, que ya está en el scope de dashboard/index.php.
 */

$chatSinLeer   = CoachMessage::unreadCountFor((int) $user['id']);
$checkinDue    = ProgramService::dueCheckin((int) $user['id']);
$miPrograma    = ProgramAssignment::activeForClient((int) $user['id']);
$misGrupos     = Group::listForUser((int) $user['id']);
?>
<?php if ($checkinDue !== null) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('check-circle') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/mi-programa/checkin')) ?>">Te toca el check-in</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__detail">
            Semana <?= e((string) $checkinDue['assignment']['current_week']) ?> de
            «<?= e($checkinDue['assignment']['program_name']) ?>». Es un minuto.
        </p>
        <div class="home-card__actions">
            <a class="btn btn--primary btn--sm" href="<?= e(url('/mi-programa/checkin')) ?>"><?= icon('edit') ?> Rellenarlo</a>
        </div>
    </section>
<?php endif; ?>

<?php if ($chatSinLeer > 0) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('chat') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/mi-entrenador')) ?>">Mensajes sin leer</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__value">
            <span class="home-card__num"><?= e((string) $chatSinLeer) ?></span>
            <span class="home-card__unit"><?= $chatSinLeer === 1 ? 'mensaje' : 'mensajes' ?></span>
        </p>
        <p class="home-card__detail">De tu entrenador, en el chat.</p>
    </section>
<?php endif; ?>

<?php if ($miPrograma !== null && $checkinDue === null) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('calendar') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/mi-entrenador')) ?>"><?= e($miPrograma['program_name']) ?></a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__value">
            <span class="home-card__num">Semana <?= e((string) $miPrograma['current_week']) ?></span>
            <span class="home-card__unit">de <?= e((string) $miPrograma['weeks']) ?></span>
        </p>
    </section>
<?php endif; ?>

<?php if ($misGrupos !== []) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('groups') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/grupos')) ?>">Tus grupos</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__detail">
            <?= e(implode(' · ', array_map(static fn (array $g): string => (string) $g['name'], array_slice($misGrupos, 0, 3)))) ?><?= count($misGrupos) > 3 ? ' y ' . e((string) (count($misGrupos) - 3)) . ' más' : '' ?>
        </p>
    </section>
<?php endif; ?>
