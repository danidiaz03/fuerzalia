<?php
/**
 * «Mi entrenador»: la casa del cliente. Quién le entrena, su programa,
 * el check-in, los últimos mensajes y qué le deja ver (que se cambia
 * aquí mismo, o se corta del todo).
 *
 * @var array<int, array<string, mixed>> $coaches
 * @var array<int, array<string, mixed>> $invites
 * @var array<string, mixed>|null $assignment
 * @var array<string, mixed>|null $due
 * @var array<string, array{0:string,1:string}> $compartir
 * @var int $me
 */

$diasSemana = [1 => 'el lunes', 2 => 'el martes', 3 => 'el miércoles', 4 => 'el jueves', 5 => 'el viernes', 6 => 'el sábado', 7 => 'el domingo'];
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/perfil', 'Perfil') ?>
            <h1 class="page-title">Mi entrenador</h1>
        </div>
    </div>

    <?php foreach ($invites as $invite) : ?>
        <?php $p = $invite['profile']; ?>
        <a class="soc-row soc-row--card soc-row--tint soc-row--link"
           href="<?= e(url($p !== null ? '/e/' . $p['slug'] : '/')) ?>">
            <span class="soc-avatar soc-avatar--onbg" aria-hidden="true"><?= e(CoachProfile::initial((string) ($p['display_name'] ?? $invite['coach_name']))) ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title"><?= e((string) ($p['display_name'] ?? $invite['coach_name'])) ?> quiere ser tu entrenador</span>
                <span class="soc-row__sub">Mira qué podrá ver y decide</span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
    <?php endforeach; ?>

    <?php if ($coaches === []) : ?>
        <section class="soc-tint soc-empty">
            <span class="soc-empty__icon"><?= icon('friends') ?></span>
            <strong>Todavía no tienes entrenador</strong>
            <span class="soc-muted">Si el tuyo usa Fuerzalia, ábrele su enlace o escribe aquí su código.</span>
            <form method="get" action="<?= e(url('/e')) ?>" class="soc-inline soc-inline--full">
                <label class="soc-sr" for="codigo">Código de tu entrenador</label>
                <input type="text" id="codigo" name="codigo" maxlength="12" placeholder="RAUL-48"
                       autocapitalize="characters" autocomplete="off" enterkeyhint="go" required>
                <button type="submit" class="btn btn--primary">Buscar</button>
            </form>
        </section>
    <?php endif; ?>

    <?php foreach ($coaches as $c) : ?>
        <?php
        $conv     = $c['conversation'];
        $p        = $c['profile'];
        $nombre   = (string) ($p['display_name'] ?? $conv['other_name']);
        $asg      = $c['assignment'];
        $relId    = (int) $conv['id'];
        ?>
        <section class="soc-coach">
            <div class="soc-row soc-row--card">
                <span class="soc-avatar soc-avatar--lg" aria-hidden="true">
                    <?php if ($c['hasPhoto']) : ?>
                        <img src="<?= e(url('/e/' . $p['slug'] . '/foto')) ?>" alt="">
                    <?php else : ?>
                        <?= e(CoachProfile::initial($nombre)) ?>
                    <?php endif; ?>
                </span>
                <span class="soc-row__main">
                    <span class="soc-row__title soc-row__title--lg"><?= e($nombre) ?></span>
                    <span class="soc-row__sub"><?= e($c['labels'] !== [] ? implode(' · ', $c['labels']) : 'Tu entrenador') ?></span>
                </span>
            </div>

            <?php if ($asg !== null) : ?>
                <?php
                $abierto = (int) ($asg['open_ended'] ?? 0) === 1;
                $pct     = $abierto ? null : (int) round(min(1, (int) $asg['current_week'] / max(1, (int) $asg['weeks'])) * 100);
                $texto   = 'Semana ' . $asg['current_week'] . ($abierto ? '' : ' de ' . $asg['weeks']);
                ?>
                <section class="soc-tint soc-program">
                    <span class="soc-eyebrow">Tu programa</span>
                    <h2 class="soc-program__name"><?= e((string) $asg['program_name']) ?></h2>
                    <span class="soc-muted"><?= e($texto) ?><?= $abierto ? ' · sin fecha de fin' : '' ?></span>
                    <?php if ($pct !== null) : ?>
                        <span class="soc-progress" role="img" aria-label="<?= e($texto) ?>">
                            <span style="width: <?= e((string) max(4, $pct)) ?>%"></span>
                        </span>
                    <?php endif; ?>
                    <?php if ((int) ($asg['target_kcal'] ?? 0) > 0) : ?>
                        <div class="soc-targets">
                            <span><strong><?= e(format_number((int) $asg['target_kcal'], 0)) ?></strong> kcal al día</span>
                            <?php if ((int) ($asg['target_protein_g'] ?? 0) > 0) : ?>
                                <span><strong><?= e((string) $asg['target_protein_g']) ?> g</strong> de proteína</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" action="<?= e(url('/mi-entrenador/' . $relId . '/objetivos')) ?>"
                              data-confirm="Tus objetivos de comida pasarán a ser estos. ¿Seguimos?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--secondary btn--sm"><?= icon('target') ?> Ponérmelos como objetivo</button>
                        </form>
                    <?php endif; ?>
                </section>

                <section class="soc-card soc-block">
                    <div class="soc-row soc-row--bare">
                        <span class="soc-tile-icon"><?= icon('calendar') ?></span>
                        <span class="soc-row__main">
                            <span class="soc-row__title">
                                <?= $due !== null ? 'Check-in de esta semana' : 'Check-in hecho' ?>
                            </span>
                            <span class="soc-row__sub">
                                <?php if ($due !== null) : ?>
                                    Antes <?= e(str_replace('el ', 'del ', $diasSemana[(int) ($asg['checkin_day'] ?? 7)] ?? 'del domingo')) ?> por la noche
                                <?php else : ?>
                                    El siguiente, <?= e($diasSemana[(int) ($asg['checkin_day'] ?? 7)] ?? 'el domingo') ?> de la semana que viene
                                <?php endif; ?>
                            </span>
                        </span>
                    </div>
                    <?php if ($due !== null) : ?>
                        <a class="btn btn--primary btn--block" href="<?= e(url('/mi-programa/checkin')) ?>">Hacer el check-in</a>
                    <?php endif; ?>
                </section>
            <?php else : ?>
                <p class="soc-note">Todavía no te ha mandado programa. Te avisaremos cuando llegue.</p>
            <?php endif; ?>

            <section class="soc-card soc-block" aria-labelledby="msgs-<?= e((string) $relId) ?>">
                <h2 class="soc-h2 soc-h2--flush" id="msgs-<?= e((string) $relId) ?>">
                    Últimos mensajes
                    <?php if ((int) $conv['unread'] > 0) : ?>
                        <span class="tag tag--info"><?= e(plural((int) $conv['unread'], 'sin leer', 'sin leer')) ?></span>
                    <?php endif; ?>
                </h2>
                <?php if ($c['messages'] === []) : ?>
                    <p class="soc-muted">Todavía no os habéis escrito.</p>
                <?php else : ?>
                    <div class="soc-bubbles">
                        <?php foreach ($c['messages'] as $m) : ?>
                            <?php $mio = (int) $m['sender_id'] === $me; ?>
                            <p class="soc-bubble <?= $mio ? 'soc-bubble--mine' : '' ?>">
                                <span class="soc-sr"><?= $mio ? 'Tú:' : e($nombre) . ':' ?></span>
                                <?= trim((string) $m['body']) !== '' ? e(mb_strimwidth((string) $m['body'], 0, 220, '…')) : ((string) $m['attached_kind'] === 'photo' ? 'Una foto' : 'Un entreno') ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a class="btn btn--secondary btn--block" href="<?= e(url('/mi-entrenador/' . $relId)) ?>"><?= icon('chat') ?> Abrir el chat</a>
            </section>

            <details class="soc-fold soc-fold--card">
                <summary><?= icon('eye') ?> Qué ve <?= e(explode(' ', $nombre)[0]) ?><?= icon('chevron-down', 'soc-fold__chev') ?></summary>
                <form method="post" action="<?= e(url('/mi-entrenador/' . $relId . '/compartir')) ?>" class="soc-form" novalidate>
                    <?= csrf_field() ?>
                    <div class="soc-list soc-list--onbg">
                        <?php foreach ($compartir as $col => [$t, $sub]) : ?>
                            <label class="soc-row soc-row--tall switch soc-switch-row">
                                <span class="soc-row__main">
                                    <span class="soc-row__title"><?= e($t) ?></span>
                                    <span class="soc-row__sub"><?= e($sub) ?></span>
                                </span>
                                <input type="checkbox" name="<?= e($col) ?>" value="1" role="switch"
                                       aria-label="Compartir <?= e(mb_strtolower($t)) ?>"
                                    <?= !empty($c['shares'][$col]) ? 'checked' : '' ?>>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('check') ?> Guardar</button>
                </form>
                <form method="post" action="<?= e(url('/perfil/entrenadores/' . $relId . '/revocar')) ?>"
                      data-confirm="<?= e($nombre) ?> dejará de ver tus datos al momento. Lo que te mandó sigue siendo tuyo. ¿Seguro?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="volver" value="/mi-entrenador">
                    <button type="submit" class="btn soc-plain soc-plain--danger btn--block">Dejar de tener a <?= e(explode(' ', $nombre)[0]) ?> como entrenador</button>
                </form>
            </details>
        </section>
    <?php endforeach; ?>
</div>
