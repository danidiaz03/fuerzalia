<?php
/** Política de privacidad (pública). */
$repo = 'https://github.com/danidiaz03/fuerzalia';
$secciones = [
    'responsable' => 'Quién es el responsable',
    'datos'       => 'Qué datos se guardan',
    'uso'         => 'Para qué se usan',
    'google'      => 'Entrar con Google',
    'externos'    => 'Servicios externos',
    'cookies'     => 'Cookies',
    'derechos'    => 'Tus derechos',
];
?>
<article class="ac-legal">
    <div class="ac-legal__intro">
        <h1 class="ac-legal__title">Privacidad</h1>
        <p class="ac-legal__date">Actualizada el 2 de diciembre de 2026</p>
        <p class="ac-legal__lead">Qué datos guarda Fuerzalia, para qué y qué puedes hacer con ellos.</p>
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
        <section id="responsable">
            <h2><?= e($secciones['responsable']) ?></h2>
            <p>Fuerzalia es un proyecto personal publicado en <a href="https://danieldiaz.es">danieldiaz.es</a>, de código abierto (<a href="<?= e($repo) ?>">github.com/danidiaz03/fuerzalia</a>). No es una empresa y no tiene publicidad.</p>
        </section>

        <section id="datos">
            <h2><?= e($secciones['datos']) ?></h2>
            <ul>
                <li><strong>Tu cuenta:</strong> nombre, email y la contraseña cifrada (nunca en claro). Si entras con Google, además el identificador de tu cuenta de Google.</li>
                <li><strong>Lo que apuntas:</strong> entrenos, rutinas, comidas, agua, peso, medidas y, si los usas, sueño, ayuno, ciclo menstrual, fotos de progreso y datos que importes de Apple Salud.</li>
                <li><strong>Tu clave de IA</strong>, si la pones: se guarda cifrada y nunca llega al navegador.</li>
                <li><strong>Datos técnicos:</strong> la dirección IP y el navegador en el registro de accesos y en los intentos de entrada, para la seguridad de las cuentas.</li>
            </ul>
        </section>

        <section id="uso">
            <h2><?= e($secciones['uso']) ?></h2>
            <p>Solo para que la aplicación funcione para ti: enseñarte tu progreso, tus calorías y tus avisos. No se venden, no se ceden a terceros con fines comerciales y no se usan para publicidad.</p>
            <p>Si compartes un entreno con un QR o un enlace, quien lo abra ve los ejercicios con sus series, repeticiones y descansos, y tu nombre de pila si lo dejas puesto. Nunca tus kilos ni tus notas. El enlace caduca a los 30 días y puedes quitarlo antes.</p>
        </section>

        <section id="google">
            <h2><?= e($secciones['google']) ?></h2>
            <p>Si eliges «Continuar con Google», Google nos da tu nombre, tu email y un identificador de tu cuenta. No accedemos a nada más de tu cuenta de Google (ni correos, ni contactos, ni archivos). Se usan solo para crear tu cuenta o entrar en ella.</p>
        </section>

        <section id="externos">
            <h2><?= e($secciones['externos']) ?></h2>
            <ul>
                <li><strong>Hostinger</strong> aloja la aplicación y la base de datos.</li>
                <li><strong>Anthropic u OpenAI</strong>, solo si usas el asistente con tu propia clave: se les envía lo necesario para cada petición (por ejemplo, la foto de un plato). El chat puede consultar tu nombre, tu perfil con alergias e intolerancias, rutinas, entrenos y sus notas, récords, comidas, peso, medidas y objetivos para contestarte. No se le pasan el sueño, el ciclo menstrual ni las fotos de progreso.</li>
                <li><strong>Open Food Facts</strong> recibe lo que buscas en el buscador de alimentos o el código de barras que escaneas.</li>
                <li>Los <strong>avisos en el móvil</strong> viajan cifrados por el servicio de notificaciones de tu navegador.</li>
            </ul>
        </section>

        <section id="cookies">
            <h2><?= e($secciones['cookies']) ?></h2>
            <p>Solo una cookie de sesión, imprescindible para mantenerte dentro. Tus preferencias (tema claro u oscuro) se guardan en tu propio navegador. No hay cookies de publicidad ni de analítica.</p>
        </section>

        <section id="derechos">
            <h2><?= e($secciones['derechos']) ?></h2>
            <p>Desde <strong>Perfil</strong> puedes descargar todos tus datos y borrar tu cuenta; al borrarla se elimina todo lo tuyo y no se puede deshacer. Las cuentas de «Probar sin cuenta» se borran solas al caducar. Para cualquier otra petición, abre una incidencia en <a href="<?= e($repo) ?>/issues">el repositorio</a>.</p>
        </section>

        <p class="ac-legal__also">Lee también las <a href="<?= e(url('/condiciones')) ?>">condiciones de uso</a>.</p>
    </div>
</article>
