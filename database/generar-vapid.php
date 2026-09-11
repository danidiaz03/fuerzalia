<?php
/**
 * Fuerzalia - Genera un par de claves VAPID para los avisos push.
 *
 * VAPID (RFC 8292) es cómo el servidor de notificaciones del navegador
 * sabe que los avisos vienen de tu instalación y no de otra. Son dos
 * claves de curva elíptica P-256:
 *
 *   - La PÚBLICA la ve el navegador (viaja en un <meta> de la página) y
 *     queda grabada dentro de cada suscripción.
 *   - La PRIVADA firma cada envío y no sale nunca del servidor.
 *
 * CÓMO USARLO
 *     php database/generar-vapid.php
 *
 * Pega la salida en config/config.php dentro del array 'push'.
 *
 * IMPORTANTE: genera las claves UNA sola vez. Si las cambias, todas las
 * suscripciones que ya existen dejan de valer y cada usuario tendrá que
 * volver a pulsar «Activar avisos» en su perfil.
 *
 * Solo por línea de comandos: una clave privada no se imprime en una
 * página web ni con token.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("No encontrado.\n");
}

require_once dirname(__DIR__) . '/config/bootstrap.php';

if (!extension_loaded('openssl')) {
    fwrite(STDERR, "Falta la extensión openssl de PHP: sin ella no se pueden generar las claves.\n");
    exit(1);
}

$clave = openssl_pkey_new([
    'curve_name'       => 'prime256v1', // el nombre de P-256 en OpenSSL
    'private_key_type' => OPENSSL_KEYTYPE_EC,
]);

if ($clave === false) {
    fwrite(STDERR, "OpenSSL no ha podido generar el par de claves P-256.\n");
    exit(1);
}

$pemPrivada = '';

if (!openssl_pkey_export($clave, $pemPrivada)) {
    fwrite(STDERR, "No se ha podido exportar la clave privada.\n");
    exit(1);
}

// La pública en el formato que espera el navegador: el punto sin
// comprimir (0x04 || X || Y, 65 bytes) en base64url.
$publica = PushService::base64UrlEncode(PushService::rawPublicKeyOf($clave));

// Un correo de contacto real: si tus avisos dan problemas, es donde te
// escribirán desde el servicio de notificaciones.
$correo = (string) config('mail.from_email', '');
$correo = $correo !== '' && $correo !== 'no-reply@tudominio.com' ? $correo : 'tu-correo@tudominio.com';

echo "=============================================================\n";
echo " Fuerzalia - Claves VAPID para los avisos push\n";
echo "=============================================================\n\n";
echo "Pega este bloque en config/config.php, al mismo nivel que 'ai' o 'mail':\n\n";

echo "    'push' => [\n";
echo "        'public_key'  => '" . $publica . "',\n";
echo "        'private_key' => \"" . str_replace("\n", '\n', trim($pemPrivada)) . "\\n\",\n";
echo "        'subject'     => 'mailto:" . $correo . "',\n";
echo "        'timeout'     => 15,\n";
echo "    ],\n\n";

echo "-------------------------------------------------------------\n";
echo "Clave pública (base64url, " . strlen(PushService::base64UrlDecode($publica)) . " bytes):\n";
echo $publica . "\n\n";
echo "Clave privada (PEM). NO la compartas ni la subas a un repositorio:\n";
echo trim($pemPrivada) . "\n";
echo "-------------------------------------------------------------\n\n";

echo "Después:\n";
echo "  1. Guarda config.php y recarga la aplicación.\n";
echo "  2. Entra en Perfil › Avisos en el móvil y pulsa «Activar avisos».\n";
echo "  3. Comprueba con «Enviar aviso de prueba».\n\n";
echo "Recuerda: si algún día cambias estas claves, todas las suscripciones\n";
echo "actuales dejarán de funcionar y habrá que volver a activarlas.\n";
