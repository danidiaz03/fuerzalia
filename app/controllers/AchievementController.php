<?php
/**
 * Fuerzalia - Listado completo de logros.
 */

declare(strict_types=1);

final class AchievementController extends Controller
{
    protected string $activeNav = 'dashboard';

    /** GET /logros */
    public function index(): void
    {
        $user = $this->requireAuth();

        $this->pageTitle = 'Logros';
        $this->render('achievements/index', [
            'achievements' => AchievementService::allWithStatus((int) $user['id']),
            'progress'     => AchievementService::progressFor((int) $user['id']),
        ]);
    }
}
