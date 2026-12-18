<?php
/**
 * Portada del asistente («Tu asistente»).
 *
 * Dos caras: activado (pregunta rápida, herramientas, lo último y el
 * consumo) y sin activar (los dos pasos para pegar la clave aquí mismo).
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
 * @var array<string, mixed>|null $coachLatest
 * @var array<string, mixed>|null $connection
 * @var array{tokens_in:int, tokens_out:int, requests:int} $usage
 */

$sinClave = $connection === null;
?>
<div class="page-head ia-head">
    <div class="page-head__main">
        <h1 class="page-title">Tu asistente</h1>
        <?php if ($available) : ?>
            <a class="icon-btn ia-head__ajustes" href="<?= e(url('/perfil')) ?>#ia" aria-label="Ajustes del asistente" title="Ajustes del asistente">
                <?= icon('sliders') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$available && !$sinClave) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>El asistente no está disponible ahora mismo. <?= e((string) $reason) ?></span>
    </div>
<?php endif; ?>

<?php if ($available) : ?>
    <div class="ia-home">
        <!-- Pregunta rápida: abre una conversación nueva con lo escrito -->
        <form method="post" action="<?= e(url('/ia/chat')) ?>" class="ia-ask" data-submit-text="Pensando…">
            <?= csrf_field() ?>
            <label class="ia-ask__lead" for="ia-pregunta">Pregúntale lo que quieras sobre tu entreno o tu comida. Conoce tus datos.</label>
            <span class="ia-ask__field">
                <input type="text" id="ia-pregunta" name="message" maxlength="4000" required
                       placeholder="Por ejemplo: ¿qué ceno hoy?" enterkeyhint="send" autocomplete="off"
                       <?= (int) $chatQuota['left'] > 0 ? '' : 'disabled' ?>>
                <button type="submit" class="ia-ask__send" aria-label="Preguntar" <?= (int) $chatQuota['left'] > 0 ? '' : 'disabled' ?>>
                    <?= icon('arrow-right') ?>
                </button>
            </span>
            <?php if ((int) $chatQuota['left'] <= 0) : ?>
                <span class="ia-ask__note">Hoy ya no quedan preguntas. Mañana vuelves a tener <?= e((string) $chatQuota['limit']) ?>.</span>
            <?php endif; ?>
        </form>

        <?php if (!$profileReady) : ?>
            <div class="alert alert--info">
                <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
                <span>
                    Con tu perfil completo el asistente ajusta lo que te propone a lo que te toca comer.
                    <a href="<?= e(url('/perfil')) ?>#datos">Completarlo</a> lleva un minuto.
                </span>
            </div>
        <?php endif; ?>

        <?php
        // Lo que puede hacer. El límite del día solo se ve cuando quedan pocas.
        $aiTools = [
            ['/ia/chat',         'chat',     'Chat',           'Pregunta lo que sea',          $chatQuota,    'preguntas'],
            ['/nutricion/foto',  'camera',   'Foto de comida', 'Calcula lo que comes',         $photoQuota,   'fotos'],
            ['/ia/dietas',       'calendar', 'Plan de dieta',  'Una semana de menús',          $planQuota,    'planes'],
            ['/ia/coach',        'chart',    'Coach semanal',  'Cómo ha ido tu semana',        $coachQuota,   'repasos'],
            ['/gym/rutinas/ia',  'dumbbell', 'Rutina con IA',  'Hecha a tu medida',            $routineQuota, 'rutinas'],
            ['/ia/alternativas', 'repeat',   'Alternativas',   'Si no te apetece una comida', $altQuota,     'cambios'],
        ];
        ?>
        <section class="ia-section" aria-labelledby="ia-herramientas">
            <h2 class="ia-section__title" id="ia-herramientas">Herramientas</h2>
            <div class="ia-tools">
                <?php foreach ($aiTools as [$aiHref, $aiIcon, $aiLabel, $aiHint, $aiQuota, $aiUnit]) : ?>
                    <?php $aiLow = (int) $aiQuota['left'] <= max(1, (int) floor((int) $aiQuota['limit'] / 4)); ?>
                    <a class="ia-tool" href="<?= e(url($aiHref)) ?>">
                        <span class="ia-tool__icon" aria-hidden="true"><?= icon($aiIcon) ?></span>
                        <span class="ia-tool__text">
                            <strong><?= e($aiLabel) ?></strong>
                            <small><?= e($aiHint) ?></small>
                            <?php if ($aiLow) : ?>
                                <small class="ia-tool__quota">
                                    <?= icon('info') ?>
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

        <?php
        // «Lo último»: conversaciones, planes y el último repaso, por fecha.
        $recent = [];
        foreach ($threads as $thread) {
            $recent[] = [
                'when'  => (string) $thread['last_at'],
                'title' => (string) ($thread['preview'] ?: 'Conversación'),
                'kind'  => 'Chat',
                'href'  => url('/ia/chat') . '?hilo=' . $thread['thread_id'],
            ];
        }
        foreach ($plans as $plan) {
            $isActive = $activePlan !== null && (int) $activePlan['id'] === (int) $plan['id'];
            $recent[] = [
                'when'  => (string) $plan['created_at'],
                'title' => (string) $plan['name'],
                'kind'  => 'Plan de dieta · ' . plural((int) $plan['days_count'], 'día', 'días') . ($isActive ? ' · el que sigues' : ''),
                'href'  => url('/ia/dietas/' . $plan['id']),
            ];
        }
        if ($coachLatest !== null) {
            $recent[] = [
                'when'  => (string) $coachLatest['created_at'],
                'title' => 'Repaso de tu semana',
                'kind'  => 'Coach semanal',
                'href'  => url('/ia/coach'),
            ];
        }
        usort($recent, static fn (array $a, array $b): int => strcmp($b['when'], $a['when']));
        $recent = array_slice($recent, 0, 4);
        ?>
        <?php if ($recent !== []) : ?>
            <section class="ia-section" aria-labelledby="ia-ultimo">
                <h2 class="ia-section__title" id="ia-ultimo">Lo último</h2>
                <ul class="ia-rows">
                    <?php foreach ($recent as $item) : ?>
                        <li>
                            <a class="ia-row" href="<?= e($item['href']) ?>">
                                <span class="ia-row__text">
                                    <strong><?= e($item['title']) ?></strong>
                                    <small><?= e($item['kind']) ?> · <?= e(format_date(substr($item['when'], 0, 10))) ?></small>
                                </span>
                                <?= icon('chevron-right') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($plans) > 1) : ?>
                    <a class="ia-more" href="<?= e(url('/ia/dietas')) ?>">Ver todos los planes <?= icon('chevron-right') ?></a>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($usage['requests'] > 0) : ?>
            <section class="ia-usage" aria-label="Consumo">
                <span class="ia-usage__label">Últimos 30 días</span>
                <strong>
                    <?= e(plural((int) $usage['requests'], 'respuesta', 'respuestas')) ?>
                    <?php if ($connection !== null && ($connection['source'] ?? '') === 'user') : ?>
                        · lo pagas en tu cuenta de <?= e(UserAiSettings::providerLabel((string) $connection['provider'])) ?>
                    <?php endif; ?>
                </strong>
                <small>
                    <?= e(format_number($usage['tokens_in'], 0)) ?> tokens de entrada y
                    <?= e(format_number($usage['tokens_out'], 0)) ?> de salida, según la tarifa del proveedor.
                </small>
            </section>
        <?php endif; ?>

        <?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
    </div>

<?php elseif ($sinClave) : ?>
    <?php
    $setupProvider = (string) old('provider', 'anthropic');
    if (!isset(UserAiSettings::PROVIDERS[$setupProvider])) {
        $setupProvider = 'anthropic';
    }
    ?>
    <div class="ia-home">
        <p class="ia-intro">Te ayuda a decidir qué comer, revisa tu semana y te propone rutinas. Es opcional y se activa en dos pasos.</p>

        <form method="post" action="<?= e(url('/perfil/ia')) ?>" class="ia-setup" novalidate
              data-submit-text="Comprobando la clave…">
            <?= csrf_field() ?>
            <input type="hidden" name="volver" value="ia">

            <section class="ia-step" aria-labelledby="ia-paso-1">
                <div class="ia-step__head">
                    <span class="ia-step__num ia-step__num--on" aria-hidden="true">1</span>
                    <h2 class="ia-step__title" id="ia-paso-1">Consigue una clave</h2>
                </div>
                <p class="ia-step__text">Una clave es como una contraseña que deja a Fuerzalia usar la IA en tu nombre. Pagas tú lo que uses: normalmente unos céntimos al mes.</p>
                <fieldset class="ia-provider">
                    <legend class="sr-only">Proveedor de IA</legend>
                    <?php foreach (UserAiSettings::PROVIDERS as $key => $label) : ?>
                        <label class="ia-provider__opt">
                            <input type="radio" name="provider" value="<?= e($key) ?>" <?= $setupProvider === $key ? 'checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <?php foreach (UserAiSettings::PROVIDERS as $key => $label) : ?>
                    <a class="btn btn--secondary ia-step__link" data-ia-provider="<?= e($key) ?>"
                       href="<?= e(UserAiSettings::CONSOLE_URLS[$key]) ?>" target="_blank" rel="noopener">
                        Crear la clave en la web de <?= e($label) ?> <?= icon('share') ?>
                    </a>
                <?php endforeach; ?>
            </section>

            <section class="ia-step" aria-labelledby="ia-paso-2">
                <div class="ia-step__head">
                    <span class="ia-step__num" aria-hidden="true">2</span>
                    <h2 class="ia-step__title" id="ia-paso-2">Pégala aquí</h2>
                </div>
                <div class="field">
                    <label class="sr-only" for="ia-clave">Tu clave</label>
                    <input type="password" id="ia-clave" name="api_key" autocomplete="off" spellcheck="false"
                           autocapitalize="off" enterkeyhint="done" placeholder="Pega aquí tu clave"
                           class="<?= has_error('api_key') ? 'has-error' : '' ?>"
                           <?= has_error('api_key') ? 'aria-invalid="true" aria-describedby="ia-clave-error"' : '' ?>>
                    <?php if (has_error('api_key')) : ?>
                        <p class="field__error" id="ia-clave-error"><?= icon('alert') ?> <?= e(error_for('api_key')) ?></p>
                    <?php endif; ?>
                    <?php foreach (UserAiSettings::KEY_PREFIXES as $key => $prefix) : ?>
                        <p class="field__hint" data-ia-provider="<?= e($key) ?>">Las de <?= e(UserAiSettings::providerLabel($key)) ?> empiezan por <?= e(rtrim($prefix, '…')) ?></p>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Activar asistente</button>
                <p class="ia-step__lock"><?= icon('shield') ?> La guardamos cifrada y solo se usa para tus preguntas. La puedes borrar cuando quieras.</p>
            </section>
        </form>

        <section class="ia-section" aria-labelledby="ia-podras">
            <h2 class="ia-section__title" id="ia-podras">Lo que podrás hacer</h2>
            <ul class="ia-rows ia-rows--plain">
                <li class="ia-row"><?= icon('camera') ?><span>Saber las calorías de un plato con una foto</span></li>
                <li class="ia-row"><?= icon('calendar') ?><span>Pedir un plan de comidas para la semana</span></li>
                <li class="ia-row"><?= icon('chart') ?><span>Que revise tu semana y te dé consejos</span></li>
                <li class="ia-row"><?= icon('repeat') ?><span>Cambiar una comida por otra parecida</span></li>
            </ul>
        </section>

        <?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
    </div>
<?php endif; ?>
