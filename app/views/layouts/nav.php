<?php
/**
 * Barra superior y navegación para usuarios autenticados.
 * En móvil la navegación es una barra inferior fija; en escritorio,
 * una fila horizontal bajo la barra superior.
 *
 * @var string $activeNav
 * @var array<string, mixed> $user
 */

$items = [
    ['key' => 'dashboard', 'url' => '/',          'label' => 'Inicio',    'icon' => 'home'],
    ['key' => 'gym',       'url' => '/gym',       'label' => 'Gym',       'icon' => 'dumbbell'],
    ['key' => 'nutrition', 'url' => '/nutricion', 'label' => 'Nutrición', 'icon' => 'salad'],
    ['key' => 'ai',        'url' => '/ia',        'label' => 'IA',        'icon' => 'sparkles'],
    ['key' => 'friends',   'url' => '/amigos',    'label' => 'Amigos',    'icon' => 'friends'],
    ['key' => 'profile',   'url' => '/perfil',    'label' => 'Perfil',    'icon' => 'user'],
];

// entrenador-y-admin: apartados que solo ven quienes los necesitan.
// Se insertan antes de Perfil para que este siga siendo el último.
$rol = (string) ($user['role'] ?? 'user');

if (in_array($rol, ['coach', 'admin'], true)) {
    array_splice($items, -1, 0, [
        ['key' => 'coach', 'url' => '/entrenador', 'label' => 'Clientes', 'icon' => 'friends'],
    ]);
}

if ($rol === 'admin') {
    array_splice($items, -1, 0, [
        ['key' => 'admin', 'url' => '/admin', 'label' => 'Admin', 'icon' => 'shield'],
    ]);
}

// entrenador-y-grupos: los grupos privados, justo antes de Perfil.
array_splice($items, -1, 0, [
    ['key' => 'groups', 'url' => '/grupos', 'label' => 'Grupos', 'icon' => 'trophy'],
]);

// Solicitudes de amistad sin contestar, para el aviso del menú.
$pendingFriends = Friendship::pendingCount((int) $user['id']);

// entrenador-y-grupos: mensajes del chat sin leer. El aviso va en
// «Clientes» si eres entrenador y, si no, en «Inicio», que es desde
// donde se llega a tu entrenador.
$chatUnread   = CoachMessage::unreadCountFor((int) $user['id']);
$chatNavKey   = in_array($rol, ['coach', 'admin'], true) ? 'coach' : 'dashboard';

$initial = mb_strtoupper(mb_substr(trim((string) $user['name']), 0, 1));

// Revisión de diseño: en el móvil solo caben cinco apartados. Los cuatro
// del día a día van fijos; el resto (Amigos, Grupos, Clientes, Admin,
// Perfil) y los accesos secundarios se abren desde «Más». En escritorio
// se ven todos en la fila, como siempre.
$primaryKeys   = ['dashboard', 'gym', 'nutrition', 'ai'];
$secondaryNav  = array_values(array_filter($items, static fn (array $i): bool => !in_array($i['key'], $primaryKeys, true)));
$moreIsActive  = in_array($activeNav ?? '', array_column($secondaryNav, 'key'), true);
// La hoja «Más» en grupos con título: antes eran once iconos sueltos y
// no había forma de saber dónde buscar cada cosa.
$moreGroups = [
    'Con gente' => [
        ['key' => 'friends', 'url' => '/amigos',    'label' => 'Amigos',    'icon' => 'friends'],
        ['key' => 'groups',  'url' => '/grupos',    'label' => 'Grupos',    'icon' => 'trophy'],
        ['key' => '',        'url' => '/retos',     'label' => 'Retos',     'icon' => 'flame'],
        ['key' => '',        'url' => '/compartir', 'label' => 'Compartir', 'icon' => 'share'],
    ],
    'Tu progreso' => [
        ['key' => '', 'url' => '/metas',    'label' => 'Metas',    'icon' => 'target'],
        ['key' => '', 'url' => '/logros',   'label' => 'Logros',   'icon' => 'check-circle'],
        ['key' => '', 'url' => '/cuerpo',   'label' => 'Cuerpo',   'icon' => 'user'],
        ['key' => '', 'url' => '/informes', 'label' => 'Informes', 'icon' => 'file-text'],
    ],
    'Salud' => [
        ['key' => '', 'url' => '/gym/cardio',    'label' => 'Cardio',    'icon' => 'bolt'],
        ['key' => '', 'url' => '/salud/sueno',   'label' => 'Sueño',     'icon' => 'moon'],
        ['key' => '', 'url' => '/gym/movilidad', 'label' => 'Movilidad', 'icon' => 'timer'],
    ],
];

// Entrenador y administración, solo para quien los tiene.
$gestion = array_values(array_filter($secondaryNav, static fn (array $i): bool => in_array($i['key'], ['coach', 'admin'], true)));
if ($gestion !== []) {
    $moreGroups = ['Gestión' => $gestion] + $moreGroups;
}
?>
<header class="topbar">
    <a class="brand" href="<?= e(url('/')) ?>">
        <span class="brand__mark"><?= icon('dumbbell') ?></span>
        <span class="brand__text">Fuerza<span class="brand__accent">lia</span></span>
    </a>

    <div class="topbar__actions">
        <!-- experiencia: buscador global. Sin JavaScript es un enlace al
             buscador de alimentos, que es la búsqueda más usada. -->
        <a class="icon-btn" href="<?= e(url('/nutricion/alimentos')) ?>"
           data-search-open title="Buscar (Ctrl+K)" aria-label="Buscar en Fuerzalia">
            <?= icon('search') ?>
        </a>

        <button type="button" class="icon-btn" data-theme-toggle
                aria-label="Cambiar entre tema claro y oscuro" title="Tema claro / oscuro">
            <span class="theme-toggle__moon"><?= icon('moon') ?></span>
            <span class="theme-toggle__sun"><?= icon('sun') ?></span>
        </button>

        <a class="avatar" href="<?= e(url('/perfil')) ?>" title="<?= e($user['name']) ?> · Perfil"
           aria-label="Perfil de <?= e($user['name']) ?>"><?= e($initial !== '' ? $initial : '?') ?></a>

        <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form topbar__logout">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm" title="Cerrar sesión">
                <?= icon('logout') ?><span class="topbar__logout-label">Salir</span>
            </button>
        </form>
    </div>
</header>

<!-- data-app-badge: lo pendiente (solicitudes de amistad + mensajes sin
     leer). app.js lo pone como número en el icono de la app instalada. -->
<nav class="mainnav" aria-label="Navegación principal" data-app-badge="<?= e((string) ($pendingFriends + $chatUnread)) ?>"
     data-friends-pending="<?= e((string) $pendingFriends) ?>">
    <?php foreach ($items as $item) : ?>
        <?php $isActive = ($activeNav ?? '') === $item['key']; ?>
        <?php
        $badge = ($item['key'] === 'friends') ? $pendingFriends : 0;

        if ($item['key'] === $chatNavKey && $chatUnread > 0) {
            $badge = $chatUnread;
        }
        ?>
        <a class="mainnav__link<?= $isActive ? ' is-active' : '' ?><?= in_array($item['key'], $primaryKeys, true) ? '' : ' mainnav__link--secondary' ?>"
           href="<?= e(url($item['url'])) ?>"
           <?= $isActive ? 'aria-current="page"' : '' ?>>
            <span class="mainnav__icon">
                <?= icon($item['icon']) ?>
                <?php if ($badge > 0) : ?>
                    <span class="mainnav__badge"
                          <?= $item['key'] === $chatNavKey ? 'data-chat-badge' : '' ?>><?= e((string) min($badge, 9)) ?><?= $badge > 9 ? '+' : '' ?></span>
                <?php endif; ?>
            </span>
            <span class="mainnav__label"><?= e($item['label']) ?></span>
            <?php if ($badge > 0) : ?>
                <span class="sr-only">, <?= e($item['key'] === $chatNavKey && $chatUnread > 0
                    ? plural($badge, 'mensaje sin leer', 'mensajes sin leer')
                    : plural($badge, 'solicitud pendiente', 'solicitudes pendientes')) ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>

    <?php $moreBadge = $pendingFriends + ($chatNavKey !== 'dashboard' ? $chatUnread : 0); ?>
    <button type="button" class="mainnav__link mainnav__more<?= $moreIsActive ? ' is-active' : '' ?>"
            data-more-open aria-expanded="false" aria-controls="more-sheet">
        <span class="mainnav__icon">
            <?= icon('menu') ?>
            <?php if ($moreBadge > 0) : ?>
                <span class="mainnav__badge"><?= e((string) min($moreBadge, 9)) ?><?= $moreBadge > 9 ? '+' : '' ?></span>
            <?php endif; ?>
        </span>
        <span class="mainnav__label">Más</span>
    </button>
</nav>

<!-- Hoja «Más» del móvil: el resto de apartados y accesos directos -->
<div class="more-sheet" id="more-sheet" data-more-sheet hidden>
    <div class="more-sheet__backdrop" data-more-close></div>
    <div class="more-sheet__panel" role="dialog" aria-modal="true" aria-label="Más apartados">
        <div class="more-sheet__handle" aria-hidden="true"></div>
        <div class="more-sheet__head">
            <a class="more-sheet__user" href="<?= e(url('/perfil')) ?>">
                <span class="avatar"><?= e($initial !== '' ? $initial : '?') ?></span>
                <span>
                    <strong><?= e($user['name']) ?></strong>
                    <small>Ver mi perfil</small>
                </span>
            </a>
            <button type="button" class="icon-btn" data-more-close aria-label="Cerrar"><?= icon('x') ?></button>
        </div>
        <?php foreach ($moreGroups as $groupTitle => $groupItems) : ?>
            <p class="more-sheet__group"><?= e($groupTitle) ?></p>
            <div class="more-sheet__grid">
                <?php foreach ($groupItems as $item) : ?>
                    <?php $b = $item['key'] === 'friends' ? $pendingFriends : ($item['key'] !== '' && $item['key'] === $chatNavKey ? $chatUnread : 0); ?>
                    <a class="more-sheet__item<?= $item['key'] !== '' && ($activeNav ?? '') === $item['key'] ? ' is-active' : '' ?>" href="<?= e(url($item['url'])) ?>">
                        <span class="more-sheet__icon"><?= icon($item['icon']) ?><?php if ($b > 0) : ?><span class="mainnav__badge"><?= e((string) min($b, 9)) ?></span><?php endif; ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('/logout')) ?>" class="more-sheet__foot">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm"><?= icon('logout') ?> Cerrar sesión</button>
        </form>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/buscador.php'; ?>
