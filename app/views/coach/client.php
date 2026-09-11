<?php
/**
 * Ficha de un cliente: lo que el entrenador puede ver y hacer.
 *
 * Solo lectura salvo tres cosas, y las tres crean algo NUEVO en la cuenta
 * del cliente (una rutina, un plan y una nota). Nada de aquí modifica sus
 * entrenos, sus comidas ni su peso.
 *
 * @var array<string, mixed> $client
 * @var array<string, mixed> $dossier
 * @var array<int, array<string, mixed>> $routines
 * @var array<int, array<string, mixed>> $plans
 * @var array<int, array<string, mixed>> $messages
 * @var int $dias
 * @var array<int, array<string, mixed>> $sharedReports metas-e-informes
 */

$a       = $dossier['adherence'];
$nutri   = $dossier['nutrition'];
$pesos   = $dossier['weights'];
$ultimos = array_slice($pesos, -8);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/entrenador', 'Clientes') ?>
        <h1 class="page-title"><?= e($client['name']) ?></h1>
        <p class="page-lead">
            Cliente desde el <?= e(format_date(substr((string) ($client['accepted_at'] ?? ''), 0, 10))) ?>.
            Esto es todo lo que ves: entrenos, comidas, peso y adherencia.
        </p>
    </div>
</div>

<!-- Semáforo -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('target') ?> Últimos <?= e((string) $dias) ?> días</h2>
        <span class="coach-light coach-light--<?= e($a['nivel']) ?>">
            <span class="coach-light__dot" aria-hidden="true"></span>
            <?= e($a['etiqueta']) ?> · <?= e((string) $a['porcentaje']) ?> %
        </span>
    </div>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Entrenos</span>
            <span class="stat__value"><?= e((string) $a['entrenos']) ?></span>
            <span class="stat__unit">de <?= e((string) $a['planificados']) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Días con comidas</span>
            <span class="stat__value"><?= e((string) $a['dias_comidas']) ?></span>
            <span class="stat__unit">de <?= e((string) $dias) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Peso</span>
            <span class="stat__value"><?= $a['peso'] === null ? '—' : e(format_number($a['peso'], 1)) ?></span>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">30 días</span>
            <span class="stat__value">
                <?php if ($a['tendencia'] === null) : ?>
                    —
                <?php else : ?>
                    <?= $a['tendencia'] > 0 ? '+' : '' ?><?= e(format_number($a['tendencia'], 1)) ?>
                <?php endif; ?>
            </span>
            <span class="stat__unit">kg</span>
        </div>
    </div>
</section>

<!-- Asignar -->
<section class="card">
    <h2 class="card__title"><?= icon('bookmark') ?> Asignarle algo</h2>
    <p class="card__note">
        Se copia a su cuenta. A partir de ahí la copia es suya: puede cambiarla y borrarla, y tú no
        la tocas. Le llega un aviso al móvil si los tiene activados.
    </p>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/rutina')) ?>"
          class="coach-assign" novalidate
          data-confirm="Se copiará esta rutina a la cuenta de <?= e($client['name']) ?>. ¿Seguimos?">
        <?= csrf_field() ?>

        <div class="field">
            <label for="routine_id">Una de tus rutinas</label>
            <?php if ($routines === []) : ?>
                <p class="empty-state empty-state--sm">
                    Todavía no tienes rutinas propias que asignar. Créate una en Gym › Rutinas.
                </p>
            <?php else : ?>
                <select id="routine_id" name="routine_id" required>
                    <?php foreach ($routines as $routine) : ?>
                        <option value="<?= e((string) $routine['id']) ?>"><?= e($routine['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <?php if ($routines !== []) : ?>
            <button type="submit" class="btn btn--primary">
                <?= icon('dumbbell') ?> Asignar rutina
            </button>
        <?php endif; ?>
    </form>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/dieta')) ?>"
          class="coach-assign" novalidate
          data-confirm="Se copiará este plan a la cuenta de <?= e($client['name']) ?>. ¿Seguimos?">
        <?= csrf_field() ?>

        <div class="field">
            <label for="plan_id">Uno de tus planes de dieta</label>
            <?php if ($plans === []) : ?>
                <p class="empty-state empty-state--sm">
                    Aún no tienes planes de dieta propios. Genera uno en IA › Planes de dieta.
                </p>
            <?php else : ?>
                <select id="plan_id" name="plan_id" required>
                    <?php foreach ($plans as $plan) : ?>
                        <option value="<?= e((string) $plan['id']) ?>">
                            <?= e($plan['name']) ?><?= (int) $plan['target_kcal'] > 0 ? ' · ' . e((string) $plan['target_kcal']) . ' kcal' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Le llegará como borrador: decide él si lo activa.</p>
            <?php endif; ?>
        </div>

        <?php if ($plans !== []) : ?>
            <button type="submit" class="btn btn--primary">
                <?= icon('salad') ?> Asignar plan de dieta
            </button>
        <?php endif; ?>
    </form>
</section>

<!-- Nota para el cliente -->
<section class="card">
    <h2 class="card__title"><?= icon('text') ?> Nota para <?= e($client['name']) ?></h2>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/nota')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="body">Qué quieres decirle</label>
            <textarea id="body" name="body" rows="3" maxlength="500" required
                      placeholder="Esta semana sube 2,5 kg en sentadilla y no te saltes el desayuno."
                      class="<?= has_error('body') ? 'has-error' : '' ?>"><?= e(old('body')) ?></textarea>
            <?php if (has_error('body')) : ?>
                <p class="field__error"><?= e(error_for('body')) ?></p>
            <?php endif; ?>
            <p class="field__hint">La verá en su pantalla de inicio y en el chat, donde puede contestarte.</p>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('share') ?> Enviar nota</button>
    </form>

    <?php if ($messages !== []) : ?>
        <ul class="list list--compact coach-notes">
            <?php foreach ($messages as $message) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="coach-note__body"><?= e($message['body']) ?></span>
                        <p class="list__meta">
                            <?= e(format_date(substr((string) $message['created_at'], 0, 10))) ?>
                            <?= $message['read_at'] !== null ? '· leída' : '· sin leer' ?>
                        </p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Últimos entrenos -->
<section class="card">
    <h2 class="card__title"><?= icon('dumbbell') ?> Últimos entrenos</h2>

    <?php if ($dossier['sessions'] === []) : ?>
        <p class="empty-state">Todavía no ha registrado ningún entreno.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($dossier['sessions'] as $session) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title">
                            <?= e(trim((string) ($session['title'] ?? '')) !== '' ? $session['title'] : 'Entreno') ?>
                        </span>
                        <p class="list__meta">
                            <?= e(format_date((string) $session['session_date'])) ?> ·
                            <?= e(plural((int) $session['sets_count'], 'serie', 'series')) ?> ·
                            <?= e(format_number((float) $session['volume_kg'], 0)) ?> kg de volumen
                            <?= $session['finished_at'] === null ? ' · sin cerrar' : '' ?>
                        </p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Nutrición de la semana -->
<section class="card">
    <h2 class="card__title"><?= icon('salad') ?> Nutrición de la semana</h2>

    <?php if ((int) $nutri['days'] === 0) : ?>
        <p class="empty-state">No ha apuntado ninguna comida en los últimos <?= e((string) $dias) ?> días.</p>
    <?php else : ?>
        <div class="stats">
            <div class="stat stat--highlight">
                <span class="stat__label">Media diaria</span>
                <span class="stat__value"><?= e(format_number((float) $nutri['kcal'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat">
                <span class="stat__label">Proteína</span>
                <span class="stat__value"><?= e(format_number((float) $nutri['protein_g'], 0)) ?></span>
                <span class="stat__unit">g</span>
            </div>
            <div class="stat">
                <span class="stat__label">Carbohidratos</span>
                <span class="stat__value"><?= e(format_number((float) $nutri['carbs_g'], 0)) ?></span>
                <span class="stat__unit">g</span>
            </div>
            <div class="stat">
                <span class="stat__label">Grasas</span>
                <span class="stat__value"><?= e(format_number((float) $nutri['fat_g'], 0)) ?></span>
                <span class="stat__unit">g</span>
            </div>
        </div>

        <ul class="list list--compact">
            <?php foreach ($dossier['mealDays'] as $day) : ?>
                <li class="list__item">
                    <span><?= e(format_date((string) $day['entry_date'])) ?></span>
                    <span class="list__meta">
                        <?= e(format_number((float) $day['kcal'], 0)) ?> kcal ·
                        <?= e(format_number((float) $day['protein_g'], 0)) ?> g de proteína
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Peso -->
<section class="card">
    <h2 class="card__title"><?= icon('scale') ?> Peso</h2>

    <?php if ($ultimos === []) : ?>
        <p class="empty-state">Todavía no se ha pesado.</p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach (array_reverse($ultimos) as $peso) : ?>
                <li class="list__item">
                    <span><?= e(format_date((string) $peso['measured_on'])) ?></span>
                    <span class="list__meta"><?= e(format_number((float) $peso['weight_kg'], 1)) ?> kg</span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Lo que ya tiene asignado -->
<section class="card">
    <h2 class="card__title"><?= icon('list') ?> Sus rutinas y planes</h2>

    <ul class="list list--compact">
        <?php foreach ($dossier['routines'] as $routine) : ?>
            <li class="list__item">
                <span><?= icon('dumbbell') ?> <?= e($routine['name']) ?></span>
                <span class="list__meta">
                    <?= e(plural((int) $routine['days_count'], 'día', 'días')) ?>
                    <?php if ((int) ($routine['assigned_by'] ?? 0) > 0) : ?>
                        <span class="tag tag--info">asignada</span>
                    <?php endif; ?>
                </span>
            </li>
        <?php endforeach; ?>

        <?php foreach ($dossier['plans'] as $plan) : ?>
            <li class="list__item">
                <span><?= icon('salad') ?> <?= e($plan['name']) ?></span>
                <span class="list__meta">
                    <?= e($plan['status'] === 'active' ? 'activo' : ($plan['status'] === 'draft' ? 'borrador' : 'archivado')) ?>
                    <?php if ((int) ($plan['assigned_by'] ?? 0) > 0) : ?>
                        <span class="tag tag--info">asignado</span>
                    <?php endif; ?>
                </span>
            </li>
        <?php endforeach; ?>

        <?php if ($dossier['routines'] === [] && $dossier['plans'] === []) : ?>
            <li class="list__item"><span class="list__meta">No tiene ninguna rutina ni plan todavía.</span></li>
        <?php endif; ?>
    </ul>
</section>

<!-- Apuntes privados y cerrar la relación -->
<section class="card">
    <h2 class="card__title"><?= icon('edit') ?> Tus apuntes</h2>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/apuntes')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="notes">Solo los ves tú</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                      placeholder="Molestia en el hombro derecho; evitar press militar."><?= e((string) ($client['notes'] ?? '')) ?></textarea>
            <p class="field__hint">El cliente no ve esto en ningún momento.</p>
        </div>

        <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar apuntes</button>
    </form>
</section>

<section class="card card--danger">
    <h2 class="card__title"><?= icon('shield') ?> Cerrar la relación</h2>
    <p class="card__note">
        Dejas de ver sus datos al instante. Las rutinas y los planes que le asignaste siguen siendo
        suyos, y sus apuntes se quedan guardados por si volvéis a empezar.
    </p>

    <form method="post" action="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/terminar')) ?>"
          data-confirm="Dejarás de ver los datos de <?= e($client['name']) ?>. ¿Seguro?">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--danger"><?= icon('x') ?> Cerrar la relación</button>
    </form>
</section>

<!-- metas-e-informes: informes mensuales que este cliente ha compartido -->
<section class="card">
    <h2 class="card__title"><?= icon('file-text') ?> Informes compartidos</h2>

    <?php if ($sharedReports === []) : ?>
        <p class="empty-state empty-state--sm">Este cliente todavía no te ha compartido ningún informe mensual.</p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($sharedReports as $shared) : ?>
                <li class="list__item">
                    <span><?= e(ucfirst(ReportService::monthLabel($shared['report_month']))) ?></span>
                    <a class="btn btn--ghost btn--sm"
                       href="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/informes/' . $shared['report_month'])) ?>">
                        Ver informe
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- ===================================================================
     entrenador-y-grupos: chat, programas y check-ins
     =================================================================== -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('text') ?> Chat con <?= e($client['name']) ?></h2>
        <a class="btn btn--primary btn--sm"
           href="<?= e(url('/entrenador/clientes/' . $client['client_id'] . '/chat')) ?>">
            <?= icon('arrow-right') ?> Abrir el chat
        </a>
    </div>
    <p class="card__note" style="margin:0">
        <?php $sinLeer = CoachMessage::unreadInConversation((int) $user['id'], (int) $client['client_id'], (int) $user['id']); ?>
        <?= $sinLeer > 0
            ? e(plural($sinLeer, 'mensaje suyo sin leer', 'mensajes suyos sin leer'))
            : 'Podéis hablar aquí y adjuntar fotos de progreso o entrenos.' ?>
    </p>
</section>

<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('calendar') ?> Programas y check-ins</h2>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/entrenador/programas')) ?>">
            <?= icon('list') ?> Mis programas
        </a>
    </div>

    <?php $bloques = ProgramService::checkinsFor((int) $user['id'], (int) $client['client_id']); ?>

    <?php if ($bloques === []) : ?>
        <p class="empty-state">
            Todavía no le has asignado ningún programa. Monta uno en Programas y asígnaselo de golpe.
        </p>
    <?php else : ?>
        <?php foreach ($bloques as $bloque) : ?>
            <h3 class="card__subtitle">
                <?= e($bloque['assignment']['program_name']) ?> ·
                semana <?= e((string) $bloque['assignment']['current_week']) ?>
                de <?= e((string) $bloque['assignment']['weeks']) ?>
                <span class="tag"><?= e((string) $bloque['assignment']['status'] === 'active' ? 'en marcha' : $bloque['assignment']['status']) ?></span>
            </h3>

            <?php if ($bloque['checkins'] === []) : ?>
                <p class="empty-state empty-state--sm">Aún no ha mandado ningún check-in.</p>
            <?php else : ?>
                <?php if ($bloque['trend']['weight_kg'] !== null) : ?>
                    <p class="card__note">
                        Tendencia desde el primer check-in:
                        <?= $bloque['trend']['weight_kg'] > 0 ? '+' : '' ?><?= e(format_number((float) $bloque['trend']['weight_kg'], 1)) ?> kg
                        · energía <?= $bloque['trend']['energy'] > 0 ? '+' : '' ?><?= e(format_number((float) $bloque['trend']['energy'], 0)) ?>
                        · adherencia <?= $bloque['trend']['adherence'] > 0 ? '+' : '' ?><?= e(format_number((float) $bloque['trend']['adherence'], 0)) ?>
                    </p>
                <?php endif; ?>

                <ul class="list list--compact">
                    <?php foreach ($bloque['checkins'] as $checkin) : ?>
                        <li class="list__item list__item--stacked">
                            <div>
                                <span class="list__title">Semana <?= e((string) $checkin['week_number']) ?></span>
                                <p class="list__meta">
                                    <?= $checkin['weight_kg'] === null ? 'sin peso' : e(format_number((float) $checkin['weight_kg'], 1)) . ' kg' ?>
                                    · energía <?= e((string) ($checkin['energy'] ?? '—')) ?>/5
                                    · sueño <?= e((string) ($checkin['sleep'] ?? '—')) ?>/5
                                    · hambre <?= e((string) ($checkin['hunger'] ?? '—')) ?>/5
                                    · adherencia <?= e((string) ($checkin['adherence'] ?? '—')) ?>/5
                                </p>
                                <?php if (trim((string) ($checkin['notes'] ?? '')) !== '') : ?>
                                    <p class="list__meta"><?= e($checkin['notes']) ?></p>
                                <?php endif; ?>
                                <?php $fotos = Checkin::photoIds($checkin); ?>
                                <?php if ($fotos !== []) : ?>
                                    <div class="checkin-thumbs">
                                        <?php foreach ($fotos as $fotoId) : ?>
                                            <img class="checkin-thumb"
                                                 src="<?= e(url('/entrenador/checkins/' . $checkin['id'] . '/foto/' . $fotoId)) ?>"
                                                 alt="Foto del check-in de la semana <?= e((string) $checkin['week_number']) ?>"
                                                 loading="lazy">
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
