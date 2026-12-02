<?php
/**
 * Reglas de precarga (Speculation Rules) que anuncia la cabecera
 * Speculation-Rules de cada página (Controller::render).
 *
 * Con ellas Chrome pide por adelantado la página de un enlace en cuanto
 * el dedo lo toca (o el ratón se queda encima): al soltar, ya está y el
 * cambio es inmediato. Solo se precargan páginas, nunca enlaces que hacen
 * algo al abrirse (baja de correos, unirse a un grupo, descargas) ni la
 * API. Los navegadores que no lo entienden ignoran la cabecera.
 *
 * Es un PHP y no un .json para poder mandar el tipo que exige el
 * navegador (application/speculationrules+json) también en local.
 */

declare(strict_types=1);

header('Content-Type: application/speculationrules+json');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

$noPrefetch = [
    '/logout',
    '/auth/*',
    '/email/baja*',
    '/perfil/exportar/descargar*',
    '/admin/copias/*',
    '/grupos/unirse/*',
    '/informes/*/pdf',
    '/u/*/tarjeta.png',
    '/compartir/semana.png',
    '/chat/*',
    '/api/*',
    '/*.php',
];

echo json_encode([
    'prefetch' => [[
        'source'    => 'document',
        'where'     => [
            'and' => [
                ['href_matches' => '/*'],
                ['not' => ['or' => array_map(static fn (string $p): array => ['href_matches' => $p], $noPrefetch)]],
                ['not' => ['selector_matches' => '[download], [target="_blank"], [data-no-prefetch]']],
            ],
        ],
        'eagerness' => 'conservative',
    ]],
], JSON_UNESCAPED_SLASHES);
