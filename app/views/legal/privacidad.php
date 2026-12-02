<?php
/** Política de privacidad (pública). */
$repo = 'https://github.com/danidiaz03/fuerzalia';
?>
<article class="card legal">
    <h1 class="page-title">Privacidad</h1>
    <p class="page-lead">Qué datos guarda Fuerzalia, para qué y qué puedes hacer con ellos. Última revisión: 2 de diciembre de 2026.</p>

    <h2>Quién es el responsable</h2>
    <p>Fuerzalia es un proyecto personal publicado en <a href="https://danieldiaz.es">danieldiaz.es</a>, de código abierto (<a href="<?= e($repo) ?>">github.com/danidiaz03/fuerzalia</a>). No es una empresa y no tiene publicidad.</p>

    <h2>Qué datos se guardan</h2>
    <ul>
        <li><strong>Tu cuenta:</strong> nombre, email y la contraseña cifrada (nunca en claro). Si entras con Google, además el identificador de tu cuenta de Google.</li>
        <li><strong>Lo que apuntas:</strong> entrenos, rutinas, comidas, agua, peso, medidas y, si los usas, sueño, ayuno, ciclo menstrual, fotos de progreso y datos que importes de Apple Salud.</li>
        <li><strong>Tu clave de IA</strong>, si la pones: se guarda cifrada y nunca llega al navegador.</li>
        <li><strong>Datos técnicos:</strong> la dirección IP y el navegador en el registro de accesos y en los intentos de entrada, para la seguridad de las cuentas.</li>
    </ul>

    <h2>Para qué se usan</h2>
    <p>Solo para que la aplicación funcione para ti: enseñarte tu progreso, tus calorías y tus avisos. No se venden, no se ceden a terceros con fines comerciales y no se usan para publicidad.</p>

    <h2>Entrar con Google</h2>
    <p>Si eliges «Continuar con Google», Google nos da tu nombre, tu email y un identificador de tu cuenta. No accedemos a nada más de tu cuenta de Google (ni correos, ni contactos, ni archivos). Se usan solo para crear tu cuenta o entrar en ella.</p>

    <h2>Servicios externos</h2>
    <ul>
        <li><strong>Hostinger</strong> aloja la aplicación y la base de datos.</li>
        <li><strong>Anthropic u OpenAI</strong>, solo si usas el asistente con tu propia clave: se les envía lo necesario para cada petición (por ejemplo, la foto de un plato).</li>
        <li><strong>Open Food Facts</strong> recibe lo que buscas en el buscador de alimentos o el código de barras que escaneas.</li>
        <li>Los <strong>avisos en el móvil</strong> viajan cifrados por el servicio de notificaciones de tu navegador.</li>
    </ul>

    <h2>Cookies</h2>
    <p>Solo una cookie de sesión, imprescindible para mantenerte dentro. Tus preferencias (tema claro u oscuro) se guardan en tu propio navegador. No hay cookies de publicidad ni de analítica.</p>

    <h2>Tus derechos</h2>
    <p>Desde <strong>Perfil</strong> puedes descargar todos tus datos y borrar tu cuenta; al borrarla se elimina todo lo tuyo y no se puede deshacer. Las cuentas de «Probar sin cuenta» se borran solas al caducar. Para cualquier otra petición, abre una incidencia en <a href="<?= e($repo) ?>/issues">el repositorio</a>.</p>

    <p class="card__note"><a href="<?= e(url('/condiciones')) ?>">Condiciones de uso</a></p>
</article>
