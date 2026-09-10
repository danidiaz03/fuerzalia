<?php
/**
 * Exportar tus datos: página de emergencia cuando el servidor no tiene
 * la extensión ZipArchive. En vez de un único ZIP, un enlace por CSV.
 *
 * @var array<string, array{file:string, label:string, about:string}> $tables
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil', 'Volver al perfil') ?>
        <h1 class="page-title">Exportar tus datos</h1>
        <p class="page-lead">
            Este servidor no tiene la extensión ZipArchive, así que aquí tienes cada
            archivo por separado en vez de un único ZIP.
        </p>
    </div>
</div>

<section class="card">
    <h2 class="card__title">Descargar por archivo</h2>
    <p class="card__note mb-md">
        Cada enlace descarga un CSV en UTF-8 con separador «;», listo para abrir
        con Excel, LibreOffice o Numbers en español.
    </p>

    <ul class="list">
        <?php foreach ($tables as $key => $meta) : ?>
            <li class="list__item">
                <span>
                    <a href="<?= e(url('/perfil/exportar?tabla=' . $key)) ?>"><?= icon('download') ?> <?= e($meta['label']) ?></a>
                    <span class="list__meta"><?= e($meta['about']) ?></span>
                </span>
                <span class="tag tag--muted"><?= e($meta['file']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
