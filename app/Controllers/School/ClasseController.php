<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Services\Auth\AuthorizationService;
use app\Models\School\PersonneModel;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use PDOException;

/**
 * Liste et détail des classes, réservés aux professeurs et administrateurs.
 */
final class ClasseController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_CLASSES) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $classes = new ClasseModel($this->app->db());

        $pagination = $this->paginate($classes->allWithDetails());
        $this->render('classes', ['classes' => $pagination['items'], 'pagination' => $pagination]);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_CLASSES) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $classeId = (int) $id;
        $classes = new ClasseModel($this->app->db());
        $classe = $classes->findWithDetails($classeId);
        if ($classe === null) {
            $this->notFound('Cette classe n’existe pas.');

            return;
        }

        $emploi = new EmploiDuTempsModel($this->app->db());

        $this->render('classe', [
            'classe'   => $classe,
            'students' => $classes->students($classeId),
            'subjects' => $classes->subjects($classeId),
            'schedule' => $emploi->forClasses([$classeId]),
        ]);
    }

    public function create(): void { $this->form(null); }
    public function store(): void { $this->save(null); }
    public function edit(string $id): void
    {
        if ($this->requireAdmin() === null) return;
        $classe = (new ClasseModel($this->app->db()))->findWithDetails((int) $id);
        if ($classe === null) { $this->notFound('Cette classe n’existe pas.'); return; }
        $this->form($classe);
    }
    public function update(string $id): void { $this->save((int) $id); }
    public function delete(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) return;
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) { Flash::set('error', 'Formulaire invalide ou expiré.'); $this->app->redirect('/classes'); return; }
        $model = new ClasseModel($this->app->db());
        $classeId = (int) $id;
        $classe = $model->findWithDetails($classeId);
        $deleted = $model->delete($classeId);
        if ($deleted) {
            $this->auditEvent($admin, 'delete.definitive', 'classe', $classeId, [
                'deletion_type' => 'definitive',
                'nom' => (string) ($classe['nom_classe'] ?? ''),
                'annee_scolaire' => (string) ($classe['annee_scolaire'] ?? ''),
                'cascade' => 'inscriptions, affectations et cours liés selon les contraintes de la base',
            ]);
        }
        Flash::set($deleted ? 'success' : 'error', $deleted ? 'Classe supprimée ainsi que ses données liées.' : 'Cette classe n’existe pas.');
        $this->app->redirect('/classes');
    }
    private function form(?array $classe, array $errors = []): void
    {
        if ($this->requireAdmin() === null) return;
        $profiles = (new PersonneModel($this->app->db()))->allPublicProfiles();
        $this->render('classe_form', ['classe' => $classe ?? [], 'edit' => $classe !== null, 'profiles' => $profiles, 'errors' => $errors]);
    }
    private function save(?int $id): void
    {
        if ($this->requireAdmin() === null) return;
        $data = $this->app->request()->data->getData();
        $back = $id ? '/classes/' . $id . '/modifier' : '/classes/ajouter';
        if (!FormSubmission::validate($data)) { Flash::set('error', 'Formulaire invalide ou expiré.'); $this->app->redirect($back); return; }
        $input = $data;
        $errors = [];
        foreach (['nom_classe', 'niveau', 'annee_scolaire'] as $field) if (trim((string) ($data[$field] ?? '')) === '') $errors[$field] = 'Ce champ est obligatoire.';
        if ($errors !== []) { $input['id_classe'] = $id ?? 0; $this->form($input, $errors); return; }
        try { $model = new ClasseModel($this->app->db()); if ($id === null) $model->create($data); else $model->update($id, $data); Flash::set('success', $id === null ? 'Classe ajoutée.' : 'Classe modifiée.'); $this->app->redirect('/classes'); }
        catch (PDOException $e) { $input['id_classe'] = $id ?? 0; $this->form($input, ['nom_classe' => 'Cette classe existe déjà pour cette année scolaire.']); }
    }
    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !$this->authorization()->isAdmin($user)) { $this->forbidden('Cette action est réservée aux administrateurs.'); return null; }
        return $user;
    }
}
