<?php
/**
 * Lista de usuarios: lo mínimo para administrar y nada más.
 *
 * El email va enmascarado a propósito (se ve el dominio y las puntas del
 * nombre): sirve para reconocer una cuenta cuando alguien escribe pidiendo
 * ayuda, pero la lista no vale para llevarse los correos de nadie.
 *
 * No hay botón de borrar: la cuenta la borra su dueño desde su perfil.
 *
 * @var array{rows:array<int, array<string, mixed>>, total:int, pages:int, page:int} $listado
 * @var string $search
 * @var array<string, mixed> $user
 */

$pagina = (int) $listado['page'];
?>
<div class="soc soc--wide soc-admin">
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/admin', 'Administración') ?>
        <h1 class="page-title">Usuarios</h1>
        <p class="page-lead">
            <?= e(plural((int) $listado['total'], 'cuenta', 'cuentas')) ?> en total.
            Puedes cambiar el rol y desactivar una cuenta; borrarla solo puede su dueño.
        </p>
    </div>
</div>

<?php $tab = 'usuarios'; require VIEWS_PATH . '/admin/_tabs.php'; ?>

<section class="card">
    <form method="get" action="<?= e(url('/admin/usuarios')) ?>" class="admin-search">
        <div class="field">
            <label for="q">Buscar por nombre o email</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>"
                   placeholder="ana o @gmail.com">
        </div>
        <button type="submit" class="btn btn--secondary"><?= icon('search') ?> Buscar</button>
    </form>
</section>

<section class="card">
    <?php if ($listado['rows'] === []) : ?>
        <p class="empty-state">No hay ninguna cuenta que encaje con esa búsqueda.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($listado['rows'] as $fila) : ?>
                <?php $esYo = (int) $fila['id'] === (int) $user['id']; ?>
                <li class="list__item list__item--stacked admin-user">
                    <div>
                        <span class="list__title">
                            <?= e($fila['name']) ?>
                            <?php if ($esYo) : ?><span class="tag tag--info">tú</span><?php endif; ?>
                            <?php if ((int) $fila['is_active'] !== 1) : ?>
                                <span class="tag tag--danger">desactivada</span>
                            <?php endif; ?>
                            <?php if ((string) $fila['role'] !== 'user') : ?>
                                <span class="tag tag--muted"><?= e(User::ROLES[(string) $fila['role']] ?? '') ?></span>
                            <?php endif; ?>
                        </span>
                        <p class="list__meta">
                            <?= e((string) $fila['email_masked']) ?> ·
                            alta el <?= e(format_date(substr((string) $fila['created_at'], 0, 10))) ?> ·
                            <?php if ($fila['last_login_at'] === null) : ?>
                                sin entrar todavía
                            <?php else : ?>
                                último acceso el <?= e(format_date(substr((string) $fila['last_login_at'], 0, 10))) ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if (!$esYo) : ?>
                        <div class="list__actions admin-user__actions">
                            <form method="post" action="<?= e(url('/admin/usuarios/' . $fila['id'] . '/rol')) ?>"
                                  class="admin-role"
                                  data-confirm="Vas a cambiar el rol de <?= e($fila['name']) ?>. ¿Seguro?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pagina" value="<?= e((string) $pagina) ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">

                                <label class="sr-only" for="role-<?= e((string) $fila['id']) ?>">
                                    Rol de <?= e($fila['name']) ?>
                                </label>
                                <select id="role-<?= e((string) $fila['id']) ?>" name="role">
                                    <?php foreach (User::ROLES as $clave => $etiqueta) : ?>
                                        <option value="<?= e($clave) ?>" <?= (string) $fila['role'] === $clave ? 'selected' : '' ?>>
                                            <?= e($etiqueta) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" class="btn btn--secondary btn--sm">
                                    <?= icon('check') ?> Cambiar rol
                                </button>
                            </form>

                            <?php $activa = (int) $fila['is_active'] === 1; ?>
                            <form method="post" action="<?= e(url('/admin/usuarios/' . $fila['id'] . '/estado')) ?>"
                                  class="inline-form"
                                  data-confirm="<?= $activa
                                      ? 'No podrá iniciar sesión hasta que la reactives. ¿Seguro?'
                                      : 'Volverá a poder entrar con su contraseña de siempre. ¿Seguro?' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pagina" value="<?= e((string) $pagina) ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <input type="hidden" name="estado" value="<?= $activa ? '0' : '1' ?>">

                                <button type="submit" class="btn <?= $activa ? 'btn--danger' : 'btn--secondary' ?> btn--sm">
                                    <?= icon($activa ? 'x' : 'check-circle') ?>
                                    <?= $activa ? 'Desactivar' : 'Reactivar' ?>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ((int) $listado['pages'] > 1) : ?>
        <nav class="admin-pager" aria-label="Páginas de usuarios">
            <?php if ($pagina > 1) : ?>
                <a class="btn btn--ghost btn--sm"
                   href="<?= e(url('/admin/usuarios?' . http_build_query(['pagina' => $pagina - 1, 'q' => $search]))) ?>">
                    <?= icon('arrow-left') ?> Anterior
                </a>
            <?php endif; ?>

            <span class="admin-pager__info">
                Página <?= e((string) $pagina) ?> de <?= e((string) $listado['pages']) ?>
            </span>

            <?php if ($pagina < (int) $listado['pages']) : ?>
                <a class="btn btn--ghost btn--sm"
                   href="<?= e(url('/admin/usuarios?' . http_build_query(['pagina' => $pagina + 1, 'q' => $search]))) ?>">
                    Siguiente <?= icon('arrow-right') ?>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
</div>
