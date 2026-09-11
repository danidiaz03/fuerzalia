<?php
/**
 * Guía paso a paso para montar dos automatizaciones con Atajos de iOS.
 *
 * Las «capturas» están dibujadas con HTML y CSS a propósito: así no hay
 * imágenes que pesen ni que se queden antiguas cuando Apple cambie el
 * color de un botón, se leen bien en modo oscuro y un lector de pantalla
 * las puede leer.
 *
 * @var string $baseUrl
 * @var int    $rateLimit
 */

$jsonEntreno = <<<'JSON'
{
  "tipo": "run",
  "fecha": "2026-09-11",
  "minutos": 32,
  "km": 5.4,
  "fc_media": 148
}
JSON;

$jsonSueno = <<<'JSON'
{
  "fecha": "2026-09-11",
  "acostado": "23:30",
  "levantado": "07:00",
  "sensacion": 4
}
JSON;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil/conexiones', 'Conexiones') ?>
        <h1 class="page-title">Atajos de iOS, paso a paso</h1>
        <p class="page-lead">
            Dos automatizaciones que hacen que el iPhone mande los datos solo: una al terminar un
            entreno y otra cada mañana con el sueño de anoche. Se tarda unos cinco minutos.
        </p>
    </div>
</div>

<div class="alert alert--info">
    <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
    <span>
        Antes de empezar, crea un token en <a href="<?= e(url('/perfil/conexiones')) ?>">Conexiones</a>
        y tenlo copiado: hace falta en el paso 3 de las dos.
    </span>
</div>

<!-- ============================================================ -->
<!-- Automatización 1                                             -->
<!-- ============================================================ -->
<section class="card">
    <h2 class="card__title"><?= icon('dumbbell') ?> 1. «Cuando termina un entreno»</h2>
    <p class="card__note mb-md">
        Se dispara sola en cuanto cierras un entreno en la app Entreno del Apple Watch o en Salud.
    </p>

    <ol class="steps">
        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Abre Atajos y crea la automatización</h3>
                <p>
                    App <strong>Atajos</strong> → pestaña <strong>Automatización</strong> →
                    botón <strong>+</strong> → <strong>Crear automatización personal</strong>.
                </p>
            </div>
            <div class="step__shot" role="img" aria-label="Pantalla de Atajos con la pestaña Automatización y el botón más arriba a la derecha">
                <div class="iphone">
                    <div class="iphone__bar"><span>9:41</span><span class="iphone__signal"></span></div>
                    <div class="iphone__nav"><span>Automatización</span><span class="iphone__plus">+</span></div>
                    <div class="iphone__body">
                        <div class="ios-row ios-row--muted">Automatización personal</div>
                        <div class="ios-row ios-row--muted">Automatización del hogar</div>
                    </div>
                    <div class="iphone__tabs"><span>Atajos</span><span class="is-on">Automatización</span></div>
                </div>
            </div>
        </li>

        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Elige el disparador</h3>
                <p>
                    Baja hasta <strong>Entreno</strong> y elige <strong>Al terminar</strong>.
                    Marca <strong>Ejecutar inmediatamente</strong> para que no te pida confirmación.
                </p>
            </div>
            <div class="step__shot" role="img" aria-label="Lista de disparadores con Entreno seleccionado y la opción Al terminar">
                <div class="iphone">
                    <div class="iphone__bar"><span>9:41</span><span class="iphone__signal"></span></div>
                    <div class="iphone__nav"><span>Nueva automatización</span></div>
                    <div class="iphone__body">
                        <div class="ios-row">Alarma</div>
                        <div class="ios-row ios-row--active">Entreno <span class="ios-check">✓</span></div>
                        <div class="ios-pill">Al empezar</div>
                        <div class="ios-pill ios-pill--on">Al terminar</div>
                        <div class="ios-row ios-row--switch">Ejecutar inmediatamente <span class="ios-switch is-on"></span></div>
                    </div>
                </div>
            </div>
        </li>

        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Añade la acción «Obtener contenido de URL»</h3>
                <p>Busca esa acción y rellénala así:</p>
                <ul class="bullets">
                    <li><strong>URL:</strong> <code><?= e($baseUrl) ?>/api/v1/salud/actividades</code></li>
                    <li><strong>Método:</strong> POST</li>
                    <li><strong>Cabeceras:</strong> <code>Authorization</code> = <code>Bearer TU_TOKEN</code></li>
                    <li><strong>Cuerpo de la solicitud:</strong> JSON (o «Archivo» pegando el texto)</li>
                </ul>
            </div>
            <div class="step__shot" role="img" aria-label="Acción Obtener contenido de URL con método POST, la cabecera Authorization y el cuerpo en JSON">
                <div class="iphone">
                    <div class="iphone__bar"><span>9:41</span><span class="iphone__signal"></span></div>
                    <div class="iphone__nav"><span>Obtener contenido de URL</span></div>
                    <div class="iphone__body">
                        <div class="ios-field"><span>URL</span><code><?= e($baseUrl) ?>/api/v1/salud/actividades</code></div>
                        <div class="ios-field"><span>Método</span><code>POST</code></div>
                        <div class="ios-field"><span>Cabeceras</span><code>Authorization: Bearer ft_…</code></div>
                        <div class="ios-field"><span>Cuerpo</span><code>JSON</code></div>
                    </div>
                </div>
            </div>
        </li>

        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Pega este JSON</h3>
                <p>
                    Cambia los valores por las variables de Atajos («Tipo de entreno», «Duración»,
                    «Distancia», «Frecuencia cardiaca media»). Si dejas los números fijos, funciona
                    igual pero anotará siempre lo mismo.
                </p>
            </div>
            <div class="step__shot">
                <div class="code-block" data-copy-card>
                    <pre id="json-entreno" data-copy-source><?= e($jsonEntreno) ?></pre>
                    <button type="button" class="btn btn--secondary btn--sm" data-copy-button data-copy-target="json-entreno">
                        <?= icon('copy') ?> Copiar
                    </button>
                </div>
            </div>
        </li>
    </ol>

    <p class="card__note">
        <?= icon('info') ?>
        <code>tipo</code> admite <code>run</code>, <code>bike</code>, <code>swim</code>,
        <code>walk</code>, <code>row</code>, <code>hiit</code> y <code>other</code>. Si no mandas
        <code>kcal</code>, se estiman por MET con tu peso. Añade <code>"id"</code> con el
        identificador del entreno y no se duplicará aunque el Atajo se dispare dos veces.
    </p>
</section>

<!-- ============================================================ -->
<!-- Automatización 2                                             -->
<!-- ============================================================ -->
<section class="card">
    <h2 class="card__title"><?= icon('moon') ?> 2. «A las 9:00, enviar el sueño de anoche»</h2>
    <p class="card__note mb-md">
        Igual que la anterior, pero el disparador es la hora del día y la URL es la del sueño.
    </p>

    <ol class="steps">
        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Disparador: hora del día</h3>
                <p>
                    <strong>Automatización personal</strong> → <strong>Hora del día</strong> →
                    <strong>9:00</strong> → <strong>Diariamente</strong>. Y otra vez
                    <strong>Ejecutar inmediatamente</strong>.
                </p>
            </div>
            <div class="step__shot" role="img" aria-label="Disparador Hora del día fijado a las 9:00 y repetición diaria">
                <div class="iphone">
                    <div class="iphone__bar"><span>9:41</span><span class="iphone__signal"></span></div>
                    <div class="iphone__nav"><span>Hora del día</span></div>
                    <div class="iphone__body">
                        <div class="ios-clock">9:00</div>
                        <div class="ios-pill ios-pill--on">Diariamente</div>
                        <div class="ios-pill">Semanalmente</div>
                        <div class="ios-row ios-row--switch">Ejecutar inmediatamente <span class="ios-switch is-on"></span></div>
                    </div>
                </div>
            </div>
        </li>

        <li class="step">
            <div class="step__text">
                <h3 class="step__title">La misma acción, otra URL</h3>
                <p>
                    <strong>Obtener contenido de URL</strong> con
                    <code><?= e($baseUrl) ?>/api/v1/salud/sueno</code>, método <strong>POST</strong>
                    y la misma cabecera <code>Authorization</code>.
                </p>
            </div>
            <div class="step__shot" role="img" aria-label="Acción Obtener contenido de URL apuntando al endpoint de sueño">
                <div class="iphone">
                    <div class="iphone__bar"><span>9:41</span><span class="iphone__signal"></span></div>
                    <div class="iphone__nav"><span>Obtener contenido de URL</span></div>
                    <div class="iphone__body">
                        <div class="ios-field"><span>URL</span><code><?= e($baseUrl) ?>/api/v1/salud/sueno</code></div>
                        <div class="ios-field"><span>Método</span><code>POST</code></div>
                        <div class="ios-field"><span>Cabeceras</span><code>Authorization: Bearer ft_…</code></div>
                        <div class="ios-field"><span>Cuerpo</span><code>JSON</code></div>
                    </div>
                </div>
            </div>
        </li>

        <li class="step">
            <div class="step__text">
                <h3 class="step__title">Pega este JSON</h3>
                <p>
                    Con <code>acostado</code> y <code>levantado</code> basta: los minutos los
                    calculamos nosotros. <code>sensacion</code> va de 1 a 5 y es opcional.
                </p>
            </div>
            <div class="step__shot">
                <div class="code-block" data-copy-card>
                    <pre id="json-sueno" data-copy-source><?= e($jsonSueno) ?></pre>
                    <button type="button" class="btn btn--secondary btn--sm" data-copy-button data-copy-target="json-sueno">
                        <?= icon('copy') ?> Copiar
                    </button>
                </div>
            </div>
        </li>
    </ol>
</section>

<!-- Health Auto Export -->
<section class="card">
    <h2 class="card__title"><?= icon('smartphone') ?> ¿Y si uso Health Auto Export?</h2>
    <p class="card__note">
        Más fácil todavía: en la app, <strong>Automations</strong> → <strong>REST API</strong>, pon
        como URL <code><?= e($baseUrl) ?>/api/v1/salud/actividades</code>, método POST y en las
        cabeceras <code>Authorization: Bearer TU_TOKEN</code>. El formato que manda esa app se
        entiende tal cual: entrenos, sueño y peso. No hay que tocar el JSON.
    </p>
    <p class="card__note">
        Elige <strong>JSON</strong> (no CSV) y, en las métricas, marca al menos
        <em>Sleep Analysis</em> y <em>Weight &amp; Body Mass</em>.
    </p>
</section>

<!-- Qué contesta -->
<section class="card">
    <h2 class="card__title"><?= icon('check-circle') ?> Cómo saber si ha funcionado</h2>
    <p class="card__note">
        La respuesta es un JSON cortito: <code>{"ok":true,"creados":1,"omitidos":0}</code>.
        «Omitidos» son los registros que ya tenías: mandar dos veces lo mismo no duplica nada.
    </p>
    <ul class="bullets">
        <li><strong>401</strong>: el token no vale o falta la cabecera <code>Authorization</code>.</li>
        <li><strong>429</strong>: has pasado de <?= e((string) $rateLimit) ?> peticiones en una hora. Espera un rato.</li>
        <li><strong>400</strong>: el cuerpo no era un JSON válido (suele ser una coma de más).</li>
    </ul>
    <p class="card__note">
        Para probar sin enredar, usa <strong>Probar conexión</strong> en
        <a href="<?= e(url('/perfil/conexiones')) ?>">Conexiones</a>.
    </p>
</section>

<script src="<?= e(asset('js/conexiones.js')) ?>" defer></script>
