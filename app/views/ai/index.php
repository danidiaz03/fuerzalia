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
        <h1 class="page-title">Asistente de nutrición</h1>
        <p class="page-lead">Chat, análisis de fotos, planes de dieta y alternativas, siempre con tu perfil y lo que has comido como contexto.</p>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            El asistente no está disponible. <?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a>
        </span>
    </div>
<?php endif; ?>

<?php if (!$profileReady) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Con tu perfil completo el asistente ajusta las propuestas a tus calorías y macros.
            <a href="<?= e(url('/perfil')) ?>">Completarlo</a> lleva un minuto.
        </span>
    </div>
<?php endif; ?>

<!-- Qué puede hacer -->
<div class="grid grid--cards">
    <section class="card card--compact">
        <h2 class="card__title">Chat de nutrición</h2>
        <p class="card__note">
            Pregúntale lo que quieras sobre tu alimentación. Conoce tu perfil,
            tus objetivos y lo que has comido esta semana.
        </p>
        <p class="quota">
            <?= e((string) $chatQuota['left']) ?> de <?= e((string) $chatQuota['limit']) ?> consultas hoy
        </p>
        <a class="btn btn--primary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/ia/chat')) ?>">Abrir chat</a>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Plan de dieta semanal</h2>
        <p class="card__note">
            Un menú completo ajustado a tus calorías, que puedes volcar
            día a día a tu diario.
        </p>
        <p class="quota">
            <?= e((string) $planQuota['left']) ?> de <?= e((string) $planQuota['limit']) ?> planes hoy
        </p>
        <a class="btn btn--primary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/ia/dietas')) ?>">Ver planes</a>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Foto de una comida</h2>
        <p class="card__note">
            Hazle una foto al plato y la IA estima qué hay, cuánto pesa y sus
            calorías. Revisas la tabla y la vuelcas al diario.
        </p>
        <p class="quota">
            <?= e((string) $photoQuota['left']) ?> de <?= e((string) $photoQuota['limit']) ?> fotos hoy
        </p>
        <a class="btn btn--primary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/nutricion/foto')) ?>"><?= icon('camera') ?> Analizar una foto</a>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Cambiar una comida</h2>
        <p class="card__note">
            Dile qué comida quieres sustituir y te propone tres alternativas
            con calorías y macros parecidos.
        </p>
        <p class="quota">
            <?= e((string) $altQuota['left']) ?> de <?= e((string) $altQuota['limit']) ?> peticiones hoy
            <span class="quota__note">(cuota propia, independiente del chat)</span>
        </p>
        <a class="btn btn--secondary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/ia/alternativas')) ?>">Pedir alternativas</a>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Rutina a medida</h2>
        <p class="card__note">
            Dile tus días, el tiempo que tienes y el material del que dispones y
            te monta una rutina de entrenamiento completa, lista para editar.
        </p>
        <p class="quota">
            <?= e((string) $routineQuota['left']) ?> de <?= e((string) $routineQuota['limit']) ?> rutinas hoy
        </p>
        <a class="btn btn--primary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/gym/rutinas/ia')) ?>"><?= icon('target') ?> Generar rutina</a>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Coach semanal</h2>
        <p class="card__note">
            Repasa tus entrenos, tus comidas y tu peso de los últimos siete días y te
            dice, sin dorarte la píldora, qué ajustar la semana que viene.
        </p>
        <p class="quota">
            <?= e((string) $coachQuota['left']) ?> de <?= e((string) $coachQuota['limit']) ?> análisis hoy
        </p>
        <a class="btn btn--secondary <?= $available ? '' : 'btn--disabled' ?>"
           href="<?= e(url('/ia/coach')) ?>"><?= icon('chart') ?> Ver mi coach</a>
    </section>
</div>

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
