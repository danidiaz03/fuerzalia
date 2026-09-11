<?php
/**
 * Fuerzalia - Panel de administración de la instalación.
 *
 * Solo para el rol 'admin', que no se puede pedir desde la aplicación:
 * se pone a mano en la base de datos (en el README está el UPDATE).
 *
 * Lo que se ve aquí son NÚMEROS DEL CONJUNTO: cuántos usuarios hay,
 * cuántos están activos, cuánta IA se gasta, cuánto ocupan las fotos y
 * qué errores ha habido. No hay ni una pantalla que muestre las comidas,
 * el peso o los entrenos de una persona: administrar no es cotillear.
 *
 * Y no se puede borrar cuentas: eso lo hace cada uno desde su perfil
 * (Perfil > Borrar la cuenta). Aquí, como mucho, se desactiva.
 */

declare(strict_types=1);

final class AdminController extends Controller
{
    protected string $activeNav = 'admin';

    /** GET /admin */
    public function index(): void
    {
        $this->requireAdmin();

        $this->pageTitle = 'Administración';
        $this->render('admin/index', [
            'summary'     => AdminService::summary(),
            'signups'     => AdminService::signupsPerWeek(12),
            'aiByType'    => AdminService::aiUsageByType(30),
            'aiByProvider' => AdminService::aiUsageByProvider(30),
            'environment' => AdminService::environment(),
            'errors'      => AdminService::recentErrors(AdminService::LINEAS_LOG),
            'logWarning'  => AdminService::logStatus(),
            // Sección "infraestructura": caché de búsqueda, cola de trabajos y copias.
            'foodSearch'  => AdminService::foodSearchStats(30),
            'jobsPending' => JobQueue::pendingCounts(),
            'jobsDoneDay' => JobQueue::completedLastDay(),
            'jobsFailed'  => JobQueue::recentFailures(10),
            'backups'     => BackupService::list(),
        ]);
    }

    /** GET /admin/usuarios */
    public function users(): void
    {
        $this->requireAdmin();

        $page   = (int) ($_GET['pagina'] ?? 1);
        $search = (string) ($_GET['q'] ?? '');

        $this->pageTitle = 'Usuarios';
        $this->render('admin/users', [
            'listado' => AdminService::users($page, $search),
            'search'  => $search,
        ]);
    }

    /** POST /admin/usuarios/{id}/rol */
    public function changeRole(string $id): void
    {
        $admin  = $this->requireAdmin();
        $userId = (int) $id;

        if ($userId === (int) $admin['id']) {
            flash('error', 'No puedes cambiarte el rol a ti mismo. Pídeselo a otro administrador.');
            $this->backToList();
        }

        $role   = (string) input('role', 'user');
        $result = User::changeRole($userId, $role);

        if ($result['ok']) {
            Audit::log($userId, (int) $admin['id'], 'role_changed', 'user', $userId, ['role' => $role]);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->backToList();
    }

    /** POST /admin/usuarios/{id}/estado */
    public function toggleActive(string $id): void
    {
        $admin  = $this->requireAdmin();
        $userId = (int) $id;

        if ($userId === (int) $admin['id']) {
            flash('error', 'No puedes desactivar tu propia cuenta desde aquí.');
            $this->backToList();
        }

        $active = (string) input('estado', '0') === '1';
        $result = User::setActive($userId, $active);

        if ($result['ok']) {
            Audit::log($userId, (int) $admin['id'], 'admin_user_updated', 'user', $userId, ['is_active' => $active]);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->backToList();
    }

    /**
     * Vuelve a la lista conservando página y búsqueda, que es donde
     * estaba el administrador cuando pulsó el botón.
     */
    private function backToList(): never
    {
        $params = [];

        foreach (['pagina', 'q'] as $key) {
            $value = (string) input($key, '');

            if ($value !== '') {
                $params[$key] = $value;
            }
        }

        redirect('/admin/usuarios' . ($params !== [] ? '?' . http_build_query($params) : ''));
    }

    // =================================================================
    // Auditoría (sección "infraestructura")
    // =================================================================

    /** GET /admin/auditoria */
    public function auditLog(): void
    {
        $this->requireAdmin();

        $page   = (int) ($_GET['pagina'] ?? 1);
        $userQ  = mb_substr((string) ($_GET['usuario'] ?? ''), 0, 100);
        $action = (string) ($_GET['accion'] ?? '');
        $from   = (string) ($_GET['desde'] ?? '');
        $to     = (string) ($_GET['hasta'] ?? '');

        $this->pageTitle = 'Auditoría';
        $this->render('admin/auditoria', [
            'listado'  => Audit::search($page, $userQ, $action, $from, $to),
            'filtros'  => ['usuario' => $userQ, 'accion' => $action, 'desde' => $from, 'hasta' => $to],
            'acciones' => Audit::ACTIONS,
        ]);
    }

    /** GET /admin/copias/{archivo} — descarga una copia de seguridad de la BD */
    public function downloadBackup(string $archivo): void
    {
        $this->requireAdmin();

        $path = BackupService::path($archivo);

        if ($path === null) {
            flash('error', 'Esa copia de seguridad no existe o ya se ha borrado (se conservan 7 días).');
            redirect('/admin');
        }

        if (!headers_sent()) {
            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            header('Content-Length: ' . (string) filesize($path));
            header('X-Content-Type-Options: nosniff');
        }

        readfile($path);
        exit;
    }
}
