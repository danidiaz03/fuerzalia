<?php
/**
 * Chat entrenador–cliente. La misma pantalla para los dos lados.
 *
 * Funciona sin JavaScript: el formulario hace POST y recarga. Con JS,
 * chat.js envía por fetch y pregunta cada 15 segundos si hay mensajes
 * nuevos mientras la pestaña está a la vista.
 *
 * @var array<string, mixed> $relation
 * @var array<int, array<string, mixed>> $messages
 * @var int $me
 * @var int $lastId
 * @var string $backPath
 * @var string $backLabel
 * @var array<int, array<string, mixed>> $photos
 * @var array<int, array<string, mixed>> $workouts
 */

$diaAnterior = null;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link($backPath, $backLabel) ?>
        <h1 class="page-title">Chat con <?= e($relation['other_name']) ?></h1>
        <p class="page-lead">
            Aquí habláis solo vosotros dos. Puedes adjuntar una foto de progreso tuya o un entreno
            para que se vea como una tarjeta.
        </p>
    </div>
</div>

<section class="card chat-card"
         data-chat
         data-chat-relation="<?= e((string) $relation['id']) ?>"
         data-chat-last="<?= e((string) $lastId) ?>"
         data-chat-poll="<?= e((string) ChatService::SONDEO_SEGUNDOS) ?>"
         data-chat-since-url="<?= e(url('/api/chat/' . $relation['id'] . '/desde/')) ?>"
         data-chat-send-url="<?= e(url('/chat/' . $relation['id'] . '/enviar')) ?>">

    <div class="chat-log" data-chat-log>
        <?php if ($messages === []) : ?>
            <p class="empty-state">Todavía no os habéis escrito. Empieza tú.</p>
        <?php endif; ?>

        <?php foreach ($messages as $message) : ?>
            <?php
            $mio = (int) $message['sender_id'] === $me;
            $dia = format_date(substr((string) $message['created_at'], 0, 10));
            ?>
            <?php if ($dia !== $diaAnterior) : ?>
                <p class="chat-day"><span><?= e($dia) ?></span></p>
                <?php $diaAnterior = $dia; ?>
            <?php endif; ?>

            <article class="chat-msg <?= $mio ? 'chat-msg--mine' : 'chat-msg--theirs' ?>">
                <?php if (($message['card'] ?? null) !== null) : ?>
                    <?php $card = $message['card']; ?>
                    <div class="chat-attach">
                        <?php if ($card['kind'] === 'photo') : ?>
                            <img class="chat-attach__img" src="<?= e(url((string) $card['src'])) ?>"
                                 alt="Foto de progreso: <?= e($card['meta']) ?>" loading="lazy">
                        <?php endif; ?>
                        <p class="chat-attach__title">
                            <?= icon($card['kind'] === 'photo' ? 'camera' : 'dumbbell') ?>
                            <?= e($card['title']) ?>
                        </p>
                        <p class="chat-attach__meta"><?= e($card['meta']) ?></p>
                        <?php if ($card['kind'] === 'workout' && (int) ($card['owner'] ?? 0) === $me) : ?>
                            <a class="btn btn--ghost btn--sm" href="<?= e(url((string) $card['href'])) ?>">
                                <?= icon('list') ?> Ver el resumen
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (trim((string) $message['body']) !== '') : ?>
                    <p class="chat-msg__body"><?= nl2br(e($message['body'])) ?></p>
                <?php endif; ?>

                <p class="chat-msg__meta">
                    <?= e(date('H:i', strtotime((string) $message['created_at']))) ?>
                    <?php if ($mio) : ?>
                        · <?= $message['read_at'] !== null ? 'leído' : 'enviado' ?>
                    <?php endif; ?>
                </p>
            </article>
        <?php endforeach; ?>
    </div>

    <form method="post" action="<?= e(url('/chat/' . $relation['id'] . '/enviar')) ?>"
          class="chat-send" data-chat-form novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label class="sr-only" for="body">Tu mensaje</label>
            <textarea id="body" name="body" rows="2" maxlength="1000"
                      placeholder="Escribe tu mensaje…" data-chat-input></textarea>
        </div>

        <details class="chat-attach-picker">
            <summary><?= icon('plus') ?> Adjuntar una foto o un entreno</summary>

            <div class="field">
                <label for="attached_kind">Qué adjuntas</label>
                <select id="attached_kind" name="attached_kind" data-chat-kind>
                    <option value="none">Nada</option>
                    <option value="photo"<?= $photos === [] ? ' disabled' : '' ?>>Una foto de progreso mía</option>
                    <option value="workout"<?= $workouts === [] ? ' disabled' : '' ?>>Un entreno mío</option>
                </select>
            </div>

            <div class="field" data-chat-attach="photo" hidden>
                <label for="attached_photo">Cuál</label>
                <select id="attached_photo" data-chat-attach-select="photo">
                    <option value="">Elige una foto</option>
                    <?php foreach ($photos as $photo) : ?>
                        <option value="<?= e((string) $photo['id']) ?>">
                            <?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?> ·
                            <?= e(format_date((string) $photo['taken_on'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Solo la verá quien está en esta conversación.</p>
            </div>

            <div class="field" data-chat-attach="workout" hidden>
                <label for="attached_workout">Cuál</label>
                <select id="attached_workout" data-chat-attach-select="workout">
                    <option value="">Elige un entreno</option>
                    <?php foreach ($workouts as $workout) : ?>
                        <option value="<?= e((string) $workout['id']) ?>">
                            <?= e(trim((string) ($workout['title'] ?? '')) !== '' ? $workout['title'] : 'Entreno') ?> ·
                            <?= e(format_date((string) $workout['session_date'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <input type="hidden" name="attached_id" value="" data-chat-attach-id>
        </details>

        <button type="submit" class="btn btn--primary"><?= icon('share') ?> Enviar</button>
        <p class="field__error" data-chat-error hidden></p>
    </form>
</section>

<script src="<?= e(asset('js/chat.js')) ?>" defer></script>
