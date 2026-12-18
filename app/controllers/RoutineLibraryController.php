<?php
/**
 * Fuerzalia - Biblioteca pública de rutinas.
 *
 * Explorar y copiar lo puede hacer cualquiera con sesión (también una
 * cuenta de invitado: copiar no sale hacia nadie). Publicar exige una
 * cuenta de verdad, porque deja algo a la vista de todo el mundo.
 * Ver RoutineLibraryService.
 */

declare(strict_types=1);

final class RoutineLibraryController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/biblioteca */
    public function index(): void
    {
        $user    = $this->requireAuth();
        $filters = RoutineLibraryService::filtersFrom($_GET);
        $result  = RoutineLibraryService::search($filters, (int) $user['id']);

        $this->pageTitle = 'Biblioteca de rutinas';
        $this->render('gym/library', [
            'filters'   => $filters,
            'items'     => $result['items'],
            'total'     => $result['total'],
            'pages'     => $result['pages'],
            'templates' => RoutineTemplateService::TEMPLATES,
            'filtered'  => $filters['q'] !== '' || $filters['days'] !== '' || $filters['level'] !== '',
            'isAdmin'   => (string) ($user['role'] ?? 'user') === 'admin',
        ]);
    }

    /** GET /gym/biblioteca/{id} */
    public function show(string $id): void
    {
        $user    = $this->requireAuth();
        $routine = RoutineLibraryService::find((int) $id, (int) $user['id']);

        if ($routine === null) {
            flash('error', 'Esa rutina ya no está en la biblioteca.');
            redirect('/gym/biblioteca');
        }

        $this->pageTitle = $routine['name'];
        $this->render('gym/library-show', [
            'routine' => $routine,
            'isAdmin' => (string) ($user['role'] ?? 'user') === 'admin',
        ]);
    }

    /** POST /gym/biblioteca/{id}/copiar */
    public function copy(string $id): void
    {
        $user = $this->requireAuth();

        try {
            $result = RoutineLibraryService::copy((int) $id, (int) $user['id']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/gym/biblioteca');
        }

        flash('success', 'Copiada a tus rutinas. Ya es tuya: cámbiale lo que quieras.'
            . ($result['adopted'] > 0
                ? ' ' . plural($result['adopted'], 'ejercicio nuevo se ha', 'ejercicios nuevos se han') . ' añadido a tu catálogo.'
                : ''));
        redirect('/gym/rutinas/' . $result['routine_id'] . '?copiada=1');
    }

    /** GET /gym/biblioteca/plantillas/{key} — ver una plantilla antes de copiarla */
    public function showTemplate(string $key): void
    {
        $this->requireAuth();

        if (!RoutineTemplateService::exists($key)) {
            flash('error', 'Esa plantilla no existe.');
            redirect('/gym/biblioteca');
        }

        $template = RoutineTemplateService::TEMPLATES[$key];

        $this->pageTitle = $template['name'];
        $this->render('gym/library-template', [
            'key'      => $key,
            'template' => $template,
        ]);
    }

    /** POST /gym/biblioteca/plantillas/{key} — una de las plantillas de Fuerzalia */
    public function copyTemplate(string $key): void
    {
        $user = $this->requireAuth();

        if (!RoutineTemplateService::exists($key)) {
            flash('error', 'Esa plantilla no existe.');
            redirect('/gym/biblioteca');
        }

        $result = RoutineTemplateService::create((int) $user['id'], $key, 'desde la biblioteca');

        flash('success', 'Rutina creada. Ya es tuya: cámbiale lo que quieras.'
            . ($result['skipped'] !== []
                ? ' No estaban en el catálogo: ' . implode(', ', $result['skipped']) . '.'
                : ''));
        redirect('/gym/rutinas/' . $result['routine_id'] . '?copiada=1');
    }

    /** POST /gym/rutinas/{id}/publicar */
    public function publish(string $id): void
    {
        $user   = $this->requireRealAccount();
        $result = RoutineLibraryService::publish((int) $id, (int) $user['id'], (string) ($_POST['level'] ?? ''));

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/gym/rutinas/' . (int) $id . '#biblioteca');
    }

    /** POST /gym/rutinas/{id}/despublicar */
    public function unpublish(string $id): void
    {
        $user = $this->requireAuth();

        if (RoutineLibraryService::unpublish((int) $id, (int) $user['id'])) {
            flash('success', 'Ya no está en la biblioteca. Las copias que hizo la gente siguen siendo suyas.');
        }

        redirect('/gym/rutinas/' . (int) $id . '#biblioteca');
    }

    /** POST /gym/biblioteca/{id}/retirar — solo administración */
    public function withdraw(string $id): void
    {
        $admin = $this->requireAdmin();

        flash(
            'success',
            RoutineLibraryService::withdraw((int) $id, (int) $admin['id'])
                ? 'Retirada de la biblioteca. Sigue en la cuenta de su autor, sin publicar.'
                : 'Esa rutina ya no estaba en la biblioteca.'
        );
        redirect('/gym/biblioteca');
    }
}
