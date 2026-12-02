<?php
/** Condiciones de uso (públicas). */
$repo = 'https://github.com/danidiaz03/fuerzalia';
?>
<article class="card legal">
    <h1 class="page-title">Condiciones de uso</h1>
    <p class="page-lead">Las reglas para usar Fuerzalia. Última revisión: 2 de diciembre de 2026.</p>

    <h2>El servicio</h2>
    <p>Fuerzalia es una aplicación gratuita para apuntar tus entrenos y tu alimentación. Es un proyecto personal: se ofrece tal cual, sin garantía de que esté siempre disponible ni libre de errores.</p>

    <h2>No es consejo médico</h2>
    <p>Las calorías, las estimaciones de fuerza, las sugerencias de peso y lo que diga el asistente con IA son orientativos. No sustituyen a un médico, a un dietista-nutricionista ni a un entrenador. Si tienes una lesión o una enfermedad, consulta antes a un profesional.</p>

    <h2>Tu cuenta</h2>
    <ul>
        <li>Eres responsable de lo que hagas con tu cuenta y de mantener segura tu contraseña.</li>
        <li>No uses la aplicación para molestar a otras personas, subir contenido ilegal o intentar saltarte sus límites.</li>
        <li>Si usas el asistente con tu clave de Anthropic u OpenAI, el gasto va a tu cuenta de ese proveedor y se rige por sus condiciones.</li>
    </ul>

    <h2>Tus datos</h2>
    <p>Lo que apuntas es tuyo. Cómo se trata está en la <a href="<?= e(url('/privacidad')) ?>">política de privacidad</a>. Puedes descargarlo o borrar tu cuenta en cualquier momento desde Perfil.</p>

    <h2>Cambios</h2>
    <p>Estas condiciones pueden cambiar; la fecha de arriba dice cuándo fue la última vez. Para dudas o problemas, abre una incidencia en <a href="<?= e($repo) ?>/issues">el repositorio</a>.</p>
</article>
