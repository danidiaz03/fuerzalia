<?php
/**
 * Perfil y ajustes.
 *
 * Arriba quién eres y lo que te toca comer; debajo, cada apartado plegado
 * en una fila con su resumen (app.js, data-fold-sections: sin JavaScript
 * se ve todo desplegado). El resumen de cada fila sale de data-fold-hint.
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
$noPassword  = (int) ($user['has_password'] ?? 1) === 0;
$withGoogle  = !empty($user['google_sub']);

$userName  = trim((string) ($user['name'] ?? ''));
$hasAvatar = User::avatarPathFor((int) ($user['id'] ?? 0)) !== null;
$goalKey   = (string) ($profile['goal'] ?? 'maintain');
$goalLabel = NutritionCalculator::GOAL_LABELS[$goalKey] ?? '';

// Resúmenes de cada fila plegada.
$hintDatos = implode(' · ', array_filter([
    ($profile['sex'] ?? '') === 'f' ? 'Mujer' : (($profile['sex'] ?? '') === 'm' ? 'Hombre' : ''),
    !empty($profile['height_cm']) ? (int) $profile['height_cm'] . ' cm' : '',
    $weightValue !== '' ? format_number((float) $weightValue, 1) . ' kg' : '',
    mb_strtolower($goalLabel),
])) ?: 'Peso, altura, actividad y objetivo';

$aiHasKey    = UserAiSettings::hasKey($aiSettings);
$aiProvider  = $aiSettings !== null && isset(UserAiSettings::PROVIDERS[$aiSettings['provider']])
    ? (string) $aiSettings['provider'] : 'anthropic';
$aiModel     = $aiSettings !== null ? (string) $aiSettings['model'] : '';
$hintIa      = $aiHasKey
    ? UserAiSettings::providerLabel($aiProvider) . ' · activado'
    : ($aiHasSharedKey ? 'Activado con la clave del servidor' : 'Sin activar');

$hintPush = !$pushReady ? 'No disponibles en este servidor'
    : ($pushDevices > 0 ? 'Activados en ' . plural($pushDevices, 'dispositivo', 'dispositivos') : 'Desactivados');
$hintEmail = (int) ($profile['weekly_email'] ?? 1) === 1 ? 'Resumen semanal los domingos' : 'Ninguno';
$hintAyuno = FastingWindow::PROTOCOL_LABELS[$fastingProtocol] ?? 'Sin ayuno intermitente';
$hintApariencia = (AppearanceService::ACCENTS[$appearance['accent']]['label'] ?? '') . ' · letra '
    . mb_strtolower(AppearanceService::FONT_SIZES[$appearance['font_size']] ?? 'normal')
    . ($appearance['contrast'] ? ' · alto contraste' : '');
$hintPrivacidad = (int) ($user['public_enabled'] ?? 0) === 1 ? 'Tu perfil es público' : 'Tu perfil es privado';
$hintQuien = ($myCoaches ?? []) === [] ? 'Nadie más ve tus datos' : 'Lo ven ' . plural(count($myCoaches), 'persona', 'personas');
$hintAcceso = $withGoogle
    ? ($noPassword ? 'Entras con Google · puedes crear una contraseña' : 'Entras con Google o con tu contraseña')
    : 'Cambiar la contraseña y conectar Apple Salud';
$hintMacros = $manual ? 'Ajustados a mano' : 'Automáticos según tu objetivo';
$hintSemanal = $weeklyBudget ? 'Repartes las calorías por semana' : 'Objetivo fijo cada día';
$hintSalud = (int) ($user['cycle_enabled'] ?? 0) === 1 ? 'Ciclo menstrual activado · sueño' : 'Sueño, cardio y ciclo';
?>
<div class="page-head pf-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
    </div>
</div>

<section class="pf-id" aria-labelledby="pf-nombre">
    <?= avatar_html($user, 72, 'pf-id__avatar') ?>
    <span class="pf-id__text">
        <h1 class="pf-id__name" id="pf-nombre"><?= e($userName !== '' ? $userName : 'Mi perfil') ?></h1>
        <?php if (!empty($user['email']) && !GuestAccountService::isGuest($user)) : ?>
            <span class="pf-id__email"><?= e((string) $user['email']) ?></span>
        <?php endif; ?>
    </span>

    <?php // Foto de perfil. Con JavaScript: el botón de la cámara abre el selector
          // (y un menú con «Quitar» si ya hay foto), la foto se reduce en el
          // navegador y se sube sola. Sin él: el campo de archivo y «Guardar». ?>
    <form class="pf-photo" method="post" action="<?= e(url('/perfil/foto')) ?>"
          enctype="multipart/form-data" data-avatar-form>
        <?= csrf_field() ?>
        <?php if ($hasAvatar) : ?>
            <details class="pf-photo__menu" data-avatar-menu hidden>
                <summary class="pf-photo__btn" aria-label="Cambiar la foto" title="Cambiar la foto"><?= icon('camera') ?></summary>
                <div class="pf-photo__panel">
                    <button type="button" class="pf-photo__item" data-avatar-pick><?= icon('image') ?> Elegir otra foto</button>
                    <button type="submit" class="pf-photo__item pf-photo__item--danger" form="pf-foto-quitar"><?= icon('trash') ?> Quitar la foto</button>
                </div>
            </details>
        <?php else : ?>
            <button type="button" class="pf-photo__btn" data-avatar-pick hidden aria-label="Poner una foto" title="Poner una foto"><?= icon('camera') ?></button>
        <?php endif; ?>
        <div class="pf-photo__plain" data-avatar-plain>
            <div class="field">
                <label for="pf-foto"><?= $hasAvatar ? 'Cambiar la foto de perfil' : 'Foto de perfil' ?></label>
                <input type="file" id="pf-foto" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input>
                <p class="field__hint">JPG, PNG o WebP de hasta 5 MB. Se recorta en cuadrado.</p>
            </div>
            <span class="pf-photo__actions">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check') ?> Guardar la foto</button>
                <?php if ($hasAvatar) : ?>
                    <button type="submit" class="btn btn--ghost btn--sm" form="pf-foto-quitar"><?= icon('trash') ?> Quitar la foto</button>
                <?php endif; ?>
            </span>
        </div>
        <p class="pf-photo__status" data-avatar-status role="status" aria-live="polite"></p>
    </form>
    <?php if ($hasAvatar) : ?>
        <form id="pf-foto-quitar" method="post" action="<?= e(url('/perfil/foto/quitar')) ?>"
              data-confirm="Se quitará tu foto y se verá tu inicial. ¿Quitarla?" hidden>
            <?= csrf_field() ?>
        </form>
    <?php endif; ?>
</section>

<?php if (!UserProfile::isComplete($profile)) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>Completa tu fecha de nacimiento, altura y peso para calcular tus calorías. <a href="#datos">Completar mis datos</a></span>
    </div>
<?php endif; ?>

<!-- Tus números: lo que te toca comer, en una frase -->
<section class="pf-numbers" aria-labelledby="pf-numeros">
    <h2 class="pf-numbers__kicker" id="pf-numeros">Tus números</h2>
    <?php if (!empty($profile['target_kcal'])) : ?>
        <p class="pf-numbers__big">
            <span class="pf-numbers__value"><?= e(format_number((float) $profile['target_kcal'], 0)) ?></span>
            <span>kcal al día</span>
        </p>
        <p class="pf-numbers__text">
            <?= $goalLabel !== '' ? 'Para ' . e(mb_strtolower($goalLabel)) . ': ' : '' ?>con
            <?= e(format_number((float) ($profile['target_protein_g'] ?? 0), 0)) ?> g de proteína,
            <?= e(format_number((float) ($profile['target_carbs_g'] ?? 0), 0)) ?> g de hidratos y
            <?= e(format_number((float) ($profile['target_fat_g'] ?? 0), 0)) ?> g de grasa.
        </p>
        <p class="pf-numbers__more">
            <?php if (!empty($profile['tdee_kcal'])) : ?>
                Gastas unas <?= e(format_number((float) $profile['tdee_kcal'], 0)) ?> kcal al día
                <?php if (!empty($profile['tmb_kcal'])) : ?>(<?= e(format_number((float) $profile['tmb_kcal'], 0)) ?> en reposo)<?php endif; ?>.
            <?php endif; ?>
            <?php if ($bmi !== null) : ?>
                <abbr title="Índice de masa corporal">IMC</abbr> <?= e(format_number($bmi, 1)) ?> (<?= e(mb_strtolower($bmiLabel)) ?>).
            <?php endif; ?>
            Son estimaciones: si en 2 o 3 semanas tu peso no va hacia donde quieres, ajusta el objetivo.
        </p>
    <?php else : ?>
        <p class="pf-numbers__text">Con tu edad, altura, peso y actividad te calculamos cuánto te toca comer.</p>
    <?php endif; ?>
</section>

<?php // profile-fold: app.js pliega cada apartado bajo su título (sin JS se ve todo). ?>
<span data-fold-sections hidden></span>

<div class="pf-sections">

<!-- Datos personales y objetivo -->
<section class="card" id="datos" data-fold-hint="<?= e($hintDatos) ?>">
    <h2 class="card__title">Tus datos y objetivo</h2>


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

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar y recalcular</button>
    </form>
</section>

<!-- Tu gasto real: recalibrar el objetivo con datos propios -->
<?php require VIEWS_PATH . '/partials/gasto-real.php'; ?>

<!-- Reparto de macros -->
<section class="card" id="macros" data-fold-hint="<?= e($hintMacros) ?>">
    <h2 class="card__title">Reparto de macros</h2>


    <form method="post" action="<?= e(url('/perfil/macros')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="pf-toggle">
            <span class="pf-toggle__text"><strong>Ajustar mis macros a mano</strong></span>
            <span class="switch"><input type="checkbox" name="macros_manual" value="1" id="macros_manual" <?= $manual ? 'checked' : '' ?>></span>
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

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar macros</button>
    </form>
</section>

<!-- comer-mejor: objetivo semanal (día flexible) -->
<section class="card" id="objetivo-semanal" data-fold-hint="<?= e($hintSemanal) ?>">
    <h2 class="card__title">Calorías por semana</h2>

    <p class="card__note mb-md">
        En vez de un objetivo fijo todos los días, tienes un presupuesto para la semana entera
        (tu objetivo × 7) y cada día se ajusta según lo que hayas comido en los anteriores.
        Va bien si tienes comidas familiares o cenas fuera: un día grande no estropea la semana,
        se compensa solo en los siguientes. Ningún día se aleja más de un 25 % de tu objetivo base,
        para que no salgan cifras raras.
    </p>

    <form method="post" action="<?= e(url('/perfil/objetivo-semanal')) ?>">
        <?= csrf_field() ?>

        <label class="pf-toggle">
            <span class="pf-toggle__text"><strong>Repartir mis calorías por semana (de lunes a domingo)</strong></span>
            <span class="switch"><input type="checkbox" name="weekly_budget" value="1" <?= $weeklyBudget ? 'checked' : '' ?>></span>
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

<!-- experiencia: apariencia (tema, acento, tamaño de letra, contraste) -->
<section class="card" id="apariencia" data-fold-hint="<?= e($hintApariencia) ?>">
    <h2 class="card__title">Apariencia</h2>

    <form method="post" action="<?= e(url('/perfil/apariencia')) ?>" class="pf-form" novalidate data-appearance-form>
        <?= csrf_field() ?>

        <?php // El tema lo guarda el navegador (theme.js); sin JavaScript no hay nada que elegir. ?>
        <fieldset class="pf-group" data-theme-choice hidden>
            <legend>Tema</legend>
            <div class="pf-seg">
                <?php foreach (['auto' => 'Automático', 'light' => 'Claro', 'dark' => 'Oscuro'] as $themeKey => $themeLabel) : ?>
                    <label class="pf-seg__opt">
                        <input type="radio" name="tema" value="<?= e($themeKey) ?>" <?= $themeKey === 'auto' ? 'checked' : '' ?>>
                        <span><?= e($themeLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="pf-group">
            <legend>Color</legend>
            <div class="pf-swatches">
                <?php foreach (AppearanceService::ACCENTS as $accentKey => $accentInfo) : ?>
                    <label class="pf-swatch">
                        <input type="radio" name="accent" value="<?= e($accentKey) ?>"
                            <?= $appearance['accent'] === $accentKey ? 'checked' : '' ?>>
                        <span class="pf-swatch__dot" style="background: <?= e($accentInfo['swatch']) ?>" aria-hidden="true"><?= icon('check') ?></span>
                        <span class="pf-swatch__name"><?= e($accentInfo['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="pf-group">
            <legend>Tamaño de letra</legend>
            <div class="pf-seg pf-seg--sizes">
                <?php foreach (AppearanceService::FONT_SIZES as $sizeKey => $sizeLabel) : ?>
                    <label class="pf-seg__opt pf-seg__opt--<?= e($sizeKey) ?>">
                        <input type="radio" name="font_size" value="<?= e($sizeKey) ?>"
                            <?= $appearance['font_size'] === $sizeKey ? 'checked' : '' ?>>
                        <span><?= e($sizeLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <label class="pf-toggle">
            <span class="pf-toggle__text">
                <strong>Alto contraste</strong>
                <small>Textos y bordes más marcados</small>
            </span>
            <span class="switch"><input type="checkbox" name="contrast" value="1" <?= $appearance['contrast'] ? 'checked' : '' ?>></span>
        </label>

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar color y letra</button>
        <p class="field__hint">El tema se aplica al momento en este dispositivo. El color y la letra se guardan en tu cuenta y se ven igual en todos.</p>
    </form>
</section>


<!-- Asistente de IA: proveedor, modelo y clave propia -->
<section class="card" id="ia" data-fold-hint="<?= e($hintIa) ?>">
    <h2 class="card__title">Asistente de IA</h2>
    <p class="card__note">
        El chat, los planes de dieta, las alternativas y la foto de comida usan
        <strong>tu propia clave</strong>: lo que gastes va a tu cuenta del proveedor.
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

    <form method="post" action="<?= e(url('/perfil/ia')) ?>" class="pf-form" novalidate data-ai-settings>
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
            <input type="password" id="api_key" name="api_key" autocomplete="off" spellcheck="false" autocapitalize="off"
                   placeholder="<?= $aiHasKey ? '••••••••••••' : 'Pega aquí tu clave' ?>"
                   class="<?= has_error('api_key') ? 'has-error' : '' ?>">
            <?php if (has_error('api_key')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('api_key')) ?></p><?php endif; ?>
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
            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
        </div>
    </form>

    <?php if ($aiHasKey) : ?>
        <div class="pf-actions">
            <form method="post" action="<?= e(url('/perfil/ia/probar')) ?>" class="inline-form" data-submit-text="Probando…">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('sparkles') ?> Probar la conexión</button>
            </form>
            <form method="post" action="<?= e(url('/perfil/ia/quitar')) ?>" class="inline-form"
                  data-confirm="Se borrará tu clave y el asistente dejará de funcionar para tu cuenta. ¿Continuar?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash') ?> Quitar mi clave</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<!-- Avisos en el móvil (Web Push) -->
<section class="card" id="avisos-push" data-push-section
         data-push-devices="<?= e((string) $pushDevices) ?>" data-fold-hint="<?= e($hintPush) ?>">
    <h2 class="card__title">Avisos en el móvil</h2>
    <p class="card__note">
        Recordatorios que llegan al móvil aunque no tengas Fuerzalia abierto. Como mucho, uno de cada al día.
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

        <div class="pf-actions">
            <button type="button" class="btn btn--primary" data-push-enable hidden>
                <?= icon('bell') ?> Activar avisos
            </button>
            <button type="button" class="btn btn--secondary" data-push-test hidden>
                <?= icon('bell') ?> Enviarme un aviso de prueba
            </button>
            <button type="button" class="btn btn--danger btn--sm" data-push-disable hidden>
                <?= icon('bell-off') ?> Desactivar en este dispositivo
            </button>
        </div>

        <!-- Las preferencias van por formulario normal: una vez activados
             los avisos, se pueden cambiar sin JavaScript. -->
        <form method="post" action="<?= e(url('/perfil/avisos-push')) ?>" class="pf-form" novalidate>
            <?= csrf_field() ?>
            <?php
            $horaElegida = PushPref::clampHour((int) ($pushPrefs['push_hour'] ?? 9));
            $horaAgua    = PushPref::clampHour((int) ($pushPrefs['water_reminder_hour'] ?? 17));
            ?>

            <fieldset class="pf-list">
                <legend class="sr-only">Qué quieres que te recuerde</legend>

                <label class="pf-toggle">
                    <span class="pf-toggle__text">
                        <strong>Día de entreno</strong>
                        <small>Si aún no has entrenado, a las <?= e(PushPref::hourLabel($horaElegida)) ?></small>
                    </span>
                    <span class="switch"><input type="checkbox" name="push_workout" value="1"
                        <?= (int) ($pushPrefs['push_workout'] ?? 1) === 1 ? 'checked' : '' ?>></span>
                </label>

                <label class="pf-toggle">
                    <span class="pf-toggle__text">
                        <strong>Apuntar la comida</strong>
                        <small>Si a las <?= e(PushPref::hourLabel(PushPref::MEALS_HOUR)) ?> el diario sigue vacío</small>
                    </span>
                    <span class="switch"><input type="checkbox" name="push_meals" value="1"
                        <?= (int) ($pushPrefs['push_meals'] ?? 1) === 1 ? 'checked' : '' ?>></span>
                </label>

                <label class="pf-toggle">
                    <span class="pf-toggle__text">
                        <strong>Beber agua</strong>
                        <small>Si a las <?= e(PushPref::hourLabel($horaAgua)) ?> llevas menos de la mitad</small>
                    </span>
                    <span class="switch"><input type="checkbox" name="water_reminder" value="1"
                        <?= (int) ($pushPrefs['water_reminder'] ?? 0) === 1 ? 'checked' : '' ?>></span>
                </label>

                <label class="pf-toggle">
                    <span class="pf-toggle__text">
                        <strong>Fin del ayuno</strong>
                        <small>Cuando cumples las horas de tu ayuno intermitente</small>
                    </span>
                    <span class="switch"><input type="checkbox" name="fasting_reminder" value="1"
                        <?= (int) ($pushPrefs['fasting_reminder'] ?? 1) === 1 ? 'checked' : '' ?>></span>
                </label>
            </fieldset>

            <div class="field-row">
                <div class="field">
                    <label for="push_hour">Hora del aviso de entreno</label>
                    <select id="push_hour" name="push_hour"
                            class="<?= has_error('push_hour') ? 'has-error' : '' ?>">
                        <?php for ($h = PushPref::MIN_HOUR; $h <= PushPref::MAX_HOUR; $h++) : ?>
                            <option value="<?= e((string) $h) ?>" <?= $horaElegida === $h ? 'selected' : '' ?>>
                                <?= e(PushPref::hourLabel($h)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <?php if (has_error('push_hour')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('push_hour')) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="water_reminder_hour">Hora del aviso de agua</label>
                    <select id="water_reminder_hour" name="water_reminder_hour"
                            class="<?= has_error('water_reminder_hour') ? 'has-error' : '' ?>">
                        <?php for ($h = PushPref::MIN_HOUR; $h <= PushPref::MAX_HOUR; $h++) : ?>
                            <option value="<?= e((string) $h) ?>" <?= $horaAgua === $h ? 'selected' : '' ?>>
                                <?= e(PushPref::hourLabel($h)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <?php if (has_error('water_reminder_hour')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('water_reminder_hour')) ?></p><?php endif; ?>
                </div>
            </div>
            <p class="field__hint">El aviso sale a esa hora con un margen de una hora.</p>

            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar avisos</button>
        </form>

        <p class="card__note">
            <strong>En iPhone y iPad</strong> los avisos solo funcionan si antes has
            añadido Fuerzalia a la pantalla de inicio (Compartir › Añadir a pantalla de
            inicio) y tienes iOS 16.4 o superior. En Android y en el ordenador basta con dar permiso.
        </p>
    <?php endif; ?>
</section>

<!-- Avisos por email -->
<section class="card" id="avisos" data-fold-hint="<?= e($hintEmail) ?>">
    <h2 class="card__title">Avisos por email</h2>

    <form method="post" action="<?= e(url('/perfil/avisos-push')) ?>" class="pf-form" novalidate>
        <?= csrf_field() ?>

        <label class="pf-toggle">
            <span class="pf-toggle__text">
                <strong>Resumen semanal</strong>
                <small>Los domingos: entrenos, récords, comidas y peso de la semana, con un par de ideas para la siguiente.</small>
            </span>
            <span class="switch"><input type="checkbox" name="weekly_email" value="1" id="weekly_email"
                <?= (int) ($profile['weekly_email'] ?? 1) === 1 ? 'checked' : '' ?>></span>
        </label>
        <p class="field__hint">También puedes darte de baja desde el enlace del propio correo.</p>

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
    </form>
</section>


<!-- Ayuno intermitente: protocolo -->
<section class="card" id="ayuno" data-fold-hint="<?= e($hintAyuno) ?>">
    <h2 class="card__title">Ayuno intermitente</h2>
    <p class="card__note">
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

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar protocolo</button>
    </form>
</section>

<!-- Salud: seguimiento del ciclo menstrual (cardio-y-salud) -->
<section class="card" id="salud" data-fold-hint="<?= e($hintSalud) ?>">
    <h2 class="card__title">Salud</h2>
    <p class="card__note">
        Un seguimiento opcional del ciclo menstrual. Viene apagado: solo se guarda algo si lo
        enciendes. Sirve para estimar en qué fase estás y ajustar lo que esperas de un entreno o
        de la báscula, sin dramatizar y sin que lo vea nadie más.
    </p>

    <form method="post" action="<?= e(url('/perfil/salud')) ?>" novalidate>
        <?= csrf_field() ?>

        <label class="pf-toggle">
            <span class="pf-toggle__text"><strong>Seguir mi ciclo menstrual</strong></span>
            <span class="switch"><input type="checkbox" name="cycle_enabled" value="1"
                <?= (int) ($user['cycle_enabled'] ?? 0) === 1 ? 'checked' : '' ?>></span>
        </label>

        <p class="field__hint">
            Lo único que se guarda son las fechas de inicio y fin de cada regla. No se comparte con
            tu entrenador, no sale en el perfil público ni en las tarjetas que se comparten.
            Apagarlo no borra lo anotado: para eso están los botones de borrar de la propia página.
        </p>

        <div class="pf-actions">
            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar</button>
            <?php if ((int) ($user['cycle_enabled'] ?? 0) === 1) : ?>
                <a class="btn btn--secondary" href="<?= e(url('/salud/ciclo')) ?>">
                    <?= icon('calendar') ?> Anotar la regla
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="pf-actions">
        <a class="btn btn--secondary" href="<?= e(url('/salud/sueno')) ?>"><?= icon('moon') ?> Sueño y recuperación</a>
        <a class="btn btn--secondary" href="<?= e(url('/gym/cardio')) ?>"><?= icon('flame') ?> Cardio</a>
    </div>
</section>

<!-- Privacidad: perfil público opcional -->
<section class="card" id="privacidad" data-fold-hint="<?= e($hintPrivacidad) ?>">
    <h2 class="card__title">Perfil público y privacidad</h2>
    <p class="card__note">
        Una página pública de solo lectura, sin necesidad de cuenta, con lo que tú decidas enseñar.
        Nunca se ve tu peso, tus comidas ni ningún otro dato personal.
    </p>

    <form method="post" action="<?= e(url('/perfil/privacidad')) ?>" class="pf-form" novalidate>
        <?= csrf_field() ?>

        <label class="pf-toggle">
            <span class="pf-toggle__text"><strong>Perfil público</strong></span>
            <span class="switch"><input type="checkbox" name="public_enabled" value="1" id="public_enabled"
                   <?= (int) ($user['public_enabled'] ?? 0) === 1 ? 'checked' : '' ?>></span>
        </label>

        <div class="field">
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

            <label class="pf-toggle">
                <span class="pf-toggle__text"><strong>Tu racha de días seguidos y tus entrenos de los últimos 30 días</strong></span>
                <span class="switch"><input type="checkbox" name="public_show_streak" value="1"
                       <?= (int) ($user['public_show_streak'] ?? 1) === 1 ? 'checked' : '' ?>></span>
            </label>

            <label class="pf-toggle">
                <span class="pf-toggle__text"><strong>Tus récords personales (mejor peso y fuerza estimada de cada ejercicio)</strong></span>
                <span class="switch"><input type="checkbox" name="public_show_prs" value="1"
                       <?= (int) ($user['public_show_prs'] ?? 1) === 1 ? 'checked' : '' ?>></span>
            </label>

            <label class="pf-toggle">
                <span class="pf-toggle__text"><strong>Tu rutina activa, en solo lectura</strong></span>
                <span class="switch"><input type="checkbox" name="public_show_routine" value="1"
                       <?= (int) ($user['public_show_routine'] ?? 1) === 1 ? 'checked' : '' ?>></span>
            </label>

            <label class="pf-toggle">
                <span class="pf-toggle__text"><strong>Permitir que los buscadores la indexen</strong></span>
                <span class="switch"><input type="checkbox" name="public_indexable" value="1"
                       <?= (int) ($user['public_indexable'] ?? 1) === 1 ? 'checked' : '' ?>></span>
            </label>
        </fieldset>

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
    </form>
</section>

<!-- Privacidad: quién ve tus datos (entrenador-y-admin) -->
<section class="card" id="privacidad-datos" data-fold-hint="<?= e($hintQuien) ?>">
    <h2 class="card__title">Quién ve tus datos</h2>

    <?php if (($myCoaches ?? []) === []) : ?>
        <p class="empty-state">
            Nadie más ve tus entrenos, tus comidas ni tu peso. Si algún entrenador te invita,
            te lo preguntaremos en tu pantalla de inicio antes de compartir nada.
        </p>
    <?php else : ?>
        <p class="card__note">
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

<!-- ¿Para qué usas Fuerzalia? (user_profiles.usage_mode, si ya existe la columna) -->
<?php if (ProfileController::hasUsageMode()) : ?>
    <?php $usoActual = (string) ($profile['usage_mode'] ?? ''); ?>
    <div class="pf-uso" id="uso">
        <form method="post" action="<?= e(url('/perfil/uso')) ?>" novalidate>
            <?= csrf_field() ?>
            <fieldset class="pf-group">
                <legend>¿Para qué usas Fuerzalia?</legend>
                <div class="pf-seg">
                    <?php foreach (ProfileController::USAGE_MODES as $usoKey => $usoLabel) : ?>
                        <label class="pf-seg__opt">
                            <input type="radio" name="usage_mode" value="<?= e($usoKey) ?>" data-autosubmit
                                <?= $usoActual === $usoKey ? 'checked' : '' ?>>
                            <span><?= e($usoLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (has_error('usage_mode')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('usage_mode')) ?></p><?php endif; ?>
            </fieldset>
            <button type="submit" class="btn btn--secondary btn--block" data-autosubmit-button><?= icon('check') ?> Guardar</button>
            <p class="field__hint">Cambia lo que te enseñamos: tus entrenos y comidas, tus clientes o las dos cosas.</p>
        </form>
    </div>
<?php endif; ?>

<!-- Modo entrenador: una fila que lleva a su propio apartado -->
<?php $coachHref = !empty($isCoach) ? '/entrenador' : '/entrenador/empezar'; ?>
<a class="pf-row" href="<?= e(url($coachHref)) ?>" id="entrenador">
    <span class="pf-row__text">
        <strong>Modo entrenador</strong>
        <small>
            <?php if (!empty($isCoach)) : ?>
                Activado · <?= e(plural((int) ($coachClients ?? 0), 'relación abierta', 'relaciones abiertas')) ?>
            <?php else : ?>
                Desactivado · para entrenar a otras personas
            <?php endif; ?>
        </small>
    </span>
    <?= icon('chevron-right') ?>
</a>

<!-- Contraseña y conexiones -->
<section class="card" id="contrasena" data-fold-hint="<?= e($hintAcceso) ?>">
    <h2 class="card__title">Contraseña y conexiones</h2>
    <?php if ($withGoogle) : ?>
        <p class="pf-note-ok"><?= icon('check') ?> <span>Tu cuenta está enlazada con Google: puedes entrar con «Continuar con Google».
            <?= $noPassword ? 'Si quieres entrar también con tu email, crea una contraseña.' : '' ?></span></p>
    <?php endif; ?>

    <h3 class="pf-sub"><?= $noPassword ? 'Crear una contraseña' : 'Cambiar la contraseña' ?></h3>
    <form method="post" action="<?= e(url('/perfil/password')) ?>" class="pf-form" novalidate>
        <?= csrf_field() ?>

        <?php if (!$noPassword) : ?>
        <div class="field">
            <label for="current_password">Contraseña actual</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                   class="<?= has_error('current_password') ? 'has-error' : '' ?>">
            <?php if (has_error('current_password')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('current_password')) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="field-row">
            <div class="field">
                <label for="new_password"><?= $noPassword ? 'Contraseña' : 'Contraseña nueva' ?></label>
                <input type="password" id="new_password" name="password" autocomplete="new-password" required
                       class="<?= has_error('password') ? 'has-error' : '' ?>">
                <?php if (has_error('password')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('password')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirm">Repítela</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                       class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
                <?php if (has_error('password_confirm')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('password_confirm')) ?></p><?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn--secondary btn--block"><?= icon('check') ?> <?= $noPassword ? 'Crear contraseña' : 'Cambiar contraseña' ?></button>
    </form>

    <div class="pf-subblock" id="conexiones">
        <h3 class="pf-sub">Apple Salud y atajos</h3>
        <p class="card__note">
            Crea un token personal para que tu iPhone mande entrenos, sueño, peso y actividades a
            Fuerzalia sin abrir la aplicación: con un Atajo de iOS o con Health Auto Export.
        </p>
        <div class="pf-actions">
            <a class="btn btn--secondary" href="<?= e(url('/perfil/conexiones')) ?>"><?= icon('smartphone') ?> Tokens y conexiones</a>
            <a class="btn btn--secondary" href="<?= e(url('/perfil/conexiones/atajos')) ?>"><?= icon('list') ?> Guía para Atajos</a>
        </div>
    </div>
</section>

<!-- Tus datos: descargar, importar o borrar la cuenta -->
<section class="card" id="exportar" data-fold-hint="Descargar todo o borrar la cuenta">
    <h2 class="card__title">Tus datos</h2>

    <div class="pf-box">
        <h3 class="pf-sub">Descargar todo</h3>
        <p class="card__note">
            Todo lo que hemos guardado sobre ti: perfil, pesos, entrenos, rutinas, diario de comidas,
            alimentos y recetas propios, planes de dieta y conversaciones con la IA.
        </p>
        <div class="pf-actions">
            <a class="btn btn--secondary" href="<?= e(url('/perfil/exportar')) ?>"><?= icon('download') ?> Descargar mis datos</a>
            <a class="btn btn--secondary" href="<?= e(url('/perfil/importar')) ?>"><?= icon('cloud-up') ?> Importar datos</a>
            <a class="btn btn--secondary" href="<?= e(url('/cuerpo')) ?>"><?= icon('body') ?> Medidas y fotos</a>
        </div>
    </div>

    <!-- Zona de peligro: borrar la cuenta (RGPD) -->
    <div class="pf-box pf-box--danger" id="borrar">
        <h3 class="pf-sub pf-sub--danger"><?= icon('alert') ?> Borrar la cuenta</h3>
        <p>
            Se borra todo para siempre: tu perfil, tus pesos, tus rutinas y entrenos, tu diario de
            comidas, tus alimentos y recetas, tus planes y conversaciones con la IA y tus amistades.
            <strong>No se puede deshacer.</strong> Si quieres una copia, descárgala antes.
        </p>

        <form method="post" action="<?= e(url('/perfil/borrar')) ?>" class="pf-form" novalidate data-delete-account
              data-confirm="Esto borra tu cuenta y todos tus datos para siempre. ¿Seguro que quieres continuar?">
            <?= csrf_field() ?>

            <?php // Una cuenta creada con Google no tiene contraseña que pedir: basta escribir BORRAR. ?>
            <?php if (!$noPassword) : ?>
            <div class="field">
                <label for="delete_current_password">Tu contraseña</label>
                <input type="password" id="delete_current_password" name="current_password" autocomplete="current-password" required
                       class="<?= has_error('current_password') ? 'has-error' : '' ?>">
                <?php if (has_error('current_password')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('current_password')) ?></p><?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="field">
                <label for="confirm_word">Para confirmar, escribe BORRAR</label>
                <input type="text" id="confirm_word" name="confirm_word" autocomplete="off" autocapitalize="characters"
                       spellcheck="false" enterkeyhint="done" data-delete-word
                       class="<?= has_error('confirm') ? 'has-error' : '' ?>">
                <?php if (has_error('confirm')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('confirm')) ?></p><?php endif; ?>
            </div>

            <button type="submit" class="btn btn--danger-solid btn--block" data-delete-button>
                <?= icon('trash') ?> Borrar mi cuenta para siempre
            </button>
        </form>
    </div>
</section>


<!-- Seguridad: tus últimos eventos (infraestructura) -->
<section class="card" id="seguridad">
    <h2 class="card__title">Sesiones e inicios recientes</h2>
    <p class="card__note">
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
                        <span class="tag tag--danger"><?= icon('x') ?> Fallido</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

</div>

<form method="post" action="<?= e(url('/logout')) ?>" class="pf-logout">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn--ghost btn--block"><?= icon('logout') ?> Cerrar sesión</button>
</form>

<script src="<?= e(asset('js/perfil.js')) ?>" defer></script>
