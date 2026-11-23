<?php
/**
 * Portada del agente de nutrición.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var bool        $profileReady
 * @var array{used:int, limit:int, left:int} $chatQuota
 * @var array{used:int, limit:int, left:int} $planQuota
 * @var array{used:int, limit:int, left:int} $altQuota
 * @var array{used:int, limit:int, left:int} $photoQuota
 * @var array{used:int, limit:int, left:int} $routineQuota
 * @var array{used:int, limit:int, left:int} $coachQuota
 * @var array<int, array<string, mixed>> $threads
 * @var array<int, array<string, mixed>> $plans
 * @var array<string, mixed>|null $activePlan
 * @var array{tokens_in:int, tokens_out:int, requests:int} $usage
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Tu asistente</h1>
        <p class="page-lead">Pregúntale lo que quieras, hazle una foto al plato o pídele un plan. Sabe tus objetivos y lo que has hecho esta semana.</p>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<?php if (!$available) : ?>
    <?php $sinClave = AIService::connectionFor((int) ($user['id'] ?? 0)) === null; ?>
    <?php if ($sinClave) : ?>
        <!-- Activarlo, explicado para quien no sabe qué es una «clave de API» -->
        <section class="card ai-setup" aria-labelledby="ai-setup-title">
            <h2 class="card__title" id="ai-setup-title"><?= icon('sparkles') ?> Actívalo en dos minutos</h2>
            <p class="card__note">
                El asistente funciona con la inteligencia artificial de Anthropic (Claude) o de OpenAI (ChatGPT),
                usando tu propia cuenta: tú decides cuánto gastas y una consulta cuesta céntimos.
            </p>
            <ol class="ai-setup__steps">
                <li>
                    <strong>Crea una clave</strong>, que es como una contraseña para que Fuerzalia hable con la IA:
                    en <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener">Anthropic</a>
                    o en <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener">OpenAI</a>.
                </li>
                <li><strong>Pégala en tu perfil</strong> y pulsa «Probar». Ya está.</li>
            </ol>
            <a class="btn btn--primary" href="<?= e(url('/perfil')) ?>#ia"><?= icon('arrow-right') ?> Pegar mi clave</a>
        </section>
    <?php else : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>El asistente no está disponible ahora mismo. <?= e((string) $reason) ?></span>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (!$profileReady) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Con tu perfil completo el asistente ajusta las propuestas a lo que te toca comer.
            <a href="<?= e(url('/perfil')) ?>">Completarlo</a> lleva un minuto.
        </span>
    </div>
<?php endif; ?>

<?php
// Lo que puede hacer, como baldosas con una línea de ayuda. El límite del
// día solo se ve cuando quedan pocas (antes: «20 de 20 consultas hoy» en todas).
$aiTools = [
    ['/ia/chat',          'sparkles', 'Preguntar',          'Lo que quieras sobre comer o entrenar', $chatQuota,    'consultas'],
    ['/nutricion/foto',   'camera',   'Foto del plato',     'Te dice qué hay y cuántas calorías',     $photoQuota,   'fotos'],
    ['/ia/dietas',        'calendar', 'Plan de comidas',    'Un menú para la semana a tu medida',     $planQuota,    'planes'],
    ['/ia/alternativas',  'repeat',   'Cambiar una comida', 'Tres opciones parecidas',                $altQuota,     'cambios'],
    ['/gym/rutinas/ia',   'dumbbell', 'Rutina a medida',    'Con tus días, tiempo y material',        $routineQuota, 'rutinas'],
    ['/ia/coach',         'chart',    'Repaso de la semana', 'Qué ajustar la semana que viene',       $coachQuota,   'repasos'],
];
?>
<section class="tool-group" aria-label="Qué puede hacer">
    <div class="tool-tiles tool-tiles--3">
        <?php foreach ($aiTools as [$aiHref, $aiIcon, $aiLabel, $aiHint, $aiQuota, $aiUnit]) : ?>
            <?php $aiLow = $available && (int) $aiQuota['left'] <= max(1, (int) floor((int) $aiQuota['limit'] / 4)); ?>
            <a class="tool-tile<?= $available ? '' : ' is-disabled' ?>" href="<?= e(url($aiHref)) ?>"
               <?= $available ? '' : 'aria-disabled="true"' ?>>
                <span class="tool-tile__icon"><?= icon($aiIcon) ?></span>
                <span class="tool-tile__text">
                    <strong><?= e($aiLabel) ?></strong>
                    <small><?= e($aiHint) ?></small>
                    <?php if ($aiLow) : ?>
                        <small class="tool-tile__quota">
                            <?= (int) $aiQuota['left'] === 0
                                ? 'Hoy ya no quedan ' . e($aiUnit)
                                : 'Te ' . ((int) $aiQuota['left'] === 1 ? 'queda' : 'quedan') . ' ' . e((string) $aiQuota['left']) . ' hoy' ?>
                        </small>
                    <?php endif; ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Plan activo -->
<?php if ($activePlan !== null) : ?>
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Plan activo</h2>
            <span class="tag tag--success">activo</span>
        </div>
        <p>
            <a class="list__title" href="<?= e(url('/ia/dietas/' . $activePlan['id'])) ?>">
                <?= e($activePlan['name']) ?>
            </a>
        </p>
        <p class="card__note">
            <?php if (!empty($activePlan['target_kcal'])) : ?>
                Objetivo <?= e(format_number((float) $activePlan['target_kcal'], 0)) ?> kcal ·
            <?php endif; ?>
            creado el <?= e(format_date(substr((string) $activePlan['created_at'], 0, 10))) ?>
        </p>
    </section>
<?php endif; ?>

<!-- Últimos planes -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Planes recientes</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/ia/dietas')) ?>">Ver todos</a>
    </div>

    <?php if ($plans === []) : ?>
        <p class="empty-state">Todavía no has generado ningún plan.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($plans as $plan) : ?>
                <li class="list__item">
                    <a href="<?= e(url('/ia/dietas/' . $plan['id'])) ?>"><?= e($plan['name']) ?></a>
                    <span class="list__meta">
                        <?= e(plural((int) $plan['days_count'], 'día', 'días')) ?>
                        · <?= e(plural((int) $plan['meals_count'], 'comida', 'comidas')) ?>
                        · <?= e(format_date(substr((string) $plan['created_at'], 0, 10))) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Conversaciones -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Conversaciones</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/ia/chat')) ?>">Nueva</a>
    </div>

    <?php if ($threads === []) : ?>
        <p class="empty-state">Aún no has hablado con el asistente.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($threads as $thread) : ?>
                <li class="list__item">
                    <a href="<?= e(url('/ia/chat') . '?hilo=' . $thread['thread_id']) ?>">
                        <?= e($thread['preview'] ?: 'Conversación') ?>
                    </a>
                    <span class="list__meta">
                        <?= e(plural((int) $thread['messages'], 'mensaje', 'mensajes')) ?>
                        · <?= e(format_date(substr((string) $thread['last_at'], 0, 10))) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Consumo -->
<?php if ($usage['requests'] > 0) : ?>
    <section class="card card--compact">
        <h2 class="card__title">Consumo de los últimos 30 días</h2>
        <p class="card__note">
            <?= e((string) $usage['requests']) ?> respuestas ·
            <?= e(format_number($usage['tokens_in'], 0)) ?> tokens de entrada ·
            <?= e(format_number($usage['tokens_out'], 0)) ?> de salida.
            Lo pagas tú directamente al proveedor de tu clave, según su tarifa.
        </p>
    </section>
<?php endif; ?>
