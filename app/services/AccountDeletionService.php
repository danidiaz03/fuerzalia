<?php
/**
 * Fuerzalia - Borrado completo de una cuenta.
 *
 * Lo usan dos sitios que tienen que hacer exactamente lo mismo:
 *   - «Borrar mi cuenta» en el perfil (RGPD), a petición de la persona;
 *   - la limpieza de cuentas de invitado caducadas (GuestAccountService).
 *
 * Casi todo se va solo con el ON DELETE CASCADE de las tablas con
 * user_id; lo que hay que quitar a mano son los ARCHIVOS del disco
 * (imágenes de ejercicios propios y fotos de progreso), que la base de
 * datos no conoce.
 */

declare(strict_types=1);

final class AccountDeletionService
{
    /**
     * Borra la cuenta, sus datos y sus archivos.
     *
     * @param string   $reason  motivo para la auditoría ('account_deleted', 'guest_expired'...)
     * @param int|null $actorId quién lo hace (null = el sistema, por ejemplo el cron)
     */
    public static function delete(int $userId, string $reason = 'account_deleted', ?int $actorId = null): void
    {
        $user = User::find($userId);

        if ($user === null) {
            return;
        }

        // Los archivos de las imágenes de sus ejercicios propios no se
        // borran solos: la fila desaparece con el ON DELETE CASCADE de
        // exercises.user_id, pero el archivo en /public/uploads seguiría
        // ahí si no lo quitamos primero. remove() ignora las URLs externas
        // (las de los ejercicios globales, que nunca se tocan).
        foreach (Database::fetchAll(
            'SELECT media_url, media_url_alt FROM exercises WHERE user_id = ?',
            [$userId]
        ) as $exercise) {
            ExerciseMediaService::remove($exercise['media_url']);
            ExerciseMediaService::remove($exercise['media_url_alt']);
        }

        // Las fotos de progreso tampoco se borran solas: la fila se va con
        // el ON DELETE CASCADE, pero el archivo seguiría en el disco. Esto
        // vacía la carpeta del usuario y la quita.
        ProgressPhotoService::removeAllFor($userId);

        // El registro de auditoría va ANTES de borrar: audit_log.user_id
        // tiene ON DELETE SET NULL, así que la fila sobrevive (el email va
        // en meta, porque el user_id ya no servirá para identificar a nadie).
        Audit::log($userId, $actorId, $reason, 'user', $userId, ['email' => $user['email']]);

        // Todas las tablas con user_id tienen ON DELETE CASCADE (incluidas
        // las de amigos y rutinas compartidas), así que esta única
        // instrucción arrastra el resto de sus datos.
        Database::query('DELETE FROM users WHERE id = ?', [$userId]);
    }
}
