<?php
/**
 * Fuerzalia - Tarjetas configurables del inicio (experiencia).
 *
 * Cada tarjeta del inicio tiene una clave. La persona puede ocultarlas y
 * cambiarles el orden desde «Personalizar inicio»; lo elegido se guarda
 * en user_profiles.dashboard_layout como JSON:
 *
 *   {"order": ["calorias","entreno",...], "hidden": ["retos"]}
 *
 * Sin nada guardado se ve el orden por defecto con las tarjetas del día
 * a día; las demás (DEFAULT_HIDDEN) empiezan ocultas para que el inicio
 * no sea un muro de tarjetas, y el pie del inicio dice cuántas hay y
 * cómo enseñarlas. En cuanto la persona guarda su configuración, manda
 * lo suyo.
 */

declare(strict_types=1);

final class DashboardWidgets
{
    /**
     * Catálogo de tarjetas: clave => etiqueta y si ocupa todo el ancho en
     * escritorio. El orden de este array es el orden por defecto.
     *
     * @var array<string, array{label:string, wide:bool}>
     */
    public const WIDGETS = [
        'checklist'    => ['label' => 'Empieza bien',            'wide' => true],
        'entrenador'   => ['label' => 'Tu entrenador',           'wide' => true],
        'calorias'     => ['label' => 'Calorías de hoy',         'wide' => false],
        'entreno'      => ['label' => 'Entreno de hoy',          'wide' => false],
        'recuperacion' => ['label' => 'Recuperación',            'wide' => false],
        'cardio'       => ['label' => 'Cardio',                  'wide' => false],
        'agua'         => ['label' => 'Agua',                    'wide' => false],
        'ayuno'        => ['label' => 'Ayuno',                   'wide' => false],
        'peso'         => ['label' => 'Peso corporal',           'wide' => false],
        'metas'        => ['label' => 'Tu meta',                 'wide' => false],
        'records'      => ['label' => 'Últimos récords',         'wide' => false],
        'programa'     => ['label' => 'Programa, chat y grupos', 'wide' => true],
        'sugerencias'  => ['label' => 'Lo que sueles tomar',     'wide' => false],
        'ciclo'        => ['label' => 'Ciclo',                   'wide' => true],
        'plan'         => ['label' => 'Tu plan de dieta',        'wide' => true],
        'gasto-real'   => ['label' => 'Tu gasto real',           'wide' => true],
        'coach'        => ['label' => 'Coach semanal',           'wide' => true],
        'retos'        => ['label' => 'Retos',                   'wide' => true],
        'logros'       => ['label' => 'Logros',                  'wide' => true],
        'compartir'    => ['label' => 'Compartir tu semana',     'wide' => true],
    ];

    /**
     * Tarjetas que empiezan ocultas mientras la persona no haya tocado
     * nada: útiles, pero no de cada día. Todo lo demás sale de serie.
     *
     * @var string[]
     */
    public const DEFAULT_HIDDEN = [
        'recuperacion', 'cardio', 'records', 'sugerencias', 'gasto-real',
        'coach', 'retos', 'logros', 'compartir',
    ];

    /**
     * Qué enseña cada tarjeta, en una línea, para «Personalizar inicio».
     *
     * @var array<string, string>
     */
    public const HINTS = [
        'checklist'    => 'Los primeros pasos en la app',
        'entrenador'   => 'Invitaciones y notas de tu entrenador',
        'calorias'     => 'Lo comido y lo que queda',
        'entreno'      => 'El entreno que toca',
        'recuperacion' => 'Cómo has dormido y cómo llegas hoy',
        'cardio'       => 'Minutos de esta semana',
        'agua'         => 'Vasos y botones para sumar',
        'ayuno'        => 'Tiempo en ayuno',
        'peso'         => 'Tu último peso y la tendencia',
        'metas'        => 'Cuánto te falta',
        'records'      => 'Tus mejores marcas recientes',
        'programa'     => 'Check-in, mensajes y grupos',
        'sugerencias'  => 'Lo que más repites a esta hora',
        'ciclo'        => 'Fase y cómo afecta al entreno',
        'plan'         => 'Las comidas de tu plan para hoy',
        'gasto-real'   => 'Cuánto gastas de verdad',
        'coach'        => 'El análisis de la IA',
        'retos'        => 'Tus retos activos',
        'logros'       => 'Tus medallas',
        'compartir'    => 'Imagen para redes',
    ];

    /** Línea de ayuda de una tarjeta. */
    public static function hint(string $key): string
    {
        return self::HINTS[$key] ?? '';
    }

    /** Claves válidas, en el orden por defecto. @return string[] */
    public static function keys(): array
    {
        return array_keys(self::WIDGETS);
    }

    /** Etiqueta legible de una tarjeta. */
    public static function label(string $key): string
    {
        return self::WIDGETS[$key]['label'] ?? $key;
    }

    /** ¿Esta tarjeta ocupa todo el ancho en escritorio? */
    public static function isWide(string $key): bool
    {
        return (bool) (self::WIDGETS[$key]['wide'] ?? false);
    }

    /**
     * Lo que el usuario tiene guardado, ya saneado.
     *
     * @param array<string, mixed> $profile fila de user_profiles
     * @return array{order:string[], hidden:string[]}
     */
    public static function forProfile(array $profile): array
    {
        return self::normalize($profile['dashboard_layout'] ?? null);
    }

    /**
     * Convierte lo guardado (JSON o array) en un orden completo y una
     * lista de ocultas. Tolera basura: claves desconocidas fuera,
     * tarjetas nuevas al final. Así, cuando otra rama añada una tarjeta,
     * aparecerá sola sin que nadie tenga que reconfigurar nada.
     *
     * @return array{order:string[], hidden:string[]}
     */
    public static function normalize(mixed $stored): array
    {
        $data = is_string($stored) ? json_decode($stored, true) : $stored;
        $data = is_array($data) ? $data : [];

        $order  = self::cleanList($data['order'] ?? []);
        // Sin «hidden» guardado nunca ha personalizado: las de por defecto.
        $hidden = self::cleanList(array_key_exists('hidden', $data) ? $data['hidden'] : self::DEFAULT_HIDDEN);

        // Las tarjetas que no estén en el orden guardado van al final.
        foreach (self::keys() as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        return ['order' => $order, 'hidden' => $hidden];
    }

    /**
     * Deja solo claves conocidas, sin repetir y en el orden recibido.
     *
     * @return string[]
     */
    private static function cleanList(mixed $list): array
    {
        if (!is_array($list)) {
            return [];
        }

        $clean = [];

        foreach ($list as $key) {
            if (!is_string($key) || !isset(self::WIDGETS[$key]) || in_array($key, $clean, true)) {
                continue;
            }

            $clean[] = $key;
        }

        return $clean;
    }

    /**
     * Guarda la configuración de un usuario.
     *
     * @param string[] $order
     * @param string[] $hidden
     * @return array{order:string[], hidden:string[]} lo que ha quedado guardado
     */
    public static function saveFor(int $userId, array $order, array $hidden): array
    {
        $layout = self::normalize(['order' => $order, 'hidden' => $hidden]);

        UserProfile::saveFor($userId, [
            'dashboard_layout' => json_encode($layout, JSON_UNESCAPED_UNICODE),
        ]);

        return $layout;
    }

    /** Vuelve al orden por defecto con todas las tarjetas visibles. */
    public static function resetFor(int $userId): void
    {
        UserProfile::saveFor($userId, ['dashboard_layout' => null]);
    }
}
