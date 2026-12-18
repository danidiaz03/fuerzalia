<?php
/**
 * Ficha de un cliente: lo que el entrenador puede ver y hacer.
 *
 * Solo se lee lo que el cliente comparte (CoachService::dossier ya llega
 * filtrado). Lo único que escribe el entrenador son COPIAS nuevas en la
 * cuenta del cliente (rutina, plan, programa) y mensajes; nada de aquí
 * cambia sus entrenos, sus comidas ni su peso.
 *
 * @var array<string, mixed> $client
 * @var array<string, mixed> $dossier
 * @var array<string, mixed>|null $current programa en marcha con este entrenador
 * @var array<int, array<string, mixed>> $routines
 * @var array<int, array<string, mixed>> $plans
 * @var array<int, array<string, mixed>> $messages
 * @var int $dias
 * @var array<int, array<string, mixed>> $sharedReports metas-e-informes
 */

$a       = $dossier['adherence'];
$nutri   = $dossier['nutrition'];
$ve      = $dossier['shares'];
$pesos   = $dossier['weights'];
$ultimos = array_slice($pesos, -8);
$cid     = (int) $client['client_id'];
$nombre  = (string) $client['name'];

$bloques = ProgramService::checkinsFor((int) $user['id'], $cid);
$ultimo  = null;
foreach ($bloques as $bloque) {
    if ($bloque['checkins'] !== []) {
        $ultimo = ['assignment' => $bloque['assignment'], 'checkin' => $bloque['checkins'][0]];
        break;
    }
}

$sinLeer = CoachMessage::unreadInConversation((int) $user['id'], $cid, (int) $user['id']);

$diasSemana = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

// Las tres cifras de arriba.
$kcalObjetivo = (int) ($current['target_kcal'] ?? 0);
$cifras = [
    $ve['workouts']
        ? [$a['entrenos'] . ' de ' . $a['planificados'], 'entrenos esta semana']
        : ['—', 'no comparte entrenos'],
    !$ve['meals']
        ? ['—', 'no comparte comidas']
        : ((int) $nutri['days'] === 0
            ? ['0', 'días con comidas']
            : ($kcalObjetivo > 0
                ? [format_number(round((float) $nutri['kcal'] / $kcalObjetivo * 100), 0) . ' %', 'de sus calorías']
                : [format_number((float) $nutri['kcal'], 0), 'kcal de media'])),
    !$ve['body']
        ? ['—', 'no comparte su peso']
        : ($a['peso'] === null
            ? ['—', 'sin pesajes']
            : [format_number($a['peso'], 1) . ' kg', $a['tendencia'] !== null
                ? ($a['tendencia'] > 0 ? '+' : '') . format_number($a['tendencia'], 1) . ' en 30 días'
                : 'último peso']),
];
?>
<div class="soc soc--wide">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/entrenador', 'Clientes') ?>
            <span class="soc-head-spacer"></span>
            <a class="btn btn--secondary btn--sm soc-head-btn" href="<?= e(url('/entrenador/clientes/' . $cid . '/chat')) ?>">
                <?= icon('chat') ?> Mensaje<?= $sinLeer > 0 ? ' · ' . e((string) $sinLeer) : '' ?>
            </a>
        </div>
    </div>

    <div class="soc-cols">
        <div class="soc-col">
            <div class="soc-who">
                <span class="soc-avatar soc-avatar--lg" aria-hidden="true"><?= e(CoachProfile::initial($nombre)) ?></span>
                <span class="soc-who__text">
                    <h1 class="page-title"><?= e($nombre) ?></h1>
                    <span class="soc-muted">
                        <?php if ($current !== null) : ?>
                            <?= e((string) $current['program_name']) ?> · semana <?= e((string) $current['current_week']) ?><?= (int) $current['open_ended'] === 1 ? '' : ' de ' . e((string) $current['weeks']) ?>
                        <?php else : ?>
                            Cliente desde el <?= e(format_date(substr((string) ($client['accepted_at'] ?? ''), 0, 10))) ?>
                        <?php endif; ?>
                    </span>
                </span>
            </div>

            <div class="soc-stats">
                <?php foreach ($cifras as [$valor, $texto]) : ?>
                    <div class="soc-stat">
                        <span class="soc-stat__value"><?= e((string) $valor) ?></span>
                        <span class="soc-stat__label"><?= e($texto) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($current === null) : ?>
                <section class="soc-tint soc-block">
                    <h2 class="soc-h2 soc-h2--flush">Todavía no tiene programa</h2>
                    <p class="soc-muted">Mándale nombre, duración, rutina, objetivos de comida y el día del check-in. Lo verá en Mi entrenador.</p>
                    <a class="btn btn--primary btn--block" href="<?= e(url('/entrenador/clientes/' . $cid . '/programa')) ?>">
                        <?= icon('list') ?> Mandar su programa
                    </a>
                </section>
            <?php elseif ($ultimo !== null) : ?>
                <?php $ck = $ultimo['checkin']; $fotos = $ve['photos'] ? Checkin::photoIds($ck) : []; ?>
                <section class="soc-tint soc-block" aria-labelledby="ck-titulo">
                    <div class="soc-block__head">
                        <h2 class="soc-h2 soc-h2--flush" id="ck-titulo">Check-in de la semana <?= e((string) $ck['week_number']) ?></h2>
                        <span class="soc-muted"><?= e(format_date(substr((string) $ck['submitted_at'], 0, 10))) ?></span>
                    </div>
                    <?php if ($fotos !== []) : ?>
                        <div class="soc-photos">
                            <?php foreach (array_slice($fotos, 0, 3) as $fotoId) : ?>
                                <img src="<?= e(url('/entrenador/checkins/' . $ck['id'] . '/foto/' . $fotoId)) ?>"
                                     alt="Foto del check-in de la semana <?= e((string) $ck['week_number']) ?>" loading="lazy">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php
                    $partes = [];
                    foreach (Checkin::PREGUNTAS as $campo => [, $corta]) {
                        $w = Checkin::word($campo, $ck[$campo] ?? null);
                        if ($w !== null) {
                            $partes[] = $corta . ': ' . $w;
                        }
                    }
                    if ($ck['weight_kg'] !== null) {
                        array_unshift($partes, 'Peso: ' . format_number((float) $ck['weight_kg'], 1) . ' kg');
                    }
                    ?>
                    <?php if ($partes !== []) : ?><p class="soc-p"><?= e(implode(' · ', $partes)) ?></p><?php endif; ?>
                    <?php if (trim((string) ($ck['notes'] ?? '')) !== '') : ?>
                        <p class="soc-p soc-muted">«<?= e((string) $ck['notes']) ?>»</p>
                    <?php endif; ?>
                    <a class="btn btn--primary btn--block" href="<?= e(url('/entrenador/clientes/' . $cid . '/chat')) ?>">
                        <?= icon('chat') ?> Responder al check-in
                    </a>
                </section>
            <?php else : ?>
                <section class="soc-tint soc-block">
                    <h2 class="soc-h2 soc-h2--flush">Check-in</h2>
                    <p class="soc-muted">
                        Aún no ha mandado ninguno. Le toca
                        <?= e($diasSemana[(int) ($current['checkin_day'] ?? 7)] ?? 'domingo') ?>.
                    </p>
                </section>
            <?php endif; ?>

            <?php if ($current !== null) : ?>
                <div class="soc-two">
                    <a class="btn btn--secondary" href="<?= e(url('/entrenador/clientes/' . $cid . '/programa')) ?>">
                        <?= icon('edit') ?> Editar su programa
                    </a>
                    <a class="btn btn--secondary" href="#progreso"><?= icon('chart') ?> Ver su progreso</a>
                </div>
            <?php endif; ?>

            <section class="soc-section" aria-labelledby="comparte">
                <h2 class="soc-h2" id="comparte">Lo que comparte contigo</h2>
                <ul class="soc-shares">
                    <?php foreach (['workouts' => 'Entrenos', 'meals' => 'Comidas', 'body' => 'Peso y medidas', 'photos' => 'Fotos del check-in'] as $k => $t) : ?>
                        <li class="soc-status soc-status--<?= $ve[$k] ? 'bien' : 'neutro' ?>">
                            <?= icon($ve[$k] ? 'check' : 'eye-off') ?>
                            <?= e($t) ?><span class="soc-sr"><?= $ve[$k] ? ': sí' : ': no' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="soc-note">Lo decide <?= e($nombre) ?> y lo puede cambiar cuando quiera.</p>
            </section>

            <!-- Apuntes privados -->
            <details class="soc-fold">
                <summary><?= icon('edit') ?> Tus apuntes <span class="soc-muted">· solo los ves tú</span><?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <form method="post" action="<?= e(url('/entrenador/clientes/' . $cid . '/apuntes')) ?>" class="soc-form" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label class="soc-sr" for="notes">Tus apuntes sobre <?= e($nombre) ?></label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                  placeholder="Molestia en el hombro derecho; evitar press militar."><?= e((string) ($client['notes'] ?? '')) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar apuntes</button>
                </form>
            </details>

            <!-- Asignar sueltos -->
            <details class="soc-fold">
                <summary><?= icon('bookmark') ?> Mandarle una rutina o un plan suelto<?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <p class="soc-note">Se copia a su cuenta. La copia es suya: puede cambiarla y borrarla, y tú no la tocas.</p>

                <form method="post" action="<?= e(url('/entrenador/clientes/' . $cid . '/rutina')) ?>" class="soc-form" novalidate
                      data-confirm="Se copiará esta rutina a la cuenta de <?= e($nombre) ?>. ¿Seguimos?">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="routine_id">Una de tus rutinas</label>
                        <?php if ($routines === []) : ?>
                            <p class="field__hint">Todavía no tienes rutinas propias. Créate una en Gym › Rutinas.</p>
                        <?php else : ?>
                            <div class="soc-inline">
                                <select id="routine_id" name="routine_id" required>
                                    <?php foreach ($routines as $routine) : ?>
                                        <option value="<?= e((string) $routine['id']) ?>"><?= e($routine['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn--secondary"><?= icon('dumbbell') ?> Mandar</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>

                <form method="post" action="<?= e(url('/entrenador/clientes/' . $cid . '/dieta')) ?>" class="soc-form" novalidate
                      data-confirm="Se copiará este plan a la cuenta de <?= e($nombre) ?>. ¿Seguimos?">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="plan_id">Uno de tus planes de dieta</label>
                        <?php if ($plans === []) : ?>
                            <p class="field__hint">Aún no tienes planes de dieta propios. Genera uno en IA › Planes de dieta.</p>
                        <?php else : ?>
                            <div class="soc-inline">
                                <select id="plan_id" name="plan_id" required>
                                    <?php foreach ($plans as $plan) : ?>
                                        <option value="<?= e((string) $plan['id']) ?>">
                                            <?= e($plan['name']) ?><?= (int) $plan['target_kcal'] > 0 ? ' · ' . e((string) $plan['target_kcal']) . ' kcal' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn--secondary"><?= icon('salad') ?> Mandar</button>
                            </div>
                            <p class="field__hint">Le llega como borrador: decide él si lo activa.</p>
                        <?php endif; ?>
                    </div>
                </form>
            </details>
        </div>

        <div class="soc-col" id="progreso">
            <h2 class="soc-h2 soc-h2--big">Su progreso</h2>

            <!-- Últimos entrenos -->
            <section class="soc-section" aria-labelledby="h-entrenos">
                <h3 class="soc-h3" id="h-entrenos"><?= icon('dumbbell') ?> Últimos entrenos</h3>
                <?php if (!$ve['workouts']) : ?>
                    <p class="soc-locked"><?= icon('eye-off') ?> No comparte sus entrenos contigo.</p>
                <?php elseif ($dossier['sessions'] === []) : ?>
                    <p class="soc-muted soc-pad">Todavía no ha registrado ningún entreno.</p>
                <?php else : ?>
                    <ul class="soc-list">
                        <?php foreach ($dossier['sessions'] as $session) : ?>
                            <li class="soc-row">
                                <span class="soc-row__main">
                                    <span class="soc-row__title"><?= e(trim((string) ($session['title'] ?? '')) !== '' ? $session['title'] : 'Entreno') ?></span>
                                    <span class="soc-row__sub">
                                        <?= e(format_date((string) $session['session_date'])) ?> ·
                                        <?= e(plural((int) $session['sets_count'], 'serie', 'series')) ?> ·
                                        <?= e(format_number((float) $session['volume_kg'], 0)) ?> kg
                                        <?= $session['finished_at'] === null ? ' · sin cerrar' : '' ?>
                                    </span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Nutrición -->
            <section class="soc-section" aria-labelledby="h-comidas">
                <h3 class="soc-h3" id="h-comidas"><?= icon('salad') ?> Comidas de la semana</h3>
                <?php if (!$ve['meals']) : ?>
                    <p class="soc-locked"><?= icon('eye-off') ?> No comparte sus comidas contigo.</p>
                <?php elseif ((int) $nutri['days'] === 0) : ?>
                    <p class="soc-muted soc-pad">No ha apuntado ninguna comida en los últimos <?= e((string) $dias) ?> días.</p>
                <?php else : ?>
                    <div class="soc-stats soc-stats--4">
                        <div class="soc-stat"><span class="soc-stat__value"><?= e(format_number((float) $nutri['kcal'], 0)) ?></span><span class="soc-stat__label">kcal al día</span></div>
                        <div class="soc-stat"><span class="soc-stat__value"><?= e(format_number((float) $nutri['protein_g'], 0)) ?> g</span><span class="soc-stat__label">proteína</span></div>
                        <div class="soc-stat"><span class="soc-stat__value"><?= e(format_number((float) $nutri['carbs_g'], 0)) ?> g</span><span class="soc-stat__label">hidratos</span></div>
                        <div class="soc-stat"><span class="soc-stat__value"><?= e(format_number((float) $nutri['fat_g'], 0)) ?> g</span><span class="soc-stat__label">grasas</span></div>
                    </div>
                    <ul class="soc-list">
                        <?php foreach ($dossier['mealDays'] as $day) : ?>
                            <li class="soc-row soc-row--compact">
                                <span class="soc-row__main"><span class="soc-row__title"><?= e(format_date((string) $day['entry_date'])) ?></span></span>
                                <span class="soc-row__end"><?= e(format_number((float) $day['kcal'], 0)) ?> kcal · <?= e(format_number((float) $day['protein_g'], 0)) ?> g prot.</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Peso -->
            <section class="soc-section" aria-labelledby="h-peso">
                <h3 class="soc-h3" id="h-peso"><?= icon('scale') ?> Peso</h3>
                <?php if (!$ve['body']) : ?>
                    <p class="soc-locked"><?= icon('eye-off') ?> No comparte su peso ni sus medidas contigo.</p>
                <?php elseif ($ultimos === []) : ?>
                    <p class="soc-muted soc-pad">Todavía no se ha pesado.</p>
                <?php else : ?>
                    <ul class="soc-list">
                        <?php foreach (array_reverse($ultimos) as $peso) : ?>
                            <li class="soc-row soc-row--compact">
                                <span class="soc-row__main"><span class="soc-row__title"><?= e(format_date((string) $peso['measured_on'])) ?></span></span>
                                <span class="soc-row__end"><?= e(format_number((float) $peso['weight_kg'], 1)) ?> kg</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Sus rutinas y planes -->
            <?php if ($dossier['routines'] !== [] || $dossier['plans'] !== []) : ?>
                <section class="soc-section" aria-labelledby="h-rutinas">
                    <h3 class="soc-h3" id="h-rutinas"><?= icon('list') ?> Sus rutinas y planes</h3>
                    <ul class="soc-list">
                        <?php foreach ($dossier['routines'] as $routine) : ?>
                            <li class="soc-row soc-row--compact">
                                <span class="soc-row__main">
                                    <span class="soc-row__title"><?= e($routine['name']) ?></span>
                                    <span class="soc-row__sub"><?= e(plural((int) $routine['days_count'], 'día', 'días')) ?><?= (int) ($routine['assigned_by'] ?? 0) > 0 ? ' · se la mandaste tú' : '' ?></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                        <?php foreach ($dossier['plans'] as $plan) : ?>
                            <li class="soc-row soc-row--compact">
                                <span class="soc-row__main">
                                    <span class="soc-row__title"><?= e($plan['name']) ?></span>
                                    <span class="soc-row__sub">
                                        Plan de dieta · <?= e($plan['status'] === 'active' ? 'activo' : ($plan['status'] === 'draft' ? 'borrador' : 'archivado')) ?><?= (int) ($plan['assigned_by'] ?? 0) > 0 ? ' · se lo mandaste tú' : '' ?>
                                    </span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <!-- Historial de programas y check-ins -->
            <?php if ($bloques !== []) : ?>
                <section class="soc-section" aria-labelledby="h-checkins">
                    <h3 class="soc-h3" id="h-checkins"><?= icon('calendar') ?> Programas y check-ins</h3>
                    <?php foreach ($bloques as $bloque) : ?>
                        <?php $asg = $bloque['assignment']; ?>
                        <div class="soc-list soc-list--pad">
                            <div class="soc-row soc-row--compact">
                                <span class="soc-row__main">
                                    <span class="soc-row__title"><?= e($asg['program_name']) ?></span>
                                    <span class="soc-row__sub">
                                        Semana <?= e((string) $asg['current_week']) ?><?= (int) ($asg['open_ended'] ?? 0) === 1 ? '' : ' de ' . e((string) $asg['weeks']) ?> ·
                                        <?= e(match ((string) $asg['status']) { 'active' => 'en marcha', 'finished' => 'terminado', default => 'parado' }) ?>
                                        <?php if ($bloque['trend']['weight_kg'] !== null && $ve['body']) : ?>
                                            · <?= $bloque['trend']['weight_kg'] > 0 ? '+' : '' ?><?= e(format_number((float) $bloque['trend']['weight_kg'], 1)) ?> kg desde el primero
                                        <?php endif; ?>
                                    </span>
                                </span>
                            </div>
                            <?php foreach ($bloque['checkins'] as $checkin) : ?>
                                <?php
                                $partes = [];
                                foreach (Checkin::PREGUNTAS as $campo => [, $corta]) {
                                    $w = Checkin::word($campo, $checkin[$campo] ?? null);
                                    if ($w !== null) { $partes[] = $corta . ' ' . $w; }
                                }
                                $fotos = $ve['photos'] ? Checkin::photoIds($checkin) : [];
                                ?>
                                <div class="soc-row soc-row--compact">
                                    <span class="soc-row__main">
                                        <span class="soc-row__title">Semana <?= e((string) $checkin['week_number']) ?><?= $checkin['weight_kg'] !== null ? ' · ' . e(format_number((float) $checkin['weight_kg'], 1)) . ' kg' : '' ?></span>
                                        <span class="soc-row__sub"><?= e(implode(' · ', $partes)) ?></span>
                                        <?php if (trim((string) ($checkin['notes'] ?? '')) !== '') : ?>
                                            <span class="soc-row__sub">«<?= e((string) $checkin['notes']) ?>»</span>
                                        <?php endif; ?>
                                        <?php if ($fotos !== []) : ?>
                                            <span class="soc-thumbs">
                                                <?php foreach ($fotos as $fotoId) : ?>
                                                    <img src="<?= e(url('/entrenador/checkins/' . $checkin['id'] . '/foto/' . $fotoId)) ?>"
                                                         alt="Foto del check-in de la semana <?= e((string) $checkin['week_number']) ?>" loading="lazy">
                                                <?php endforeach; ?>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <!-- metas-e-informes: informes mensuales que este cliente ha compartido -->
            <?php if ($sharedReports !== []) : ?>
                <section class="soc-section" aria-labelledby="h-informes">
                    <h3 class="soc-h3" id="h-informes"><?= icon('file-text') ?> Informes que te ha compartido</h3>
                    <ul class="soc-list">
                        <?php foreach ($sharedReports as $shared) : ?>
                            <li>
                                <a class="soc-row soc-row--link soc-row--compact" href="<?= e(url('/entrenador/clientes/' . $cid . '/informes/' . $shared['report_month'])) ?>">
                                    <span class="soc-row__main"><span class="soc-row__title"><?= e(ucfirst(ReportService::monthLabel($shared['report_month']))) ?></span></span>
                                    <?= icon('chevron-right', 'soc-chev') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/entrenador/clientes/' . $cid . '/terminar')) ?>"
                  data-confirm="Dejarás de ver los datos de <?= e($nombre) ?>. Lo que le mandaste sigue siendo suyo. ¿Seguro?">
                <?= csrf_field() ?>
                <button type="submit" class="btn soc-plain soc-plain--danger btn--block"><?= icon('x') ?> Dejar de entrenar a <?= e($nombre) ?></button>
            </form>
        </div>
    </div>
</div>
