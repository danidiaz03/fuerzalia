<?php
/**
 * Chat con el asistente.
 *
 * Funciona sin JavaScript: el formulario hace POST y recarga el hilo.
 * Con JS, ai-chat.js envía por fetch y añade los mensajes sin recargar.
 * En el móvil la caja de escribir va fija abajo y sube con el teclado
 * (.patio-dock); en escritorio va debajo de la conversación.
 *
 * @var bool        $available
 * @var string|null $reason
 * @var string|null $threadId
 * @var array<int, array<string, mixed>> $messages
 * @var array{used:int, limit:int, left:int} $quota
 * @var array<int, array<string, mixed>> $threads
 */

$canSend = $available && (int) $quota['left'] > 0;

// Título: la primera pregunta del hilo, recortada.
$chatTitle = 'Chat';
foreach ($messages as $message) {
    if ($message['role'] === 'user') {
        $first     = trim(preg_replace('/\s+/u', ' ', (string) $message['content']) ?? '');
        $chatTitle = mb_strlen($first) > 48 ? rtrim(mb_substr($first, 0, 46)) . '…' : $first;
        break;
    }
}

$otherThreads = array_values(array_filter($threads, static fn (array $t): bool => $t['thread_id'] !== $threadId));
$quotaLow     = (int) $quota['left'] <= max(1, (int) floor((int) $quota['limit'] / 4));

// Ideas para empezar o para seguir la conversación.
$suggestions = $messages === []
    ? ['¿Cómo voy este mes?', '¿Qué entreno me toca hoy?', '¿Está equilibrada mi rutina?', '¿Qué ceno hoy?', '¿En qué ejercicio he mejorado más?']
    : ['Explícamelo más corto', '¿Y comparado con el mes pasado?', '¿Qué me recomiendas cambiar?', 'Dame un ejemplo concreto'];
?>
<div class="page-head chat-head">
    <div class="page-head__main">
        <?= back_link('/ia', 'Asistente') ?>
        <h1 class="page-title chat-head__title"><?= e($chatTitle) ?></h1>
        <div class="chat-head__actions">
            <?php if ($otherThreads !== [] || $threadId !== null) : ?>
                <details class="chat-threads">
                    <summary class="icon-btn chat-threads__btn" aria-label="Conversaciones" title="Conversaciones"><?= icon('list') ?></summary>
                    <div class="chat-threads__panel">
                        <?php if ($otherThreads !== []) : ?>
                            <p class="chat-threads__title">Otras conversaciones</p>
                            <ul class="chat-threads__list">
                                <?php foreach ($otherThreads as $thread) : ?>
                                    <li>
                                        <a href="<?= e(url('/ia/chat') . '?hilo=' . $thread['thread_id']) ?>">
                                            <strong><?= e($thread['preview'] ?: 'Conversación') ?></strong>
                                            <small>
                                                <?= e(plural((int) $thread['messages'], 'mensaje', 'mensajes')) ?>
                                                · <?= e(format_date(substr((string) $thread['last_at'], 0, 10))) ?>
                                            </small>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($threadId !== null) : ?>
                            <form method="post" action="<?= e(url('/ia/chat/borrar')) ?>"
                                  data-confirm="¿Borrar esta conversación entera? No se puede recuperar.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="thread_id" value="<?= e($threadId) ?>">
                                <button type="submit" class="btn btn--danger btn--sm btn--block"><?= icon('trash') ?> Borrar esta conversación</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endif; ?>
            <?php if ($threadId !== null) : ?>
                <a class="icon-btn" href="<?= e(url('/ia/chat')) ?>" aria-label="Nueva conversación" title="Nueva conversación"><?= icon('edit') ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/ia')) ?>">Activarlo</a></span>
    </div>
<?php endif; ?>

<div class="chat-page">
    <div class="chat" data-chat-log role="log" aria-label="Conversación" aria-live="polite">
        <?php if ($messages === []) : ?>
            <div class="chat__empty">
                <span class="chat__empty-icon" aria-hidden="true"><?= icon('chat') ?></span>
                <p class="chat__empty-title">Pregúntale lo que quieras</p>
                <p>Puede consultar tus rutinas, tus entrenos, tus récords, tu peso y tus comidas. No cambia nada por ti.</p>
            </div>
        <?php else : ?>
            <?php foreach ($messages as $message) : ?>
                <?php $isUser = $message['role'] === 'user'; ?>
                <article class="chat__msg chat__msg--<?= $isUser ? 'user' : 'assistant' ?>">
                    <span class="chat__author sr-only"><?= $isUser ? 'Tú' : 'Asistente' ?></span>
                    <div class="chat__body"><?= nl2br(e($message['content'])) ?></div>
                    <?php if ($message['status'] === 'error') : ?>
                        <p class="field__error"><?= icon('alert') ?> <?= e($message['error_message'] ?? 'Error') ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>

    <form method="post" action="<?= e(url('/ia/chat')) ?>" class="chat-form patio-dock" data-chat-form>
        <?= csrf_field() ?>
        <input type="hidden" name="thread_id" value="<?= e($threadId ?? '') ?>" data-chat-thread>

        <?php if ($canSend) : ?>
            <div class="chat-form__ideas" role="group" aria-label="Ideas para preguntar">
                <?php foreach ($suggestions as $idea) : ?>
                    <button type="button" class="chat-form__idea" data-chat-suggest="<?= e($idea) ?>"><?= e($idea) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="chat-form__row">
            <label class="sr-only" for="message">Escribe tu pregunta</label>
            <textarea id="message" name="message" rows="1" maxlength="4000" required
                      placeholder="Escribe tu pregunta" enterkeyhint="send"
                      <?= $canSend ? '' : 'disabled' ?>></textarea>
            <button type="submit" class="chat-form__send" aria-label="Enviar" <?= $canSend ? '' : 'disabled' ?>>
                <?= icon('arrow-up') ?>
            </button>
        </div>

        <p class="chat-form__quota" data-chat-quota <?= $quotaLow || (int) $quota['left'] <= 0 ? '' : 'hidden' ?>>
            <?php if ((int) $quota['left'] <= 0) : ?>
                Has agotado las preguntas de hoy. Mañana vuelves a tener <?= e((string) $quota['limit']) ?>.
            <?php else : ?>
                Te <?= (int) $quota['left'] === 1 ? 'queda' : 'quedan' ?> <?= e(plural((int) $quota['left'], 'pregunta', 'preguntas')) ?> hoy.
            <?php endif; ?>
        </p>

        <p class="field__error" data-chat-error hidden></p>
    </form>
</div>

<script src="<?= e(asset('js/ai-chat.js')) ?>" defer></script>
