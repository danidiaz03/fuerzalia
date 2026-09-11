<?php
/**
 * Fuerzalia - Fotos de progreso.
 *
 * En la base de datos solo queda la ruta relativa del archivo. Quien las
 * guarda y las borra del disco es ProgressPhotoService; quien las enseña
 * es la ruta autenticada /cuerpo/fotos/{id}/ver.
 */

declare(strict_types=1);

final class ProgressPhoto extends Model
{
    protected static string $table = 'progress_photos';

    /** Poses admitidas => etiqueta en español. */
    public const POSES = [
        'front' => 'De frente',
        'side'  => 'De perfil',
        'back'  => 'De espaldas',
    ];

    /** Fotos que puede tener un usuario. Evita llenar el hosting. */
    public const MAX_PER_USER = 300;

    /** Etiqueta de una pose (o la propia clave si no la conocemos). */
    public static function poseLabel(string $pose): string
    {
        return self::POSES[$pose] ?? $pose;
    }

    /**
     * Todas las fotos del usuario, de la más reciente a la más antigua.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listFor(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM progress_photos WHERE user_id = ?
             ORDER BY taken_on DESC, id DESC',
            [$userId]
        );
    }

    /** Guarda una foto ya almacenada en disco y devuelve su id. */
    public static function add(int $userId, string $date, string $pose, string $path, ?string $notes): int
    {
        return self::create([
            'user_id'  => $userId,
            'taken_on' => $date,
            'pose'     => isset(self::POSES[$pose]) ? $pose : 'front',
            'path'     => $path,
            'notes'    => $notes,
        ]);
    }

    /** Cuántas fotos tiene ya el usuario. */
    public static function countFor(int $userId): int
    {
        return self::countForUser($userId);
    }

    /**
     * Texto corto para los desplegables de la comparación:
     * «12/03/2026 · De frente».
     *
     * @param array<string, mixed> $photo
     */
    public static function optionLabel(array $photo): string
    {
        return format_date((string) $photo['taken_on'])
            . ' · ' . self::poseLabel((string) $photo['pose']);
    }
}
