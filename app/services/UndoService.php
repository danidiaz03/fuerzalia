<?php
/**
 * Fuerzalia - «Deshacer» después de borrar.
 *
 * Para los borrados de una sola fila (una entrada del diario, un peso,
 * unas medidas, una actividad, una noche de sueño) la app no pregunta
 * «¿seguro?»: borra y el aviso trae un botón «Deshacer» durante 10
 * minutos. Es más rápido para el caso normal y salva el dedo que se
 * equivoca.
 *
 * Cómo funciona: el controlador lee la fila, la borra y llama a
 * remember(); se guarda en la sesión (solo la última) y offer_undo()
 * pone el botón en el siguiente aviso, que hace POST /deshacer. restore()
 * la vuelve a insertar tal cual (con su id, si sigue libre).
 *
 * Seguridad: solo tablas de la lista cerrada TABLES, solo filas cuyo
 * user_id es el de la sesión, y una sola vez.
 */

declare(strict_types=1);

final class UndoService
{
    /** Clave de sesión con la última fila borrada. */
    private const KEY = '_undo_row';

    /** Segundos durante los que se puede deshacer. */
    public const SECONDS = 600;

    /**
     * Tablas que se pueden recuperar: tabla => [mensaje, columna de fecha
     * para volver al día (o null), ruta de vuelta].
     *
     * @var array<string, array{0:string, 1:string|null, 2:string}>
     */
    public const TABLES = [
        'meal_entries'      => ['Entrada recuperada.', 'entry_date', '/nutricion?fecha='],
        'body_weights'      => ['Peso recuperado.', null, '/gym/peso'],
        'body_measurements' => ['Medidas recuperadas.', null, '/cuerpo'],
        'activities'        => ['Actividad recuperada.', null, '/gym/cardio'],
        'sleep_logs'        => ['Noche recuperada.', null, '/salud/sueno'],
    ];

    /**
     * Recuerda una fila recién borrada y ofrece «Deshacer» en el aviso.
     *
     * @param array<string, mixed> $row la fila completa, leída antes de borrar
     */
    public static function remember(string $table, array $row): void
    {
        if (!isset(self::TABLES[$table])) {
            throw new InvalidArgumentException('Esa tabla no admite deshacer.');
        }

        Session::set(self::KEY, ['table' => $table, 'row' => $row, 'at' => time()]);
        offer_undo('/deshacer');
    }

    /**
     * Vuelve a insertar la última fila borrada por esta persona.
     *
     * @return array{ok:bool, message:string, back:string}
     */
    public static function restore(int $userId): array
    {
        $undo = Session::get(self::KEY);
        Session::forget(self::KEY);

        $table = is_array($undo) ? (string) ($undo['table'] ?? '') : '';
        $row   = is_array($undo) ? ($undo['row'] ?? null) : null;

        if (
            !isset(self::TABLES[$table])
            || !is_array($row)
            || (int) ($row['user_id'] ?? 0) !== $userId
            || time() - (int) ($undo['at'] ?? 0) > self::SECONDS
        ) {
            return ['ok' => false, 'message' => 'Ya no se puede deshacer.', 'back' => '/'];
        }

        [$message, $dateColumn, $back] = self::TABLES[$table];
        $back .= $dateColumn !== null ? (string) ($row[$dateColumn] ?? today()) : '';

        // Si mientras tanto ese id se hubiera ocupado, va con uno nuevo.
        if (isset($row['id']) && Database::value('SELECT COUNT(*) FROM `' . $table . '` WHERE id = ?', [(int) $row['id']]) > 0) {
            unset($row['id']);
        }

        try {
            Database::insert($table, $row);
        } catch (PDOException $e) {
            // Lo normal: ya hay otro registro para ese día (un peso por día).
            return ['ok' => false, 'message' => 'No se ha podido recuperar: ya hay otro registro en su lugar.', 'back' => $back];
        }

        // Lo que dependa de la fila, igual que al borrarla.
        if ($table === 'body_weights') {
            UserProfile::recalculate($userId);
        }

        return ['ok' => true, 'message' => $message, 'back' => $back];
    }
}
