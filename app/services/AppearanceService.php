<?php
/**
 * Fuerzalia - Apariencia personalizable (experiencia).
 *
 * Tres ajustes que viven en user_profiles.appearance (JSON):
 *   - accent:    color de acento (naranja por defecto)
 *   - font_size: tamaño de letra (normal, grande, muy grande)
 *   - contrast:  alto contraste sí o no
 *
 * Se aplican como atributos data-accent, data-font-size y data-contrast
 * en <html> desde el layout, así que el navegador ya pinta la primera
 * pantalla con el acento correcto y no hay parpadeo. El CSS redefine
 * --color-primary y sus derivadas para cada acento (sección 20 de
 * main.css), así que botones, enlaces y gráficas lo siguen sin tocar
 * nada más: charts.js lee --color-primary del tema activo.
 *
 * theme.js guarda además una copia en localStorage para las pantallas
 * sin sesión (login, registro), donde el servidor no sabe quién eres.
 */

declare(strict_types=1);

final class AppearanceService
{
    /**
     * Acentos disponibles: clave => nombre y color de muestra (el mismo
     * que usa el tema claro, solo para el circulito del selector).
     *
     * @var array<string, array{label:string, swatch:string}>
     */
    public const ACCENTS = [
        'naranja' => ['label' => 'Naranja', 'swatch' => '#e8590c'],
        'verde'   => ['label' => 'Verde',   'swatch' => '#0b8457'],
        'azul'    => ['label' => 'Azul',    'swatch' => '#1864ab'],
        'morado'  => ['label' => 'Morado',  'swatch' => '#7048e8'],
        'rosa'    => ['label' => 'Rosa',    'swatch' => '#c2255c'],
    ];

    /** @var array<string, string> */
    public const FONT_SIZES = [
        'normal'    => 'Normal',
        'grande'    => 'Grande',
        'muy-grande' => 'Muy grande',
    ];

    public const DEFAULT_ACCENT    = 'naranja';
    public const DEFAULT_FONT_SIZE = 'normal';

    /**
     * Ajustes de un perfil, ya saneados y siempre completos.
     *
     * @param array<string, mixed> $profile fila de user_profiles
     * @return array{accent:string, font_size:string, contrast:bool}
     */
    public static function forProfile(array $profile): array
    {
        return self::normalize($profile['appearance'] ?? null);
    }

    /**
     * @return array{accent:string, font_size:string, contrast:bool}
     */
    public static function normalize(mixed $stored): array
    {
        $data = is_string($stored) ? json_decode($stored, true) : $stored;
        $data = is_array($data) ? $data : [];

        $accent   = is_string($data['accent'] ?? null) ? $data['accent'] : '';
        $fontSize = is_string($data['font_size'] ?? null) ? $data['font_size'] : '';

        return [
            'accent'    => isset(self::ACCENTS[$accent]) ? $accent : self::DEFAULT_ACCENT,
            'font_size' => isset(self::FONT_SIZES[$fontSize]) ? $fontSize : self::DEFAULT_FONT_SIZE,
            'contrast'  => !empty($data['contrast']),
        ];
    }

    /**
     * Atributos para <html>. Solo se escriben los que se apartan de lo
     * normal, para no ensuciar el HTML de quien no ha tocado nada.
     *
     * @param array{accent:string, font_size:string, contrast:bool} $settings
     */
    public static function htmlAttributes(array $settings): string
    {
        $attributes = [];

        if ($settings['accent'] !== self::DEFAULT_ACCENT) {
            $attributes[] = 'data-accent="' . e($settings['accent']) . '"';
        }

        if ($settings['font_size'] !== self::DEFAULT_FONT_SIZE) {
            $attributes[] = 'data-font-size="' . e($settings['font_size']) . '"';
        }

        if ($settings['contrast']) {
            $attributes[] = 'data-contrast="alto"';
        }

        return $attributes === [] ? '' : ' ' . implode(' ', $attributes);
    }

    /**
     * Color del acento para <meta name="theme-color"> y para el manifest.
     *
     * @param array{accent:string, font_size:string, contrast:bool} $settings
     */
    public static function themeColor(array $settings): string
    {
        return self::ACCENTS[$settings['accent']]['swatch'] ?? self::ACCENTS[self::DEFAULT_ACCENT]['swatch'];
    }

    /**
     * Guarda los ajustes de un usuario.
     *
     * @return array{accent:string, font_size:string, contrast:bool}
     */
    public static function saveFor(int $userId, string $accent, string $fontSize, bool $contrast): array
    {
        $settings = self::normalize([
            'accent'    => $accent,
            'font_size' => $fontSize,
            'contrast'  => $contrast,
        ]);

        UserProfile::saveFor($userId, [
            'appearance' => json_encode($settings, JSON_UNESCAPED_UNICODE),
        ]);

        return $settings;
    }
}
