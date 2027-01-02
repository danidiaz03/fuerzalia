<?php
/**
 * Cabecera común. Espera las variables $pageTitle y $activeNav.
 *
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed>|null $user
 * @var array{title:string, description:string, url:string, image:string}|null $og
 */

// experiencia: apariencia elegida en Perfil > Apariencia. Se resuelve
// aquí, ANTES de imprimir <html>, para que el navegador pinte ya con el
// acento y el tamaño de letra correctos y no haya un parpadeo.
$appearance      = !empty($user)
    ? AppearanceService::forProfile(UserProfile::forUser((int) $user['id']))
    : AppearanceService::normalize(null);
$appearanceAttrs = AppearanceService::htmlAttributes($appearance);

// Rediseño «Patio»: en el móvil solo las pantallas principales (las de la
// barra inferior) llevan cabecera y barra; las demás tienen su propia
// cabecera con «volver» (patio.css, body.is-sub). El registro del
// entreno es modo foco: sin navegación tampoco en escritorio.
$layoutPath = rtrim(substr((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(rtrim(base_path_uri(), '/'))), '/');
$layoutPath = $layoutPath === '' ? '/' : $layoutPath;
$isTabRoot  = in_array($layoutPath, ['/', '/gym', '/nutricion', '/ia', '/gym/progreso'], true);
$isWorkout  = (bool) preg_match('#^/gym/entrenos/\d+$#', $layoutPath);
$bodyClass  = $isWorkout ? 'is-focus' : ($isTabRoot ? 'is-tab' : 'is-sub');
?>
<!DOCTYPE html>
<html lang="es"<?= $appearanceAttrs ?><?= !empty($user) ? ' data-appearance="perfil"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="color-scheme" content="light dark">
    <!-- experiencia: con un acento distinto del de serie, la barra del
         navegador lo sigue. Va la primera porque gana la primera que
         casa; sin personalizar, mandan las dos de siempre. -->
<?php if ($appearance['accent'] !== AppearanceService::DEFAULT_ACCENT) : ?>
    <meta name="theme-color" content="<?= e(AppearanceService::themeColor($appearance)) ?>">
<?php endif; ?>
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#111214" media="(prefers-color-scheme: dark)">
<?php if (!empty($og)) : ?>
    <!-- Página que se comparte: lo que enseña WhatsApp y compañía. -->
    <meta name="description" content="<?= e($og['description']) ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Fuerzalia">
    <meta property="og:title" content="<?= e($og['title']) ?>">
    <meta property="og:description" content="<?= e($og['description']) ?>">
    <meta property="og:url" content="<?= e($og['url']) ?>">
    <meta property="og:image" content="<?= e($og['image']) ?>">
<?php else : ?>
    <meta name="description" content="Fuerzalia: seguimiento de entrenamiento y nutrición.">
<?php endif; ?>

    <!-- Instalable en el móvil como una app (pantalla de inicio, sin barra del navegador). -->
    <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Fuerzalia">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">

    <!-- Datos que necesita app.js. Van en <meta> y no en un <script> inline
         para poder mantener una Content-Security-Policy estricta. -->
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="user-id" content="<?= e(empty($user) ? '' : (string) $user['id']) ?>">
    <meta name="base-url" content="<?= e(base_path_uri()) ?>">

    <!-- Clave pública VAPID de los avisos en el móvil. Es pública por
         diseño: el navegador la necesita para crear la suscripción. Si
         está vacía, push.js no ofrece activar nada. -->
    <meta name="push-public-key" content="<?= e(PushService::publicKey()) ?>">

    <title><?= e($pageTitle ?? 'Fuerzalia') ?> · Fuerzalia</title>

    <!-- theme.js va SIN defer y antes del CSS: aplica el tema guardado
         antes del primer pintado, para que no haya destello. -->
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <!-- Rediseño «Patio» (dic. 2026): sistema y pantallas. Pisa a main.css. -->
    <link rel="preload" href="<?= e(asset('fonts/figtree-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(asset('fonts/bricolage-grotesque-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
<?php foreach (glob(BASE_PATH . '/public/assets/css/patio-*.css') ?: [] as $patioCss) : ?>
    <link rel="stylesheet" href="<?= e(asset('css/' . basename($patioCss))) ?>">
<?php endforeach; ?>

    <!-- app.js va aquí con defer para que se ejecute ANTES que los scripts
         de cada página, que dependen de window.Fuerzalia. -->
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>

    <!-- offline.js sustituye a window.Fuerzalia.apiFetch por una versión
         que encola lo que no se pueda enviar. Va JUSTO DESPUÉS de app.js
         y ANTES de los scripts de página (workout.js y compañía), para
         que todos hablen ya con la versión con cola. -->
    <script src="<?= e(asset('js/offline.js')) ?>" defer></script>
    <script src="<?= e(asset('js/push.js')) ?>" defer></script>

    <!-- experiencia: buscador global (lupa de la cabecera y atajo Ctrl+K).
         Solo con sesión iniciada: es lo único que puede buscar. -->
<?php if (!empty($user)) : ?>
    <script src="<?= e(asset('js/buscador.js')) ?>" defer></script>
<?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<?php
// Bienvenida: modo concentrado. Solo el logo arriba, sin barra de
// navegación ni buscador, para que nadie se salga a medias del alta (y
// se quede sin calorías calculadas). «Lo hago después» sigue en cada paso.
$focusMode = ($activeNav ?? '') === 'onboarding';

?>
<?php if (!empty($user) && !$focusMode && !$isWorkout) : ?>
    <?php require VIEWS_PATH . '/layouts/nav.php'; ?>
<?php elseif ($isWorkout) : ?>
    <?php /* Modo foco: la cabecera la pone la propia pantalla del entreno. */ ?>
<?php else : ?>
    <header class="topbar topbar--guest">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand__mark"><?= icon('dumbbell') ?></span>
            <span class="brand__text">Fuerzalia</span>
        </a>
    </header>
<?php endif; ?>

<main id="contenido" class="container">
    <?php require VIEWS_PATH . '/partials/flash.php'; ?>
    <?php require VIEWS_PATH . '/partials/invitado-aviso.php'; ?>
    <?php require VIEWS_PATH . '/partials/demo-aviso.php'; ?>
