<?php
/**
 * Fuerzalia - Enlaces públicos relacionados con el correo.
 *
 * Ahora mismo solo la baja del resumen semanal, enlazada desde el propio
 * correo. Es una ruta pública a propósito: quien recibe el correo no
 * tiene por qué tener sesión abierta en ese momento.
 */

declare(strict_types=1);

final class EmailController extends Controller
{
    /** GET /email/baja?u=&t= */
    public function unsubscribe(): void
    {
        $userId = (int) input('u', 0);
        $token  = (string) input('t', '');

        $valid = $userId > 0 && WeeklyReportService::verifyUnsubscribeToken($userId, $token);

        if ($valid) {
            UserProfile::saveFor($userId, ['weekly_email' => 0]);
            Logger::info('Baja del resumen semanal por enlace de correo', ['user_id' => $userId]);
        }

        $this->pageTitle = 'Resumen semanal';
        $this->render('email/baja', ['valid' => $valid]);
    }
}
