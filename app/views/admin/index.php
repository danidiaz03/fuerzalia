<?php
/**
 * Panel de administración: cómo va la instalación.
 *
 * Todo son totales. No hay ningún dato personal de nadie: ni comidas, ni
 * pesos, ni entrenos de una persona concreta.
 *
 * La gráfica de altas es un SVG dibujado aquí mismo, sin librerías ni
 * JavaScript: son doce barras y no merece la pena cargar nada.
 *
 * @var array<string, int> $summary
 * @var array<int, array{semana:string, etiqueta:string, altas:int}> $signups
 * @var array<int, array<string, mixed>> $aiByType
 * @var array<int, array<string, mixed>> $aiByProvider
 * @var array<string, string> $environment
 * @var array<int, array{fecha:string, mensaje:string, ref:string}> $errors
 * @var string $logWarning
 * @var array{local:int, network:int, total:int, percent:float} $foodSearch
 * @var array<int, array{queue:string, pendientes:int}> $jobsPending
 * @var int $jobsDoneDay
 * @var array<int, array<string, mixed>> $jobsFailed
 * @var array<int, array{name:string, size:int, created_at:string}> $backups
 */

$tiposIa = [
    'chat'         => 'Chat',
    'diet_plan'    => 'Planes de dieta',
    'alternatives' => 'Alternativas',
    'photo'        => 'Foto del plato',
    'text_meal'    => 'Comida por texto',
    'label'        => 'Etiqueta nutricional',
    'routine'      => 'Rutinas',
    'coach'        => 'Coach semanal',
];

$maxAltas = max(1, max(array_map(static fn (array $s): int => $s['altas'], $signups)));
$totalIa  = array_sum(array_map(static fn (array $r): int => (int) $r['peticiones'], $aiByType));
?>
<div class="soc soc--wide soc-admin">
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Administración</h1>
        <p class="page-lead">
            Cómo va la instalación: cuánta gente la usa, cuánta IA se gasta y si algo está fallando.
            Aquí no se ve el diario, el peso ni los entrenos de nadie.
        </p>
    </div>
</div>

<?php $tab = 'resumen'; require VIEWS_PATH . '/admin/_tabs.php'; ?>

<!-- Resumen -->
<section class="card">
    <h2 class="card__title"><?= icon('chart') ?> Uso</h2>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Usuarios</span>
            <span class="stat__value"><?= e((string) $summary['usuarios']) ?></span>
            <span class="stat__unit"><?= e((string) $summary['activos_cuenta']) ?> con cuenta activa</span>
        </div>
        <div class="stat">
            <span class="stat__label">Activos 7 días</span>
            <span class="stat__value"><?= e((string) $summary['activos_7']) ?></span>
            <span class="stat__unit">con entreno o comida</span>
        </div>
        <div class="stat">
            <span class="stat__label">Activos 30 días</span>
            <span class="stat__value"><?= e((string) $summary['activos_30']) ?></span>
            <span class="stat__unit">con entreno o comida</span>
        </div>
        <div class="stat">
            <span class="stat__label">Dispositivos con avisos</span>
            <span class="stat__value"><?= e((string) $summary['dispositivos']) ?></span>
            <span class="stat__unit"><?= e(plural($summary['con_push'], 'usuario', 'usuarios')) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Entrenadores</span>
            <span class="stat__value"><?= e((string) $summary['entrenadores']) ?></span>
            <span class="stat__unit"><?= e(plural($summary['relaciones'], 'cliente', 'clientes')) ?></span>
        </div>
    </div>
</section>

<!-- Altas por semana -->
<section class="card">
    <h2 class="card__title"><?= icon('calendar') ?> Altas por semana</h2>

    <div class="admin-chart">
        <?php foreach ($signups as $semana) : ?>
            <div class="admin-chart__col" title="Semana del <?= e($semana['etiqueta']) ?>: <?= e(plural($semana['altas'], 'alta', 'altas')) ?>">
                <span class="admin-chart__value"><?= e((string) $semana['altas']) ?></span>
                <span class="admin-chart__bar"
                      style="height: <?= e((string) max(4, (int) round($semana['altas'] / $maxAltas * 100))) ?>%"></span>
                <span class="admin-chart__label"><?= e($semana['etiqueta']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="card__note">Cada columna es una semana (lunes a domingo) de las últimas doce.</p>
</section>

<!-- IA -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('sparkles') ?> Uso de IA (30 días)</h2>
        <span class="tag tag--muted"><?= e(plural($totalIa, 'petición', 'peticiones')) ?></span>
    </div>

    <?php if ($aiByType === []) : ?>
        <p class="empty-state">Nadie ha usado la IA en los últimos 30 días.</p>
    <?php else : ?>
        <div class="table-wrap">
            <table class="admin-table">
                <caption class="sr-only">Peticiones a la IA por tipo</caption>
                <thead>
                    <tr><th scope="col">Tipo</th><th scope="col">Peticiones</th><th scope="col">Usuarios</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($aiByType as $fila) : ?>
                        <tr>
                            <td><?= e($tiposIa[(string) $fila['type']] ?? (string) $fila['type']) ?></td>
                            <td><?= e((string) $fila['peticiones']) ?></td>
                            <td><?= e((string) $fila['usuarios']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="admin-subtitle">Por proveedor</h3>
        <div class="table-wrap">
            <table class="admin-table">
                <caption class="sr-only">Peticiones a la IA por proveedor</caption>
                <thead>
                    <tr><th scope="col">Proveedor</th><th scope="col">Peticiones</th><th scope="col">Usuarios</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($aiByProvider as $fila) : ?>
                        <tr>
                            <td><?= e(ucfirst((string) $fila['provider'])) ?></td>
                            <td><?= e((string) $fila['peticiones']) ?></td>
                            <td><?= e((string) $fila['usuarios']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="card__note">
            El proveedor sale de la clave que cada usuario tenga guardada en su perfil.
            «Sin definir» son cuentas sin ajustes propios de IA.
        </p>
    <?php endif; ?>
</section>

<!-- Instalación -->
<section class="card">
    <h2 class="card__title"><?= icon('shield') ?> La instalación</h2>

    <ul class="list list--compact">
        <li class="list__item"><span>PHP</span><span class="list__meta"><?= e($environment['php']) ?></span></li>
        <li class="list__item"><span>MySQL</span><span class="list__meta"><?= e($environment['mysql']) ?></span></li>
        <li class="list__item">
            <span>Carpeta de subidas</span>
            <span class="list__meta"><?= e($environment['uploads']) ?> · <?= e(plural((int) $environment['archivos'], 'archivo', 'archivos')) ?></span>
        </li>
        <li class="list__item"><span>Avisos push</span><span class="list__meta"><?= e($environment['push']) ?></span></li>
        <li class="list__item"><span>Entorno</span><span class="list__meta"><?= e($environment['entorno']) ?></span></li>
        <li class="list__item"><span>Zona horaria</span><span class="list__meta"><?= e($environment['zona']) ?></span></li>
    </ul>

    <a class="btn btn--ghost btn--sm mt-md" href="<?= e(url('/admin/usuarios')) ?>">
        <?= icon('friends') ?> Ver la lista de usuarios
    </a>
</section>

<!-- Errores -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('alert') ?> Errores recientes</h2>
        <?php if ($errors !== []) : ?>
            <span class="tag tag--danger"><?= e((string) count($errors)) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($logWarning !== '') : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span><?= e($logWarning) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($errors === []) : ?>
        <p class="empty-state">Ni un error registrado. Buena señal.</p>
    <?php else : ?>
        <ul class="admin-errors">
            <?php foreach ($errors as $error) : ?>
                <li class="admin-error">
                    <span class="admin-error__time">
                        <?= e($error['fecha']) ?>
                        <?php if ($error['ref'] !== '') : ?>
                            · ref. <?= e($error['ref']) ?>
                        <?php endif; ?>
                    </span>
                    <span class="admin-error__text"><?= e($error['mensaje']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="card__note">
        Las últimas <?= e((string) AdminService::LINEAS_LOG) ?> líneas de error del registro de la
        aplicación (carpeta <code>logs/</code>, un archivo por día). Las escribe el manejador global
        de errores cada vez que algo revienta.
    </p>
</section>

<!-- =================================================================== -->
<!-- === 20. infraestructura: búsqueda de alimentos, cola y copias  === -->
<!-- =================================================================== -->

<!-- Buscador de alimentos: % resuelto sin red -->
<section class="card">
    <h2 class="card__title"><?= icon('search') ?> Buscador de alimentos</h2>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__value"><?= e(format_number($foodSearch['percent'], 1)) ?>%</span>
            <span class="stat__label">resueltas sin salir a internet</span>
        </div>
        <div class="stat">
            <span class="stat__value"><?= e((string) $foodSearch['local']) ?></span>
            <span class="stat__label">con la base local o la caché de 24h</span>
        </div>
        <div class="stat">
            <span class="stat__value"><?= e((string) $foodSearch['network']) ?></span>
            <span class="stat__label">llamaron a Open Food Facts</span>
        </div>
    </div>

    <p class="card__note">
        Búsquedas de texto de los últimos 30 días. Con 5 o más resultados en la base local (o si la
        misma consulta ya está en la caché de 24 horas) no se sale a internet; si no, se consulta
        Open Food Facts con un límite de 3 segundos.
    </p>
</section>

<!-- Cola de trabajos en segundo plano -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('clock') ?> Cola de trabajos</h2>
        <?php if ($jobsFailed !== []) : ?>
            <span class="tag tag--danger"><?= e((string) count($jobsFailed)) ?> fallidos</span>
        <?php endif; ?>
    </div>

    <div class="stats">
        <div class="stat">
            <span class="stat__value"><?= e((string) $jobsDoneDay) ?></span>
            <span class="stat__label">completados en 24 horas</span>
        </div>
        <?php foreach ($jobsPending as $cola) : ?>
            <div class="stat">
                <span class="stat__value"><?= e((string) $cola['pendientes']) ?></span>
                <span class="stat__label">pendientes · <?= e((string) $cola['queue']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($jobsFailed === []) : ?>
        <p class="empty-state">Ningún trabajo ha fallado definitivamente (3 intentos agotados).</p>
    <?php else : ?>
        <ul class="admin-errors">
            <?php foreach ($jobsFailed as $trabajo) : ?>
                <li class="admin-error">
                    <span class="admin-error__time">
                        <?= e((string) $trabajo['failed_at']) ?> · <?= e((string) $trabajo['queue']) ?>
                        · <?= e((string) $trabajo['attempts']) ?> intentos
                    </span>
                    <span class="admin-error__text"><?= e(mb_substr((string) $trabajo['error'], 0, 200)) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="card__note">
        Genera la tarjeta de compartir cuando no está cacheada, la exportación ZIP grande, el resumen
        semanal por correo y la copia de seguridad diaria. Hasta 3 intentos con espera exponencial
        antes de darse por vencida. La procesa <code>database/cron/trabajos.php</code>.
    </p>
</section>

<!-- Copias de seguridad de la base de datos -->
<section class="card">
    <h2 class="card__title"><?= icon('download') ?> Copias de seguridad</h2>

    <?php if ($backups === []) : ?>
        <p class="empty-state">
            Todavía no hay ninguna copia. Se genera una vez al día con
            <code>database/cron/copia-seguridad.php</code> y se conservan 7 días.
        </p>
    <?php else : ?>
        <ul class="list list--compact">
            <?php foreach ($backups as $copia) : ?>
                <li class="list__item">
                    <span>
                        <?= e($copia['name']) ?>
                        <span class="list__meta"><?= e($copia['created_at']) ?> · <?= e(AdminService::formatBytes($copia['size'])) ?></span>
                    </span>
                    <a class="btn btn--ghost btn--sm" href="<?= e(url('/admin/copias/' . $copia['name'])) ?>">
                        <?= icon('download') ?> Descargar
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="card__note">Se conservan 7 días; las más antiguas se borran solas.</p>
</section>

<!-- Enlace a la auditoría -->
<section class="card">
    <h2 class="card__title"><?= icon('shield') ?> Auditoría</h2>
    <p class="card__note mb-md">
        Quién hizo qué: inicios de sesión, cambios de contraseña y de rol, exportaciones,
        claves de IA y todo lo relacionado con el modo entrenador.
    </p>
    <a class="btn btn--secondary" href="<?= e(url('/admin/auditoria')) ?>">
        <?= icon('shield') ?> Ver el registro de auditoría
    </a>
</section>
</div>
