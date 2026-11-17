<?php
/**
 * Fuerzalia - Portada del módulo de gimnasio.
 */

declare(strict_types=1);

final class GymController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Gimnasio';
        $this->render('gym/index', [
            'routines'      => Routine::listForUser($userId),
            'openSession'   => WorkoutSession::openToday($userId),
            'lastSessions'  => WorkoutSession::history($userId, 5),
            'recentRecords' => WorkoutSet::recentRecords($userId, 60, 4),
            'weekSessions'  => WorkoutSession::countLastDays($userId, 7),
            'totalSessions' => WorkoutSession::totalFor($userId),
            'latestWeight'  => BodyWeight::latest($userId),
            'deload'        => DeloadService::status($userId),
        ]);
    }
}
