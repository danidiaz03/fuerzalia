<?php
/**
 * Fuerzalia - Calorías del cardio estimadas por MET.
 *
 * Un MET es el gasto de estar sentado sin hacer nada. Correr a 10 km/h
 * son unos 10 MET: se gasta diez veces más. La fórmula clásica es
 *
 *     kcal = MET × 3,5 × peso(kg) / 200 × minutos
 *
 * (3,5 ml de oxígeno por kilo y minuto es 1 MET; cada litro de oxígeno
 * consumido son unas 5 kcal, y 3,5/1000 × 5 = 1/200.)
 *
 * Los valores de MET salen del «Compendium of Physical Activities»
 * (Ainsworth y otros, 2011), simplificado a tramos de ritmo: si sabemos
 * la distancia y el tiempo, sabemos a qué velocidad ibas y se afina
 * bastante. Sin distancia se usa un valor medio del tipo de actividad.
 *
 * Es una ESTIMACIÓN: dos personas del mismo peso corriendo lo mismo no
 * gastan exactamente igual. Si el reloj te da las calorías, esas mandan
 * (por eso `kcal` se puede guardar a mano o llegar por la API).
 */

declare(strict_types=1);

final class MetCalculator
{
    /** Tipos de actividad y su etiqueta e icono en la interfaz. */
    public const KINDS = [
        'run'   => ['label' => 'Correr',    'icon' => 'flame',     'distance' => true],
        'bike'  => ['label' => 'Bici',      'icon' => 'repeat',    'distance' => true],
        'swim'  => ['label' => 'Nadar',     'icon' => 'droplet',   'distance' => true],
        'walk'  => ['label' => 'Caminar',   'icon' => 'arrow-right', 'distance' => true],
        'row'   => ['label' => 'Remo',      'icon' => 'plates',    'distance' => true],
        'hiit'  => ['label' => 'HIIT',      'icon' => 'bolt',      'distance' => false],
        'other' => ['label' => 'Otra',      'icon' => 'timer',     'distance' => false],
    ];

    /**
     * MET medio de cada actividad cuando no sabemos el ritmo (no hay
     * distancia): el valor «típico» de alguien haciendo eso sin forzar.
     */
    private const DEFAULT_MET = [
        'run'   => 9.8,
        'bike'  => 8.0,
        'swim'  => 8.3,
        'walk'  => 3.5,
        'row'   => 7.0,
        'hiit'  => 8.0,
        'other' => 5.0,
    ];

    /**
     * Tramos de velocidad (km/h) => MET, de menos a más rápido. Se coge
     * el primer tramo cuyo límite superior no se haya pasado.
     *
     * @var array<string, array<int, array{0: float, 1: float}>>
     */
    private const MET_BY_SPEED = [
        // Correr: 6 km/h es trotar; 16 km/h, ritmo de competición.
        'run' => [
            [8.0,  8.0],
            [9.7,  9.8],
            [11.3, 11.0],
            [12.9, 11.8],
            [14.5, 12.8],
            [99.0, 14.5],
        ],
        // Bici: en llano. Cuesta arriba se gasta más de lo que dice esto.
        'bike' => [
            [16.0, 4.0],
            [19.3, 6.8],
            [22.5, 8.0],
            [25.7, 10.0],
            [99.0, 12.0],
        ],
        // Caminar: por debajo de 4 km/h es pasear.
        'walk' => [
            [4.0,  2.8],
            [5.5,  3.5],
            [6.5,  5.0],
            [99.0, 7.0],
        ],
        // Nadar a estilo libre.
        'swim' => [
            [2.0,  5.8],
            [3.0,  8.3],
            [99.0, 10.0],
        ],
        // Remo, de máquina o de agua.
        'row' => [
            [9.0,  4.8],
            [12.0, 7.0],
            [99.0, 8.5],
        ],
    ];

    /** Peso que se usa cuando la persona aún no ha anotado ninguno. */
    public const DEFAULT_WEIGHT_KG = 70.0;

    /** ¿Es un tipo de actividad de los que conocemos? */
    public static function isKind(string $kind): bool
    {
        return isset(self::KINDS[$kind]);
    }

    /** Etiqueta legible de un tipo («Correr»). */
    public static function label(string $kind): string
    {
        return self::KINDS[$kind]['label'] ?? 'Actividad';
    }

    /** Nombre del icono de un tipo, para icon(). */
    public static function iconName(string $kind): string
    {
        return self::KINDS[$kind]['icon'] ?? 'timer';
    }

    /**
     * Velocidad media en km/h, o null si falta algún dato.
     */
    public static function speedKmh(int $durationSec, ?int $distanceM): ?float
    {
        if ($durationSec <= 0 || $distanceM === null || $distanceM <= 0) {
            return null;
        }

        return round(($distanceM / 1000) / ($durationSec / 3600), 3);
    }

    /**
     * Ritmo en minutos por kilómetro, o null si no se puede calcular.
     * Es lo que mira quien corre: «5:30 el kilómetro».
     */
    public static function pacePerKm(int $durationSec, ?int $distanceM): ?float
    {
        if ($durationSec <= 0 || $distanceM === null || $distanceM < 100) {
            return null;
        }

        return round(($durationSec / 60) / ($distanceM / 1000), 2);
    }

    /** El ritmo escrito como lo diría un corredor: «5:30 min/km». */
    public static function paceLabel(int $durationSec, ?int $distanceM): ?string
    {
        $pace = self::pacePerKm($durationSec, $distanceM);

        if ($pace === null || $pace <= 0 || $pace > 60) {
            return null;
        }

        $minutes = (int) floor($pace);
        $seconds = (int) round(($pace - $minutes) * 60);

        if ($seconds === 60) {
            $minutes++;
            $seconds = 0;
        }

        return sprintf('%d:%02d min/km', $minutes, $seconds);
    }

    /**
     * MET de una actividad. Con velocidad conocida se afina por tramos;
     * sin ella se usa el valor medio del tipo.
     */
    public static function met(string $kind, ?float $speedKmh = null): float
    {
        $kind = self::isKind($kind) ? $kind : 'other';

        if ($speedKmh === null || $speedKmh <= 0 || !isset(self::MET_BY_SPEED[$kind])) {
            return self::DEFAULT_MET[$kind];
        }

        foreach (self::MET_BY_SPEED[$kind] as [$maxSpeed, $met]) {
            if ($speedKmh < $maxSpeed) {
                return $met;
            }
        }

        return self::DEFAULT_MET[$kind];
    }

    /**
     * Calorías estimadas de una actividad.
     *
     * @param float|null $weightKg peso de la persona; sin él se usa 70 kg
     */
    public static function kcal(string $kind, int $durationSec, ?int $distanceM = null, ?float $weightKg = null): int
    {
        if ($durationSec <= 0) {
            return 0;
        }

        $weight  = ($weightKg !== null && $weightKg >= 25 && $weightKg <= 400) ? $weightKg : self::DEFAULT_WEIGHT_KG;
        $minutes = $durationSec / 60;
        $met     = self::met($kind, self::speedKmh($durationSec, $distanceM));

        return (int) round($met * 3.5 * $weight / 200 * $minutes);
    }

    /**
     * Explicación corta de la estimación, para enseñarla junto al número
     * («9,8 MET a 10,0 km/h y 80 kg»). Nadie tiene que creerse una cifra
     * sin saber de dónde sale.
     */
    public static function explain(string $kind, int $durationSec, ?int $distanceM = null, ?float $weightKg = null): string
    {
        $weight = ($weightKg !== null && $weightKg >= 25 && $weightKg <= 400) ? $weightKg : self::DEFAULT_WEIGHT_KG;
        $speed  = self::speedKmh($durationSec, $distanceM);
        $met    = self::met($kind, $speed);

        $text = format_number($met, 1) . ' MET';

        if ($speed !== null) {
            $text .= ' a ' . format_number($speed, 1) . ' km/h';
        }

        return $text . ' y ' . format_number($weight, 0) . ' kg';
    }
}
