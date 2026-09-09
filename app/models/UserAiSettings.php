<?php
/**
 * Fuerzalia - Configuración del asistente de IA de cada usuario:
 * proveedor, modelo y su propia clave de API.
 *
 * La clave se guarda cifrada (Crypto) y solo se descifra en el momento
 * de llamar a la API. En la interfaz se muestran únicamente sus últimos
 * caracteres, para que el usuario sepa cuál tiene guardada.
 */

declare(strict_types=1);

final class UserAiSettings extends Model
{
    protected static string $table = 'user_ai_settings';

    /** Proveedores admitidos, alineados con el ENUM de la base de datos. */
    public const PROVIDERS = [
        'anthropic' => 'Anthropic (Claude)',
        'openai'    => 'OpenAI (GPT)',
    ];

    /** Dónde se consigue la clave de cada proveedor. */
    public const CONSOLE_URLS = [
        'anthropic' => 'https://console.anthropic.com/settings/keys',
        'openai'    => 'https://platform.openai.com/api-keys',
    ];

    /** Con qué prefijo suelen empezar las claves, solo para dar una pista en el formulario. */
    public const KEY_PREFIXES = [
        'anthropic' => 'sk-ant-…',
        'openai'    => 'sk-…',
    ];

    /**
     * Modelos sugeridos por proveedor: identificador => etiqueta.
     * La lista es orientativa: el formulario admite cualquier identificador
     * con la opción «otro».
     */
    public const MODELS = [
        'anthropic' => [
            'claude-sonnet-5'  => 'Claude Sonnet 5 · equilibrado (recomendado)',
            'claude-opus-5'    => 'Claude Opus 5 · el más capaz',
            'claude-haiku-4-5' => 'Claude Haiku 4.5 · rápido y económico',
        ],
        'openai' => [
            'gpt-5-mini'  => 'GPT-5 mini · equilibrado (recomendado)',
            'gpt-5'       => 'GPT-5 · el más capaz',
            'gpt-4.1'     => 'GPT-4.1',
            'gpt-4o-mini' => 'GPT-4o mini · económico',
        ],
    ];

    /** Modelo que se usa si el usuario no elige ninguno. */
    public const DEFAULT_MODEL = [
        'anthropic' => 'claude-sonnet-5',
        'openai'    => 'gpt-5-mini',
    ];

    /** Puntos de entrada de cada API. */
    public const API_URLS = [
        'anthropic' => 'https://api.anthropic.com/v1/messages',
        'openai'    => 'https://api.openai.com/v1/chat/completions',
    ];

    public static function providerLabel(?string $provider): string
    {
        return self::PROVIDERS[$provider ?? ''] ?? 'IA';
    }

    /** Fila del usuario, o null si nunca ha guardado nada. */
    public static function forUser(int $userId): ?array
    {
        return Database::fetch('SELECT * FROM user_ai_settings WHERE user_id = ? LIMIT 1', [$userId]);
    }

    /** ¿Tiene una clave guardada? */
    public static function hasKey(?array $row): bool
    {
        return $row !== null && !empty($row['api_key_enc']);
    }

    /** Clave en claro, o null si no hay o no se pudo descifrar. */
    public static function apiKey(array $row): ?string
    {
        if (empty($row['api_key_enc'])) {
            return null;
        }

        $plain = Crypto::decrypt((string) $row['api_key_enc']);

        return ($plain === null || $plain === '') ? null : $plain;
    }

    /**
     * Guarda proveedor y modelo y, si se pasa, la clave. Con $apiKey null
     * se conserva la que hubiera. Es un upsert: una fila por usuario.
     */
    public static function save(int $userId, string $provider, string $model, ?string $apiKey): void
    {
        if (!isset(self::PROVIDERS[$provider])) {
            $provider = 'anthropic';
        }

        $model = mb_substr(trim($model), 0, 80);

        if ($model === '') {
            $model = self::DEFAULT_MODEL[$provider];
        }

        $fields = ['provider' => $provider, 'model' => $model];

        if ($apiKey !== null && trim($apiKey) !== '') {
            $apiKey                 = trim($apiKey);
            $fields['api_key_enc']  = Crypto::encrypt($apiKey);
            $fields['api_key_hint'] = mb_substr($apiKey, -4);
            // Una clave nueva aún no se ha probado.
            $fields['verified_at']  = null;
        }

        $existing = self::forUser($userId);

        if ($existing === null) {
            Database::insert('user_ai_settings', ['user_id' => $userId] + $fields);

            return;
        }

        Database::update('user_ai_settings', $fields, ['user_id' => $userId]);
    }

    /** Borra la clave (proveedor y modelo se conservan por comodidad). */
    public static function removeKey(int $userId): void
    {
        Database::update('user_ai_settings', [
            'api_key_enc'  => null,
            'api_key_hint' => null,
            'verified_at'  => null,
        ], ['user_id' => $userId]);
    }

    /** Anota que la clave ha respondido correctamente. */
    public static function markVerified(int $userId): void
    {
        Database::update('user_ai_settings', ['verified_at' => date('Y-m-d H:i:s')], ['user_id' => $userId]);
    }
}
