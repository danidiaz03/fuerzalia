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

        $result = User::changeRole($userId, (string) input('role', 'user'));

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

        $result = User::setActive($userId, (string) input('estado', '0') === '1');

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
}
