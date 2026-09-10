<?php
/**
 * Chat con el asistente de nutrición.
 *
 * Funciona sin JavaScript: el formulario hace POST y recarga el hilo.
 * Con JS, ai-chat.js envía por fetch y añade los mensajes sin recargar.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var string|null $threadId
 * @var array<int, array<string, mixed>> $messages
 * @var array{used:int, limit:int, left:int} $quota
 * @var array<int, array<string, mixed>> $threads
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title">Chat de nutrición</h1>
        <p class="page-lead">Pregunta lo que quieras sobre tu alimentación: conoce tu perfil, tus objetivos y lo que has comido esta semana.</p>
    </div>
    <?php if ($threadId !== null) : ?>
        <div class="page-head__actions">
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/ia/chat')) ?>"><?= icon('plus') ?> Conversación nueva</a>
        </div>
    <?php endif; ?>
</div>

<?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card__header">
        <h2 class="card__title">Conversación</h2>
        <span class="quota" data-chat-quota>
            <?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> consultas hoy
        </span>
    </div>

    <div class="chat" data-chat-log>
        <?php if ($messages === []) : ?>
            <div class="chat__empty">
                <p>Pregúntale lo que quieras. Por ejemplo:</p>
                <ul>
                    <li>«¿Qué puedo cenar hoy con lo que me queda de calorías?»</li>
                    <li>«Dame ideas de desayunos con 30 g de proteína»</li>
                    <li>«¿Cómo reparto la proteína a lo largo del día?»</li>
                    <li>«Se me hace bola comer tanto arroz, ¿qué alternativas tengo?»</li>
                </ul>
            </div>
        <?php else : ?>
            <?php foreach ($messages as $message) : ?>
                <?php $isUser = $message['role'] === 'user'; ?>
                <article class="chat__msg chat__msg--<?= $isUser ? 'user' : 'assistant' ?>">
                    <span class="chat__author"><?= $isUser ? 'Tú' : 'Asistente' ?></span>
                    <div class="chat__body"><?= nl2br(e($message['content'])) ?></div>
                    <?php if ($message['status'] === 'error') : ?>
                        <p class="field__error"><?= e($message['error_message'] ?? 'Error') ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e(url('/ia/chat')) ?>" class="chat-form" data-chat-form>
        <?= csrf_field() ?>
        <input type="hidden" name="thread_id" value="<?= e($threadId ?? '') ?>" data-chat-thread>

        <div class="field">
            <label class="sr-only" for="message">Tu pregunta</label>
            <textarea id="message" name="message" rows="3" maxlength="4000" required
                      placeholder="Escribe tu pregunta…"
                      <?= $available && $quota['left'] > 0 ? '' : 'disabled' ?>></textarea>
        </div>

        <button type="submit" class="btn btn--primary"
                <?= $available && $quota['left'] > 0 ? '' : 'disabled' ?>>Enviar</button>

        <?php if ($quota['left'] <= 0) : ?>
            <p class="field__hint">Has agotado las consultas de hoy. El contador se reinicia a medianoche.</p>
        <?php endif; ?>

        <p class="field__error" data-chat-error hidden></p>
    </form>

    <?php if ($threadId !== null) : ?>
        <form method="post" action="<?= e(url('/ia/chat/borrar')) ?>" class="mt-md"
              data-confirm="¿Borrar esta conversación entera?">
            <?= csrf_field() ?>
            <input type="hidden" name="thread_id" value="<?= e($threadId) ?>">
            <button type="submit" class="btn-link btn-link--danger">Borrar esta conversación</button>
        </form>
    <?php endif; ?>
</section>

<!-- Otras conversaciones -->
<?php if ($threads !== []) : ?>
    <section class="card">
        <h2 class="card__title">Otras conversaciones</h2>
        <ul class="list">
            <?php foreach ($threads as $thread) : ?>
                <?php if ($thread['thread_id'] === $threadId) { continue; } ?>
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
    </section>
<?php endif; ?>

<script src="<?= e(asset('js/ai-chat.js')) ?>" defer></script>
