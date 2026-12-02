<?php
/**
 * Fuerzalia - Configuración de ejemplo.
 *
 * Copia este archivo como "config.php" en la misma carpeta y rellena tus datos.
 * NUNCA subas config.php a un repositorio público: contiene credenciales.
 */

return [

    // ------------------------------------------------------------------
    // Aplicación
    // ------------------------------------------------------------------
    'app' => [
        'name'     => 'Fuerzalia',
        // URL base pública, SIN barra final. Ej: https://fuerzalia.midominio.com
        'url'      => 'https://tudominio.com',
        // 'production' oculta los errores al usuario; 'development' los muestra.
        'env'      => 'production',
        'timezone' => 'Europe/Madrid',
        'locale'   => 'es_ES',
    ],

    // ------------------------------------------------------------------
    // Base de datos (hPanel > Bases de datos MySQL)
    // ------------------------------------------------------------------
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'u123456789_fuerzalia',
        'user'    => 'u123456789_fuerzalia',
        'pass'    => 'TU_PASSWORD_AQUI',
        'charset' => 'utf8mb4',
    ],

    // ------------------------------------------------------------------
    // Sesión y seguridad
    // ------------------------------------------------------------------
    'session' => [
        'name'     => 'fuerzalia_session',
        // Duración de la sesión en segundos (por defecto 30 días).
        'lifetime' => 60 * 60 * 24 * 30,
        // true si el sitio se sirve por HTTPS (recomendado y gratis en Hostinger).
        'secure'   => true,
    ],

    'security' => [
        // Intentos de login fallidos permitidos antes de bloquear temporalmente.
        'max_login_attempts' => 5,
        // Minutos de bloqueo tras superar los intentos.
        'lockout_minutes'    => 15,
        // Validez del enlace de recuperación de contraseña, en minutos.
        'reset_token_ttl'    => 60,
        // Enlaces de recuperación que se pueden pedir por cuenta y hora
        // (por IP se permite el triple). Evita el bombardeo de buzones.
        'reset_max_per_hour' => 3,

        // Token de las tareas programadas que se lanzan por URL desde el
        // cron de hPanel (/cron.php y /cron-avisos.php). Pon una cadena
        // larga y aleatoria; mientras esté vacía esas URL responden 404.
        //     php -r "echo bin2hex(random_bytes(24));"
        // Con SSH no hace falta: los scripts de database/cron/ se ejecutan
        // directamente con php y no pasan por esta comprobación.
        'cron_token'         => '',

        // Solo si vas a ejecutar database/diagnostico.php desde el navegador
        // (porque no tienes SSH). Pon aquí una cadena larga y aleatoria y
        // llama a /diagnostico.php?token=esa-cadena. Déjalo vacío si no lo usas.
        'diagnostic_token'   => '',

        // Clave con la que se cifran las claves de API que cada usuario
        // guarda en su perfil. Genera una y NO la cambies después (si la
        // cambias, nadie podrá usar su clave hasta que la vuelva a pegar):
        //     php -r "echo bin2hex(random_bytes(32));"
        // Si la dejas vacía se deriva de las credenciales de la base de datos:
        // funciona, pero cambiar la contraseña de la BD invalidaría las claves.
        'encryption_key'     => '',
    ],

    // ------------------------------------------------------------------
    // Correo saliente
    // ------------------------------------------------------------------
    'mail' => [
        // 'mail'  -> función mail() de PHP (simple, pero suele caer en spam)
        // 'smtp'  -> SMTP autenticado (recomendado; usa el buzón de tu dominio)
        // 'log'   -> no envía nada, escribe el correo en /logs (útil para probar)
        'driver'      => 'mail',

        'from_email'  => 'no-reply@tudominio.com',
        'from_name'   => 'Fuerzalia',

        // Solo se usan si driver = 'smtp'. Datos en hPanel > Correos > Cuentas.
        'smtp' => [
            'host'       => 'smtp.hostinger.com',
            'port'       => 465,
            // 'ssl' para el puerto 465, 'tls' para el 587.
            'encryption' => 'ssl',
            'username'   => 'no-reply@tudominio.com',
            'password'   => '',
            'timeout'    => 15,
        ],
    ],

    // ------------------------------------------------------------------
    // Entrar con Google (opcional)
    // ------------------------------------------------------------------
    // Con los dos campos rellenos aparece «Continuar con Google» en entrar
    // y registro. Se sacan de Google Cloud Console › APIs y servicios ›
    // Credenciales › ID de cliente de OAuth (aplicación web). En «URI de
    // redirección autorizados» va <app.url>/auth/google/callback, igual
    // letra a letra. Vacíos, el botón no sale y nada cambia.
    'google' => [
        'client_id'     => '',
        'client_secret' => '',
        // Solo si la URL de vuelta no es <app.url>/auth/google/callback.
        'redirect_uri'  => '',
    ],

    // ------------------------------------------------------------------
    // Inteligencia artificial
    // ------------------------------------------------------------------
    // Cada usuario pone SU clave de API en su perfil y elige proveedor
    // (Anthropic u OpenAI) y modelo; el gasto va a su cuenta. Lo de aquí
    // es opcional: una clave compartida del servidor para quien no tenga
    // la suya. Déjala vacía si cada cual debe usar la propia.
    'ai' => [
        'api_key'     => '',
        // Proveedor y modelo de la clave compartida: 'anthropic' u 'openai'.
        'provider'    => 'anthropic',
        'model'       => 'claude-sonnet-5',

        // Puntos de entrada de cada API. No hace falta tocarlos.
        'api_url'        => 'https://api.anthropic.com/v1/messages',
        'api_version'    => '2023-06-01',
        'openai_api_url' => 'https://api.openai.com/v1/chat/completions',

        // Un plan de 7 días necesita bastante espacio de respuesta.
        'max_tokens'  => 6000,
        'timeout'     => 90,

        // Límites diarios por usuario, para que la factura no se dispare.
        // Se cuentan en la tabla ai_usage_daily y no se pueden reiniciar
        // borrando conversaciones.
        'daily_chat_limit' => 20,
        'daily_plan_limit' => 3,
        'daily_alt_limit'  => 10,
        // Fotos de comida analizadas al día. Cada una envía la imagen a la
        // API, así que cuesta bastante más que un mensaje de chat.
        'daily_photo_limit' => 10,
        // Comidas descritas en texto, etiquetas nutricionales, rutinas generadas y coach semanal.
        'daily_text_limit'    => 20,
        'daily_label_limit'   => 10,
        'daily_routine_limit' => 3,
        'daily_coach_limit'   => 2,
        // Ideas de recetas con los ingredientes que tienes en casa.
        'daily_recipes_limit' => 5,
    ],

    // ------------------------------------------------------------------
    // API de alimentos (Open Food Facts)
    // ------------------------------------------------------------------
    'food_api' => [
        'search_url'  => 'https://world.openfoodfacts.org/cgi/search.pl',
        'product_url' => 'https://world.openfoodfacts.org/api/v2/product/',
        // Open Food Facts pide identificarse con un User-Agent propio.
        'user_agent'  => 'Fuerzalia/1.0 (contacto@tudominio.com)',
        'timeout'     => 10,
        // Tiempo máximo para la llamada de la BÚSQUEDA de texto (no la de
        // código de barras, que es una acción explícita y puede esperar
        // más). Los resultados locales ya se han mostrado antes de llamar
        // a OFF, así que unos segundos bastan.
        'search_timeout' => 3,
        'max_results' => 20,
        // Días tras los cuales se refresca un alimento cacheado desde OFF.
        'cache_days'  => 30,
    ],

    // ------------------------------------------------------------------
    // Avisos en el móvil (Web Push)
    // ------------------------------------------------------------------
    // Genera el par de claves UNA vez con:
    //     php database/generar-vapid.php
    // y pega aquí lo que imprima. Si cambias las claves más adelante,
    // todas las suscripciones existentes dejan de valer y cada usuario
    // tendrá que volver a pulsar «Activar avisos» en su perfil.
    //
    // Con estas tres claves vacías la aplicación funciona igual: la
    // sección de avisos del perfil aparece desactivada y el cron no
    // envía nada.
    'push' => [
        // Punto P-256 sin comprimir (65 bytes) en base64url. Es la única
        // que ve el navegador: viaja en un <meta> de todas las páginas.
        'public_key'  => '',
        // Clave privada en PEM. Firma cada envío y NO sale del servidor.
        'private_key' => '',
        // Contacto para el servicio de notificaciones si tus envíos dan
        // problemas. Tiene que ser un mailto: real.
        'subject'     => 'mailto:tu-correo@tudominio.com',
        // Segundos de espera por cada envío. Son muchos POST seguidos en
        // el cron, así que conviene que no sea alto.
        'timeout'     => 15,
    ],

    // ------------------------------------------------------------------
    // Importar datos de otras aplicaciones (/perfil/importar)
    // ------------------------------------------------------------------
    'import' => [
        // Tamaño máximo del archivo que se puede subir, en megas. El
        // export de Apple Salud de varios años ronda los 100-300 MB sin
        // comprimir y unos 20-40 MB en ZIP, así que lo normal es subir el
        // ZIP. Ojo: este límite NO puede saltarse el de PHP; si quieres
        // subir más, sube también upload_max_filesize y post_max_size en
        // hPanel > PHP > Configuración de PHP.
        'max_mb' => 60,
    ],

    // ------------------------------------------------------------------
    // Probar sin cuenta (botón en /login)
    // ------------------------------------------------------------------
    'guest' => [
        // false = no se ofrece el botón y /probar manda a /registro.
        'enabled' => true,
        // Horas que vive una cuenta de invitado antes de que el cron de
        // trabajos la borre (entre 1 y 168).
        'hours'   => 24,
    ],

    // ------------------------------------------------------------------
    // Registro de errores
    // ------------------------------------------------------------------
    'log' => [
        'enabled' => true,
        // 'debug' | 'info' | 'warning' | 'error'
        'level'   => 'warning',
    ],
];
