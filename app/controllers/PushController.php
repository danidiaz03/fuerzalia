<?php
/**
 * Fuerzalia - Alta, baja y prueba de los avisos en el móvil.
 *
 * Son tres endpoints JSON que llama push.js desde el perfil. El navegador
 * es quien crea la suscripción (pushManager.subscribe); aquí solo la
 * guardamos, la borramos o la usamos para mandar un aviso de prueba.
 */

declare(strict_types=1);

final class PushController extends Controller
{
    /** Un endpoint de suscripción es una URL https larga, pero no infinita. */
    private const MAX_ENDPOINT = 500;

    /** POST /api/push/suscribir */
    public function subscribe(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (!PushService::isConfigured()) {
            $this->jsonError('Los avisos no están configurados en este servidor.', 503);
        }

        $datos = $this->jsonInput();
        $v     = new Validator($datos);

        $endpoint = $v->string('endpoint');
        $claves   = is_array($datos['keys'] ?? null) ? $datos['keys'] : [];
        $p256dh   = is_string($claves['p256dh'] ?? null) ? trim($claves['p256dh']) : '';
        $auth     = is_string($claves['auth'] ?? null) ? trim($claves['auth']) : '';

        if (!$this->isValidEndpoint($endpoint)) {
            $this->jsonError('La suscripción no trae un endpoint válido.', 422);
        }

        // Las claves llegan en base64url. Se comprueban los tamaños ahora
        // y no en el momento de enviar: así una suscripción rota se detecta
        // al guardarla y no cuando falla el cron de madrugada.
        if (strlen(PushService::base64UrlDecode($p256dh)) !== 65) {
            $this->jsonError('La clave pública del navegador no tiene el tamaño esperado.', 422);
        }

        if (strlen(PushService::base64UrlDecode($auth)) !== 16) {
            $this->jsonError('El secreto de autenticación del navegador no tiene el tamaño esperado.', 422);
        }

        $agente = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        PushSubscription::store(
            $userId,
            $endpoint,
            $p256dh,
            $auth,
            $agente !== '' ? mb_substr($agente, 0, 255) : null
        );

        // La primera vez se materializan las preferencias por defecto, para
        // que el cron las encuentre sin tener que crearlas él.
        PushPref::saveFor($userId, ['push_workout' => 1, 'push_meals' => 1]);

        Logger::info('Suscripción push guardada', ['user_id' => $userId]);

        $this->jsonOk([
            'dispositivos' => PushSubscription::countFor($userId),
            'mensaje'      => 'Avisos activados en este dispositivo.',
        ]);
    }

    /**
     * POST /api/push/baja
     *
     * Con 'endpoint' da de baja solo ese dispositivo; sin él, todos.
     * El botón «Desactivar» del perfil manda el endpoint del navegador
     * actual, que es lo que espera el usuario que pase.
     */
    public function unsubscribe(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $endpoint = (new Validator($this->jsonInput()))->string('endpoint');

        $borradas = $this->isValidEndpoint($endpoint)
            ? PushSubscription::removeEndpoint($userId, $endpoint)
            : PushSubscription::removeAllFor($userId);

        $this->jsonOk([
            'borradas'     => $borradas,
            'dispositivos' => PushSubscription::countFor($userId),
            'mensaje'      => 'Avisos desactivados.',
        ]);
    }

    /** POST /api/push/prueba */
    public function test(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (!PushService::isConfigured()) {
            $this->jsonError('Los avisos no están configurados en este servidor.', 503);
        }

        if (PushSubscription::countFor($userId) === 0) {
            $this->jsonError('Todavía no has activado los avisos en ningún dispositivo.', 422);
        }

        $resultado = PushService::sendToUser($userId, [
            'title'   => 'Aviso de prueba',
            'body'    => 'Si ves esto, los avisos de Fuerzalia funcionan en este dispositivo.',
            'url'     => '/perfil#avisos',
            'tag'     => 'fuerzalia-prueba',
            'urgency' => 'high',
        ]);

        if ($resultado['enviados'] === 0) {
            $this->jsonError(
                $resultado['borrados'] > 0
                    ? 'La suscripción ya no era válida y se ha eliminado. Vuelve a activar los avisos.'
                    : 'No se ha podido enviar el aviso. Mira el registro en /logs para ver qué respondió el servidor.',
                502
            );
        }

        $this->jsonOk([
            'enviados' => $resultado['enviados'],
            'mensaje'  => $resultado['enviados'] === 1
                ? 'Aviso enviado. Debería llegarte en unos segundos.'
                : 'Aviso enviado a ' . $resultado['enviados'] . ' dispositivos.',
        ]);
    }

    /**
     * ¿Es un endpoint aceptable?
     *
     * Se exige https y un tamaño razonable. No se restringe el dominio:
     * cada navegador usa el suyo (Google, Mozilla, Microsoft, Apple) y la
     * lista cambiaría con el tiempo.
     */
    private function isValidEndpoint(string $endpoint): bool
    {
        if ($endpoint === '' || strlen($endpoint) > self::MAX_ENDPOINT) {
            return false;
        }

        if (filter_var($endpoint, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return str_starts_with(strtolower($endpoint), 'https://');
    }
}
