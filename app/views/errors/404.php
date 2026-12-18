<?php
/**
 * Página no encontrada. Se sirve sin layout para no depender de nada.
 *
 * Con sesión iniciada lleva un buscador: el mismo de la cabecera
 * (SearchService, el que responde a /api/buscar), pero resuelto en el
 * servidor al enviar el formulario, así que funciona sin JavaScript. El
 * formulario vuelve a esta misma dirección con ?q=. Sin sesión solo hay
 * enlaces para ir al inicio o entrar.
 */

$viewer   = auth();
$query    = $viewer !== null ? mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80) : '';
$groups   = ($viewer !== null && $query !== '') ? SearchService::searchAll((int) $viewer['id'], $query) : [];
$selfPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title>Esta página no existe · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-acceso.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-error-buscar.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="ac-error-page">
<main class="ac-error">
    <span class="ac-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zM20 20l-3.5-3.5M9 9l4 4M13 9l-4 4"/></svg>
    </span>
    <p class="ac-error__code">Error 404</p>
    <h1 class="ac-error__title">Esta página no existe</h1>
    <p class="ac-error__text">Puede que el enlace esté mal escrito o que lo que buscabas ya no esté.</p>

    <?php if ($viewer !== null) : ?>
        <form class="er-search" method="get" action="<?= e($selfPath) ?>" role="search">
            <label class="er-search__label" for="er-q">Buscar en Fuerzalia</label>
            <span class="er-search__row">
                <span class="er-search__field">
                    <span class="er-search__icon" aria-hidden="true"><?= icon('search') ?></span>
                    <input type="search" id="er-q" name="q" value="<?= e($query) ?>"
                           placeholder="Alimentos, ejercicios…" maxlength="80"
                           autocomplete="off" spellcheck="false" enterkeyhint="search">
                </span>
                <button type="submit" class="btn btn--primary er-search__go"><?= icon('search') ?> Buscar</button>
            </span>
        </form>

        <?php if ($query !== '') : ?>
            <section class="er-results" aria-labelledby="er-results-title">
                <h2 class="sr-only" id="er-results-title">Resultados de «<?= e($query) ?>»</h2>
                <?php if (mb_strlen($query) < 2) : ?>
                    <p class="er-results__empty" role="status">Escribe al menos dos letras.</p>
                <?php elseif ($groups === []) : ?>
                    <p class="er-results__empty" role="status">No hemos encontrado nada con «<?= e($query) ?>».</p>
                <?php else : ?>
                    <?php foreach ($groups as $group) : ?>
                        <h3 class="er-results__group"><?= e((string) $group['label']) ?></h3>
                        <ul class="er-results__list">
                            <?php foreach ($group['items'] as $item) : ?>
                                <li>
                                    <a class="er-result" href="<?= e(base_path_uri() . (string) $item['url']) ?>">
                                        <span class="er-result__text">
                                            <span class="er-result__title"><?= e((string) $item['title']) ?></span>
                                            <?php if (!empty($item['section'])) : ?>
                                                <span class="er-result__meta"><?= e((string) $item['section']) ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <?= icon('chevron-right', 'er-result__chev') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="ac-error__actions">
            <a class="btn btn--secondary" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
        </div>
    <?php else : ?>
        <div class="ac-error__actions">
            <a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
            <a class="btn btn--secondary" href="<?= e(url('/login')) ?>"><?= icon('user') ?> Entrar</a>
        </div>
    <?php endif; ?>
</main>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>
</body>
</html>
