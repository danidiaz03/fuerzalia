<?php
/**
 * Fuerzalia - Tipo de movimiento de cada ejercicio.
 *
 * Agrupa los ejercicios en 18 tipos (sentadilla, bisagra, press de pecho,
 * remo…) a partir del nombre y del grupo muscular. Cada tipo tiene su guía
 * de técnica (app/data/tecnica-patrones.php), que es lo que Lía explica en la
 * ficha del ejercicio y en los vídeos. Los ejercicios que crea el usuario
 * también caen en un tipo por su grupo muscular.
 */

declare(strict_types=1);

final class ExercisePatternService
{
    /** Tipos que mueven mucho peso: piden series de aproximación. */
    public const COMPOUND = [
        'sentadilla', 'bisagra', 'zancada', 'gluteo', 'empuje_horizontal',
        'empuje_vertical', 'traccion_vertical', 'traccion_horizontal', 'potencia',
    ];

    /**
     * Palabras del nombre, en orden: la primera que encaja manda. Van sin
     * tildes y en minúsculas (ver normalize()).
     *
     * @var array<int, array{0:string, 1:string}>
     */
    private const RULES = [
        ['remo ergometro', 'cardio'],
        ['ergometro', 'cardio'],
        ['escaladora', 'cardio'],
        ['cinta', 'cardio'],
        ['bicicleta', 'cardio'],
        ['eliptica', 'cardio'],
        ['comba', 'cardio'],
        ['thruster', 'potencia'],
        ['clean', 'potencia'],
        ['swing', 'potencia'],
        ['burpee', 'potencia'],
        ['curl femoral', 'pierna_maquina'],
        ['curl nordico', 'pierna_maquina'],
        ['curl de muneca', 'acarreo'],
        ['granjero', 'acarreo'],
        ['encogimiento', 'acarreo'],
        ['talones', 'gemelo'],
        ['gemelo', 'gemelo'],
        ['hip thrust', 'gluteo'],
        ['puente', 'gluteo'],
        ['patada de gluteo', 'pierna_maquina'],
        ['abductor', 'pierna_maquina'],
        ['abduccion de cadera', 'pierna_maquina'],
        ['aductor', 'pierna_maquina'],
        ['extension de cuadriceps', 'pierna_maquina'],
        ['bulgara', 'zancada'],
        ['zancada', 'zancada'],
        ['step-up', 'zancada'],
        ['split', 'zancada'],
        ['peso muerto', 'bisagra'],
        ['buenos dias', 'bisagra'],
        ['hiperextension', 'bisagra'],
        ['extension lumbar', 'bisagra'],
        ['pull-through', 'bisagra'],
        ['sentadilla', 'sentadilla'],
        ['squat', 'sentadilla'],
        ['prensa', 'sentadilla'],
        ['dominada', 'traccion_vertical'],
        ['jalon', 'traccion_vertical'],
        ['pullover', 'traccion_vertical'],
        ['face pull', 'hombro_aislado'],
        ['pajaro', 'hombro_aislado'],
        ['elevaciones', 'hombro_aislado'],
        ['elevacion lateral', 'hombro_aislado'],
        ['pec deck', 'pecho_aislado'],
        ['contractora', 'pecho_aislado'],
        ['elevacion de piernas', 'core'],
        ['elevacion de rodillas', 'core'],
        ['remo al menton', 'hombro_aislado'],
        ['remo', 'traccion_horizontal'],
        ['press pallof', 'core'],
        ['press militar', 'empuje_vertical'],
        ['press arnold', 'empuje_vertical'],
        ['press de hombro', 'empuje_vertical'],
        ['press frances', 'triceps'],
        ['fondos en banco', 'triceps'],
        ['triceps', 'triceps'],
        ['press cerrado', 'empuje_horizontal'],
        ['press', 'empuje_horizontal'],
        ['fondos', 'empuje_horizontal'],
        ['flexion', 'empuje_horizontal'],
        ['apertura', 'pecho_aislado'],
        ['cruce', 'pecho_aislado'],
        ['curl', 'biceps'],
        ['plancha', 'core'],
        ['crunch', 'core'],
        ['rueda', 'core'],
        ['rotacion de tronco', 'core'],
        ['lenador', 'core'],
        ['twist', 'core'],
    ];

    /** Si el nombre no dice nada, el grupo muscular. */
    private const BY_GROUP = [
        'chest'      => 'empuje_horizontal',
        'back'       => 'traccion_horizontal',
        'shoulders'  => 'hombro_aislado',
        'biceps'     => 'biceps',
        'triceps'    => 'triceps',
        'legs'       => 'sentadilla',
        'glutes'     => 'gluteo',
        'hamstrings' => 'bisagra',
        'calves'     => 'gemelo',
        'core'       => 'core',
        'forearms'   => 'acarreo',
        'full_body'  => 'potencia',
        'cardio'     => 'cardio',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $guides = null;

    /** Tipo de movimiento de un ejercicio. */
    public static function classify(string $name, string $muscleGroup = ''): string
    {
        $n = self::normalize($name);

        foreach (self::RULES as [$needle, $pattern]) {
            if (str_contains($n, $needle)) {
                return $pattern;
            }
        }

        return self::BY_GROUP[$muscleGroup] ?? 'core';
    }

    public static function isCompound(string $pattern): bool
    {
        return in_array($pattern, self::COMPOUND, true);
    }

    /**
     * Guía de técnica de un tipo: titulo, frase, pasos, errores, respira.
     *
     * @return array<string, mixed>|null
     */
    public static function guide(string $pattern): ?array
    {
        if (self::$guides === null) {
            $file = APP_PATH . '/data/tecnica-patrones.php';
            $data = is_file($file) ? require $file : [];
            self::$guides = is_array($data) ? $data : [];
        }

        return self::$guides[$pattern] ?? null;
    }

    /**
     * Guía de un ejercicio: la suya (app/data/tecnica-ejercicios.php) o, si
     * no tiene, la de su tipo. La propia va sin título: ya lo es el nombre.
     *
     * @return array<string, mixed>|null
     */
    public static function guideFor(string $name, string $muscleGroup = ''): ?array
    {
        static $propias = null;

        if ($propias === null) {
            $propias = [];
            foreach (require APP_PATH . '/data/tecnica-ejercicios.php' as $ejercicio => $guia) {
                $propias[self::normalize((string) $ejercicio)] = $guia;
            }
        }

        $propia = $propias[self::normalize($name)] ?? null;

        return $propia !== null
            ? ['titulo' => ''] + $propia
            : self::guide(self::classify($name, $muscleGroup));
    }

    /**
     * Vídeos de Lía para el ejercicio, o null si no los hay: el gesto solo,
     * en bucle, y la explicación paso a paso.
     *
     * Cada vídeo es de UN ejercicio: tienen que coincidir el nombre y el
     * material (app/data/lia-videos.php). Nunca se presta el de uno
     * parecido: una goblet se enseña con mancuerna y una trasera, con barra.
     *
     * @return array{movimiento:array<string, string>, explicacion:array<string, string>}|null
     */
    public static function video(string $name, string $muscleGroup = '', string $equipment = ''): ?array
    {
        $n = self::normalize($name);

        foreach (self::videos() as $video) {
            if ($video['material'] === $equipment && in_array($n, $video['nombres'], true)) {
                return ['movimiento' => $video['movimiento'], 'explicacion' => $video['explicacion']];
            }
        }

        return null;
    }

    /** @return array<string, array<string, mixed>> todos los vídeos de Lía */
    public static function videos(): array
    {
        static $videos = null;

        return $videos ??= require BASE_PATH . '/app/data/lia-videos.php';
    }

    /**
     * ¿Los vídeos de Lía sustituyen al de YouTube de este ejercicio? Sí en
     * los del catálogo; en uno propio, manda el enlace que puso la persona.
     *
     * @param array<string, mixed> $exercise fila de exercises
     */
    public static function replacesVideo(array $exercise): bool
    {
        $lia = self::video((string) $exercise['name'], (string) $exercise['muscle_group'], (string) $exercise['equipment']);

        return $lia !== null
            && (($exercise['user_id'] ?? null) === null || !ExerciseVideoService::isValid($exercise['video_url'] ?? null));
    }

    /**
     * Miniatura de Lía (cuadrada) que va en lugar de la foto del ejercicio, o null si se
     * queda la foto. Solo se respeta la que ha subido la propia persona: las
     * del catálogo, y sus copias, llevan crédito y no son nuestras.
     *
     * @param array<string, mixed> $exercise fila de exercises
     */
    public static function thumbnail(array $exercise): ?string
    {
        $fotoPropia = ($exercise['user_id'] ?? null) !== null
            && Exercise::hasMedia($exercise)
            && trim((string) ($exercise['media_credit'] ?? '')) === '';

        if ($fotoPropia || !self::replacesVideo($exercise)) {
            return null;
        }

        $lia = self::video((string) $exercise['name'], (string) $exercise['muscle_group'], (string) $exercise['equipment']);

        return $lia['movimiento']['mini'] ?? null;
    }

    /** Minúsculas y sin tildes, para comparar nombres. */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        return strtr($text, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n', '–' => '-', '—' => '-',
        ]);
    }
}
