<?php
/**
 * Fuerzalia - Grupos privados (entrenador-y-grupos).
 *
 * Toda página de un grupo pasa por requireMember(): si no estás dentro,
 * no hay grupo que valga (ni siquiera el nombre). No existe ninguna ruta
 * pública: sin sesión, el propio requireAuth() manda al login.
 *
 * Moderación mínima: cada cual borra lo suyo; el dueño y los
 * administradores, lo de cualquiera.
 */

declare(strict_types=1);

final class GroupController extends Controller
{
    protected string $activeNav = 'groups';

    // =================================================================
    // Lista y alta
    // =================================================================

    /** GET /grupos */
    public function index(): void
    {
        $user = $this->requireAuth();

        $this->pageTitle = 'Grupos';
        $groups = Group::listForUser((int) $user['id']);

        // Rediseño: el puesto de cada uno en el ranking del mes de cada grupo.
        foreach ($groups as $i => $group) {
            $groups[$i]['my_rank'] = null;

            foreach (GroupService::monthlyRanking((int) $group['id']) as $fila) {
                if ((int) $fila['user_id'] === (int) $user['id']) {
                    $groups[$i]['my_rank'] = (int) $fila['rank'];
                    break;
                }
            }
        }

        $this->render('groups/index', [
            'groups'       => $groups,
            'visibilities' => Group::VISIBILIDADES,
        ]);
    }

    /** POST /grupos */
    public function store(): void
    {
        $user = $this->requireRealAccount();

        $v = new Validator($_POST);
        $v->required('name', 'Ponle nombre al grupo.')->maxLength('name', 80);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/grupos');
        }

        if (Group::countForUser((int) $user['id']) >= Group::MAX_POR_USUARIO) {
            flash('error', 'Ya estás en demasiados grupos. Sal de alguno antes de crear otro.');
            redirect('/grupos');
        }

        $id = Group::createFor(
            (int) $user['id'],
            $v->string('name'),
            (string) input('description', ''),
            (string) input('visibility', 'private')
        );

        $group = Group::find($id);

        flash('success', 'Grupo creado. Comparte el enlace de invitación con quien quieras.');
        redirect('/grupos/' . (string) ($group['slug'] ?? ''));
    }

    /** GET /grupos/unirse/{code} — entrar con el enlace de invitación */
    public function joinByLink(string $code): void
    {
        $user      = $this->requireRealAccount();
        $resultado = GroupService::joinByCode($code, (int) $user['id']);

        flash($resultado['ok'] ? 'success' : 'error', $resultado['message']);
        redirect($resultado['ok'] ? '/grupos/' . (string) $resultado['slug'] : '/grupos');
    }

    /**
     * GET /grupos/unirse?enlace=… — «Unirme con enlace»: se pega el enlace
     * (o solo el código) y se entra como con el enlace de siempre.
     */
    public function joinPasted(): void
    {
        $this->requireRealAccount();

        $texto = trim((string) input('enlace', ''));
        $code  = preg_match('#unirse/([A-Za-z0-9]+)#', $texto, $m) === 1 ? $m[1] : preg_replace('/[^A-Za-z0-9]/', '', $texto);

        if ($code === '' || $code === null) {
            flash('error', 'Pega el enlace de invitación que te han pasado.');
            redirect('/grupos');
        }

        redirect('/grupos/unirse/' . $code);
    }

    // =================================================================
    // El grupo
    // =================================================================

    /** GET /grupos/{slug} */
    public function show(string $slug): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $acceso = $this->requireMember($slug, $userId);

        $group   = $acceso['group'];
        $groupId = (int) $group['id'];

        $posts = GroupPost::feedOf($groupId, $userId);

        foreach ($posts as $i => $post) {
            $posts[$i]['card'] = GroupService::card($post);
        }

        $this->pageTitle = (string) $group['name'];
        $this->render('groups/show', [
            'group'      => $group,
            'membership' => $acceso['membership'],
            'canModerate' => in_array((string) $acceso['membership']['role'], ['owner', 'admin'], true),
            'isOwner'    => (int) $group['owner_id'] === $userId,
            'members'    => GroupMember::listOf($groupId),
            'posts'      => $posts,
            'ranking'    => GroupService::monthlyRanking($groupId),
            'challenges' => GroupService::challengesOf($groupId),
            'shareable'  => GroupService::shareableFor($userId),
            'kinds'      => Challenge::KINDS,
            'units'      => Challenge::UNITS,
            'visibilities' => Group::VISIBILIDADES,
            'me'         => $userId,
        ]);
    }

    /** POST /grupos/{slug}/publicar */
    public function publish(string $slug): void
    {
        $user   = $this->requireRealAccount();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $adjunto = (string) input('attached_kind', 'none');
        $idBruto = (string) input('attached_id', '');

        $resultado = GroupService::publish(
            (int) $acceso['group']['id'],
            (int) $user['id'],
            (string) input('body', ''),
            $adjunto,
            $idBruto === '' ? null : (int) $idBruto
        );

        flash($resultado['ok'] ? 'success' : 'error', $resultado['message']);
        redirect('/grupos/' . $slug);
    }

    /** POST /grupos/publicaciones/{id}/gusta */
    public function toggleLike(string $id): void
    {
        $user = $this->requireAuth();
        $post = GroupPost::withGroup((int) $id);

        if ($post === null || !GroupMember::isMember((int) $post['group_id'], (int) $user['id'])) {
            $this->denyAccess('Esa publicación no es de ninguno de tus grupos.');
        }

        GroupPost::toggleLike((int) $post['id'], (int) $user['id']);

        redirect('/grupos/' . (string) $post['slug']);
    }

    /** POST /grupos/publicaciones/{id}/borrar */
    public function deletePost(string $id): void
    {
        $user = $this->requireAuth();
        $post = GroupPost::withGroup((int) $id);

        if ($post === null || !GroupMember::isMember((int) $post['group_id'], (int) $user['id'])) {
            $this->denyAccess('Esa publicación no es de ninguno de tus grupos.');
        }

        $esSuya = (int) $post['user_id'] === (int) $user['id'];

        if (!$esSuya && !GroupMember::canModerate((int) $post['group_id'], (int) $user['id'])) {
            $this->denyAccess('Solo puedes borrar lo que has publicado tú.');
        }

        GroupPost::deleteById((int) $post['id']);

        flash('success', 'Publicación borrada.');
        redirect('/grupos/' . (string) $post['slug']);
    }

    // =================================================================
    // Ajustes del grupo
    // =================================================================

    /** POST /grupos/{slug}/ajustes */
    public function update(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $this->requireOwner($acceso, (int) $user['id']);

        Group::updateFor(
            (int) $acceso['group']['id'],
            (string) input('name', (string) $acceso['group']['name']),
            (string) input('description', ''),
            (string) input('visibility', 'private')
        );

        flash('success', 'Ajustes guardados.');
        redirect('/grupos/' . $slug);
    }

    /** POST /grupos/{slug}/codigo — enlace de invitación nuevo */
    public function regenerateCode(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $this->requireOwner($acceso, (int) $user['id']);

        Group::regenerateCode((int) $acceso['group']['id']);

        flash('success', 'Enlace nuevo listo. El anterior ya no funciona.');
        redirect('/grupos/' . $slug);
    }

    /** POST /grupos/{slug}/expulsar */
    public function kick(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $this->requireOwner($acceso, (int) $user['id']);

        $ok = GroupMember::remove((int) $acceso['group']['id'], (int) input('user_id', 0));

        flash($ok ? 'success' : 'error', $ok ? 'Ya no está en el grupo.' : 'No se ha podido sacar a esa persona.');
        redirect('/grupos/' . $slug);
    }

    /** POST /grupos/{slug}/ranking — salir o volver al ranking */
    public function toggleRanking(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $visible = (int) $acceso['membership']['show_in_ranking'] !== 1;

        GroupMember::setRankingVisibility((int) $acceso['group']['id'], (int) $user['id'], $visible);

        flash('success', $visible
            ? 'Vuelves a salir en el ranking del grupo.'
            : 'Ya no sales en el ranking. Sigues viendo el de los demás.');
        redirect('/grupos/' . $slug);
    }

    /** POST /grupos/{slug}/salir */
    public function leave(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        if ((int) $acceso['group']['owner_id'] === (int) $user['id']) {
            flash('error', 'Eres quien lo creó: no puedes salirte. Bórralo si ya no lo queréis.');
            redirect('/grupos/' . $slug);
        }

        GroupMember::remove((int) $acceso['group']['id'], (int) $user['id']);

        flash('success', 'Has salido del grupo.');
        redirect('/grupos');
    }

    /** POST /grupos/{slug}/borrar — solo el dueño */
    public function destroy(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $this->requireOwner($acceso, (int) $user['id']);

        Group::deleteById((int) $acceso['group']['id']);

        flash('success', 'Grupo borrado con todo su tablón.');
        redirect('/grupos');
    }

    /** POST /grupos/{slug}/reto — reto para todo el grupo */
    public function createChallenge(string $slug): void
    {
        $user   = $this->requireAuth();
        $acceso = $this->requireMember($slug, (int) $user['id']);

        $v = new Validator($_POST);
        $v->required('title', 'Ponle un título al reto.')->maxLength('title', 150);

        $kind = (string) input('kind', 'workouts');

        if (!isset(Challenge::KINDS[$kind])) {
            $kind = 'workouts';
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/grupos/' . $slug);
        }

        $dias = max(3, min(90, (int) input('days', 30)));

        ChallengeService::createForGroup(
            (int) $acceso['group']['id'],
            (int) $user['id'],
            $v->string('title'),
            $kind,
            max(1, (int) input('goal', 20)),
            today(),
            date('Y-m-d', strtotime('+' . ($dias - 1) . ' days'))
        );

        flash('success', 'Reto creado. Estáis dentro todos los del grupo.');
        redirect('/grupos/' . $slug);
    }

    // =================================================================
    // Permisos
    // =================================================================

    /**
     * El grupo, si eres miembro. Si no, 403: ni se confirma ni se
     * desmiente que el grupo exista.
     *
     * @return array{group:array<string,mixed>, membership:array<string,mixed>}
     */
    private function requireMember(string $slug, int $userId): array
    {
        $acceso = GroupService::forMember($slug, $userId);

        if ($acceso === null) {
            $this->denyAccess('Ese grupo no existe o no estás en él.');
        }

        return $acceso;
    }

    /** @param array{group:array<string,mixed>, membership:array<string,mixed>} $acceso */
    private function requireOwner(array $acceso, int $userId): void
    {
        if ((int) $acceso['group']['owner_id'] !== $userId) {
            $this->denyAccess('Esto solo lo puede hacer quien creó el grupo.');
        }
    }
}
