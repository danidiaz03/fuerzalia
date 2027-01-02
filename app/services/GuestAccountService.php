<?php
/**
 * Fuerzalia - Probar sin cuenta.
 *
 * Un botón en /login crea al momento una cuenta de invitado ya llena:
 * perfil con datos razonables, la semana de ejemplo de DemoDataService y
 * la sesión iniciada. Sin email ni contraseña que inventar.
 *
 * Reglas:
 *   - Caduca a las `guest.hours` horas (24 por defecto). El cron de
 *     trabajos la borra entera al pasar esa fecha y, mientras tanto,
 *     Auth::user() ya no la acepta.
 *   - El email es de un dominio reservado (.invalid), así que ningún
 *     correo sale hacia ella, y la contraseña es aleatoria: nadie puede
 *     volver a entrar. Al pulsar «Salir» se borra en el acto.
 *   - No usa la clave de IA compartida del servidor ni puede hacer nada
 *     que salga hacia otras personas (solicitudes de amistad, perfil
 *     público, grupos, chat, tokens de API). Ver Controller::requireRealAccount().
 *   - «Guardar mi cuenta» la convierte en una normal: email, contraseña
 *     y nombre de verdad, y deja de caducar. Lo registrado se conserva.
 */

declare(strict_types=1);

final class GuestAccountService
{
    /** Dominio reservado por la RFC 2606: nunca se entrega un correo ahí. */
    public const EMAIL_DOMAIN = 'invitado.invalid';

    /** Nombre con el que aparece la cuenta hasta que se guarda. */
    public const DEFAULT_NAME = 'Invitado';

    /** Horas de vida de una cuenta de invitado. */
    public static function lifetimeHours(): int
    {
        return max(1, min(168, (int) config('guest.hours', 24)));
    }

    /** ¿Está activada la función? (`guest.enabled`, activada por defecto) */
    public static function isEnabled(): bool
    {
        return (bool) config('guest.enabled', true);
    }

    // =================================================================
    // Crear
    // =================================================================

    /**
     * Crea la cuenta de invitado con su perfil y la semana de ejemplo.
     *
     * @param bool $withDemo false = vacía, para quien llega por un entreno
     *                       compartido: con entrenos inventados, los kilos
     *                       sugeridos no serían suyos
     *
     * @return int el id del usuario creado
     */
    public static function create(bool $withDemo = true): int
    {
        $userId = Database::transaction(static function (): int {
            $userId = Database::insert('users', [
                'name'             => self::DEFAULT_NAME,
                'email'            => 'invitado-' . bin2hex(random_bytes(8)) . '@' . self::EMAIL_DOMAIN,
                // Nadie conoce esta contraseña: la cuenta vive solo en la
                // sesión que la creó.
                'password_hash'    => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                'is_active'        => 1,
                'guest_expires_at' => date('Y-m-d H:i:s', time() + self::lifetimeHours() * 3600),
            ]);

            // Un perfil completo y la bienvenida dada por hecha: quien
            // prueba quiere ver la aplicación funcionando, no rellenar
            // formularios. Sin resumen semanal: no hay a quién mandarlo.
            Database::insert('user_profiles', [
                'user_id'        => $userId,
                'sex'            => 'm',
                'birth_date'     => date('Y-m-d', strtotime('-30 years')),
                'height_cm'      => 175,
                'activity_level' => 'moderate',
                'goal'           => 'maintain',
                'weekly_email'   => 0,
                'hide_checklist' => 1,
                'onboarded_at'   => date('Y-m-d H:i:s'),
            ]);

            return $userId;
        });

        if ($withDemo) {
            DemoDataService::generate($userId);

            // Con los pesajes de ejemplo ya hay peso, así que salen las
            // calorías y los macros objetivo como en una cuenta normal.
            UserProfile::recalculate($userId);
        }

        Audit::log($userId, null, 'guest_created', 'user', $userId);

        return $userId;
    }

    // =================================================================
    // Consultar
    // =================================================================

    /**
     * ¿Es una cuenta de invitado (aún sin guardar)?
     *
     * @param array<string, mixed>|null $user
     */
    public static function isGuest(?array $user): bool
    {
        return $user !== null && !empty($user['guest_expires_at']);
    }

    /** Lo mismo, a partir del id (para servicios que no tienen la fila a mano). */
    public static function isGuestId(int $userId): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM users WHERE id = ? AND guest_expires_at IS NOT NULL',
            [$userId]
        ) > 0;
    }

    /**
     * ¿Es una cuenta de invitado que ya ha caducado?
     *
     * @param array<string, mixed>|null $user
     */
    public static function isExpired(?array $user): bool
    {
        return self::isGuest($user) && strtotime((string) $user['guest_expires_at']) <= time();
    }

    /**
     * Horas que le quedan, redondeando hacia arriba (mínimo 1 mientras no
     * haya caducado), para el aviso de la cabecera.
     *
     * @param array<string, mixed> $user
     */
    public static function hoursLeft(array $user): int
    {
        if (!self::isGuest($user)) {
            return 0;
        }

        $seconds = strtotime((string) $user['guest_expires_at']) - time();

        return $seconds <= 0 ? 0 : (int) ceil($seconds / 3600);
    }

    // =================================================================
    // Guardar (convertir en cuenta normal)
    // =================================================================

    /**
     * Convierte la cuenta de invitado en una normal. No comprueba si el
     * email está libre: eso lo valida el controlador antes, con el mismo
     * mensaje que el registro.
     */
    public static function claim(int $userId, string $name, string $email, string $plainPassword): void
    {
        Database::transaction(static function () use ($userId, $name, $email, $plainPassword): void {
            Database::query(
                'UPDATE users
                    SET name = ?, email = ?, password_hash = ?, password_changed_at = NOW(),
                        guest_expires_at = NULL
                  WHERE id = ? AND guest_expires_at IS NOT NULL',
                [
                    mb_substr(trim($name), 0, 100),
                    mb_strtolower(trim($email)),
                    password_hash($plainPassword, PASSWORD_DEFAULT),
                    $userId,
                ]
            );

            // Ya hay a quién mandarle el resumen semanal, y la tarjeta
            // «Empieza bien» vuelve a tener sentido.
            Database::query(
                'UPDATE user_profiles SET weekly_email = 1, hide_checklist = 0 WHERE user_id = ?',
                [$userId]
            );
        });

        Audit::log($userId, $userId, 'guest_claimed', 'user', $userId);
    }

    // =================================================================
    // Limpiar
    // =================================================================

    /**
     * Borra las cuentas de invitado caducadas. Lo llama el cron de
     * trabajos en cada pasada.
     *
     * @return int cuántas se han borrado
     */
    public static function purgeExpired(int $limit = 100): int
    {
        $ids = Database::fetchAll(
            'SELECT id FROM users
              WHERE guest_expires_at IS NOT NULL AND guest_expires_at <= NOW()
              ORDER BY guest_expires_at
              LIMIT ' . max(1, $limit)
        );

        foreach ($ids as $row) {
            AccountDeletionService::delete((int) $row['id'], 'guest_expired');
        }

        return count($ids);
    }
}
