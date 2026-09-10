<?php
/**
 * Fuerzalia - Importa las imágenes del catálogo global de ejercicios.
 *
 * DE DÓNDE SALEN LAS IMÁGENES
 *
 * De Free Exercise DB (https://github.com/yuhonas/free-exercise-db), un
 * banco de más de 800 ejercicios publicado bajo la licencia Unlicense, es
 * decir, dominio público: se puede usar sin pedir permiso, sin pagar y sin
 * obligación de citar. Aun así se guarda la procedencia en media_credit,
 * que cuesta poco y deja claro de dónde viene cada imagen.
 *
 * Cada ejercicio trae dos fotogramas (posición inicial y final). La
 * aplicación los alterna con una animación CSS, así que se ve el
 * movimiento aunque no sean GIFs de verdad.
 *
 * POR QUÉ SE DESCARGAN EN VEZ DE ENLAZARLAS
 *
 *   1. La cabecera Content-Security-Policy del proyecto trae img-src
 *      'self': una imagen servida desde otro dominio no se vería.
 *   2. No dependemos de que un repositorio de terceros siga ahí mañana.
 *   3. Son unos pocos MB en total y se descargan una sola vez.
 *
 * Se descartaron los bancos con GIFs animados de verdad (por ejemplo el de
 * Gym visual) porque su licencia es de pago; este proyecto no depende de
 * ningún servicio con coste.
 *
 * CÓMO USARLO
 *
 *   Por SSH, desde la raíz del proyecto:
 *       php database/importar-medios-ejercicios.php
 *
 *   Se puede repetir: por defecto salta los ejercicios que ya tienen
 *   imagen. Para volver a bajarlas todas:
 *       php database/importar-medios-ejercicios.php --forzar
 *
 *   Si no tienes SSH en tu hosting, ejecútalo en local y sube por FTP la
 *   carpeta public/uploads/ejercicios junto con el volcado de la tabla
 *   exercises (o repite el script contra la base de datos de producción
 *   cambiando config/config.php).
 *
 * Solo toca los ejercicios GLOBALES (user_id IS NULL). Los personalizados
 * de cada usuario los sube su dueño desde la aplicación.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("No encontrado.\n");
}

const ORIGEN_JSON  = 'https://raw.githubusercontent.com/yuhonas/free-exercise-db/main/dist/exercises.json';
const ORIGEN_IMGS  = 'https://raw.githubusercontent.com/yuhonas/free-exercise-db/main/exercises/';
const CREDITO      = 'Free Exercise DB (dominio público)';

/**
 * Nombre del catálogo de Fuerzalia => identificador en Free Exercise DB.
 *
 * El banco está en inglés y el catálogo en español, así que la
 * correspondencia va a mano. Si añades ejercicios globales a seeds.sql,
 * añade aquí su equivalente y vuelve a ejecutar el script.
 *
 * «Burpees» no está en el banco: se queda sin imagen a propósito.
 */
const MAPA = [
    'Press de banca con barra'                => 'Barbell_Bench_Press_-_Medium_Grip',
    'Press inclinado con barra'               => 'Barbell_Incline_Bench_Press_-_Medium_Grip',
    'Press declinado con barra'               => 'Decline_Barbell_Bench_Press',
    'Press de banca con mancuernas'           => 'Dumbbell_Bench_Press',
    'Press inclinado con mancuernas'          => 'Incline_Dumbbell_Press',
    'Aperturas con mancuernas'                => 'Dumbbell_Flyes',
    'Cruces en polea'                         => 'Cable_Crossover',
    'Press de pecho en máquina'               => 'Leverage_Chest_Press',
    'Fondos en paralelas'                     => 'Dips_-_Chest_Version',
    'Flexiones'                               => 'Pushups',
    'Dominadas'                               => 'Pullups',
    'Dominadas supinas'                       => 'Chin-Up',
    'Jalón al pecho'                          => 'Wide-Grip_Lat_Pulldown',
    'Jalón agarre neutro'                     => 'V-Bar_Pulldown',
    'Remo con barra'                          => 'Bent_Over_Barbell_Row',
    'Remo con mancuerna a una mano'           => 'One-Arm_Dumbbell_Row',
    'Remo en polea baja'                      => 'Seated_Cable_Rows',
    'Remo en máquina'                         => 'Leverage_High_Row',
    'Remo Pendlay'                            => 'Bent_Over_Barbell_Row',
    'Pullover con mancuerna'                  => 'Straight-Arm_Dumbbell_Pullover',
    'Peso muerto convencional'                => 'Barbell_Deadlift',
    'Peso muerto sumo'                        => 'Sumo_Deadlift',
    'Hiperextensiones lumbares'               => 'Hyperextensions_Back_Extensions',
    'Encogimientos con barra'                 => 'Barbell_Shrug',
    'Encogimientos con mancuernas'            => 'Dumbbell_Shrug',
    'Press militar con barra'                 => 'Standing_Military_Press',
    'Press militar con mancuernas'            => 'Standing_Dumbbell_Press',
    'Press Arnold'                            => 'Arnold_Dumbbell_Press',
    'Elevaciones laterales'                   => 'Side_Lateral_Raise',
    'Elevaciones laterales en polea'          => 'Cable_Seated_Lateral_Raise',
    'Elevaciones frontales'                   => 'Front_Dumbbell_Raise',
    'Pájaros (deltoides posterior)'           => 'Reverse_Flyes',
    'Face pull'                               => 'Face_Pull',
    'Press de hombro en máquina'              => 'Machine_Shoulder_Military_Press',
    'Curl con barra'                          => 'Barbell_Curl',
    'Curl con barra Z'                        => 'EZ-Bar_Curl',
    'Curl con mancuernas'                     => 'Dumbbell_Bicep_Curl',
    'Curl martillo'                           => 'Hammer_Curls',
    'Curl predicador'                         => 'Preacher_Curl',
    'Curl en polea'                           => 'Standing_Biceps_Cable_Curl',
    'Curl concentrado'                        => 'Concentration_Curls',
    'Extensión de tríceps en polea'           => 'Triceps_Pushdown',
    'Extensión de tríceps con cuerda'         => 'Triceps_Pushdown_-_Rope_Attachment',
    'Press francés'                           => 'EZ-Bar_Skullcrusher',
    'Press cerrado'                           => 'Close-Grip_Barbell_Bench_Press',
    'Extensión sobre la cabeza con mancuerna' => 'Standing_Dumbbell_Triceps_Extension',
    'Patada de tríceps'                       => 'Tricep_Dumbbell_Kickback',
    'Fondos en banco'                         => 'Bench_Dips',
    'Sentadilla trasera'                      => 'Barbell_Squat',
    'Sentadilla frontal'                      => 'Front_Barbell_Squat',
    'Sentadilla goblet'                       => 'Goblet_Squat',
    'Hack squat'                              => 'Barbell_Hack_Squat',
    'Prensa de piernas'                       => 'Leg_Press',
    'Extensión de cuádriceps'                 => 'Leg_Extensions',
    'Zancadas con mancuernas'                 => 'Dumbbell_Lunges',
    'Sentadilla búlgara'                      => 'Split_Squat_with_Dumbbells',
    'Step-up al cajón'                        => 'Dumbbell_Step_Ups',
    'Peso muerto rumano'                      => 'Romanian_Deadlift',
    'Peso muerto rumano con mancuernas'       => 'Stiff-Legged_Dumbbell_Deadlift',
    'Curl femoral tumbado'                    => 'Lying_Leg_Curls',
    'Curl femoral sentado'                    => 'Seated_Leg_Curl',
    'Buenos días'                             => 'Good_Morning',
    'Hip thrust'                              => 'Barbell_Hip_Thrust',
    'Puente de glúteo'                        => 'Single_Leg_Glute_Bridge',
    'Patada de glúteo en polea'               => 'One-Legged_Cable_Kickback',
    'Abductores en máquina'                   => 'Thigh_Abductor',
    'Elevación de talones de pie'             => 'Standing_Calf_Raises',
    'Elevación de talones sentado'            => 'Seated_Calf_Raise',
    'Elevación de talones en prensa'          => 'Calf_Press_On_The_Leg_Press_Machine',
    'Plancha abdominal'                       => 'Plank',
    'Plancha lateral'                         => 'Side_Bridge',
    'Crunch abdominal'                        => 'Crunches',
    'Crunch en polea'                         => 'Cable_Crunch',
    'Elevación de piernas colgado'            => 'Hanging_Leg_Raise',
    'Rueda abdominal'                         => 'Ab_Roller',
    'Russian twist'                           => 'Russian_Twist',
    'Curl de muñeca con barra'                => 'Palms-Up_Barbell_Wrist_Curl_Over_A_Bench',
    'Paseo del granjero'                      => 'Farmers_Walk',
    'Kettlebell swing'                        => 'One-Arm_Kettlebell_Swings',
    'Clean and press'                         => 'Clean_and_Press',
    'Thruster'                                => 'Kettlebell_Thruster',
    'Cinta de correr'                         => 'Jogging_Treadmill',
    'Bicicleta estática'                      => 'Recumbent_Bike',
    'Elíptica'                                => 'Elliptical_Trainer',
    'Remo ergómetro'                          => 'Rowing_Stationary',
    'Comba'                                   => 'Rope_Jumping',
];

$forzar = in_array('--forzar', $argv, true);

echo "Fuerzalia · imágenes del catálogo de ejercicios\n";
echo str_repeat('-', 62), "\n";
echo "Origen: Free Exercise DB (Unlicense, dominio público)\n\n";

// ---------------------------------------------------------------------
// 1. Carpeta de destino
// ---------------------------------------------------------------------
$destino = ExerciseMediaService::directory();

if (!is_dir($destino) && !mkdir($destino, 0755, true) && !is_dir($destino)) {
    exit("No se puede crear {$destino}. Revisa los permisos.\n");
}

if (!is_writable($destino)) {
    exit("No se puede escribir en {$destino}. Revisa los permisos.\n");
}

$htaccess = $destino . '/.htaccess';
if (!is_file($htaccess)) {
    file_put_contents($htaccess, ExerciseMediaService::htaccessContent() . "\n");
    echo "Creado el .htaccess de la carpeta de imágenes.\n";
}

// ---------------------------------------------------------------------
// 2. Índice del banco de ejercicios
// ---------------------------------------------------------------------
echo "Descargando el índice del banco… ";
$json = descargar(ORIGEN_JSON);

if ($json === null) {
    exit("no se ha podido.\nComprueba que el servidor tiene salida a internet.\n");
}

$banco = json_decode($json, true);

if (!is_array($banco)) {
    exit("el índice no es un JSON válido.\n");
}

// Lo indexamos por su identificador para buscarlo de un vistazo.
$porId = [];
foreach ($banco as $entrada) {
    if (is_array($entrada) && isset($entrada['id'])) {
        $porId[(string) $entrada['id']] = $entrada;
    }
}

echo count($porId), " ejercicios.\n\n";

// ---------------------------------------------------------------------
// 3. Recorrer el catálogo global
// ---------------------------------------------------------------------
$globales = Database::fetchAll('SELECT id, name, media_url FROM exercises WHERE user_id IS NULL ORDER BY name ASC');

$puestas = 0;
$saltadas = 0;
$sinMapa = [];
$fallos  = [];

foreach ($globales as $ejercicio) {
    $nombre = (string) $ejercicio['name'];

    if (!isset(MAPA[$nombre])) {
        $sinMapa[] = $nombre;
        continue;
    }

    if (!$forzar && trim((string) ($ejercicio['media_url'] ?? '')) !== '') {
        $saltadas++;
        continue;
    }

    $clave = MAPA[$nombre];

    if (!isset($porId[$clave])) {
        $fallos[] = "{$nombre}: «{$clave}» ya no está en el banco";
        continue;
    }

    $imagenes = $porId[$clave]['images'] ?? [];

    if (!is_array($imagenes) || $imagenes === []) {
        $fallos[] = "{$nombre}: sin imágenes en el banco";
        continue;
    }

    printf('%-42s ', mb_strimwidth($nombre, 0, 40, '…'));

    $rutas = [];

    // Como mucho dos fotogramas: con más no se gana nada y ocupan.
    foreach (array_slice($imagenes, 0, 2) as $indice => $imagen) {
        $bytes = descargar(ORIGEN_IMGS . (string) $imagen);

        if ($bytes === null || strlen($bytes) < 512) {
            continue;
        }

        $archivo = sprintf('catalogo-%d-%d.jpg', (int) $ejercicio['id'], $indice);

        if (file_put_contents($destino . '/' . $archivo, $bytes) === false) {
            continue;
        }

        chmod($destino . '/' . $archivo, 0644);
        $rutas[] = ExerciseMediaService::RELATIVE_DIR . '/' . $archivo;
    }

    if ($rutas === []) {
        echo "sin imagen\n";
        $fallos[] = "{$nombre}: no se pudo descargar ninguna imagen";
        continue;
    }

    Database::update('exercises', [
        'media_url'     => $rutas[0],
        'media_url_alt' => $rutas[1] ?? null,
        'media_credit'  => CREDITO,
    ], ['id' => (int) $ejercicio['id']]);

    $puestas++;
    echo count($rutas) === 2 ? "2 fotogramas\n" : "1 fotograma\n";
}

// ---------------------------------------------------------------------
// 4. Resumen
// ---------------------------------------------------------------------
echo "\n", str_repeat('-', 62), "\n";
echo "Imágenes puestas: {$puestas}\n";

if ($saltadas > 0) {
    echo "Ya tenían imagen (sin tocar): {$saltadas}   ·   usa --forzar para rehacerlas\n";
}

if ($sinMapa !== []) {
    echo "\nSin equivalente en el banco (" . count($sinMapa) . "), súbeles la imagen a mano:\n";
    foreach ($sinMapa as $nombre) {
        echo "  · {$nombre}\n";
    }
}

if ($fallos !== []) {
    echo "\nProblemas:\n";
    foreach ($fallos as $fallo) {
        echo "  · {$fallo}\n";
    }
}

echo "\nListo.\n";

/**
 * Descarga una URL y devuelve su contenido, o null si algo falla.
 */
function descargar(string $url): ?string
{
    if (!function_exists('curl_init')) {
        return null;
    }

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT      => 'Fuerzalia/1.0 (importador de imágenes de ejercicios)',
    ]);

    $body   = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    unset($ch);

    return ($body === false || $status !== 200) ? null : (string) $body;
}
