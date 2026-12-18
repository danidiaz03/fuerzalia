<?php
/**
 * Pestañas de /admin (rediseño «Patio»): Resumen, Usuarios y Auditoría.
 * Las copias de seguridad están en el Resumen.
 *
 * @var string $tab resumen | usuarios | auditoria
 */

$pestanas = [
    'resumen'   => ['/admin', 'Resumen'],
    'usuarios'  => ['/admin/usuarios', 'Usuarios'],
    'auditoria' => ['/admin/auditoria', 'Auditoría'],
];
?>
<nav class="soc-tabs" aria-label="Secciones de administración">
    <?php foreach ($pestanas as $clave => [$ruta, $texto]) : ?>
        <a href="<?= e(url($ruta)) ?>"<?= $tab === $clave ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
    <?php endforeach; ?>
</nav>
