<?php
/**
 * Fuerzalia - Porcentaje de grasa estimado con cinta métrica.
 *
 * Fórmula de la Marina de Estados Unidos (Hodgdon y Beckett, 1984), la
 * misma que usan casi todas las calculadoras de internet. Solo necesita
 * la altura y un par de perímetros:
 *
 *   Hombres: 495 / (1,0324 - 0,19077·log10(cintura - cuello)
 *                          + 0,15456·log10(altura)) - 450
 *   Mujeres: 495 / (1,29579 - 0,35004·log10(cintura + cadera - cuello)
 *                           + 0,22100·log10(altura)) - 450
 *
 * Todo en centímetros.
 *
 * IMPORTANTE: es una ESTIMACIÓN, con un margen de error de ±3-4 puntos
 * frente a un DEXA. Vale para ver la tendencia (si el número baja mes a
 * mes, vas bien), no como dato clínico. La interfaz lo dice siempre que
 * enseña la cifra.
 */

declare(strict_types=1);

final class BodyCompositionService
{
    /** Aviso que acompaña SIEMPRE a la cifra en la interfaz. */
    public const DISCLAIMER = 'Es una estimación a partir de la cinta métrica: puede desviarse 3 o 4 puntos. '
        . 'Fíjate en cómo cambia de un mes a otro, no en el número exacto.';

    /**
     * Porcentaje de grasa estimado, o null si faltan datos.
     *
     * @param string     $sex      'm' o 'f'
     * @param int        $heightCm altura del perfil
     * @param float|null $neckCm   cuello
     * @param float|null $waistCm  cintura
     * @param float|null $hipsCm   cadera (obligatoria en mujeres)
     */
    public static function navyBodyFat(
        string $sex,
        int $heightCm,
        ?float $neckCm,
        ?float $waistCm,
        ?float $hipsCm = null
    ): ?float {
        if ($heightCm < 100 || $neckCm === null || $waistCm === null || $neckCm <= 0 || $waistCm <= 0) {
            return null;
        }

        if ($sex === 'f') {
            if ($hipsCm === null || $hipsCm <= 0) {
                return null;
            }

            $circumference = $waistCm + $hipsCm - $neckCm;

            if ($circumference <= 0) {
                return null;
            }

            $divisor = 1.29579
                - (0.35004 * log10($circumference))
                + (0.22100 * log10((float) $heightCm));
        } else {
            $circumference = $waistCm - $neckCm;

            // La cintura tiene que ser mayor que el cuello: si no, el
            // logaritmo no existe y lo que hay es una medida mal tomada.
            if ($circumference <= 0) {
                return null;
            }

            $divisor = 1.0324
                - (0.19077 * log10($circumference))
                + (0.15456 * log10((float) $heightCm));
        }

        if ($divisor <= 0) {
            return null;
        }

        $percentage = (495 / $divisor) - 450;

        // Fuera de este rango la fórmula ha perdido el sentido (medidas
        // mal tomadas, casi siempre); mejor no enseñar nada que mentir.
        if ($percentage < 2 || $percentage > 70) {
            return null;
        }

        return round($percentage, 1);
    }

    /**
     * Qué medidas faltan para poder estimar la grasa, en español y
     * listas para enseñar en un aviso.
     *
     * @return array<int, string>
     */
    public static function missingFor(string $sex, int $heightCm, ?float $neckCm, ?float $waistCm, ?float $hipsCm): array
    {
        $missing = [];

        if ($heightCm < 100) {
            $missing[] = 'tu altura (está en Perfil)';
        }

        if ($neckCm === null) {
            $missing[] = 'el cuello';
        }

        if ($waistCm === null) {
            $missing[] = 'la cintura';
        }

        if ($sex === 'f' && $hipsCm === null) {
            $missing[] = 'la cadera';
        }

        return $missing;
    }

    /**
     * Interpretación orientativa del porcentaje de grasa, por sexo.
     * Rangos habituales del American Council on Exercise.
     */
    public static function bodyFatLabel(?float $percentage, string $sex): string
    {
        if ($percentage === null) {
            return '—';
        }

        if ($sex === 'f') {
            return match (true) {
                $percentage < 14 => 'Grasa esencial',
                $percentage < 21 => 'Atlética',
                $percentage < 25 => 'En forma',
                $percentage < 32 => 'Media',
                default          => 'Alta',
            };
        }

        return match (true) {
            $percentage < 6  => 'Grasa esencial',
            $percentage < 14 => 'Atlética',
            $percentage < 18 => 'En forma',
            $percentage < 25 => 'Media',
            default          => 'Alta',
        };
    }
}
