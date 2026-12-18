<?php
/** Condiciones de uso (públicas). */
$repo = 'https://github.com/danidiaz03/fuerzalia';
$secciones = [
    'servicio' => 'El servicio',
    'medico'   => 'No es consejo médico',
    'cuenta'   => 'Tu cuenta',
    'datos'    => 'Tus datos',
    'cambios'  => 'Cambios y contacto',
];
?>
<article class="ac-legal">
    <div class="ac-legal__intro">
        <h1 class="ac-legal__title">Condiciones de uso</h1>
        <p class="ac-legal__date">Actualizadas el 2 de diciembre de 2026</p>
        <p class="ac-legal__lead">Las reglas para usar Fuerzalia.</p>
    </div>

    <nav class="ac-legal__toc" aria-labelledby="toc-title">
        <p class="ac-legal__toc-title" id="toc-title">En esta página</p>
        <ul>
            <?php foreach ($secciones as $ancla => $titulo) : ?>
                <li><a href="#<?= e($ancla) ?>"><?= e($titulo) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="ac-legal__body">
        <section id="servicio">
            <h2><?= e($secciones['servicio']) ?></h2>
            <p>Fuerzalia es una aplicación gratuita para apuntar tus entrenos y tu alimentación. Es un proyecto personal: se ofrece tal cual, sin garantía de que esté siempre disponible ni libre de errores.</p>
        </section>

        <section id="medico">
            <h2><?= e($secciones['medico']) ?></h2>
            <p>Las calorías, las estimaciones de fuerza, las sugerencias de peso y lo que diga el asistente con IA son orientativos. No sustituyen a un médico, a un dietista-nutricionista ni a un entrenador. Si tienes una lesión o una enfermedad, consulta antes a un profesional.</p>
        </section>

        <section id="cuenta">
            <h2><?= e($secciones['cuenta']) ?></h2>
            <ul>
                <li>Eres responsable de lo que hagas con tu cuenta y de mantener segura tu contraseña.</li>
                <li>No uses la aplicación para molestar a otras personas, subir contenido ilegal o intentar saltarte sus límites.</li>
                <li>Si usas el asistente con tu clave de Anthropic u OpenAI, el gasto va a tu cuenta de ese proveedor y se rige por sus condiciones.</li>
            </ul>
        </section>

        <section id="datos">
            <h2><?= e($secciones['datos']) ?></h2>
            <p>Lo que apuntas es tuyo. Cómo se trata está en la <a href="<?= e(url('/privacidad')) ?>">política de privacidad</a>. Puedes descargarlo o borrar tu cuenta en cualquier momento desde Perfil.</p>
        </section>

        <section id="cambios">
            <h2><?= e($secciones['cambios']) ?></h2>
            <p>Estas condiciones pueden cambiar; la fecha de arriba dice cuándo fue la última vez. Para dudas o problemas, abre una incidencia en <a href="<?= e($repo) ?>/issues">el repositorio</a>.</p>
        </section>

        <p class="ac-legal__also">Lee también la <a href="<?= e(url('/privacidad')) ?>">política de privacidad</a>.</p>
    </div>
</article>
