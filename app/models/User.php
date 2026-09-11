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
}
