<?php
/**
 * Ayuno intermitente: temporizador circular sobre el ayuno abierto (si lo
 * hay), botón grande para empezar/terminar e historial de los últimos 14.
 *
 * El temporizador es JS propio (ayuno.js): sin JavaScript la página
 * sigue funcionando, solo que las horas transcurridas no se refrescan
 * solas (hay que recargar).
 *
 * @var string $protocol
 * @var string $protocolLabel
 * @var float|null $target
 * @var array<string, mixed>|null $open
 * @var array<int, array<string, mixed>> $history
 */

$targetHours  = $open !== null ? (float) $open['target_hours'] : ($target ?? 16.0);
$elapsedHours = $open !== null ? FastingWindow::elapsedHours($open) : 0.0;
$percent      = $targetHours > 0 ? min(100, ($elapsedHours / $targetHours) * 100) : 0.0;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Ayuno intermitente</h1>
        <p class="page-lead">Protocolo: <?= e($protocolLabel) ?></p>
    </div>
</div>

<?php if ($protocol === 'none') : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Todavía no has elegido un protocolo.
            <a href="<?= e(url('/perfil#ayuno')) ?>">Elige uno en tu perfil</a> para poder empezar un ayuno.
        </span>
    </div>
<?php endif; ?>

<section class="card fasting-card">
    <div class="fasting-timer" data-fasting-timer
         data-started-at="<?= e($open !== null ? (string) strtotime((string) $open['started_at']) : '') ?>"
         data-target-hours="<?= e((string) $targetHours) ?>">
        <svg class="fasting-ring" viewBox="0 0 200 200" aria-hidden="true">
            <circle class="fasting-ring__bg" cx="100" cy="100" r="88"></circle>
            <circle class="fasting-ring__progress" cx="100" cy="100" r="88" data-fasting-circle
                    style="--pct: <?= e((string) round($percent, 1)) ?>"></circle>
        </svg>
        <div class="fasting-ring__inner">
            <?php if ($open !== null) : ?>
                <strong class="fasting-ring__value" data-fasting-elapsed><?= e(format_number($elapsedHours, 1)) ?> h</strong>
                <span class="fasting-ring__label">de <?= e(format_number($targetHours, 0)) ?> h objetivo</span>
            <?php else : ?>
                <strong class="fasting-ring__value">Sin empezar</strong>
                <span class="fasting-ring__label">objetivo <?= e(format_number($targetHours, 0)) ?> h</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($open !== null) : ?>
        <form method="post" action="<?= e(url('/nutricion/ayuno/terminar')) ?>" class="fasting-card__action">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--danger btn--lg btn--block">
                <?= icon('x') ?> Terminar ayuno
            </button>
        </form>
        <p class="card__note">
            Empezado el <?= e(format_date_long(date('Y-m-d', strtotime((string) $open['started_at'])))) ?>
            a las <?= e(date('H:i', strtotime((string) $open['started_at']))) ?>.
        </p>
    <?php elseif ($protocol !== 'none') : ?>
        <form method="post" action="<?= e(url('/nutricion/ayuno/empezar')) ?>" class="fasting-card__action">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary btn--lg btn--block">
                <?= icon('hourglass') ?> Empezar ayuno
            </button>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <h2 class="card__title">Historial (últimos 14)</h2>

    <?php if ($history === []) : ?>
        <p class="empty-state empty-state--sm">Todavía no has registrado ningún ayuno.</p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($history as $window) : ?>
                <?php
                $hours    = FastingWindow::elapsedHours($window);
                $ongoing  = $window['ended_at'] === null;
                $met      = !$ongoing && FastingWindow::metGoal($window);
                ?>
                <li class="list__item">
                    <span>
                        <?= e(format_date(date('Y-m-d', strtotime((string) $window['started_at'])))) ?>
                        <?php if ($ongoing) : ?><span class="tag tag--warning">en curso</span><?php endif; ?>
                    </span>
                    <span class="list__meta">
                        <?= e(format_number($hours, 1)) ?> h / <?= e(format_number((float) $window['target_hours'], 0)) ?> h
                        <?php if (!$ongoing) : ?>
                            · <span class="tag <?= $met ? 'tag--success' : 'tag--muted' ?>"><?= $met ? 'cumplido' : 'no cumplido' ?></span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/ayuno.js')) ?>" defer></script>
