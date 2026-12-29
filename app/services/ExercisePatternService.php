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
        ['cinta', 'cardio'],
        ['bicicleta', 'cardio'],
        ['eliptica', 'cardio'],
        ['comba', 'cardio'],
        ['thruster', 'potencia'],
        ['clean', 'potencia'],
        ['swing', 'potencia'],
        ['burpee', 'potencia'],
        ['curl femoral', 'pierna_maquina'],
        ['curl de muneca', 'acarreo'],
        ['granjero', 'acarreo'],
        ['encogimiento', 'acarreo'],
        ['talones', 'gemelo'],
        ['gemelo', 'gemelo'],
        ['hip thrust', 'gluteo'],
        ['puente', 'gluteo'],
        ['patada de gluteo', 'pierna_maquina'],
        ['abductor', 'pierna_maquina'],
        ['aductor', 'pierna_maquina'],
        ['extension de cuadriceps', 'pierna_maquina'],
        ['bulgara', 'zancada'],
        ['zancada', 'zancada'],
        ['step-up', 'zancada'],
        ['split', 'zancada'],
        ['peso muerto', 'bisagra'],
        ['buenos dias', 'bisagra'],
        ['hiperextension', 'bisagra'],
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
        ['elevacion de piernas', 'core'],
        ['remo', 'traccion_horizontal'],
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
     * Vídeos de Lía para el ejercicio, o null si no los hay: el gesto solo,
     * en bucle, y la explicación paso a paso.
     *
     * Es más estricto que la guía escrita: la prensa y el hack squat
     * comparten las claves de la sentadilla, pero no se ven igual, así que
     * ahí no se enseña el vídeo de una sentadilla de pie.
     *
     * @return array{movimiento:array<string, string>, explicacion:array<string, string>}|null
     */
    public static function video(string $name, string $muscleGroup = '', string $equipment = ''): ?array
    {
        $n = self::normalize($name);

        if (
            self::classify($name, $muscleGroup) !== 'sentadilla'
            || $equipment === 'machine'
            || preg_match('/\b(sentadilla|squat)/', $n) !== 1
            || preg_match('/\b(hack|prensa|sumo|sissy|pistol|cosaca|salto|jump|una pierna|maquina|multipower|smith)\b/', $n) === 1
        ) {
            return null;
        }

        return [
            'movimiento' => [
                'src'    => 'video/lia/sentadilla.mp4',
                'poster' => 'video/lia/sentadilla.jpg',
                'mini'   => 'video/lia/sentadilla-mini.jpg',
                'alt'    => 'Lía hace una sentadilla vista de lado: baja con la espalda recta y los talones apoyados y vuelve a ponerse de pie.',
                'nota'   => 'El gesto sin peso, visto de lado.',
            ],
            'explicacion' => [
                'src'    => 'video/lia/sentadilla-explicado.mp4',
                'poster' => 'video/lia/sentadilla-explicado.jpg',
                'alt'    => 'Lía explica la sentadilla en siete pasos con subtítulos: pies, apoyo, bajada, posición de abajo, rodillas, subida y respiración.',
                'nota'   => 'Los siete pasos, con subtítulos.',
            ],
        ];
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
