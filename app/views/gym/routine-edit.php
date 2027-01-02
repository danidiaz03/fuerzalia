<?php
/**
 * Editor de una rutina (rediseño «Patio»): nombre, un día por pestaña,
 * cada ejercicio como tarjeta con sus series, repeticiones y descanso, y
 * hojas para las opciones (de la rutina y de cada ejercicio) y para
 * añadir ejercicios de varios en varios.
 *
 * Todo son formularios POST normales: sin JavaScript se ven todos los
 * días seguidos y las hojas se abren en la propia página.
 *
 * @var array<string, mixed> $routine  incluye 'days', y cada día 'exercises'
 * @var array<string, array<int, array<string, mixed>>> $groupedExercises
 * @var array<int, array<string, mixed>> $friends amigos con los que se puede compartir
 * @var array<int, array<string, mixed>> $shares  con quién está compartida ya
 * @var string|null                      $publishProblem por qué no se puede publicar (null = se puede)
 * @var string                           $authorName     nombre con el que saldría en la biblioteca
 * @var bool                             $isGuest
 */

$publicada = !empty($routine['published_at']);
$activa    = (int) $routine['is_active'] === 1;
$routineId = (int) $routine['id'];

$days      = $routine['days'];
$lastIndex = count($days) - 1;

// Amigos a los que todavía no se les ha pasado esta rutina.
$yaCompartida = array_map('intval', array_column($shares, 'friend_id'));
$disponibles  = array_values(array_filter(
    $friends,
    static fn (array $friend): bool => !in_array((int) $friend['id'], $yaCompartida, true)
));

$abrirCompartir = (string) input('compartir', '') === '1';
$recienCopiada  = (string) input('copiada', '') === '1';

// Abreviatura para la pestaña: «Día A · Empuje» → «Día A»; si no, el nombre.
$tabLabel = static function (string $name): string {
    $parts = preg_split('/\s+·\s+/u', $name) ?: [$name];
    $short = trim((string) $parts[0]);

    return mb_strlen($short) > 14 ? mb_substr($short, 0, 13) . '…' : $short;
};

$restLabel = static function (int $seconds): string {
    if ($seconds >= 60 && $seconds % 60 === 0) {
        return ($seconds / 60) . ' min';
    }

    return $seconds . ' s';
};

// Campos ocultos que mantienen la rutina como está al cambiar solo una cosa.
$keepRoutine = static function (bool $active) use ($routine): string {
    return '<input type="hidden" name="name" value="' . e($routine['name']) . '">'
        . '<input type="hidden" name="description" value="' . e($routine['description'] ?? '') . '">'
        . ($active ? '<input type="hidden" name="is_active" value="1">' : '');
};
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas', 'Mis rutinas') ?>
        <h1 class="page-title gy-edit__title"><?= e($routine['name']) ?></h1>

        <!-- Menú de la rutina -->
        <details class="sheet gy-sheet gy-head-act"<?= $abrirCompartir ? ' open' : '' ?>>
            <summary class="sheet__trigger gy-icon-btn" aria-label="Más opciones de la rutina"><?= icon('more') ?></summary>
            <div class="sheet__panel" role="dialog" aria-labelledby="gy-rmenu-title">
                <div class="sheet__head">
                    <div class="gy-sheet__head-text">
                        <span class="gy-sheet__kicker">Rutina</span>
                        <h2 class="sheet__title" id="gy-rmenu-title"><?= e($routine['name']) ?></h2>
                    </div>
                    <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>

                <div class="gy-acts">
                    <a class="gy-act" href="<?= e(url('/gym/entrenar')) ?>">
                        <span class="gy-act__icon"><?= icon('play') ?></span>
                        <span class="gy-act__text"><span class="gy-act__t">Entrenar ahora</span><span class="gy-act__s">Elige el día y empieza</span></span>
                    </a>

                    <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/duplicar')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="gy-act">
                            <span class="gy-act__icon"><?= icon('copy') ?></span>
                            <span class="gy-act__text"><span class="gy-act__t">Duplicar la rutina</span><span class="gy-act__s">Para hacer una versión distinta</span></span>
                        </button>
                    </form>

                    <!-- Compartir con un amigo -->
                    <details class="gy-sub" id="compartir"<?= $abrirCompartir || $shares !== [] ? ' open' : '' ?>>
                        <summary class="gy-act">
                            <span class="gy-act__icon"><?= icon('share') ?></span>
                            <span class="gy-act__text">
                                <span class="gy-act__t">Compartir con un amigo</span>
                                <span class="gy-act__s"><?= $shares === [] ? 'Podrá verla y copiarla' : e('Compartida con ' . plural(count($shares), 'persona', 'personas')) ?></span>
                            </span>
                            <?= icon('chevron-down', 'gy-sub__chev') ?>
                        </summary>
                        <div class="gy-sub__body">
                            <?php if ($friends === []) : ?>
                                <p class="gy-note">
                                    Todavía no tienes amigos en Fuerzalia.
                                    <a href="<?= e(url('/amigos')) ?>">Añade a alguien</a> y podrás pasarle esta rutina.
                                </p>
                            <?php elseif ($disponibles === []) : ?>
                                <p class="gy-note">Ya la has compartido con todos tus amigos.</p>
                            <?php else : ?>
                                <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/compartir')) ?>" class="gy-sheet__body">
                                    <?= csrf_field() ?>
                                    <div class="field">
                                        <label for="friend_id">¿Con quién?</label>
                                        <select id="friend_id" name="friend_id" required>
                                            <?php foreach ($disponibles as $friend) : ?>
                                                <option value="<?= e((string) $friend['id']) ?>"><?= e($friend['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="share_message">Nota (opcional)</label>
                                        <input type="text" id="share_message" name="message" maxlength="255" enterkeyhint="send"
                                               placeholder="Prueba esta, a mí me va muy bien">
                                    </div>
                                    <p class="gy-note">Verá la rutina y podrá copiarla, pero no cambiar la tuya. No ve tus entrenos, tu peso ni tu diario.</p>
                                    <button type="submit" class="btn btn--primary btn--block"><?= icon('share') ?> Compartir</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($shares !== []) : ?>
                                <div class="gy-list gy-list--in">
                                    <?php foreach ($shares as $share) : ?>
                                        <div class="gy-row">
                                            <span class="gy-row__main">
                                                <span class="gy-row__t"><?= e($share['friend_name']) ?></span>
                                                <span class="gy-row__s">
                                                    Desde el <?= e(format_date(substr((string) $share['created_at'], 0, 10))) ?>
                                                    <?php if (!empty($share['copied_at'])) : ?>· ya la ha copiado<?php endif; ?>
                                                </span>
                                            </span>
                                            <form method="post" action="<?= e(url('/rutinas-compartidas/' . $share['id'] . '/quitar')) ?>"
                                                  data-confirm="<?= e($share['friend_name']) ?> dejará de ver esta rutina. La copia que ya hubiera hecho sigue siendo suya. ¿Continuar?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn--sm btn--danger">Dejar de compartir</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>

                    <!-- Biblioteca pública -->
                    <details class="gy-sub" id="biblioteca"<?= $publicada ? ' open' : '' ?>>
                        <summary class="gy-act">
                            <span class="gy-act__icon"><?= icon('groups') ?></span>
                            <span class="gy-act__text">
                                <span class="gy-act__t">Publicar en la comunidad</span>
                                <span class="gy-act__s"><?= $publicada ? 'Publicada en Rutinas listas' : 'Aparece en Rutinas listas para cualquiera' ?></span>
                            </span>
                            <?= icon('chevron-down', 'gy-sub__chev') ?>
                        </summary>
                        <div class="gy-sub__body">
                            <?php if ($publicada) : ?>
                                <p class="gy-note">
                                    Está en la <a href="<?= e(url('/gym/biblioteca/' . $routineId)) ?>">biblioteca</a>
                                    desde el <?= e(format_date(substr((string) $routine['published_at'], 0, 10))) ?>
                                    · <?= (int) $routine['library_copies'] === 0
                                        ? 'todavía no la ha copiado nadie'
                                        : e(plural((int) $routine['library_copies'], 'persona la ha copiado', 'personas la han copiado')) ?>.
                                    Lo que cambies aquí se ve allí al momento.
                                </p>
                            <?php else : ?>
                                <p class="gy-note">
                                    Cualquiera con cuenta podrá verla y copiarla; nadie podrá cambiar la tuya.
                                    Saldrás como <strong><?= e($authorName) ?></strong>. No se ve nada más de ti.
                                </p>
                            <?php endif; ?>

                            <?php if ($isGuest) : ?>
                                <p class="gy-note"><a href="<?= e(url('/probar/guardar')) ?>">Guarda tu cuenta</a> para poder publicar rutinas.</p>
                            <?php elseif ($publishProblem !== null && !$publicada) : ?>
                                <p class="gy-note gy-flag gy-flag--warn"><?= icon('info') ?> <?= e($publishProblem) ?></p>
                            <?php else : ?>
                                <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/publicar')) ?>" class="gy-sheet__body">
                                    <?= csrf_field() ?>
                                    <fieldset class="gy-pick">
                                        <legend>Para quién es</legend>
                                        <?php foreach (RoutineLibraryService::LEVELS as $value => $label) : ?>
                                            <label>
                                                <input type="radio" name="level" value="<?= e($value) ?>" <?= ($routine['library_level'] ?? 'intermediate') === $value ? 'checked' : '' ?>>
                                                <span><?= e($label) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </fieldset>
                                    <button type="submit" class="btn btn--primary btn--block">
                                        <?= $publicada ? icon('check') . ' Guardar el nivel' : icon('groups') . ' Publicar' ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($publicada) : ?>
                                <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/despublicar')) ?>"
                                      data-confirm="Dejará de estar en la biblioteca. Las copias que haya hecho la gente siguen siendo suyas. ¿Continuar?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('eye-off') ?> Quitar de la biblioteca</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </details>

                    <a class="gy-act" href="<?= e(url('/gym/rutinas/' . $routineId . '/imprimir')) ?>">
                        <span class="gy-act__icon"><?= icon('file-text') ?></span>
                        <span class="gy-act__text"><span class="gy-act__t">Descargar en PDF</span><span class="gy-act__s">Para imprimirla o llevarla en papel</span></span>
                    </a>

                    <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId)) ?>">
                        <?= csrf_field() ?>
                        <?= $keepRoutine(!$activa) ?>
                        <button type="submit" class="gy-act">
                            <span class="gy-act__icon"><?= icon($activa ? 'eye-off' : 'check') ?></span>
                            <span class="gy-act__text">
                                <span class="gy-act__t"><?= $activa ? 'Dejar de usarla' : 'Usarla' ?></span>
                                <span class="gy-act__s"><?= $activa ? 'Inicio dejará de proponerte sus días' : 'Inicio te propondrá sus días' ?></span>
                            </span>
                        </button>
                    </form>

                    <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/borrar')) ?>"
                          data-confirm="Se borrará la rutina «<?= e($routine['name']) ?>» con sus días y ejercicios. Tus entrenos ya hechos se conservan. ¿Continuar?">
                        <?= csrf_field() ?>
                        <button type="submit" class="gy-act gy-act--danger">
                            <span class="gy-act__icon"><?= icon('trash') ?></span>
                            <span class="gy-act__text"><span class="gy-act__t">Borrar la rutina</span><span class="gy-act__s">Tus entrenos ya hechos no se borran</span></span>
                        </button>
                    </form>
                </div>
            </div>
        </details>
    </div>
</div>

<div class="gy-page gy-edit">
    <!-- Nombre y descripción -->
    <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId)) ?>" class="gy-edit__name" novalidate data-gy-dirty>
        <?= csrf_field() ?>
        <?php if ($activa) : ?><input type="hidden" name="is_active" value="1"><?php endif; ?>
        <div class="field">
            <label for="name">Nombre de la rutina</label>
            <input type="text" id="name" name="name" maxlength="120" required enterkeyhint="done"
                   value="<?= e($routine['name']) ?>" class="gy-edit__name-input<?= has_error('name') ? ' has-error' : '' ?>">
            <?php if (has_error('name')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p><?php endif; ?>
        </div>
        <details class="gy-more gy-more--plain"<?= !empty($routine['description']) ? '' : '' ?>>
            <summary class="gy-more__link"><?= icon('edit') ?> <?= empty($routine['description']) ? 'Añadir una descripción' : 'Descripción' ?></summary>
            <div class="field">
                <label for="description" class="sr-only">Descripción</label>
                <textarea id="description" name="description" rows="2" maxlength="1000" placeholder="Para quién es, cómo se reparte la semana…"><?= e($routine['description'] ?? '') ?></textarea>
            </div>
        </details>
        <button type="submit" class="btn btn--secondary btn--sm" data-gy-save><?= icon('check') ?> Guardar</button>
    </form>

    <!-- Pestañas de días (solo con JavaScript) y añadir día -->
    <div class="gy-tabbar">
        <?php if ($days !== []) : ?>
            <div class="gy-tabs" role="tablist" aria-label="Días de la rutina" data-gy-tabs hidden>
                <?php foreach ($days as $day) : ?>
                    <button type="button" role="tab" id="tab-<?= e((string) $day['id']) ?>" aria-controls="dia-<?= e((string) $day['id']) ?>"
                            aria-selected="false" title="<?= e($day['name']) ?>"><?= e($tabLabel((string) $day['name'])) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <details class="sheet gy-sheet gy-tabbar__add"<?= has_error('name') && $days === [] ? ' open' : '' ?>>
            <summary class="sheet__trigger gy-icon-btn<?= $days === [] ? ' gy-icon-btn--wide' : '' ?>" aria-label="Añadir un día">
                <?= icon('plus') ?><?php if ($days === []) : ?><span>Añadir el primer día</span><?php endif; ?>
            </summary>
            <div class="sheet__panel" role="dialog" aria-labelledby="gy-addday-title">
                <div class="sheet__head">
                    <h2 class="sheet__title" id="gy-addday-title">Añadir un día</h2>
                    <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>
                <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId . '/dias')) ?>" class="gy-sheet__body" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="day_name">Nombre del día</label>
                        <input type="text" id="day_name" name="name" maxlength="120" required enterkeyhint="next"
                               placeholder="Día <?= e(chr(65 + min(25, count($days)))) ?> · Empuje">
                    </div>
                    <div class="field">
                        <label for="day_notes">Nota (opcional)</label>
                        <input type="text" id="day_notes" name="notes" maxlength="500" enterkeyhint="done" placeholder="Calentar bien los hombros">
                    </div>
                    <button type="submit" class="btn btn--primary btn--block"><?= icon('plus') ?> Añadir día</button>
                </form>
            </div>
        </details>
    </div>

    <?php if ($days === []) : ?>
        <p class="gy-empty">Esta rutina no tiene días todavía. Añade el primero (por ejemplo «Día A · Empuje» o «Lunes · Pierna»).</p>
    <?php endif; ?>

    <?php foreach ($days as $index => $day) : ?>
        <?php
        $dayId     = (int) $day['id'];
        $exercises = RoutineExercise::withSupersetInfo($day['exercises']);
        $lastEx    = count($exercises) - 1;
        $dayShort  = $tabLabel((string) $day['name']);
        ?>
        <section class="gy-daypanel" id="dia-<?= e((string) $dayId) ?>" role="tabpanel" aria-labelledby="tab-<?= e((string) $dayId) ?>">
            <h2 class="gy-daypanel__title"><?= e($day['name']) ?></h2>

            <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/renombrar')) ?>" class="gy-dayname" data-gy-dirty>
                <?= csrf_field() ?>
                <input type="hidden" name="notes" value="<?= e($day['notes'] ?? '') ?>">
                <div class="field">
                    <label for="day-name-<?= e((string) $dayId) ?>">Nombre del día</label>
                    <input type="text" id="day-name-<?= e((string) $dayId) ?>" name="name" maxlength="120" required enterkeyhint="done"
                           value="<?= e($day['name']) ?>">
                </div>
                <button type="submit" class="btn btn--secondary btn--sm" data-gy-save><?= icon('check') ?> Guardar</button>
            </form>

            <?php if (!empty($day['notes'])) : ?>
                <p class="gy-note"><?= icon('info') ?> <?= e($day['notes']) ?></p>
            <?php endif; ?>

            <?php if ($exercises !== []) : ?>
                <!-- QR y enlace para que un compañero haga este mismo día -->
                <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/compartir')) ?>" class="gy-dayshare" data-wl-open>
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--secondary btn--sm"><?= icon('share') ?> Compartir este entreno</button>
                </form>
            <?php endif; ?>

            <div class="gy-exlist" aria-label="Ejercicios de <?= e($day['name']) ?>"
                 data-gy-sortable data-url="<?= e(url('/gym/dias/' . $dayId . '/orden')) ?>">
                <?php if ($exercises === []) : ?>
                    <p class="gy-note">Sin ejercicios. Añade el primero aquí abajo.</p>
                <?php endif; ?>

                <?php foreach ($exercises as $position => $item) : ?>
                    <?php
                    $itemId       = (int) $item['id'];
                    $enSuperserie = (int) $item['superset_size'] > 1;
                    $plan         = (string) ($item['progression'] ?? 'none');
                    $nota         = $plan !== 'none'
                        ? ProgressionService::SCHEME_HINTS[$plan] ?? ''
                        : (string) ($item['notes'] ?? '');
                    $formId       = 'ex-form-' . $itemId;
                    ?>
                    <article class="gy-ex<?= $enSuperserie ? ' is-ss' : '' ?><?= $enSuperserie && !$item['superset_last'] ? ' is-ss-linked' : '' ?>" id="ej-<?= e((string) $itemId) ?>"
                             data-gy-sort-item="<?= e((string) $itemId) ?>" data-name="<?= e($item['name']) ?>"
                             data-ss="<?= e((string) ($item['superset_group'] ?? '')) ?>">
                        <div class="gy-ex__head">
                            <span class="gy-ex__n" aria-hidden="true" data-gy-sort-n><?= e((string) ($position + 1)) ?></span>
                            <button type="button" class="gy-ex__grip" data-gy-grip hidden
                                    aria-label="Mover <?= e($item['name']) ?>, puesto <?= e((string) ($position + 1)) ?> de <?= e((string) count($exercises)) ?>"
                                    aria-describedby="gy-sort-help">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
                            </button>
                            <div class="gy-ex__name">
                                <?php if ($enSuperserie) : ?>
                                    <span class="gy-flag gy-flag--acc"><?= icon('repeat') ?> Superserie <?= e((string) $item['superset_group']) ?> · <?= e((string) $item['superset_index']) ?> de <?= e((string) $item['superset_size']) ?></span>
                                <?php endif; ?>
                                <h3><?= e($item['name']) ?></h3>
                            </div>

                            <!-- Opciones de este ejercicio -->
                            <details class="sheet gy-sheet">
                                <summary class="sheet__trigger gy-icon-btn gy-icon-btn--bg" aria-label="Más opciones de <?= e($item['name']) ?>"><?= icon('more') ?></summary>
                                <div class="sheet__panel" role="dialog" aria-labelledby="gy-exmenu-<?= e((string) $itemId) ?>">
                                    <div class="sheet__head">
                                        <div class="gy-sheet__head-text">
                                            <span class="gy-sheet__kicker"><?= e($dayShort) ?> · ejercicio <span data-gy-sort-pos><?= e((string) ($position + 1)) ?></span> de <?= e((string) count($exercises)) ?></span>
                                            <h2 class="sheet__title" id="gy-exmenu-<?= e((string) $itemId) ?>"><?= e($item['name']) ?></h2>
                                        </div>
                                        <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                                    </div>

                                    <div class="gy-acts">
                                        <?php /* Siempre están los dos: con JavaScript se mueven sin recargar y se enseñan u ocultan según el puesto. */ ?>
                                        <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $itemId . '/mover')) ?>"
                                              data-gy-move="up"<?= $position > 0 ? '' : ' hidden' ?>>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="direccion" value="up">
                                            <button type="submit" class="gy-act">
                                                <span class="gy-act__icon"><?= icon('arrow-up') ?></span>
                                                <span class="gy-act__text"><span class="gy-act__t">Subir un puesto</span></span>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $itemId . '/mover')) ?>"
                                              data-gy-move="down"<?= $position < $lastEx ? '' : ' hidden' ?>>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="direccion" value="down">
                                            <button type="submit" class="gy-act">
                                                <span class="gy-act__icon"><?= icon('arrow-down') ?></span>
                                                <span class="gy-act__text"><span class="gy-act__t">Bajar un puesto</span></span>
                                            </button>
                                        </form>

                                        <details class="gy-sub">
                                            <summary class="gy-act">
                                                <span class="gy-act__icon"><?= icon('sliders') ?></span>
                                                <span class="gy-act__text"><span class="gy-act__t">Cuándo subir el peso</span><span class="gy-act__s"><?= e(ProgressionService::schemeLabel($plan)) ?></span></span>
                                                <?= icon('chevron-down', 'gy-sub__chev') ?>
                                            </summary>
                                            <form method="post" class="gy-sub__body" action="<?= e(url('/gym/rutina-ejercicios/' . $itemId . '/progresion')) ?>">
                                                <?= csrf_field() ?>
                                                <p class="gy-note">Con un plan, al entrenar no tienes que decidir el peso: la app te dice qué toca y por qué.</p>
                                                <div class="gy-radios" role="radiogroup" aria-label="Plan de progresión">
                                                    <?php foreach (ProgressionService::SCHEMES as $clave => $etiqueta) : ?>
                                                        <label class="gy-radio">
                                                            <input type="radio" name="progression" value="<?= e($clave) ?>" <?= $plan === $clave ? 'checked' : '' ?>>
                                                            <span class="gy-radio__dot" aria-hidden="true"></span>
                                                            <span class="gy-radio__text">
                                                                <span class="gy-radio__t"><?= e($etiqueta) ?></span>
                                                                <span class="gy-radio__s"><?= e(ProgressionService::SCHEME_HINTS[$clave]) ?></span>
                                                            </span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                                <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
                                            </form>
                                        </details>

                                        <details class="gy-sub">
                                            <summary class="gy-act">
                                                <span class="gy-act__icon"><?= icon('edit') ?></span>
                                                <span class="gy-act__text"><span class="gy-act__t">Nota y superserie</span><span class="gy-act__s">Por ejemplo: «agarre de gancho»</span></span>
                                                <?= icon('chevron-down', 'gy-sub__chev') ?>
                                            </summary>
                                            <div class="gy-sub__body">
                                                <div class="field">
                                                    <label for="notes-<?= e((string) $itemId) ?>">Nota para este ejercicio</label>
                                                    <input id="notes-<?= e((string) $itemId) ?>" type="text" name="notes" maxlength="255" form="<?= e($formId) ?>"
                                                           enterkeyhint="done" value="<?= e($item['notes'] ?? '') ?>">
                                                </div>
                                                <div class="field">
                                                    <label for="ss-<?= e((string) $itemId) ?>">Superserie</label>
                                                    <select id="ss-<?= e((string) $itemId) ?>" name="superset_group" form="<?= e($formId) ?>">
                                                        <option value="">Sin superserie</option>
                                                        <?php foreach (['A', 'B', 'C', 'D'] as $letra) : ?>
                                                            <option value="<?= e($letra) ?>" <?= ($item['superset_group'] ?? '') === $letra ? 'selected' : '' ?>>Grupo <?= e($letra) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <p class="field__hint">Pon la misma letra a dos o más ejercicios seguidos: se hacen encadenados y se descansa al acabar la vuelta.</p>
                                                </div>
                                                <button type="submit" class="btn btn--primary btn--block" form="<?= e($formId) ?>"><?= icon('check') ?> Guardar</button>
                                            </div>
                                        </details>

                                        <a class="gy-act" href="<?= e(url('/gym/ejercicios?q=' . rawurlencode((string) $item['name']))) ?>">
                                            <span class="gy-act__icon"><?= icon('play') ?></span>
                                            <span class="gy-act__text"><span class="gy-act__t">Ver la técnica</span></span>
                                        </a>

                                        <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $itemId . '/borrar')) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="gy-act gy-act--danger">
                                                <span class="gy-act__icon"><?= icon('trash') ?></span>
                                                <span class="gy-act__text"><span class="gy-act__t">Quitar de <?= e($dayShort) ?></span></span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <form method="post" action="<?= e(url('/gym/rutina-ejercicios/' . $itemId)) ?>" id="<?= e($formId) ?>" class="gy-ex__form" data-gy-dirty>
                            <?= csrf_field() ?>
                            <div class="gy-ex__fields">
                                <label class="gy-num">
                                    <span>Series</span>
                                    <input type="number" name="target_sets" min="1" max="20" inputmode="numeric" enterkeyhint="done" value="<?= e((string) $item['target_sets']) ?>">
                                </label>
                                <label class="gy-num">
                                    <span>Reps mín.</span>
                                    <input type="number" name="target_reps_min" min="1" max="100" inputmode="numeric" enterkeyhint="done" value="<?= e((string) $item['target_reps_min']) ?>">
                                </label>
                                <label class="gy-num">
                                    <span>Reps máx.</span>
                                    <input type="number" name="target_reps_max" min="1" max="100" inputmode="numeric" enterkeyhint="done" value="<?= e((string) $item['target_reps_max']) ?>">
                                </label>
                                <label class="gy-num">
                                    <span>Descanso (s)</span>
                                    <input type="number" name="target_rest_sec" min="0" max="600" step="15" inputmode="numeric" enterkeyhint="done" value="<?= e((string) $item['target_rest_sec']) ?>"
                                           aria-describedby="rest-<?= e((string) $itemId) ?>">
                                </label>
                            </div>
                            <p class="gy-ex__note" id="rest-<?= e((string) $itemId) ?>">
                                Descanso de <?= e($restLabel((int) $item['target_rest_sec'])) ?><?= $nota !== '' ? ' · ' . e($nota) : '' ?>
                            </p>
                            <button type="submit" class="btn btn--primary btn--sm" data-gy-save><?= icon('check') ?> Guardar cambios</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Añadir ejercicios (varios a la vez) -->
            <details class="sheet gy-sheet gy-addex">
                <summary class="sheet__trigger gy-dashed"><?= icon('plus') ?> Añadir ejercicio</summary>
                <div class="sheet__panel" role="dialog" aria-labelledby="gy-add-<?= e((string) $dayId) ?>">
                    <div class="sheet__head">
                        <h2 class="sheet__title" id="gy-add-<?= e((string) $dayId) ?>">Añadir a <?= e($dayShort) ?></h2>
                        <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                    </div>

                    <div class="gy-sheet__body" data-gy-picker data-exercise-picker>
                        <label class="gy-search">
                            <?= icon('search') ?>
                            <span class="sr-only">Buscar un ejercicio</span>
                            <input type="search" placeholder="Nombre, músculo o material" autocomplete="off" enterkeyhint="search" data-gy-picker-search>
                        </label>

                        <div class="gy-chips" role="group" aria-label="Músculo" data-gy-picker-groups hidden>
                            <button type="button" class="chip" aria-pressed="true" data-value="">Todos los músculos</button>
                            <?php foreach (array_keys($groupedExercises) as $groupKey) : ?>
                                <button type="button" class="chip" aria-pressed="false" data-value="<?= e($groupKey) ?>"><?= e(Exercise::groupLabel($groupKey)) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="gy-chips" role="group" aria-label="Material" data-gy-picker-equipment hidden>
                            <button type="button" class="chip" aria-pressed="true" data-value="">Todo el material</button>
                            <?php foreach (Exercise::EQUIPMENT as $equipmentKey => $equipmentName) : ?>
                                <button type="button" class="chip" aria-pressed="false" data-value="<?= e($equipmentKey) ?>"><?= e($equipmentName) ?></button>
                            <?php endforeach; ?>
                        </div>

                        <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/ejercicios')) ?>" class="gy-picker__form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="target_sets" value="3">
                            <input type="hidden" name="target_reps_min" value="8">
                            <input type="hidden" name="target_reps_max" value="12">
                            <input type="hidden" name="target_rest_sec" value="90">

                            <ul class="gy-picklist" data-pick-list>
                                <?php foreach ($groupedExercises as $groupKey => $groupExercises) : ?>
                                    <?php foreach ($groupExercises as $option) : ?>
                                        <li data-pick-item data-group="<?= e($groupKey) ?>" data-equipment="<?= e((string) $option['equipment']) ?>" data-name="<?= e(Exercise::searchText($option)) ?>">
                                            <label class="gy-pickrow">
                                                <span class="gy-row__main">
                                                    <span class="gy-row__t"><?= e($option['name']) ?></span>
                                                    <span class="gy-row__s"><?= e(Exercise::groupLabel($groupKey)) ?><?= isset($option['equipment']) ? ' · ' . e(mb_strtolower(Exercise::equipmentLabel((string) $option['equipment']))) : '' ?></span>
                                                </span>
                                                <input type="checkbox" name="exercise_ids[]" value="<?= e((string) $option['id']) ?>">
                                                <span class="gy-check" aria-hidden="true"><?= icon('check') ?></span>
                                            </label>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </ul>
                            <p class="gy-note" data-gy-picker-empty hidden>No hay ejercicios que coincidan. Prueba con menos filtros o créalo aquí abajo.</p>

                            <div class="gy-picker__dock">
                                <button type="submit" class="btn btn--primary btn--block" data-gy-picker-submit
                                        data-empty="Elige uno o más" data-template="Añadir %n a <?= e($dayShort) ?>">
                                    <?= icon('plus') ?> <span data-gy-picker-label>Añadir a <?= e($dayShort) ?></span>
                                </button>
                            </div>
                        </form>

                        <?php
                        $quickId  = 'dia-' . $dayId;
                        $returnTo = '/gym/rutinas/' . $routineId . '#dia-' . $dayId;
                        require VIEWS_PATH . '/partials/exercise-quick-create.php';
                        ?>
                    </div>
                </div>
            </details>

            <!-- El día: moverlo o quitarlo -->
            <div class="gy-dayfoot">
                <?php if ($index > 0) : ?>
                    <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/mover')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direccion" value="up">
                        <button type="submit" class="btn btn--ghost btn--sm"><?= icon('chevron-left') ?> Mover antes</button>
                    </form>
                <?php endif; ?>
                <?php if ($index < $lastIndex) : ?>
                    <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/mover')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="direccion" value="down">
                        <button type="submit" class="btn btn--ghost btn--sm">Mover después <?= icon('chevron-right') ?></button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/gym/dias/' . $dayId . '/borrar')) ?>" class="gy-dayfoot__del"
                      data-confirm="¿Quitar «<?= e($day['name']) ?>» y sus ejercicios de la rutina?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--sm gy-btn-danger-text"><?= icon('trash') ?> Quitar <?= e($dayShort) ?></button>
                </form>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($days !== []) : ?>
        <?php $aiKind = 'routine'; $aiTargetId = $routineId; require VIEWS_PATH . '/partials/ai-analysis.php'; ?>
    <?php endif; ?>
</div>

<?php if ($recienCopiada) : ?>
    <!-- Recién copiada: ¿la empiezas a usar ya? -->
    <details class="sheet gy-sheet gy-sheet--auto" open>
        <summary class="sr-only">Rutina copiada</summary>
        <div class="sheet__panel" role="dialog" aria-labelledby="gy-copied-title">
            <div class="sheet__head">
                <div class="gy-sheet__head-text">
                    <span class="gy-sheet__kicker">Hecho</span>
                    <h2 class="sheet__title" id="gy-copied-title">Rutina copiada</h2>
                </div>
                <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>
            <div class="gy-sheet__body">
                <p class="gy-lead">Ya la tienes en Mis rutinas. ¿La empiezas a usar ya? Inicio te dirá cada día qué toca.</p>
                <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>"><?= icon('check') ?> Usarla desde hoy</a>
                <form method="post" action="<?= e(url('/gym/rutinas/' . $routineId)) ?>">
                    <?= csrf_field() ?>
                    <?= $keepRoutine(false) ?>
                    <input type="hidden" name="volver" value="/gym/rutinas">
                    <button type="submit" class="btn btn--secondary btn--block">Solo guardarla</button>
                </form>
                <a class="btn btn--ghost btn--block gy-btn-link" href="<?= e(url('/gym/rutinas/' . $routineId)) ?>">Cambiarla antes de usarla</a>
            </div>
        </div>
    </details>
<?php endif; ?>

<!-- Ordenar ejercicios: ayuda para el asa y aviso del puesto nuevo -->
<p class="sr-only" id="gy-sort-help">Arrastra para cambiar el orden, o pulsa las flechas arriba y abajo.</p>
<div class="sr-only" aria-live="polite" aria-atomic="true" data-gy-sort-live></div>
<p class="gy-sort-toast" role="alert" data-gy-sort-error hidden></p>

<script src="<?= e(asset('js/exercises.js')) ?>" defer></script>
<script src="<?= e(asset('js/filtro-ejercicios.js')) ?>" defer></script>
<script src="<?= e(asset('js/gym-patio.js')) ?>" defer></script>
<script src="<?= e(asset('js/compartir-entreno.js')) ?>" defer></script>
