<?php
/**
 * Registro de auditoría: quién hizo qué. Filtros por usuario, acción y
 * fecha. Nunca se ve el contenido de nada (comidas, entrenos, peso): solo
 * el hecho de que algo pasó, cuándo y desde qué IP.
 *
 * @var array{rows:array<int, array<string, mixed>>, total:int, pages:int, page:int} $listado
 * @var array{usuario:string, accion:string, desde:string, hasta:string} $filtros
 * @var array<string, string> $acciones
 */

$pagina = (int) $listado['page'];

$parametrosBase = array_filter([
    'usuario' => $filtros['usuario'],
    'accion'  => $filtros['accion'],
    'desde'   => $filtros['desde'],
    'hasta'   => $filtros['hasta'],
], static fn (string $v): bool => $v !== '');
?>
<div class="soc soc--wide soc-admin">
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/admin', 'Administración') ?>
        <h1 class="page-title">Auditoría</h1>
        <p class="page-lead">
            <?= e(plural((int) $listado['total'], 'evento', 'eventos')) ?> registrados.
            Inicios de sesión, cambios de contraseña y de rol, exportaciones, claves de IA
            y todo lo relacionado con el modo entrenador.
        </p>
    </div>
</div>

<?php $tab = 'auditoria'; require VIEWS_PATH . '/admin/_tabs.php'; ?>

<section class="card">
    <form method="get" action="<?= e(url('/admin/auditoria')) ?>" class="admin-search">
        <div class="field">
            <label for="usuario">Usuario</label>
            <input type="search" id="usuario" name="usuario" maxlength="100" value="<?= e($filtros['usuario']) ?>"
                   placeholder="nombre, email o ID">
        </div>

        <div class="field">
            <label for="accion">Acción</label>
            <select id="accion" name="accion">
                <option value="">Todas</option>
                <?php foreach ($acciones as $clave => $etiqueta) : ?>
                    <option value="<?= e($clave) ?>" <?= $filtros['accion'] === $clave ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="<?= e($filtros['desde']) ?>">
        </div>

        <div class="field">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="<?= e($filtros['hasta']) ?>">
        </div>

        <button type="submit" class="btn btn--secondary"><?= icon('search') ?> Filtrar</button>
        <?php if ($parametrosBase !== []) : ?>
            <a class="btn btn--ghost" href="<?= e(url('/admin/auditoria')) ?>">Quitar filtros</a>
        <?php endif; ?>
    </form>
</section>

<section class="card">
    <?php if ($listado['rows'] === []) : ?>
        <p class="empty-state">No hay ningún evento que encaje con esos filtros.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($listado['rows'] as $fila) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <span class="list__title">
                            <?= e(Audit::actionLabel((string) $fila['action'])) ?>
                            <?php if (!empty($fila['user_name'])) : ?>
                                <span class="tag tag--muted"><?= e((string) $fila['user_name']) ?></span>
                            <?php elseif ($fila['user_id'] !== null) : ?>
                                <span class="tag tag--muted">usuario #<?= e((string) $fila['user_id']) ?> (borrado)</span>
                            <?php endif; ?>
                        </span>
                        <p class="list__meta">
                            <?= e((string) $fila['created_at']) ?>
                            <?php if (!empty($fila['actor_name']) && (int) ($fila['actor_id'] ?? 0) !== (int) ($fila['user_id'] ?? 0)) : ?>
                                · hecho por <?= e((string) $fila['actor_name']) ?>
                            <?php elseif (empty($fila['actor_id'])) : ?>
                                · sistema / cron
                            <?php endif; ?>
                            <?php if (!empty($fila['ip'])) : ?>
                                · <?= e((string) $fila['ip']) ?>
                            <?php endif; ?>
                            <?php if (!empty($fila['user_agent'])) : ?>
                                · <?= e(Audit::deviceLabel((string) $fila['user_agent'])) ?>
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($fila['meta'])) : ?>
                            <p class="list__meta">
                                <?php $meta = json_decode((string) $fila['meta'], true); ?>
                                <?php if (is_array($meta)) : ?>
                                    <?php foreach ($meta as $clave => $valor) : ?>
                                        <?= e((string) $clave) ?>: <?= e(is_scalar($valor) ? (string) $valor : json_encode($valor)) ?>
                                        &nbsp;
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ((int) $listado['pages'] > 1) : ?>
        <nav class="admin-pager" aria-label="Páginas de auditoría">
            <?php if ($pagina > 1) : ?>
                <a class="btn btn--ghost btn--sm"
                   href="<?= e(url('/admin/auditoria?' . http_build_query($parametrosBase + ['pagina' => $pagina - 1]))) ?>">
                    <?= icon('arrow-left') ?> Anterior
                </a>
            <?php endif; ?>

            <span class="admin-pager__info">
                Página <?= e((string) $pagina) ?> de <?= e((string) $listado['pages']) ?>
            </span>

            <?php if ($pagina < (int) $listado['pages']) : ?>
                <a class="btn btn--ghost btn--sm"
                   href="<?= e(url('/admin/auditoria?' . http_build_query($parametrosBase + ['pagina' => $pagina + 1]))) ?>">
                    Siguiente <?= icon('arrow-right') ?>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
</div>
