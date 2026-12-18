<?php
/**
 * Clientes: la lista del entrenador. Arriba, lo que pide atención
 * (check-ins por revisar y quien no entrena); luego el buscador y una fila
 * por cliente con su estado, con icono y texto (no solo color).
 *
 * Solo se lee lo que cada cliente comparte (CoachService::adherence).
 *
 * @var array<int, array<string, mixed>> $clients
 * @var int $dias
 * @var array<string, mixed> $profile
 * @var array<int, array<string, mixed>> $invites
 */

$activos    = array_values(array_filter($clients, static fn (array $c): bool => $c['status'] === 'active'));
$pendientes = array_values(array_filter($clients, static fn (array $c): bool => $c['status'] === 'pending'));

$hoy = strtotime(today());

/**
 * Estado de una fila: [tipo, icono, texto]. Tipos: nuevo, aviso, bien, neutro.
 *
 * @return array{0:string, 1:string, 2:string}
 */
$estado = static function (array $c) use ($hoy): array {
    $a = $c['adherence'];

    if (!empty($c['checkin_nuevo'])) {
        return ['nuevo', 'calendar', 'Check-in nuevo'];
    }

    if ($c['program'] === null) {
        return ['nuevo', 'list', 'Sin programa: mándale uno'];
    }

    if ($a['nivel'] === 'oculto') {
        return ['neutro', 'eye-off', 'No comparte entrenos ni comidas'];
    }

    if ($a['ve_entrenos']) {
        $ultimo = $a['ultimo_entreno'];
        $dias   = $ultimo === null ? null : (int) floor(($hoy - strtotime($ultimo)) / 86400);

        if ($dias === null) {
            return ['aviso', 'alert', 'Aún no ha entrenado'];
        }

        if ($dias >= 5) {
            return ['aviso', 'alert', 'No entrena desde hace ' . $dias . ' días'];
        }
    }

    $entrenos = $a['entrenos'] !== null
        ? $a['entrenos'] . ' de ' . $a['planificados'] . ' entrenos'
        : $a['dias_comidas'] . ' de 7 días con comidas';

    return match ($a['nivel']) {
        'bien'    => ['bien', 'check', 'Al día · ' . $entrenos],
        'regular' => ['aviso', 'alert', 'Flojeando · ' . $entrenos],
        default   => ['aviso', 'alert', 'Poca actividad · ' . $entrenos],
    };
};

$filas       = [];
$checkins    = 0;
$parados     = 0;
$sinPrograma = 0;

foreach ($activos as $c) {
    $e = $estado($c);
    $filas[] = ['c' => $c, 'e' => $e];

    if (!empty($c['checkin_nuevo'])) {
        $checkins++;
    } elseif ($c['program'] === null) {
        $sinPrograma++;
    } elseif ($e[0] === 'aviso') {
        $parados++;
    }
}

// Primero lo que pide atención: check-ins, luego avisos, luego el resto.
$orden = ['nuevo' => 0, 'aviso' => 1, 'neutro' => 2, 'bien' => 3];
usort($filas, static fn (array $x, array $y): int => [$orden[$x['e'][0]], $x['c']['name']] <=> [$orden[$y['e'][0]], $y['c']['name']]);

$sinAceptar = count($invites) + count($pendientes);
?>
<div class="soc">
    <div class="page-head">
        <div class="page-head__main">
            <?= back_link('/', 'Inicio') ?>
            <h1 class="page-title">Clientes</h1>
            <a class="btn btn--primary btn--sm soc-head-btn" href="<?= e(url('/entrenador/invitar')) ?>">
                <?= icon('plus') ?> Invitar
            </a>
        </div>
    </div>

    <?php if ($activos !== []) : ?>
        <section class="soc-tint soc-summary" aria-live="polite">
            <?php if ($checkins > 0) : ?>
                <strong class="soc-summary__big"><?= e(plural($checkins, 'check-in por revisar', 'check-ins por revisar')) ?></strong>
                <?php if ($parados > 0) : ?>
                    <span class="soc-muted">y <?= e(plural($parados, 'cliente que necesita un empujón', 'clientes que necesitan un empujón')) ?></span>
                <?php endif; ?>
            <?php elseif ($sinPrograma > 0) : ?>
                <strong class="soc-summary__big"><?= e(plural($sinPrograma, 'cliente sin programa', 'clientes sin programa')) ?></strong>
                <span class="soc-muted">Mándaselo desde su ficha para que empiece.</span>
            <?php elseif ($parados > 0) : ?>
                <strong class="soc-summary__big"><?= e(plural($parados, 'cliente necesita', 'clientes necesitan')) ?> un empujón</strong>
                <span class="soc-muted">No hay check-ins por revisar.</span>
            <?php else : ?>
                <strong class="soc-summary__big">Todo al día</strong>
                <span class="soc-muted">Nadie te espera ahora mismo. Buen trabajo.</span>
            <?php endif; ?>
        </section>

        <?php if (count($activos) > 4) : ?>
            <label class="soc-search">
                <?= icon('search') ?>
                <span class="soc-sr">Buscar cliente</span>
                <input type="search" placeholder="Buscar cliente" autocomplete="off" enterkeyhint="search"
                       data-soc-filter="[data-soc-client]">
            </label>
        <?php endif; ?>

        <ul class="soc-list">
            <?php foreach ($filas as ['c' => $c, 'e' => $e]) : ?>
                <li data-soc-client data-name="<?= e(mb_strtolower((string) $c['name'])) ?>">
                    <a class="soc-row soc-row--link" href="<?= e(url('/entrenador/clientes/' . $c['client_id'])) ?>">
                        <span class="soc-avatar" aria-hidden="true"><?= e(CoachProfile::initial((string) $c['name'])) ?></span>
                        <span class="soc-row__main">
                            <span class="soc-row__title"><?= e($c['name']) ?></span>
                            <span class="soc-status soc-status--<?= e($e[0]) ?>"><?= icon($e[1]) ?><?= e($e[2]) ?></span>
                        </span>
                        <?= icon('chevron-right', 'soc-chev') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="soc-muted soc-pad" data-soc-filter-empty hidden>No hay ningún cliente con ese nombre.</p>
    <?php else : ?>
        <section class="soc-tint soc-empty">
            <span class="soc-empty__icon"><?= icon('friends') ?></span>
            <strong>Todavía no tienes clientes</strong>
            <span class="soc-muted">Comparte tu enlace o tu código. En cuanto alguien acepte, aparecerá aquí y podrás mandarle su programa.</span>
            <a class="btn btn--primary" href="<?= e(url('/entrenador/invitar')) ?>"><?= icon('share') ?> Invitar a mi primer cliente</a>
        </section>
    <?php endif; ?>

    <?php if ($sinAceptar > 0) : ?>
        <a class="soc-row soc-row--card soc-row--link" href="<?= e(url('/entrenador/invitar')) ?>">
            <span class="soc-tile-icon"><?= icon('clock') ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title"><?= e(plural($sinAceptar, 'invitación sin aceptar', 'invitaciones sin aceptar')) ?></span>
                <span class="soc-row__sub">Reenvíalas o retíralas</span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
    <?php endif; ?>

    <div class="soc-grid2">
        <a class="soc-row soc-row--card soc-row--link" href="<?= e(url('/entrenador/programas')) ?>">
            <span class="soc-tile-icon"><?= icon('list') ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title">Programas</span>
                <span class="soc-row__sub">Bloques de varias semanas</span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
        <a class="soc-row soc-row--card soc-row--link" href="<?= e(url('/entrenador/perfil')) ?>">
            <span class="soc-tile-icon"><?= icon('user') ?></span>
            <span class="soc-row__main">
                <span class="soc-row__title">Tu perfil de entrenador</span>
                <span class="soc-row__sub"><?= e((string) $profile['display_name']) ?> · <?= e((string) $profile['code']) ?></span>
            </span>
            <?= icon('chevron-right', 'soc-chev') ?>
        </a>
    </div>

    <p class="soc-note">
        Solo ves lo que cada cliente comparte contigo, y no puedes tocar nada suyo. «Al día» mezcla
        a partes iguales los entrenos hechos frente a los de su rutina y los días con comidas
        apuntadas de los últimos <?= e((string) $dias) ?> días.
    </p>
</div>

<script src="<?= e(asset('js/social.js')) ?>" defer></script>
