<?php
/**
 * Fuerzalia - Vídeos de demostración de los ejercicios.
 *
 * No alojamos vídeo: guardamos un enlace de YouTube o Vimeo y lo pintamos
 * como una «fachada» (la imagen del ejercicio con un botón de reproducir).
 * El iframe del reproductor solo se carga cuando la persona pulsa, así el
 * navegador no habla con Google ni con Vimeo hasta que ella lo decide.
 * YouTube se incrusta desde youtube-nocookie.com (modo de privacidad).
 */

declare(strict_types=1);

final class ExerciseVideoService
{
    /**
     * Interpreta un enlace y devuelve proveedor, id y las URL útiles.
     * Acepta youtube.com/watch?v=, youtu.be/, youtube.com/shorts/,
     * youtube.com/embed/ y vimeo.com/<id>.
     *
     * @return array{provider:string, id:string, embed:string, watch:string}|null
     */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        // Un id de YouTube suelto también vale (11 caracteres).
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url) === 1) {
            return self::youtube($url);
        }

        $parts = parse_url($url);

        if ($parts === false || !isset($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\.|^m\./', '', $parts['host']));
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $id = (string) ($query['v'] ?? '');

            if ($id === '' && preg_match('#^(?:shorts|embed|live|v)/([A-Za-z0-9_-]{11})#', $path, $m) === 1) {
                $id = $m[1];
            }

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? self::youtube($id) : null;
        }

        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? self::youtube($id) : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('#(?:^|/)(\d{6,12})(?:/|$)#', $path, $m) === 1) {
                return [
                    'provider' => 'vimeo',
                    'id'       => $m[1],
                    'embed'    => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&autoplay=1',
                    'watch'    => 'https://vimeo.com/' . $m[1],
                ];
            }
        }

        return null;
    }

    /** ¿Es un enlace que sabemos incrustar? */
    public static function isValid(?string $url): bool
    {
        return self::parse($url) !== null;
    }

    /** Enlace normalizado para guardar (siempre la versión «watch»). */
    public static function normalize(?string $url): ?string
    {
        $info = self::parse($url);

        return $info === null ? null : $info['watch'];
    }

    /** Búsqueda en YouTube para un ejercicio sin vídeo asignado. */
    public static function searchUrl(string $exerciseName): string
    {
        return 'https://www.youtube.com/results?search_query=' . rawurlencode($exerciseName . ' técnica ejecución');
    }

    /** @return array{provider:string, id:string, embed:string, watch:string} */
    private static function youtube(string $id): array
    {
        return [
            'provider' => 'youtube',
            'id'       => $id,
            'embed'    => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0&modestbranding=1&playsinline=1',
            'watch'    => 'https://www.youtube.com/watch?v=' . $id,
        ];
    }
}
