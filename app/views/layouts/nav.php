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
?>
<header class="topbar">
    <a class="brand" href="<?= e(url('/')) ?>">
        <span class="brand__mark"><?= icon('dumbbell') ?></span>
        <span class="brand__text">Fit<span class="brand__accent">Track</span></span>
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

        <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--sm" title="Cerrar sesión">
                <?= icon('logout') ?><span class="topbar__logout-label">Salir</span>
            </button>
        </form>
    </div>
</header>

<nav class="mainnav<?= count($items) > 6 ? ' mainnav--dense' : '' ?>" aria-label="Navegación principal">
    <?php foreach ($items as $item) : ?>
        <?php $isActive = ($activeNav ?? '') === $item['key']; ?>
        <?php
        $badge = ($item['key'] === 'friends') ? $pendingFriends : 0;

        if ($item['key'] === $chatNavKey && $chatUnread > 0) {
            $badge = $chatUnread;
        }
        ?>
        <a class="mainnav__link<?= $isActive ? ' is-active' : '' ?>"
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
                <span class="sr-only"><?= e(plural($badge, 'solicitud pendiente', 'solicitudes pendientes')) ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php require VIEWS_PATH . '/partials/buscador.php'; ?>
