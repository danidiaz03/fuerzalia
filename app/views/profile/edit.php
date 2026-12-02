<?php
/**
 * Perfil: datos personales, objetivos, macros y contraseña.
 *
 * @var array<string, mixed>      $profile
 * @var array<string, mixed>|null $latestWeight
 * @var int|null                  $age
 * @var float|null                $bmi
 * @var string                    $bmiLabel
 * @var array<string, mixed>      $user
 * @var int                       $waterGoalMl
 * @var string                   $fastingProtocol
 * @var int|null                 $fastingCustomHours
 * @var array<string, mixed>|null $fastingOpen
 * @var array{accent:string, font_size:string, contrast:bool} $appearance (experiencia)
 * @var array<int, array<string, mixed>> $securityEvents
 */

$weightValue = $latestWeight === null ? '' : rtrim(rtrim((string) $latestWeight['weight_kg'], '0'), '.');
$manual      = (int) ($profile['macros_manual'] ?? 0) === 1;
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Mi perfil</h1>
        <p class="page-lead">Tus datos y objetivo, el reparto de macros, la clave del asistente de IA, los avisos, la privacidad y la contraseña.</p>
    </div>
</div>

<nav class="jump-nav" aria-label="Apartados del perfil">
    <a href="#datos">Datos</a>
    <a href="#macros">Macros</a>
    <a href="#objetivo-semanal">Objetivo semanal</a>
    <a href="#ia">Asistente de IA</a>
    <a href="#avisos">Avisos</a>
    <a href="#ayuno">Ayuno</a>
    <a href="#salud">Salud</a>
    <a href="#apariencia">Apariencia</a>
    <a href="#privacidad">Privacidad</a>
    <a href="#entrenador">Entrenador</a>
    <a href="#conexiones">Conexiones</a>
    <a href="#contrasena">Contraseña</a>
    <a href="#exportar">Tus datos</a>
    <a href="#seguridad">Seguridad</a>
</nav>

<?php if (!UserProfile::isComplete($profile)) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>Completa tu fecha de nacimiento, altura y peso para calcular tus calorías objetivo.</span>
    </div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- Resumen calculado                                            -->
<!-- ============================================================ -->
<section class="card">
    <h2 class="card__title">Tus números</h2>

    <div class="stats">
        <div class="stat">
            <span class="stat__label">Gastas en reposo</span>
            <span class="stat__value"><?= $profile['tmb_kcal'] ? e(format_number((float) $profile['tmb_kcal'], 0)) : '—' ?></span>
            <span class="stat__unit">kcal/día</span>
        </div>
        <div class="stat">
            <span class="stat__label">Gastas al día</span>
            <span class="stat__value"><?= $profile['tdee_kcal'] ? e(format_number((float) $profile['tdee_kcal'], 0)) : '—' ?></span>
            <span class="stat__unit">kcal/día</span>
        </div>
        <div class="stat stat--highlight">
            <span class="stat__label">Te toca comer</span>
            <span class="stat__value"><?= $profile['target_kcal'] ? e(format_number((float) $profile['target_kcal'], 0)) : '—' ?></span>
            <span class="stat__unit">kcal/día</span>
        </div>
        <div class="stat">
            <span class="stat__label"><abbr title="Índice de masa corporal">IMC</abbr></span>
            <span class="stat__value"><?= $bmi === null ? '—' : e(format_number($bmi, 1)) ?></span>
            <span class="stat__unit"><?= e($bmiLabel) ?></span>
        </div>
    </div>

    <p class="card__note">
        Son estimaciones a partir de tu edad, altura, peso y actividad. Si en 2 o 3 semanas
        tu peso no va hacia donde quieres, ajusta el objetivo.
    </p>
</section>

<?php // profile-fold: app.js pliega cada apartado bajo su título (sin JS se ve todo). ?>
<span data-fold-sections hidden></span>

<!-- ============================================================ -->
<!-- Datos personales y objetivo                                  -->
<!-- ============================================================ -->
<section class="card" id="datos">
    <h2 class="card__title">Datos y objetivo</h2>

    <form method="post" action="<?= e(url('/perfil')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" maxlength="100" required
                   value="<?= e(old('name', $user['name'])) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="sex">Sexo</label>
                <select id="sex" name="sex">
                    <option value="m" <?= ($profile['sex'] ?? 'm') === 'm' ? 'selected' : '' ?>>Hombre</option>
                    <option value="f" <?= ($profile['sex'] ?? 'm') === 'f' ? 'selected' : '' ?>>Mujer</option>
                </select>
                <p class="field__hint">Se usa solo en la fórmula del metabolismo basal.</p>
            </div>

            <div class="field">
                <label for="birth_date">Fecha de nacimiento</label>
                <input type="date" id="birth_date" name="birth_date" required
                       max="<?= e(date('Y-m-d', strtotime('-14 years'))) ?>"
                       value="<?= e(old('birth_date', $profile['birth_date'] ?? '')) ?>"
                       class="<?= has_error('birth_date') ? 'has-error' : '' ?>">
                <?php if ($age !== null) : ?>
                    <p class="field__hint"><?= e((string) $age) ?> años</p>
                <?php endif; ?>
                <?php if (has_error('birth_date')) : ?><p class="field__error"><?= e(error_for('birth_date')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="height_cm">Altura (cm)</label>
                <input type="number" id="height_cm" name="height_cm" min="100" max="250" step="1" required
                       value="<?= e(old('height_cm', $profile['height_cm'] ?? '')) ?>"
                       class="<?= has_error('height_cm') ? 'has-error' : '' ?>">
                <?php if (has_error('height_cm')) : ?><p class="field__error"><?= e(error_for('height_cm')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="weight_kg">Peso actual (kg)</label>
                <input type="number" id="weight_kg" name="weight_kg" min="25" max="400" step="0.1" required
                       value="<?= e(old('weight_kg', $weightValue)) ?>"
                       class="<?= has_error('weight_kg') ? 'has-error' : '' ?>">
                <p class="field__hint">
                    <?php if ($latestWeight !== null) : ?>
                        Último registro: <?= e(format_date($latestWeight['measured_on'])) ?>
                    <?php else : ?>
                        Se guardará también en tu histórico de peso.
                    <?php endif; ?>
                </p>
                <?php if (has_error('weight_kg')) : ?><p class="field__error"><?= e(error_for('weight_kg')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="water_goal_ml">Objetivo diario de agua (ml)</label>
            <input type="number" id="water_goal_ml" name="water_goal_ml" min="500" max="8000" step="50"
                   value="<?= e(old('water_goal_ml', (string) $waterGoalMl)) ?>"
                   class="<?= has_error('water_goal_ml') ? 'has-error' : '' ?>">
            <p class="field__hint">Se usa en la tarjeta «Agua» del inicio y del diario. Por defecto, 2000 ml.</p>
            <?php if (has_error('water_goal_ml')) : ?><p class="field__error"><?= e(error_for('water_goal_ml')) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="activity_level">Nivel de actividad</label>
            <select id="activity_level" name="activity_level">
                <?php foreach (NutritionCalculator::ACTIVITY_LABELS as $value => $label) : ?>
                    <option value="<?= e($value) ?>" <?= ($profile['activity_level'] ?? 'moderate') === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <fieldset class="field">
            <legend>Objetivo</legend>
            <?php
            // Qué implica cada objetivo, en palabras normales (las mismas que
            // en la bienvenida: NutritionCalculator::GOAL_DESCRIPTIONS).
            $goalMeta = NutritionCalculator::GOAL_DESCRIPTIONS;
            ?>
            <div class="radio-group">
                <?php foreach (NutritionCalculator::GOAL_LABELS as $value => $label) : ?>
                    <label class="radio-card">
                        <input type="radio" name="goal" value="<?= e($value) ?>"
                            <?= ($profile['goal'] ?? 'maintain') === $value ? 'checked' : '' ?>>
                        <span>
                            <?= e($label) ?>
                            <?php if (isset($goalMeta[$value])) : ?>
                                <span class="radio-card__meta"><?= e($goalMeta[$value]) ?></span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <h3 class="card__subtitle">Preferencias alimentarias</h3>
        <p class="field__hint">
            El asistente de IA las tiene en cuenta para proponerte comidas y dietas realistas.
        </p>

        <div class="field">
            <label for="likes">Alimentos que te gustan</label>
            <textarea id="likes" name="likes" rows="2" maxlength="1000"
                      placeholder="Pollo, arroz, salmón, yogur griego..."><?= e(old('likes', $profile['likes'] ?? '')) ?></textarea>
        </div>

        <div class="field">
            <label for="dislikes">Alimentos que no te gustan</label>
            <textarea id="dislikes" name="dislikes" rows="2" maxlength="1000"
                      placeholder="Coliflor, hígado..."><?= e(old('dislikes', $profile['dislikes'] ?? '')) ?></textarea>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="allergies">Alergias</label>
                <textarea id="allergies" name="allergies" rows="2" maxlength="1000"
                          placeholder="Frutos secos, marisco..."><?= e(old('allergies', $profile['allergies'] ?? '')) ?></textarea>
            </div>

            <div class="field">
                <label for="intolerances">Intolerancias</label>
                <textarea id="intolerances" name="intolerances" rows="2" maxlength="1000"
                          placeholder="Lactosa, gluten..."><?= e(old('intolerances', $profile['intolerances'] ?? '')) ?></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn--primary">Guardar y recalcular</button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Tu gasto real: recalibrar el objetivo con datos propios      -->
<!-- ============================================================ -->
<?php require VIEWS_PATH . '/partials/gasto-real.php'; ?>

<!-- ============================================================ -->
<!-- Reparto de macros                                            -->
<!-- ============================================================ -->
<section class="card" id="macros">
    <h2 class="card__title">Reparto de macros</h2>

    <form method="post" action="<?= e(url('/perfil/macros')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="macros_manual" value="1" id="macros_manual" <?= $manual ? 'checked' : '' ?>>
            <span>Ajustar mis macros a mano</span>
        </label>
        <p class="field__hint">
            Si lo desactivas, Fuerzalia los recalcula solo a partir de tu peso y tu objetivo.
        </p>

        <div class="field-row field-row--4" id="macros-fields">
            <div class="field">
                <label for="target_kcal">Calorías</label>
                <input type="number" id="target_kcal" name="target_kcal" min="800" max="8000" step="10"
                       value="<?= e($profile['target_kcal'] ?? '') ?>" <?= $manual ? '' : 'disabled' ?>>
            </div>
            <div class="field">
                <label for="target_protein_g">Proteína (g)</label>
                <input type="number" id="target_protein_g" name="target_protein_g" min="0" max="500" step="1"
                       value="<?= e($profile['target_protein_g'] ?? '') ?>" <?= $manual ? '' : 'disabled' ?>>
            </div>
            <div class="field">
                <label for="target_carbs_g">Hidratos (g)</label>
                <input type="number" id="target_carbs_g" name="target_carbs_g" min="0" max="1000" step="1"
                       value="<?= e($profile['target_carbs_g'] ?? '') ?>" <?= $manual ? '' : 'disabled' ?>>
            </div>
            <div class="field">
                <label for="target_fat_g">Grasa (g)</label>
                <input type="number" id="target_fat_g" name="target_fat_g" min="0" max="400" step="1"
                       value="<?= e($profile['target_fat_g'] ?? '') ?>" <?= $manual ? '' : 'disabled' ?>>
            </div>
        </div>

        <p class="field__hint" id="macros-sum" aria-live="polite"></p>

        <button type="submit" class="btn btn--primary">Guardar macros</button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Contraseña                                                   -->
<!-- ============================================================ -->
<!-- Asistente de IA: proveedor, modelo y clave propia -->
<?php
$aiHasKey    = UserAiSettings::hasKey($aiSettings);
$aiProvider  = $aiSettings !== null && isset(UserAiSettings::PROVIDERS[$aiSettings['provider']])
    ? (string) $aiSettings['provider'] : 'anthropic';
$aiModel     = $aiSettings !== null ? (string) $aiSettings['model'] : '';
?>
<section class="card" id="ia">
    <h2 class="card__title">Asistente de IA</h2>
    <p class="card__note mb-md">
        El chat, los planes de dieta, las alternativas y el análisis de fotos usan
        <strong>tu propia clave de API</strong>: el gasto va a tu cuenta del proveedor.
        La clave se guarda cifrada y nunca llega al navegador.
    </p>

    <?php if ($aiHasKey) : ?>
        <div class="alert alert--success">
            <span class="alert__icon" aria-hidden="true"><?= icon('check') ?></span>
            <span>
                Clave guardada (termina en <code>…<?= e((string) $aiSettings['api_key_hint']) ?></code>) ·
                <?= e(UserAiSettings::providerLabel($aiProvider)) ?> · <?= e($aiModel !== '' ? $aiModel : UserAiSettings::DEFAULT_MODEL[$aiProvider]) ?>.
                <?php if (!empty($aiSettings['verified_at'])) : ?>
                    Comprobada el <?= e(format_date(substr((string) $aiSettings['verified_at'], 0, 10))) ?>.
                <?php else : ?>
                    Aún sin probar.
                <?php endif; ?>
            </span>
        </div>
    <?php elseif ($aiHasSharedKey) : ?>
        <div class="alert alert--info">
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <span>
                Ahora mismo usas la clave compartida de este servidor
                (<?= e(UserAiSettings::providerLabel($aiConnection['provider'] ?? 'anthropic')) ?> · <?= e((string) ($aiConnection['model'] ?? '')) ?>).
                Si guardas la tuya, se usará la tuya.
            </span>
        </div>
    <?php else : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>El asistente está desactivado para tu cuenta hasta que guardes una clave.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/perfil/ia')) ?>" novalidate data-ai-settings>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Proveedor</legend>
            <div class="radio-group">
                <?php foreach (UserAiSettings::PROVIDERS as $key => $label) : ?>
                    <label class="radio-card">
                        <input type="radio" name="provider" value="<?= e($key) ?>" <?= $aiProvider === $key ? 'checked' : '' ?>>
                        <span>
                            <?= e($label) ?>
                            <span class="radio-card__meta">Claves <?= e(UserAiSettings::KEY_PREFIXES[$key]) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('provider')) : ?><p class="field__error"><?= e(error_for('provider')) ?></p><?php endif; ?>
        </fieldset>

        <div class="field-row">
            <?php foreach (UserAiSettings::MODELS as $key => $models) : ?>
                <?php
                $isCurrentProvider = $key === $aiProvider;
                $inList            = $isCurrentProvider && isset($models[$aiModel]);
                $selected          = $isCurrentProvider ? ($inList ? $aiModel : ($aiModel !== '' ? '__custom' : UserAiSettings::DEFAULT_MODEL[$key])) : UserAiSettings::DEFAULT_MODEL[$key];
                ?>
                <div class="field" data-ai-models="<?= e($key) ?>" <?= $isCurrentProvider ? '' : 'hidden' ?>>
                    <label for="model_<?= e($key) ?>">Modelo · <?= e(UserAiSettings::providerLabel($key)) ?></label>
                    <select id="model_<?= e($key) ?>" name="model_<?= e($key) ?>">
                        <?php foreach ($models as $id => $label) : ?>
                            <option value="<?= e($id) ?>" <?= $selected === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom" <?= $selected === '__custom' ? 'selected' : '' ?>>Otro modelo (escribir el identificador)</option>
                    </select>
                </div>
            <?php endforeach; ?>

            <div class="field" data-ai-custom <?= ($aiModel !== '' && !isset(UserAiSettings::MODELS[$aiProvider][$aiModel])) ? '' : 'hidden' ?>>
                <label for="custom_model">Identificador del modelo</label>
                <input type="text" id="custom_model" name="custom_model" maxlength="80"
                       value="<?= e(old('custom_model', isset(UserAiSettings::MODELS[$aiProvider][$aiModel]) ? '' : $aiModel)) ?>"
                       placeholder="tal y como aparece en la documentación del proveedor"
                       class="<?= has_error('custom_model') ? 'has-error' : '' ?>">
                <?php if (has_error('custom_model')) : ?><p class="field__error"><?= e(error_for('custom_model')) ?></p><?php endif; ?>
                <p class="field__hint">La lista de arriba es orientativa: aquí puedes poner cualquier modelo que admita tu clave.</p>
            </div>
        </div>

        <div class="field">
            <label for="api_key">
                Clave de API
                <?php if ($aiHasKey) : ?><span class="field__optional">(déjala en blanco para conservar la guardada)</span><?php endif; ?>
            </label>
            <input type="password" id="api_key" name="api_key" autocomplete="off" spellcheck="false"
                   placeholder="<?= $aiHasKey ? '••••••••••••' : 'Pega aquí tu clave' ?>"
                   class="<?= has_error('api_key') ? 'has-error' : '' ?>">
            <?php if (has_error('api_key')) : ?><p class="field__error"><?= e(error_for('api_key')) ?></p><?php endif; ?>
            <p class="field__hint">
                La consigues en
                <a href="<?= e(UserAiSettings::CONSOLE_URLS['anthropic']) ?>" target="_blank" rel="noopener">console.anthropic.com</a> o en
                <a href="<?= e(UserAiSettings::CONSOLE_URLS['openai']) ?>" target="_blank" rel="noopener">platform.openai.com</a>.
                Necesita saldo o un método de pago en esa cuenta.
            </p>
        </div>

        <div class="form-footer">
            <p class="card__note">
                Límites diarios por cuenta: <?= e((string) $aiQuotas['chat']) ?> mensajes de chat ·
                <?= e((string) $aiQuotas['plan']) ?> planes · <?= e((string) $aiQuotas['alt']) ?> alternativas ·
                <?= e((string) $aiQuotas['photo']) ?> fotos.
            </p>
            <button type="submit" class="btn btn--primary">Guardar</button>
        </div>
    </form>

    <?php if ($aiHasKey) : ?>
        <div class="actions-row mt-md" style="margin-bottom:0">
            <form method="post" action="<?= e(url('/perfil/ia/probar')) ?>" class="inline-form" data-submit-text="Probando…">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('sparkles') ?> Probar la conexión</button>
            </form>
            <form method="post" action="<?= e(url('/perfil/ia/quitar')) ?>" class="inline-form"
                  data-confirm="Se borrará tu clave y el asistente dejará de funcionar para tu cuenta. ¿Continuar?">
                <?= csrf_field() ?>
                <button type="submit" class="btn-link btn-link--danger">Quitar mi clave</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- Avisos                                                       -->
<!-- ============================================================ -->
<section class="card" id="avisos">
    <h2 class="card__title">Avisos</h2>

    <form method="post" action="<?= e(url('/perfil/avisos-push')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="weekly_email" value="1" id="weekly_email"
                   <?= (int) ($profile['weekly_email'] ?? 1) === 1 ? 'checked' : '' ?>>
            <span>Resumen semanal por correo</span>
        </label>
        <p class="field__hint">
            Un correo los domingos con tus entrenos, récords, nutrición media y variación de peso de la semana,
            y un par de ideas para la que viene. También puedes darte de baja desde el enlace del propio correo.
        </p>

        <button type="submit" class="btn btn--primary">Guardar</button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Avisos en el móvil (Web Push)                                -->
<!-- ============================================================ -->
<section class="card" id="avisos-push" data-push-section
         data-push-devices="<?= e((string) $pushDevices) ?>">
    <h2 class="card__title">Avisos en el móvil</h2>
    <p class="card__note mb-md">
        Recordatorios que llegan al móvil aunque no tengas Fuerzalia abierto:
        el entreno que toca hoy y un aviso por la tarde si el diario de comidas
        sigue vacío. Como mucho, uno de cada al día.
    </p>

    <?php if (!$pushReady) : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>Los avisos no están disponibles en este servidor. <?= e($pushProblem) ?></span>
        </div>
    <?php else : ?>
        <!-- Estado de ESTE navegador. Lo rellena push.js: es el único que
             puede saber si este dispositivo concreto está suscrito. -->
        <div class="alert" data-push-state hidden>
            <span class="alert__icon" aria-hidden="true" data-push-state-icon></span>
            <span data-push-state-text></span>
        </div>

        <noscript>
            <div class="alert alert--info">
                <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
                <span>Activar los avisos necesita JavaScript: la suscripción la crea el navegador, no el servidor.</span>
            </div>
        </noscript>

        <p class="card__note" data-push-devices-text>
            <?php if ($pushDevices === 0) : ?>
                No tienes ningún dispositivo con los avisos activados.
            <?php else : ?>
                Avisos activos en <?= e(plural($pushDevices, 'dispositivo', 'dispositivos')) ?>.
            <?php endif; ?>
        </p>

        <div class="actions-row mt-md">
            <button type="button" class="btn btn--primary" data-push-enable hidden>
                <?= icon('bell') ?> Activar avisos
            </button>
            <button type="button" class="btn btn--secondary" data-push-test hidden>
                <?= icon('bell') ?> Enviar aviso de prueba
            </button>
            <button type="button" class="btn-link btn-link--danger" data-push-disable hidden>
                Desactivar
            </button>
        </div>

        <!-- Las preferencias van por formulario normal: una vez activados
             los avisos, se pueden cambiar sin JavaScript. -->
        <form method="post" action="<?= e(url('/perfil/avisos-push')) ?>" class="mt-md" novalidate>
            <?= csrf_field() ?>

            <fieldset class="field">
                <legend>Qué quieres que te recuerde</legend>

                <label class="switch">
                    <input type="checkbox" name="push_workout" value="1"
                           <?= (int) ($pushPrefs['push_workout'] ?? 1) === 1 ? 'checked' : '' ?>>
                    <span>El entreno que toca hoy, si aún no lo has hecho</span>
                </label>

                <label class="switch mt-sm">
                    <input type="checkbox" name="push_meals" value="1"
                           <?= (int) ($pushPrefs['push_meals'] ?? 1) === 1 ? 'checked' : '' ?>>
                    <span>Apuntar las comidas, si a las <?= e(PushPref::hourLabel(PushPref::MEALS_HOUR)) ?> el diario sigue vacío</span>
                </label>

                <label class="switch mt-sm">
                    <input type="checkbox" name="water_reminder" value="1"
                           <?= (int) ($pushPrefs['water_reminder'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <span>Beber agua, si a esa hora llevas menos de la mitad de tu objetivo</span>
                </label>

                <label class="switch mt-sm">
                    <input type="checkbox" name="fasting_reminder" value="1"
                           <?= (int) ($pushPrefs['fasting_reminder'] ?? 1) === 1 ? 'checked' : '' ?>>
                    <span>Que cumpliste el objetivo de horas de tu ayuno intermitente</span>
                </label>
            </fieldset>

            <div class="field">
                <label for="water_reminder_hour">Hora del recordatorio de agua</label>
                <?php $horaAgua = PushPref::clampHour((int) ($pushPrefs['water_reminder_hour'] ?? 17)); ?>
                <select id="water_reminder_hour" name="water_reminder_hour"
                        class="<?= has_error('water_reminder_hour') ? 'has-error' : '' ?>">
                    <?php for ($h = PushPref::MIN_HOUR; $h <= PushPref::MAX_HOUR; $h++) : ?>
                        <option value="<?= e((string) $h) ?>" <?= $horaAgua === $h ? 'selected' : '' ?>>
                            <?= e(PushPref::hourLabel($h)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <?php if (has_error('water_reminder_hour')) : ?><p class="field__error"><?= e(error_for('water_reminder_hour')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="push_hour">Hora del recordatorio de entreno</label>
                <?php $horaElegida = PushPref::clampHour((int) ($pushPrefs['push_hour'] ?? 9)); ?>
                <select id="push_hour" name="push_hour"
                        class="<?= has_error('push_hour') ? 'has-error' : '' ?>">
                    <?php for ($h = PushPref::MIN_HOUR; $h <= PushPref::MAX_HOUR; $h++) : ?>
                        <option value="<?= e((string) $h) ?>" <?= $horaElegida === $h ? 'selected' : '' ?>>
                            <?= e(PushPref::hourLabel($h)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <?php if (has_error('push_hour')) : ?><p class="field__error"><?= e(error_for('push_hour')) ?></p><?php endif; ?>
                <p class="field__hint">
                    El aviso sale a esa hora con un margen de una hora, según cuándo pase
                    la tarea programada del servidor.
                </p>
            </div>

            <button type="submit" class="btn btn--secondary">Guardar preferencias</button>
        </form>

        <p class="card__note mt-md">
            <strong>En iPhone y iPad</strong> los avisos solo funcionan si antes has
            añadido Fuerzalia a la pantalla de inicio (Compartir › Añadir a pantalla de
            inicio) y tienes iOS 16.4 o superior. Desde Safari sin instalar, Apple no
            permite activarlos. En Android y en el ordenador basta con dar permiso.
        </p>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- Ayuno intermitente: protocolo                                -->
<!-- ============================================================ -->
<section class="card" id="ayuno">
    <h2 class="card__title"><?= icon('hourglass') ?> Ayuno intermitente</h2>
    <p class="card__note mb-md">
        Elige un protocolo para ver el temporizador y el historial en
        <a href="<?= e(url('/nutricion/ayuno')) ?>">Ayuno</a>. «Ninguno» oculta esa
        página del inicio y no deja empezar ayunos.
    </p>

    <?php if ($fastingOpen !== null) : ?>
        <div class="alert alert--info">
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <span>Tienes un ayuno en marcha. Cambiar de protocolo no lo afecta: sigue con el objetivo con el que lo empezaste.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/perfil/ayuno')) ?>" novalidate data-fasting-protocol-form>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Protocolo</legend>
            <div class="radio-group">
                <?php foreach (FastingWindow::PROTOCOL_LABELS as $value => $label) : ?>
                    <label class="radio-card">
                        <input type="radio" name="fasting_protocol" value="<?= e($value) ?>"
                               data-fasting-protocol-option
                            <?= $fastingProtocol === $value ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('fasting_protocol')) : ?><p class="field__error"><?= e(error_for('fasting_protocol')) ?></p><?php endif; ?>
        </fieldset>

        <div class="field" data-fasting-custom-field <?= $fastingProtocol === 'custom' ? '' : 'hidden' ?>>
            <label for="fasting_custom_hours">Horas de ayuno</label>
            <input type="number" id="fasting_custom_hours" name="fasting_custom_hours"
                   min="<?= e((string) FastingWindow::MIN_CUSTOM_HOURS) ?>" max="<?= e((string) FastingWindow::MAX_CUSTOM_HOURS) ?>" step="1"
                   value="<?= e(old('fasting_custom_hours', (string) ($fastingCustomHours ?? 16))) ?>"
                   class="<?= has_error('fasting_custom_hours') ? 'has-error' : '' ?>">
            <?php if (has_error('fasting_custom_hours')) : ?><p class="field__error"><?= e(error_for('fasting_custom_hours')) ?></p><?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary">Guardar protocolo</button>
    </form>
</section>

<!-- ============================================================ -->
<!-- experiencia: apariencia (acento, tamaño de letra, contraste) -->
<!-- ============================================================ -->
<section class="card" id="apariencia">
    <h2 class="card__title"><?= icon('palette') ?> Apariencia</h2>
    <p class="card__note mb-md">
        Cómo se ve Fuerzalia en todos tus dispositivos. El claro y el oscuro se
        cambian con el botón de la barra de arriba; esto es lo demás.
    </p>

    <form method="post" action="<?= e(url('/perfil/apariencia')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Color de acento</legend>
            <div class="radio-group accent-group">
                <?php foreach (AppearanceService::ACCENTS as $accentKey => $accentInfo) : ?>
                    <label class="radio-card accent-card">
                        <input type="radio" name="accent" value="<?= e($accentKey) ?>"
                            <?= $appearance['accent'] === $accentKey ? 'checked' : '' ?>>
                        <span>
                            <span class="accent-dot" style="background: <?= e($accentInfo['swatch']) ?>" aria-hidden="true"></span>
                            <?= e($accentInfo['label']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="field__hint">Tiñe los botones, los enlaces, los anillos y las gráficas.</p>
        </fieldset>

        <fieldset class="field">
            <legend>Tamaño de letra</legend>
            <div class="radio-group">
                <?php foreach (AppearanceService::FONT_SIZES as $sizeKey => $sizeLabel) : ?>
                    <label class="radio-card">
                        <input type="radio" name="font_size" value="<?= e($sizeKey) ?>"
                            <?= $appearance['font_size'] === $sizeKey ? 'checked' : '' ?>>
                        <span><?= e($sizeLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="field__hint">Agranda todo a la vez, sin romper la maquetación.</p>
        </fieldset>

        <label class="switch">
            <input type="checkbox" name="contrast" value="1" <?= $appearance['contrast'] ? 'checked' : '' ?>>
            <span>Alto contraste: bordes y textos más marcados, sin grises flojos.</span>
        </label>

        <button type="submit" class="btn btn--primary mt-md">
            <?= icon('check') ?> Guardar apariencia
        </button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Privacidad: perfil público opcional                          -->
<!-- ============================================================ -->
<section class="card" id="privacidad">
    <h2 class="card__title"><?= icon('user') ?> Privacidad</h2>
    <p class="card__note mb-md">
        Una página pública de solo lectura, sin necesidad de cuenta, con lo que tú decidas enseñar.
        Nunca se ve tu peso, tus comidas ni ningún otro dato personal.
    </p>

    <form method="post" action="<?= e(url('/perfil/privacidad')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="public_enabled" value="1" id="public_enabled"
                   <?= (int) ($user['public_enabled'] ?? 0) === 1 ? 'checked' : '' ?>>
            <span>Perfil público</span>
        </label>

        <div class="field mt-sm">
            <label for="public_slug">Tu enlace</label>
            <div class="field__prefix-group">
                <span class="field__prefix"><?= e(rtrim((string) config('app.url', ''), '/')) ?>/u/</span>
                <input type="text" id="public_slug" name="public_slug" maxlength="30"
                       pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="tu-nombre"
                       value="<?= e(old('public_slug', (string) ($user['public_slug'] ?? ''))) ?>"
                       class="<?= has_error('public_slug') ? 'has-error' : '' ?>">
            </div>
            <?php if (has_error('public_slug')) : ?><p class="field__error"><?= e(error_for('public_slug')) ?></p><?php endif; ?>
            <p class="field__hint">De 3 a 30 caracteres: minúsculas, números y guiones.</p>

            <?php if ((int) ($user['public_enabled'] ?? 0) === 1 && !empty($user['public_slug'])) : ?>
                <p class="field__hint">
                    <strong>Tu página:</strong><br>
                    <a href="<?= e(url('/u/' . $user['public_slug'])) ?>" target="_blank" rel="noopener">
                        <?= e(rtrim((string) config('app.url', ''), '/')) ?>/u/<?= e($user['public_slug']) ?>
                    </a>
                </p>
            <?php endif; ?>
        </div>

        <fieldset class="field">
            <legend>Qué se ve en tu página</legend>

            <label class="switch">
                <input type="checkbox" name="public_show_streak" value="1"
                       <?= (int) ($user['public_show_streak'] ?? 1) === 1 ? 'checked' : '' ?>>
                <span>Tu racha de días seguidos y tus entrenos de los últimos 30 días</span>
            </label>

            <label class="switch mt-sm">
                <input type="checkbox" name="public_show_prs" value="1"
                       <?= (int) ($user['public_show_prs'] ?? 1) === 1 ? 'checked' : '' ?>>
                <span>Tus récords personales (mejor peso y fuerza estimada de cada ejercicio)</span>
            </label>

            <label class="switch mt-sm">
                <input type="checkbox" name="public_show_routine" value="1"
                       <?= (int) ($user['public_show_routine'] ?? 1) === 1 ? 'checked' : '' ?>>
                <span>Tu rutina activa, en solo lectura</span>
            </label>

            <label class="switch mt-sm">
                <input type="checkbox" name="public_indexable" value="1"
                       <?= (int) ($user['public_indexable'] ?? 1) === 1 ? 'checked' : '' ?>>
                <span>Permitir que los buscadores la indexen</span>
            </label>
        </fieldset>

        <button type="submit" class="btn btn--primary">Guardar</button>
    </form>
</section>

<?php $noPassword = (int) ($user['has_password'] ?? 1) === 0; ?>
<section class="card" id="contrasena"<?= $noPassword ? ' data-fold-hint="Para entrar también con tu email"' : '' ?>>
    <h2 class="card__title"><?= $noPassword ? 'Crear una contraseña' : 'Cambiar contraseña' ?></h2>
    <?php if (!empty($user['google_sub'])) : ?>
        <p class="card__note mb-md">
            <?= icon('check-circle') ?> Tu cuenta está enlazada con Google: puedes entrar con «Continuar con Google».
            <?= $noPassword ? 'Si quieres entrar también con tu email, crea una contraseña.' : '' ?>
        </p>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/perfil/password')) ?>" novalidate>
        <?= csrf_field() ?>

        <?php if (!$noPassword) : ?>
        <div class="field">
            <label for="current_password">Contraseña actual</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                   class="<?= has_error('current_password') ? 'has-error' : '' ?>">
            <?php if (has_error('current_password')) : ?><p class="field__error"><?= e(error_for('current_password')) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="field-row">
            <div class="field">
                <label for="new_password"><?= $noPassword ? 'Contraseña' : 'Contraseña nueva' ?></label>
                <input type="password" id="new_password" name="password" autocomplete="new-password" required
                       class="<?= has_error('password') ? 'has-error' : '' ?>">
                <?php if (has_error('password')) : ?><p class="field__error"><?= e(error_for('password')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirm">Repítela</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                       class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
                <?php if (has_error('password_confirm')) : ?><p class="field__error"><?= e(error_for('password_confirm')) ?></p><?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn--secondary"><?= $noPassword ? 'Crear contraseña' : 'Cambiar contraseña' ?></button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Modo entrenador (entrenador-y-admin)                         -->
<!-- ============================================================ -->
<section class="card" id="entrenador">
    <h2 class="card__title"><?= icon('friends') ?> Soy entrenador</h2>

    <form method="post" action="<?= e(url('/perfil/entrenador')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="is_coach" value="1" id="is_coach"
                   <?= !empty($isCoach) ? 'checked' : '' ?>
                   <?= !empty($isAdmin) ? 'disabled' : '' ?>>
            <span>Entreno a otras personas</span>
        </label>
        <p class="field__hint">
            Te aparece el apartado <strong>Clientes</strong> en el menú, desde donde invitas a quien
            entrenas por su email. No ves nada de nadie hasta que esa persona acepta, y puede cortarlo
            cuando quiera.
        </p>

        <?php if (!empty($isAdmin)) : ?>
            <p class="field__hint">Como administrador ya tienes el apartado Clientes disponible.</p>
        <?php else : ?>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar</button>
        <?php endif; ?>
    </form>

    <?php if (!empty($isCoach)) : ?>
        <p class="card__note">
            Ahora mismo tienes <?= e(plural((int) ($coachClients ?? 0), 'relación', 'relaciones')) ?>
            abiertas.
        </p>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/entrenador')) ?>">
            <?= icon('friends') ?> Ir a Clientes
        </a>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- Privacidad: quién ve tus datos (entrenador-y-admin)          -->
<!-- ============================================================ -->
<section class="card" id="privacidad-datos">
    <h2 class="card__title"><?= icon('shield') ?> Privacidad: quién ve tus datos</h2>

    <?php if (($myCoaches ?? []) === []) : ?>
        <p class="empty-state">
            Nadie más ve tus entrenos, tus comidas ni tu peso. Si algún entrenador te invita,
            te lo preguntaremos en tu pantalla de inicio antes de compartir nada.
        </p>
    <?php else : ?>
        <p class="card__note mb-md">
            Estas personas ven tus entrenos, tus comidas, tu peso y tu adherencia. No pueden cambiar
            nada tuyo ni ver tu contraseña, tu email o tu clave de IA.
        </p>

        <ul class="list">
            <?php foreach ($myCoaches as $coach) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title"><?= e($coach['coach_name']) ?></span>
                        <p class="list__meta">
                            Tu entrenador desde el
                            <?= e(format_date(substr((string) ($coach['accepted_at'] ?? ''), 0, 10))) ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/perfil/entrenadores/' . $coach['id'] . '/revocar')) ?>"
                              class="inline-form"
                              data-confirm="Dejará de ver tus entrenos, tus comidas y tu peso al momento. ¿Seguro?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--danger btn--sm">
                                <?= icon('x') ?> Dejar de compartir
                            </button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- Tus datos: exportación                                       -->
<!-- ============================================================ -->
<section class="card" id="exportar">
    <h2 class="card__title"><?= icon('download') ?> Tus datos</h2>
    <p class="card__note mb-md">
        Descarga todo lo que hemos guardado sobre ti: perfil y objetivos, pesos,
        entrenos, rutinas, diario de comidas, alimentos y recetas propios, planes
        de dieta y conversaciones con la IA. Puedes pedirlo cuantas veces quieras.
    </p>
    <div class="actions-row">
        <a class="btn btn--secondary" href="<?= e(url('/perfil/exportar')) ?>">
            <?= icon('download') ?> Descargar mis datos
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/perfil/importar')) ?>">
            <?= icon('cloud-up') ?> Importar datos
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/cuerpo')) ?>">
            <?= icon('user') ?> Medidas y fotos
        </a>
    </div>
</section>

<!-- ============================================================ -->
<!-- comer-mejor: objetivo semanal (día flexible)                 -->
<!-- ============================================================ -->
<section class="card" id="objetivo-semanal">
    <h2 class="card__title"><?= icon('calendar') ?> Repartir calorías por semana</h2>

    <p class="card__note mb-md">
        En vez de un objetivo fijo todos los días, tienes un presupuesto para la semana entera
        (tu objetivo × 7) y cada día se ajusta según lo que hayas comido en los anteriores.
        Va bien si tienes comidas familiares o cenas fuera: un día grande no estropea la semana,
        se compensa solo en los siguientes. Ningún día se aleja más de un 25 % de tu objetivo base,
        para que no salgan cifras raras.
    </p>

    <form method="post" action="<?= e(url('/perfil/objetivo-semanal')) ?>">
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="weekly_budget" value="1" <?= $weeklyBudget ? 'checked' : '' ?>>
            <span>Repartir mis calorías por semana (de lunes a domingo)</span>
        </label>

        <button type="submit" class="btn btn--primary btn--sm mt-md">
            <?= icon('check') ?> Guardar
        </button>
    </form>

    <?php if ($weeklySummary !== null) : ?>
        <div class="stats mt-md">
            <div class="stat">
                <span class="stat__label">Presupuesto de la semana</span>
                <span class="stat__value"><?= e(format_number((float) $weeklySummary['budget'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat">
                <span class="stat__label">Llevas comidas</span>
                <span class="stat__value"><?= e(format_number((float) $weeklySummary['consumed'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat stat--highlight">
                <span class="stat__label">Objetivo de hoy</span>
                <span class="stat__value"><?= e(format_number((float) $weeklySummary['day_target'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
        </div>

        <p class="card__note"><?= e($weeklySummary['sentence']) ?>.</p>
    <?php elseif (!$weeklyBudget) : ?>
        <p class="field__hint">
            Ahora mismo usas el objetivo diario fijo de arriba.
        </p>
    <?php else : ?>
        <p class="field__hint">
            Te faltan las calorías objetivo para poder repartirlas: completa tus datos arriba.
        </p>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- Salud: seguimiento del ciclo menstrual (cardio-y-salud)      -->
<!-- ============================================================ -->
<section class="card" id="salud">
    <h2 class="card__title"><?= icon('calendar') ?> Salud</h2>
    <p class="card__note mb-md">
        Un seguimiento opcional del ciclo menstrual. Viene apagado: solo se guarda algo si lo
        enciendes. Sirve para estimar en qué fase estás y ajustar lo que esperas de un entreno o
        de la báscula, sin dramatizar y sin que lo vea nadie más.
    </p>

    <form method="post" action="<?= e(url('/perfil/salud')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="switch">
            <input type="checkbox" name="cycle_enabled" value="1"
                   <?= (int) ($user['cycle_enabled'] ?? 0) === 1 ? 'checked' : '' ?>>
            <span>Seguir mi ciclo menstrual</span>
        </label>

        <p class="field__hint">
            Lo único que se guarda son las fechas de inicio y fin de cada regla. No se comparte con
            tu entrenador, no sale en el perfil público ni en las tarjetas que se comparten.
            Apagarlo no borra lo anotado: para eso están los botones de borrar de la propia página.
        </p>

        <div class="actions-row mt-md">
            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar</button>
            <?php if ((int) ($user['cycle_enabled'] ?? 0) === 1) : ?>
                <a class="btn btn--secondary" href="<?= e(url('/salud/ciclo')) ?>">
                    <?= icon('calendar') ?> Anotar la regla
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="actions-row mt-md">
        <a class="btn btn--secondary" href="<?= e(url('/salud/sueno')) ?>"><?= icon('moon') ?> Sueño y recuperación</a>
        <a class="btn btn--secondary" href="<?= e(url('/gym/cardio')) ?>"><?= icon('flame') ?> Cardio</a>
    </div>
</section>

<!-- ============================================================ -->
<!-- Conexiones: tokens de la API de salud (cardio-y-salud)       -->
<!-- ============================================================ -->
<section class="card" id="conexiones">
    <h2 class="card__title"><?= icon('smartphone') ?> Conexiones</h2>
    <p class="card__note mb-md">
        Crea un token personal para que tu iPhone mande entrenos, sueño, peso y actividades a
        Fuerzalia sin abrir la aplicación: con un Atajo de iOS o con Health Auto Export.
    </p>

    <div class="actions-row">
        <a class="btn btn--primary" href="<?= e(url('/perfil/conexiones')) ?>">
            <?= icon('smartphone') ?> Tokens y conexiones
        </a>
        <a class="btn btn--secondary" href="<?= e(url('/perfil/conexiones/atajos')) ?>">
            <?= icon('list') ?> Guía para Atajos
        </a>
    </div>
</section>

<!-- ============================================================ -->
<!-- Zona de peligro: borrar la cuenta (RGPD)                     -->
<!-- ============================================================ -->
<section class="card card--danger">
    <h2 class="card__title"><?= icon('shield') ?> Borrar la cuenta</h2>
    <p class="card__note mb-md">
        Se borra todo lo tuyo: tu perfil, tus pesos, tus rutinas y entrenos, tu
        diario de comidas, tus alimentos y recetas propios, tus planes de dieta y
        conversaciones con la IA, tus amistades y las rutinas que hayas
        compartido. <strong>Es irreversible: no hay forma de recuperar nada después.</strong>
        Si quieres conservar una copia, descárgala primero en «Tus datos».
    </p>

    <form method="post" action="<?= e(url('/perfil/borrar')) ?>" novalidate
          data-confirm="Esto borra tu cuenta y todos tus datos para siempre. ¿Seguro que quieres continuar?">
        <?= csrf_field() ?>

        <?php // Una cuenta creada con Google no tiene contraseña que pedir: basta la casilla y la confirmación. ?>
        <?php if (!$noPassword) : ?>
        <div class="field">
            <label for="delete_current_password">Contraseña actual</label>
            <input type="password" id="delete_current_password" name="current_password" autocomplete="current-password" required
                   class="<?= has_error('current_password') ? 'has-error' : '' ?>">
            <?php if (has_error('current_password')) : ?><p class="field__error"><?= e(error_for('current_password')) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <label class="switch">
            <input type="checkbox" name="confirm" value="1" required
                   class="<?= has_error('confirm') ? 'has-error' : '' ?>">
            <span>Sé que esto borra mi cuenta y todos mis datos, y que no se puede deshacer.</span>
        </label>
        <?php if (has_error('confirm')) : ?><p class="field__error"><?= e(error_for('confirm')) ?></p><?php endif; ?>

        <button type="submit" class="btn btn--danger mt-md">
            <?= icon('trash') ?> Borrar mi cuenta para siempre
        </button>
    </form>
</section>

<!-- ============================================================ -->
<!-- Seguridad: tus últimos eventos (infraestructura)             -->
<!-- ============================================================ -->
<section class="card" id="seguridad">
    <h2 class="card__title"><?= icon('shield') ?> Sesiones e inicios recientes</h2>
    <p class="card__note mb-md">
        Tus últimos <?= e((string) count($securityEvents ?? [])) ?> eventos de seguridad: inicios de
        sesión, cambios de contraseña, exportaciones y todo lo relacionado con claves de IA y con tu
        entrenador. Si ves algo que no reconoces, cambia tu contraseña cuanto antes.
    </p>

    <?php if (($securityEvents ?? []) === []) : ?>
        <p class="empty-state">Todavía no hay eventos registrados en tu cuenta.</p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($securityEvents as $evento) : ?>
                <li class="list__item">
                    <span>
                        <?= e(Audit::actionLabel((string) $evento['action'])) ?>
                        <span class="list__meta">
                            <?= e((string) $evento['created_at']) ?>
                            <?php if (!empty($evento['ip'])) : ?>· <?= e((string) $evento['ip']) ?><?php endif; ?>
                            · <?= e(Audit::deviceLabel($evento['user_agent'] ?? null)) ?>
                        </span>
                    </span>
                    <?php if ((string) $evento['action'] === 'login_failed') : ?>
                        <span class="tag tag--danger">fallido</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
