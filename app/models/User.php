<?php
/**
 * Fuerzalia - Modelo de usuario.
 */

declare(strict_types=1);

final class User extends Model
{
    protected static string $table = 'users';

    /**
     * Busca un usuario por email (siempre en minúsculas).
     *
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE email = ? LIMIT 1',
            [mb_strtolower(trim($email))]
        );
    }

    /** ¿Ese email ya está registrado? */
    public static function emailExists(string $email): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM users WHERE email = ?',
            [mb_strtolower(trim($email))]
        ) > 0;
    }

    /**
     * Registra un usuario nuevo y le crea su perfil vacío.
     * Todo dentro de una transacción: o se crean los dos, o ninguno.
     */
    public static function register(string $name, string $email, string $plainPassword): int
    {
        return Database::transaction(static function () use ($name, $email, $plainPassword): int {
            $userId = Database::insert('users', [
                'name'          => mb_substr(trim($name), 0, 100),
                'email'         => mb_strtolower(trim($email)),
                'password_hash' => password_hash($plainPassword, PASSWORD_DEFAULT),
                'is_active'     => 1,
            ]);

            // Perfil con los valores por defecto; el usuario lo completa después.
            Database::insert('user_profiles', ['user_id' => $userId]);

            return $userId;
        });
    }

    /** Usuario con esa cuenta de Google enlazada (claim «sub»). */
    public static function findByGoogleSub(string $sub): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE google_sub = ? LIMIT 1', [$sub]);
    }

    /** Enlaza una cuenta de Google a un usuario que ya existía. */
    public static function linkGoogle(int $userId, string $sub): void
    {
        Database::update('users', ['google_sub' => $sub], ['id' => $userId]);
    }

    /**
     * Crea una cuenta nueva con Google. Lleva una contraseña aleatoria que
     * nadie conoce (has_password = 0): se entra con Google y, si se quiere,
     * se crea una contraseña en el perfil.
     */
    public static function registerWithGoogle(string $name, string $email, string $sub): int
    {
        return Database::transaction(static function () use ($name, $email, $sub): int {
            $userId = Database::insert('users', [
                'name'          => mb_substr(trim($name), 0, 100),
                'email'         => mb_strtolower(trim($email)),
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'is_active'     => 1,
                'google_sub'    => $sub,
                'has_password'  => 0,
            ]);

            Database::insert('user_profiles', ['user_id' => $userId]);

            return $userId;
        });
    }

    /**
     * Cambia la contraseña de un usuario.
     *
     * Al tocar password_changed_at, todas las sesiones abiertas con el
     * valor anterior dejan de ser válidas (ver Auth::user()).
     */
    public static function updatePassword(int $userId, string $plainPassword): void
    {
        Database::update(
            'users',
            [
                'password_hash'       => password_hash($plainPassword, PASSWORD_DEFAULT),
                'password_changed_at' => date('Y-m-d H:i:s'),
                // Una cuenta creada con Google que pone contraseña (perfil o
                // «recuperar») pasa a poder entrar también con ella.
                'has_password'        => 1,
            ],
            ['id' => $userId]
        );
    }

    /**
     * Vuelve a hashear la MISMA contraseña con el coste actual.
     *
     * A diferencia de updatePassword(), no toca password_changed_at:
     * la contraseña no ha cambiado, así que las sesiones abiertas en
     * otros dispositivos deben seguir siendo válidas.
     */
    public static function rehashPassword(int $userId, string $plainPassword): void
    {
        Database::update(
            'users',
            ['password_hash' => password_hash($plainPassword, PASSWORD_DEFAULT)],
            ['id' => $userId]
        );
    }

    /** Actualiza la fecha del último acceso. */
    public static function touchLastLogin(int $userId): void
    {
        Database::query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
    }

    /** Cambia el nombre visible. */
    public static function updateName(int $userId, string $name): void
    {
        Database::update('users', ['name' => mb_substr(trim($name), 0, 100)], ['id' => $userId]);
    }

    /** Objetivo diario de agua, en ml (tarjeta «Agua»). */
    public static function updateWaterGoal(int $userId, int $ml): void
    {
        Database::update('users', ['water_goal_ml' => $ml], ['id' => $userId]);
    }

    /**
     * Protocolo de ayuno intermitente elegido en el perfil.
     * $customHours solo se guarda cuando $protocol es 'custom'.
     */
    public static function updateFastingProtocol(int $userId, string $protocol, ?int $customHours): void
    {
        Database::update('users', [
            'fasting_protocol'      => $protocol,
            'fasting_custom_hours'  => $protocol === 'custom' ? $customHours : null,
        ], ['id' => $userId]);
    }

    // ==========================================================    }

    // Perfil público opcional (retos-y-perfil-publico)
    // =================================================================

    /**
     * Busca un usuario ACTIVO por su slug público, solo si tiene el
     * perfil público activado. Es la única vía de entrada de /u/{slug}:
     * si cualquiera de las dos condiciones falla, se trata como si no
     * existiera (404), nunca como un error.
     *
     * @return array<string, mixed>|null
     */
    public static function findByPublicSlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE public_slug = ? AND public_enabled = 1 AND is_active = 1 LIMIT 1',
            [mb_strtolower(trim($slug))]
        );
    }

    /** ¿Ese slug ya lo tiene otro usuario? */
    public static function publicSlugTaken(string $slug, int $excludeUserId): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM users WHERE public_slug = ? AND id <> ?',
            [mb_strtolower(trim($slug)), $excludeUserId]
        ) > 0;
    }

    /**
     * Guarda las preferencias de privacidad del perfil público.
     *
     * @param array<string, mixed> $data
     */
    public static function savePrivacy(int $userId, array $data): void
    {
        Database::update('users', $data, ['id' => $userId]);
    }

    // =================================================================
    // Roles (entrenador y administración)
    // =================================================================

    /** Los tres roles que existen, con su nombre para la interfaz. */
    public const ROLES = [
        'user'  => 'Usuario',
        'coach' => 'Entrenador',
        'admin' => 'Administrador',
    ];

    /** ¿Es un rol de los que existen? */
    public static function isValidRole(string $role): bool
    {
        return isset(self::ROLES[$role]);
    }

    /**
     * Cambia el rol de una cuenta.
     *
     * Nunca degrada a un administrador si es el último que queda: si no,
     * un descuido dejaría la instalación sin nadie que pueda entrar a
     * /admin y habría que arreglarlo a mano en phpMyAdmin.
     *
     * @return array{ok:bool, message:string}
     */
    public static function changeRole(int $userId, string $role): array
    {
        if (!self::isValidRole($role)) {
            return ['ok' => false, 'message' => 'Ese rol no existe.'];
        }

        $current = self::find($userId);

        if ($current === null) {
            return ['ok' => false, 'message' => 'Esa cuenta ya no existe.'];
        }

        if ((string) $current['role'] === 'admin' && $role !== 'admin' && self::countAdmins() <= 1) {
            return [
                'ok'      => false,
                'message' => 'Es el único administrador que queda. Nombra a otro antes de quitarle el rol.',
            ];
        }

        Database::update('users', ['role' => $role], ['id' => $userId]);

        return ['ok' => true, 'message' => 'Rol actualizado.'];
    }

    /**
     * Activa o desactiva una cuenta. Desactivada, no se puede iniciar
     * sesión (lo comprueba Auth) y desaparece de las listas de amigos,
     * entrenadores y clientes. No se borra nada.
     *
     * @return array{ok:bool, message:string}
     */
    public static function setActive(int $userId, bool $active): array
    {
        $current = self::find($userId);

        if ($current === null) {
            return ['ok' => false, 'message' => 'Esa cuenta ya no existe.'];
        }

        if (!$active && (string) $current['role'] === 'admin' && self::countAdmins() <= 1) {
            return [
                'ok'      => false,
                'message' => 'Es el único administrador que queda. No puedes desactivarlo.',
            ];
        }

        Database::update('users', ['is_active' => $active ? 1 : 0], ['id' => $userId]);

        return ['ok' => true, 'message' => $active ? 'Cuenta reactivada.' : 'Cuenta desactivada. Ya no puede iniciar sesión.'];
    }

    /** Administradores activos que hay ahora mismo. */
    public static function countAdmins(): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1"
        );
    }

    /**
     * El usuario se declara entrenador (o deja de serlo) desde su perfil.
     * A un administrador no se le toca el rol: ya lo ve todo.
     */
    public static function setCoachMode(int $userId, bool $isCoach): void
    {
        $current = self::find($userId);

        if ($current === null || (string) $current['role'] === 'admin') {
            return;
        }

        Database::update('users', ['role' => $isCoach ? 'coach' : 'user'], ['id' => $userId]);
    }

    // =================================================================
    // Foto de perfil (perfil-f)
    // =================================================================

    /** Rutas de foto ya leídas en esta petición: user_id => ruta o null. */
    private static array $avatarCache = [];

    /** Guarda (o quita, con null) la ruta de la foto de perfil. */
    public static function setAvatar(int $userId, ?string $path): void
    {
        Database::update('users', ['avatar_path' => $path], ['id' => $userId]);
        self::$avatarCache[$userId] = $path;
    }

    /**
     * Ruta de la foto de perfil de un usuario, o null si no tiene. Se
     * recuerda durante la petición: una lista de amigos no repite consultas.
     */
    public static function avatarPathFor(int $userId): ?string
    {
        if (!array_key_exists($userId, self::$avatarCache)) {
            $path = Database::value('SELECT avatar_path FROM users WHERE id = ? LIMIT 1', [$userId]);
            self::$avatarCache[$userId] = is_string($path) && $path !== '' ? $path : null;
        }

        return self::$avatarCache[$userId];
    }

    /**
     * ¿Puede $viewerId ver la foto de perfil de $ownerId? Sí si es la suya,
     * si son amigos, si uno entrena al otro o si el dueño tiene el perfil
     * público activado (entonces también sin sesión, $viewerId = null).
     */
    public static function canSeeAvatar(?int $viewerId, int $ownerId): bool
    {
        if ($viewerId === $ownerId) {
            return true;
        }

        $owner = Database::fetch('SELECT public_enabled, is_active FROM users WHERE id = ? LIMIT 1', [$ownerId]);

        if ($owner === null || (int) $owner['is_active'] !== 1) {
            return false;
        }

        if ((int) $owner['public_enabled'] === 1) {
            return true;
        }

        if ($viewerId === null) {
            return false;
        }

        return Friendship::areFriends($viewerId, $ownerId)
            || CoachClient::isCoachOf($viewerId, $ownerId)
            || CoachClient::isCoachOf($ownerId, $viewerId);
    }
}
